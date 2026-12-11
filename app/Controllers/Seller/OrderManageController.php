<?php

namespace App\Controllers\Seller;

use App\Libraries\AuditService;
use App\Libraries\NotificationService;
use App\Libraries\ShippingService;
use CodeIgniter\Exceptions\PageNotFoundException;

class OrderManageController extends SellerBaseController
{
    public function index()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $status = trim((string) $this->request->getGet('status'));
        $db     = \Config\Database::connect();

        $builder = $db->table('sub_orders so')
            ->select('so.*, o.order_number, o.recipient_name, o.shipping_city, o.payment_status, s.courier_name, s.service_code, s.tracking_number')
            ->join('orders o', 'o.id = so.order_id')
            ->join('shipments s', 's.sub_order_id = so.id', 'left')
            ->where('so.store_id', $this->storeId);

        if ($status !== '') {
            $builder->where('so.fulfillment_status', $status);
        }

        $subOrders = $builder->orderBy('so.id', 'DESC')->get()->getResultArray();

        return view('seller/orders_index', [
            'title'        => 'Manajemen Pesanan Toko',
            'store'        => $this->store,
            'subOrders'    => $subOrders,
            'activeStatus' => $status,
        ]);
    }

    public function detail(string $subOrderNumber)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $sub = $this->getOwnedSubOrder($subOrderNumber);
        $db  = \Config\Database::connect();

        $items = $db->table('order_items')
            ->where('sub_order_id', (int) $sub['id'])
            ->get()
            ->getResultArray();

        $shipment = $db->table('shipments')
            ->where('sub_order_id', (int) $sub['id'])
            ->get()
            ->getRowArray();

        return view('seller/order_detail', [
            'title'    => 'Detail Pesanan #' . $sub['sub_order_number'],
            'store'    => $this->store,
            'sub'      => $sub,
            'items'    => $items,
            'shipment' => $shipment,
        ]);
    }

    public function confirm(string $subOrderNumber)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $sub = $this->getOwnedSubOrder($subOrderNumber);
        if ($sub['payment_status'] !== 'paid') {
            return redirect()->back()->with('error', 'Pesanan ini belum dibayar oleh pembeli.');
        }
        if ($sub['fulfillment_status'] !== 'pending_confirmation') {
            return redirect()->back()->with('warning', 'Pesanan sudah dikonfirmasi sebelumnya.');
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $db->table('sub_orders')->where('id', (int) $sub['id'])->update([
            'fulfillment_status' => 'packed',
            'confirmed_at'       => $now,
            'packed_at'          => $now,
            'updated_at'         => $now,
        ]);

        $ship = $db->table('shipments')->where('sub_order_id', (int) $sub['id'])->get()->getRowArray();
        if ($ship) {
            $history = ShippingService::appendTrackingEvent(
                $ship['tracking_history'],
                'ready_to_ship',
                'Penjual mengonfirmasi dan sedang mengemas pesanan.',
                $this->store['city']
            );
            $db->table('shipments')->where('id', (int) $ship['id'])->update([
                'status'           => 'ready_to_ship',
                'tracking_history' => $history,
                'updated_at'       => $now,
            ]);
        }

        NotificationService::notify(
            (int) $sub['buyer_id'],
            'order_packed',
            'Pesanan Sedang Dikemas #' . $sub['sub_order_number'],
            'Toko ' . $this->store['store_name'] . ' telah mengonfirmasi dan sedang mengemas pesanan Anda.',
            '/buyer/orders/' . $sub['order_number']
        );

        AuditService::log('seller_confirm_order', 'sub_orders', (int) $sub['id'], 'Seller mengemas pesanan #' . $sub['sub_order_number']);

        return redirect()->back()->with('success', 'Pesanan dikonfirmasi dan berstatus Dikemas. Silakan input nomor resi pengiriman.');
    }

    public function ship(string $subOrderNumber)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $sub  = $this->getOwnedSubOrder($subOrderNumber);
        $resi = strtoupper(trim((string) $this->request->getPost('tracking_number')));

        if (strlen($resi) < 5) {
            return redirect()->back()->with('error', 'Nomor resi pengiriman minimal 5 karakter.');
        }
        if (! in_array($sub['fulfillment_status'], ['pending_confirmation', 'packed'], true)) {
            return redirect()->back()->with('warning', 'Status pesanan tidak dapat diubah ke Dikirim.');
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $db->table('sub_orders')->where('id', (int) $sub['id'])->update([
            'fulfillment_status' => 'shipped',
            'confirmed_at'       => $sub['confirmed_at'] ?: $now,
            'packed_at'          => $sub['packed_at'] ?: $now,
            'shipped_at'         => $now,
            'updated_at'         => $now,
        ]);

        $db->table('orders')->where('id', (int) $sub['order_id'])->update([
            'order_status' => 'shipped',
            'updated_at'   => $now,
        ]);

        $ship = $db->table('shipments')->where('sub_order_id', (int) $sub['id'])->get()->getRowArray();
        if ($ship) {
            $history = ShippingService::appendTrackingEvent(
                $ship['tracking_history'],
                'in_transit',
                'Paket diserahkan ke kurir ' . $ship['courier_name'] . ' dengan No. Resi: ' . $resi,
                $this->store['city']
            );
            $db->table('shipments')->where('id', (int) $ship['id'])->update([
                'tracking_number'  => $resi,
                'status'           => 'in_transit',
                'tracking_history' => $history,
                'shipped_at'       => $now,
                'updated_at'       => $now,
            ]);
        }

        NotificationService::notify(
            (int) $sub['buyer_id'],
            'order_shipped',
            'Pesanan Dikirim #' . $sub['sub_order_number'],
            'Pesanan Anda telah dikirim oleh ' . $this->store['store_name'] . ' dengan nomor resi ' . $resi . '.',
            '/buyer/orders/' . $sub['order_number']
        );

        AuditService::log('seller_ship_order', 'sub_orders', (int) $sub['id'], 'Seller input resi ' . $resi . ' untuk #' . $sub['sub_order_number']);

        return redirect()->back()->with('success', 'Nomor resi ' . $resi . ' berhasil disimpan! Status pesanan kini Dikirim.');
    }

    public function simulateDelivery(string $subOrderNumber)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $sub = $this->getOwnedSubOrder($subOrderNumber);
        if ($sub['fulfillment_status'] !== 'shipped') {
            return redirect()->back()->with('warning', 'Pesanan belum berstatus Dikirim.');
        }

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $db->table('sub_orders')->where('id', (int) $sub['id'])->update([
            'fulfillment_status' => 'delivered',
            'delivered_at'       => $now,
            'updated_at'         => $now,
        ]);

        $ship = $db->table('shipments')->where('sub_order_id', (int) $sub['id'])->get()->getRowArray();
        if ($ship) {
            $history = ShippingService::appendTrackingEvent(
                $ship['tracking_history'],
                'delivered',
                'Paket telah tiba di alamat tujuan (' . $sub['shipping_city'] . ') [Update Kurir].',
                $sub['shipping_city']
            );
            $db->table('shipments')->where('id', (int) $ship['id'])->update([
                'status'           => 'delivered',
                'tracking_history' => $history,
                'delivered_at'     => $now,
                'updated_at'       => $now,
            ]);
        }

        NotificationService::notify(
            (int) $sub['buyer_id'],
            'order_delivered',
            'Paket Telah Tiba #' . $sub['sub_order_number'],
            'Paket Anda telah sampai di tujuan. Silakan periksa barang dan klik Konfirmasi Pesanan Diterima.',
            '/buyer/orders/' . $sub['order_number']
        );

        return redirect()->back()->with('success', 'Status kurir diperbarui menjadi Terkirim (Delivered). Menunggu konfirmasi pembeli.');
    }

    private function getOwnedSubOrder(string $subOrderNumber): array
    {
        $db  = \Config\Database::connect();
        $sub = $db->table('sub_orders so')
            ->select('so.*, o.order_number, o.user_id AS buyer_id, o.recipient_name, o.recipient_phone, o.shipping_address, o.shipping_city, o.shipping_province, o.shipping_postal_code, o.payment_status')
            ->join('orders o', 'o.id = so.order_id')
            ->where('so.sub_order_number', $subOrderNumber)
            ->where('so.store_id', $this->storeId)
            ->get()
            ->getRowArray();

        if (! $sub) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan atau bukan milik toko Anda.');
        }
        return $sub;
    }
}

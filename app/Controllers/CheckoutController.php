<?php

namespace App\Controllers;

use App\Libraries\CheckoutService;
use App\Libraries\MidtransService;
use App\Libraries\ShippingService;
use App\Libraries\VoucherService;
use App\Models\OrderModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use RuntimeException;

class CheckoutController extends BaseController
{
    public function index()
    {
        $userId = (int) session()->get('user_id');
        $cartCtrl = new CartController();
        $cartCtrl->initController($this->request, $this->response, service('logger'));
        $groups = $cartCtrl->getGroupedCart($userId, true);

        if (empty($groups)) {
            return redirect()->to('/cart')->with('warning', 'Pilih minimal satu produk di keranjang untuk melanjutkan checkout.');
        }

        $db        = \Config\Database::connect();
        $addresses = $db->table('user_addresses')
            ->where('user_id', $userId)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $selectedAddrId = (int) ($this->request->getGet('address_id') ?: ($addresses[0]['id'] ?? 0));
        $activeAddress  = null;
        foreach ($addresses as $addr) {
            if ((int) $addr['id'] === $selectedAddrId) {
                $activeAddress = $addr;
                break;
            }
        }
        if (! $activeAddress && ! empty($addresses)) {
            $activeAddress = $addresses[0];
        }

        $destCode         = $activeAddress['city_code'] ?? 'CGK';
        $subtotalProducts = 0.0;
        $defaultShipping  = 0.0;

        foreach ($groups as &$g) {
            $subtotalProducts   += (float) $g['subtotal'];
            $rates               = ShippingService::calculateRates($g['store_city_code'], $destCode, (int) $g['total_weight']);
            $g['shipping_rates'] = $rates;
            $defaultShipping    += (float) ($rates['options'][0]['cost'] ?? 0);
        }
        unset($g);

        $serviceFee = (float) marketplace_setting('buyer_service_fee', 2000);

        return view('checkout/index', [
            'title'            => 'Checkout Pesanan',
            'groups'           => $groups,
            'addresses'        => $addresses,
            'activeAddress'    => $activeAddress,
            'cities'           => ShippingService::getSupportedCities(),
            'subtotalProducts' => $subtotalProducts,
            'defaultShipping'  => $defaultShipping,
            'serviceFee'       => $serviceFee,
        ]);
    }

    public function validateVoucher()
    {
        $userId   = (int) session()->get('user_id');
        $payload  = $this->request->getJSON(true) ?: $this->request->getPost();
        $code     = (string) ($payload['code'] ?? '');
        $subtotal = (float) ($payload['subtotal'] ?? 0);
        $shipping = (float) ($payload['shipping'] ?? 0);
        $storeId  = ! empty($payload['store_id']) ? (int) $payload['store_id'] : null;

        $res = VoucherService::validateAndCalculate($code, $userId, $subtotal, $shipping, $storeId);

        return $this->response->setJSON([
            'status'           => $res['valid'] ? 'ok' : 'error',
            'message'          => $res['message'],
            'discount_amount'  => $res['discount_amount'] ?? 0,
            'is_free_shipping' => $res['is_free_shipping'] ?? false,
            'scope'            => $res['voucher']['scope'] ?? null,
        ]);
    }

    public function placeOrder()
    {
        $userId    = (int) session()->get('user_id');
        $addressId = (int) $this->request->getPost('address_id');

        if ($addressId <= 0) {
            return redirect()->back()->with('error', 'Silakan pilih atau tambahkan alamat pengiriman terlebih dahulu.');
        }

        $shippingSelections = (array) $this->request->getPost('shipping_option');
        $storeVoucherCodes  = (array) $this->request->getPost('store_voucher');
        $buyerNotes         = (array) $this->request->getPost('buyer_note');
        $mpVoucherCode      = trim((string) $this->request->getPost('marketplace_voucher'));
        $orderNotes         = trim((string) $this->request->getPost('notes'));

        try {
            $res = CheckoutService::processCheckout(
                $userId,
                $addressId,
                $shippingSelections,
                $storeVoucherCodes,
                $mpVoucherCode ?: null,
                $buyerNotes,
                $orderNotes ?: null
            );

            return redirect()->to('/checkout/payment/' . $res['order_number'])
                ->with('success', 'Pesanan #' . $res['order_number'] . ' berhasil dibuat! Silakan selesaikan pembayaran.');
        } catch (RuntimeException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function payment(string $orderNumber): string
    {
        $userId = (int) session()->get('user_id');
        $order  = (new OrderModel())->getFullOrderForBuyer($orderNumber, $userId);

        if (! $order) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        return view('checkout/payment', [
            'title'          => 'Pembayaran Pesanan #' . $order['order_number'],
            'order'          => $order,
            'isLiveMidtrans' => MidtransService::isLiveMidtransConfigured(),
            'clientKey'      => MidtransService::getClientKey(),
        ]);
    }

    /**
     * Clearly labeled Development Payment Simulator exercising the exact SHA-512 signed webhook pipeline.
     */
    public function simulatePayment(string $orderNumber)
    {
        if (ENVIRONMENT === 'production' && MidtransService::isLiveMidtransConfigured()) {
            return redirect()->back()->with('error', 'Mode simulasi dinonaktifkan pada lingkungan produksi.');
        }

        $userId = (int) session()->get('user_id');
        $order  = (new OrderModel())->where('order_number', $orderNumber)->where('user_id', $userId)->first();
        if (! $order) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        $simStatus  = (string) ($this->request->getPost('sim_status') ?: 'settlement');
        $simChannel = (string) ($this->request->getPost('sim_channel') ?: 'bca_va');
        $statusCode = $simStatus === 'settlement' ? '200' : ($simStatus === 'pending' ? '201' : '202');
        $grossAmt   = number_format((float) $order['grand_total'], 2, '.', '');

        $signature = MidtransService::generateSignatureForPayload($orderNumber, $statusCode, $grossAmt);

        $payload = [
            'order_id'           => $orderNumber,
            'status_code'        => $statusCode,
            'gross_amount'       => $grossAmt,
            'transaction_status' => $simStatus,
            'fraud_status'       => 'accept',
            'payment_type'       => $simChannel,
            'transaction_id'     => 'SIM-MID-' . strtoupper(bin2hex(random_bytes(4))),
            'signature_key'      => $signature,
        ];

        $valid = MidtransService::verifyWebhookSignature($orderNumber, $statusCode, $grossAmt, $signature);
        MidtransService::processPaymentNotification($payload, $valid, $this->request->getIPAddress());

        if ($simStatus === 'settlement') {
            return redirect()->to('/buyer/orders/' . $orderNumber)
                ->with('success', 'Pembayaran berhasil diverifikasi (Mode Simulasi Sandbox)! Dana ditahan aman di Escrow NEXTMARKET.');
        }

        return redirect()->to('/checkout/payment/' . $orderNumber)
            ->with('warning', 'Status pembayaran disimulasikan menjadi: ' . strtoupper($simStatus));
    }
}

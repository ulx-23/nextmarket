<?php

namespace App\Models;

use CodeIgniter\Model;

class OrderModel extends Model
{
    protected $table         = 'orders';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'order_number', 'user_id', 'recipient_name', 'recipient_phone',
        'shipping_province', 'shipping_city', 'shipping_city_code',
        'shipping_district', 'shipping_postal_code', 'shipping_address',
        'subtotal_products', 'total_shipping', 'marketplace_discount',
        'store_discount_total', 'shipping_discount', 'service_fee',
        'grand_total', 'marketplace_voucher_id', 'payment_status',
        'order_status', 'notes', 'paid_at', 'completed_at', 'cancelled_at',
    ];

    public function getFullOrderForBuyer(string $orderNumber, int $userId): ?array
    {
        $order = $this->where('order_number', $orderNumber)
            ->where('user_id', $userId)
            ->first();

        if (! $order) {
            return null;
        }

        $oid = (int) $order['id'];

        $order['payment'] = $this->db->table('payments')
            ->where('order_id', $oid)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $subOrders = $this->db->table('sub_orders so')
            ->select('so.*, ss.store_name, ss.slug AS store_slug, ss.city AS store_city')
            ->join('seller_stores ss', 'ss.id = so.store_id')
            ->where('so.order_id', $oid)
            ->get()
            ->getResultArray();

        foreach ($subOrders as &$sub) {
            $sid = (int) $sub['id'];
            $sub['items'] = $this->db->table('order_items')
                ->where('sub_order_id', $sid)
                ->get()
                ->getResultArray();
            $sub['shipment'] = $this->db->table('shipments')
                ->where('sub_order_id', $sid)
                ->get()
                ->getRowArray();
            $sub['refund'] = $this->db->table('refunds')
                ->where('sub_order_id', $sid)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            $sub['complaint'] = $this->db->table('complaints')
                ->where('sub_order_id', $sid)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
        }
        unset($sub);

        $order['sub_orders'] = $subOrders;
        return $order;
    }
}

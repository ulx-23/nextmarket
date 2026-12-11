<?php

namespace App\Controllers\Seller;

use App\Libraries\FinancialLedgerService;

class DashboardController extends SellerBaseController
{
    public function index()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $db      = \Config\Database::connect();
        $balance = FinancialLedgerService::ensureSellerBalance($this->storeId);

        $totalProducts = $db->table('products')
            ->where('store_id', $this->storeId)
            ->where('deleted_at IS NULL')
            ->countAllResults();

        $totalOrders = $db->table('sub_orders')
            ->where('store_id', $this->storeId)
            ->countAllResults();

        $pendingOrders = $db->table('sub_orders')
            ->where('store_id', $this->storeId)
            ->whereIn('fulfillment_status', ['pending_confirmation', 'packed'])
            ->countAllResults();

        $lowStockItems = $db->table('product_stocks ps')
            ->select('ps.*, p.name AS product_name, p.sku AS product_sku, pv.variant_name')
            ->join('products p', 'p.id = ps.product_id')
            ->join('product_variants pv', 'pv.id = ps.variant_id', 'left')
            ->where('p.store_id', $this->storeId)
            ->where('p.deleted_at IS NULL')
            ->where('ps.stock <= ps.low_stock_threshold')
            ->orderBy('ps.stock', 'ASC')
            ->limit(8)
            ->get()
            ->getResultArray();

        $topProducts = $db->table('products')
            ->where('store_id', $this->storeId)
            ->where('deleted_at IS NULL')
            ->orderBy('sold_count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $recentOrders = $db->table('sub_orders so')
            ->select('so.*, o.recipient_name, o.payment_status')
            ->join('orders o', 'o.id = so.order_id')
            ->where('so.store_id', $this->storeId)
            ->orderBy('so.id', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        // Last 7 days sales chart data
        $chartLabels = [];
        $chartValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $chartLabels[] = date('d M', strtotime($day));
            $row = $db->table('sub_orders')
                ->selectSum('seller_net_amount', 'rev')
                ->where('store_id', $this->storeId)
                ->whereNotIn('fulfillment_status', ['awaiting_payment', 'cancelled', 'refunded'])
                ->where('DATE(created_at)', $day)
                ->get()
                ->getRowArray();
            $chartValues[] = (float) ($row['rev'] ?? 0);
        }

        return view('seller/dashboard', [
            'title'         => 'Dashboard Toko — ' . $this->store['store_name'],
            'store'         => $this->store,
            'balance'       => $balance,
            'totalProducts' => $totalProducts,
            'totalOrders'   => $totalOrders,
            'pendingOrders' => $pendingOrders,
            'lowStockItems' => $lowStockItems,
            'topProducts'   => $topProducts,
            'recentOrders'  => $recentOrders,
            'chartLabels'   => $chartLabels,
            'chartValues'   => $chartValues,
        ]);
    }
}

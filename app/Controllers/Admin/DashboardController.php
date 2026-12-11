<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index(): string
    {
        $db        = \Config\Database::connect();
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-d', strtotime('-30 days')));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));

        // 10 Mandatory Admin KPI Statistics
        $stats = [
            'total_users'       => $db->table('users')->where('deleted_at IS NULL')->countAllResults(),
            'total_sellers'     => $db->table('seller_stores')->where('deleted_at IS NULL')->countAllResults(),
            'total_buyers'      => $db->table('users')->where('role_id', 3)->where('deleted_at IS NULL')->countAllResults(),
            'total_products'    => $db->table('products')->where('deleted_at IS NULL')->countAllResults(),
            'total_orders'      => $db->table('orders')->countAllResults(),
            'pending_orders'    => $db->table('orders')->whereIn('order_status', ['awaiting_payment', 'processing'])->countAllResults(),
            'pending_sellers'   => $db->table('seller_stores')->where('verification_status', 'pending')->where('deleted_at IS NULL')->countAllResults(),
            'gmv_transactions'  => (float) ($db->table('orders')->selectSum('grand_total', 's')->where('payment_status', 'paid')->get()->getRowArray()['s'] ?? 0),
            'total_commissions' => (float) ($db->table('marketplace_commissions')->selectSum('commission_amount', 's')->whereIn('status', ['held', 'settled'])->get()->getRowArray()['s'] ?? 0),
            'service_fees'      => (float) ($db->table('orders')->selectSum('service_fee', 's')->where('payment_status', 'paid')->get()->getRowArray()['s'] ?? 0),
        ];
        $stats['marketplace_revenue'] = $stats['total_commissions'] + $stats['service_fees'];

        // Daily Sales Chart (last 10 days)
        $dailyLabels = [];
        $dailySales  = [];
        $dailyRev    = [];
        for ($i = 9; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $dailyLabels[] = date('d M', strtotime($d));

            $sRow = $db->table('orders')->selectSum('grand_total', 'g')->selectSum('service_fee', 'f')
                ->where('payment_status', 'paid')->where('DATE(created_at)', $d)->get()->getRowArray();
            $cRow = $db->table('sub_orders')->selectSum('commission_amount', 'c')
                ->whereNotIn('fulfillment_status', ['awaiting_payment', 'cancelled', 'refunded'])
                ->where('DATE(created_at)', $d)->get()->getRowArray();

            $dailySales[] = (float) ($sRow['g'] ?? 0);
            $dailyRev[]   = (float) ($sRow['f'] ?? 0) + (float) ($cRow['c'] ?? 0);
        }

        // Top Categories Chart
        $topCats = $db->table('categories c')
            ->select('c.name, COALESCE(SUM(p.sold_count), 0) AS total_sold')
            ->join('products p', 'p.category_id = c.id AND p.deleted_at IS NULL', 'left')
            ->groupBy('c.id')
            ->orderBy('total_sold', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        // Top Products
        $topProducts = $db->table('products p')
            ->select('p.name, p.sold_count, p.base_price, p.discount_price, ss.store_name')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->where('p.deleted_at IS NULL')
            ->orderBy('p.sold_count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        // Recent Tables
        $recentPayments = $db->table('payments py')
            ->select('py.*, o.order_number, u.name AS buyer_name')
            ->join('orders o', 'o.id = py.order_id')
            ->join('users u', 'u.id = o.user_id')
            ->orderBy('py.id', 'DESC')
            ->limit(6)
            ->get()->getResultArray();

        $recentSellers = $db->table('seller_stores ss')
            ->select('ss.*, u.name AS owner_name, u.email AS owner_email')
            ->join('users u', 'u.id = ss.user_id')
            ->where('ss.deleted_at IS NULL')
            ->orderBy('ss.id', 'DESC')
            ->limit(6)
            ->get()->getResultArray();

        $recentOrders = $db->table('orders o')
            ->select('o.*, u.name AS buyer_name')
            ->join('users u', 'u.id = o.user_id')
            ->orderBy('o.id', 'DESC')
            ->limit(6)
            ->get()->getResultArray();

        $recentProducts = $db->table('products p')
            ->select('p.*, ss.store_name, c.name AS category_name')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->join('categories c', 'c.id = p.category_id')
            ->where('p.deleted_at IS NULL')
            ->orderBy('p.id', 'DESC')
            ->limit(6)
            ->get()->getResultArray();

        return view('admin/dashboard', [
            'title'          => 'Dashboard Eksekutif NEXTMARKET',
            'startDate'      => $startDate,
            'endDate'        => $endDate,
            'stats'          => $stats,
            'dailyLabels'    => $dailyLabels,
            'dailySales'     => $dailySales,
            'dailyRev'       => $dailyRev,
            'topCats'        => $topCats,
            'topProducts'    => $topProducts,
            'recentPayments' => $recentPayments,
            'recentSellers'  => $recentSellers,
            'recentOrders'   => $recentOrders,
            'recentProducts' => $recentProducts,
        ]);
    }
}

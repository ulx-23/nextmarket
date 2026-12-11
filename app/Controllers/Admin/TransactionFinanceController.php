<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AuditService;
use App\Libraries\FinancialLedgerService;
use App\Libraries\NotificationService;
use App\Models\ReviewModel;
use Dompdf\Dompdf;
use RuntimeException;

class TransactionFinanceController extends BaseController
{
    public function orders(): string
    {
        $db     = \Config\Database::connect();
        $status = trim((string) $this->request->getGet('status'));

        $builder = $db->table('orders o')
            ->select('o.*, u.name AS buyer_name, py.gateway, py.payment_channel, py.status AS gateway_status')
            ->join('users u', 'u.id = o.user_id')
            ->join('payments py', 'py.order_id = o.id', 'left');

        if ($status !== '') {
            $builder->where('o.order_status', $status);
        }

        $orders = $builder->orderBy('o.id', 'DESC')->limit(80)->get()->getResultArray();

        $shipments = $db->table('shipments s')
            ->select('s.*, so.sub_order_number, ss.store_name')
            ->join('sub_orders so', 'so.id = s.sub_order_id')
            ->join('seller_stores ss', 'ss.id = so.store_id')
            ->orderBy('s.id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        return view('admin/orders', [
            'title'        => 'Manajemen Pesanan, Pembayaran & Pengiriman',
            'orders'       => $orders,
            'shipments'    => $shipments,
            'activeStatus' => $status,
        ]);
    }

    public function finance(): string
    {
        $db = \Config\Database::connect();

        $summary = [
            'total_held'        => (float) ($db->table('seller_balances')->selectSum('held_balance', 's')->get()->getRowArray()['s'] ?? 0),
            'total_available'   => (float) ($db->table('seller_balances')->selectSum('available_balance', 's')->get()->getRowArray()['s'] ?? 0),
            'total_withdrawn'   => (float) ($db->table('seller_balances')->selectSum('total_withdrawn', 's')->get()->getRowArray()['s'] ?? 0),
            'total_commissions' => (float) ($db->table('marketplace_commissions')->selectSum('commission_amount', 's')->where('status', 'settled')->get()->getRowArray()['s'] ?? 0),
        ];

        $balances = $db->table('seller_balances sb')
            ->select('sb.*, ss.store_name, ss.verification_status')
            ->join('seller_stores ss', 'ss.id = sb.store_id')
            ->orderBy('sb.available_balance', 'DESC')
            ->get()
            ->getResultArray();

        $withdrawals = $db->table('seller_withdrawals sw')
            ->select('sw.*, ss.store_name')
            ->join('seller_stores ss', 'ss.id = sw.store_id')
            ->orderBy('FIELD(sw.status, "pending", "approved", "paid", "rejected")', '', false)
            ->orderBy('sw.id', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();

        $ledgers = $db->table('ledger_transactions lt')
            ->select('lt.*, ss.store_name')
            ->join('seller_stores ss', 'ss.id = lt.store_id', 'left')
            ->orderBy('lt.id', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();

        return view('admin/finance', [
            'title'       => 'Manajemen Komisi, Saldo Seller & Pencairan Dana',
            'summary'     => $summary,
            'balances'    => $balances,
            'withdrawals' => $withdrawals,
            'ledgers'     => $ledgers,
        ]);
    }

    public function processWithdrawal(int $id)
    {
        $adminId = (int) session()->get('user_id');
        $action  = (string) $this->request->getPost('action'); // 'paid' or 'rejected'
        $refCode = trim((string) $this->request->getPost('reference_code'));
        $note    = trim((string) $this->request->getPost('admin_note'));

        if (! in_array($action, ['paid', 'rejected'], true)) {
            return redirect()->back()->with('error', 'Tindakan pencairan tidak valid.');
        }

        try {
            FinancialLedgerService::processWithdrawal($id, $adminId, $action, $refCode ?: null, $note ?: null);
            AuditService::log('admin_process_withdrawal', 'seller_withdrawals', $id, 'Admin memproses pencairan #' . $id . ' => ' . $action);
            return redirect()->back()->with('success', 'Pengajuan pencairan dana berhasil diproses (' . strtoupper($action) . ').');
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function disputes(): string
    {
        $db = \Config\Database::connect();

        $refunds = $db->table('refunds r')
            ->select('r.*, so.sub_order_number, so.escrow_status, ss.store_name, u.name AS buyer_name')
            ->join('sub_orders so', 'so.id = r.sub_order_id')
            ->join('seller_stores ss', 'ss.id = r.store_id')
            ->join('users u', 'u.id = r.user_id')
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        $complaints = $db->table('complaints c')
            ->select('c.*, so.sub_order_number, ss.store_name, u.name AS buyer_name')
            ->join('sub_orders so', 'so.id = c.sub_order_id')
            ->join('seller_stores ss', 'ss.id = c.store_id')
            ->join('users u', 'u.id = c.user_id')
            ->orderBy('c.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/disputes', [
            'title'      => 'Manajemen Refund & Penyelesaian Komplain',
            'refunds'    => $refunds,
            'complaints' => $complaints,
        ]);
    }

    public function resolveRefund(int $id)
    {
        $action = (string) $this->request->getPost('action'); // 'approve' or 'reject'
        $note   = trim((string) $this->request->getPost('admin_note'));
        $db     = \Config\Database::connect();
        $now    = date('Y-m-d H:i:s');

        $refund = $db->table('refunds')->where('id', $id)->get()->getRowArray();
        if (! $refund || $refund['status'] === 'processed') {
            return redirect()->back()->with('warning', 'Data refund tidak ditemukan atau sudah diproses.');
        }

        if ($action === 'approve') {
            FinancialLedgerService::refundEscrow((int) $refund['sub_order_id'], $id);

            $db->table('refunds')->where('id', $id)->update([
                'status'       => 'processed',
                'admin_note'   => $note ?: 'Disetujui Admin, dana dikembalikan ke pembeli.',
                'processed_at' => $now,
                'updated_at'   => $now,
            ]);

            NotificationService::notify((int) $refund['user_id'], 'refund_approved', 'Refund Disetujui #' . $refund['refund_number'], 'Pengajuan refund sebesar ' . rupiah($refund['amount']) . ' telah disetujui.', '/buyer/refunds');
            AuditService::log('admin_approve_refund', 'refunds', $id, 'Admin menyetujui refund #' . $refund['refund_number']);

            return redirect()->back()->with('success', 'Refund disetujui & saldo Escrow berhasil dikembalikan!');
        }

        $db->table('refunds')->where('id', $id)->update([
            'status'       => 'admin_rejected',
            'admin_note'   => $note ?: 'Pengajuan tidak memenuhi syarat bukti.',
            'processed_at' => $now,
            'updated_at'   => $now,
        ]);
        $db->table('sub_orders')->where('id', (int) $refund['sub_order_id'])->update(['fulfillment_status' => 'delivered', 'updated_at' => $now]);

        NotificationService::notify((int) $refund['user_id'], 'refund_rejected', 'Refund Ditolak #' . $refund['refund_number'], 'Catatan Admin: ' . ($note ?: '-'), '/buyer/refunds');
        AuditService::log('admin_reject_refund', 'refunds', $id, 'Admin menolak refund #' . $refund['refund_number']);

        return redirect()->back()->with('success', 'Pengajuan refund ditolak.');
    }

    public function resolveComplaint(int $id)
    {
        $adminId = (int) session()->get('user_id');
        $note    = trim((string) $this->request->getPost('resolution_note'));
        $status  = $this->request->getPost('status') === 'closed' ? 'closed' : 'resolved';
        $now     = date('Y-m-d H:i:s');

        $db  = \Config\Database::connect();
        $cmp = $db->table('complaints')->where('id', $id)->get()->getRowArray();
        if ($cmp) {
            $db->table('complaints')->where('id', $id)->update([
                'status'          => $status,
                'resolution_note' => $note ?: 'Diselesaikan oleh tim mediasi Admin.',
                'resolved_by'     => $adminId,
                'resolved_at'     => $now,
                'updated_at'      => $now,
            ]);
            NotificationService::notify((int) $cmp['user_id'], 'complaint_resolved', 'Tiket Komplain Diselesaikan #' . $cmp['ticket_number'], $note ?: 'Komplain telah ditindaklanjuti.', '/buyer/refunds');
            AuditService::log('admin_resolve_complaint', 'complaints', $id, 'Admin menyelesaikan komplain #' . $cmp['ticket_number']);
        }

        return redirect()->back()->with('success', 'Tiket komplain diperbarui.');
    }

    public function reviews(): string
    {
        $reviews = \Config\Database::connect()->table('reviews r')
            ->select('r.*, p.name AS product_name, ss.store_name, u.name AS buyer_name')
            ->join('products p', 'p.id = r.product_id')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->join('users u', 'u.id = r.user_id')
            ->orderBy('r.id', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        return view('admin/reviews', [
            'title'   => 'Moderasi Ulasan Pembeli',
            'reviews' => $reviews,
        ]);
    }

    public function moderateReview(int $id)
    {
        $rm  = new ReviewModel();
        $rev = $rm->find($id);
        if ($rev) {
            $newStatus = $rev['moderation_status'] === 'approved' ? 'hidden' : 'approved';
            $rm->update($id, ['moderation_status' => $newStatus]);
            $rm->recalculateRatings((int) $rev['product_id']);
            AuditService::log('admin_moderate_review', 'reviews', $id, 'Admin mengubah visibilitas ulasan #' . $id . ' => ' . $newStatus);
        }
        return redirect()->back()->with('success', 'Status moderasi ulasan diperbarui.');
    }

    public function reports(): string
    {
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));
        $rows      = $this->queryReportRows($startDate, $endDate);

        $totals = ['gross' => 0.0, 'commission' => 0.0, 'net_seller' => 0.0];
        foreach ($rows as $r) {
            $totals['gross']      += (float) $r['total_amount'];
            $totals['commission'] += (float) $r['commission_amount'];
            $totals['net_seller'] += (float) $r['seller_net_amount'];
        }

        return view('admin/reports', [
            'title'     => 'Laporan Penjualan & Keuangan Marketplace',
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'rows'      => $rows,
            'totals'    => $totals,
        ]);
    }

    public function exportExcel()
    {
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));
        $rows      = $this->queryReportRows($startDate, $endDate);

        $filename = 'NEXTMARKET_Laporan_' . $startDate . '_sd_' . $endDate . '.xls';

        $html  = '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body>';
        $html .= '<table border="1"><thead><tr>';
        $html .= '<th>Tanggal</th><th>No. Sub-Order</th><th>Induk Order</th><th>Toko Seller</th><th>Pembeli</th><th>Total Kotor (Rp)</th><th>Komisi Marketplace (Rp)</th><th>Bersih Seller (Rp)</th><th>Status</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $r) {
            $html .= '<tr>'
                . '<td>' . esc($r['created_at']) . '</td>'
                . '<td>' . esc($r['sub_order_number']) . '</td>'
                . '<td>' . esc($r['order_number']) . '</td>'
                . '<td>' . esc($r['store_name']) . '</td>'
                . '<td>' . esc($r['buyer_name']) . '</td>'
                . '<td>' . (float) $r['total_amount'] . '</td>'
                . '<td>' . (float) $r['commission_amount'] . '</td>'
                . '<td>' . (float) $r['seller_net_amount'] . '</td>'
                . '<td>' . esc($r['fulfillment_status']) . '</td>'
                . '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($html);
    }

    public function exportPdf()
    {
        $startDate = (string) ($this->request->getGet('start_date') ?: date('Y-m-01'));
        $endDate   = (string) ($this->request->getGet('end_date') ?: date('Y-m-d'));
        $rows      = $this->queryReportRows($startDate, $endDate);

        $html = '<html><head><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #202938; }
            h2 { color: #F4511E; margin-bottom: 4px; }
            table { width: 100%; border-collapse: collapse; margin-top: 12px; }
            th, td { border: 1px solid #CBD5E1; padding: 6px; text-align: left; }
            th { background: #172033; color: #FFFFFF; }
        </style></head><body>';
        $html .= '<h2>NEXTMARKET — Laporan Penjualan & Keuangan</h2>';
        $html .= '<div>Periode: ' . esc($startDate) . ' s/d ' . esc($endDate) . '</div>';
        $html .= '<table><thead><tr><th>Tanggal</th><th>Sub-Order</th><th>Toko</th><th>Total</th><th>Komisi</th><th>Net Seller</th><th>Status</th></tr></thead><tbody>';

        foreach ($rows as $r) {
            $html .= '<tr>'
                . '<td>' . date('d/m/Y', strtotime($r['created_at'])) . '</td>'
                . '<td>' . esc($r['sub_order_number']) . '</td>'
                . '<td>' . esc($r['store_name']) . '</td>'
                . '<td>' . rupiah($r['total_amount']) . '</td>'
                . '<td>' . rupiah($r['commission_amount']) . '</td>'
                . '<td>' . rupiah($r['seller_net_amount']) . '</td>'
                . '<td>' . esc($r['fulfillment_status']) . '</td>'
                . '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="NEXTMARKET_Laporan_' . $startDate . '_' . $endDate . '.pdf"')
            ->setBody($dompdf->output());
    }

    public function settings(): string
    {
        $settings = \Config\Database::connect()->table('settings')->orderBy('id', 'ASC')->get()->getResultArray();
        return view('admin/settings', [
            'title'    => 'Pengaturan Platform, Biaya Layanan & SMTP OTP',
            'settings' => $settings,
        ]);
    }

    public function saveSettings()
    {
        $db   = \Config\Database::connect();
        $now  = date('Y-m-d H:i:s');
        $post = (array) $this->request->getPost('settings');

        foreach ($post as $key => $val) {
            $cleanKey = trim((string) $key);
            if ($cleanKey === '') {
                continue;
            }
            $exists = $db->table('settings')->where('setting_key', $cleanKey)->countAllResults() > 0;
            if ($exists) {
                $db->table('settings')->where('setting_key', $cleanKey)->update([
                    'setting_value' => trim((string) $val),
                    'updated_at'    => $now,
                ]);
            } else {
                $db->table('settings')->insert([
                    'setting_key'   => $cleanKey,
                    'setting_value' => trim((string) $val),
                    'setting_group' => str_starts_with($cleanKey, 'smtp_') || str_starts_with($cleanKey, 'otp_') ? 'smtp_otp' : 'general',
                    'label'         => ucwords(str_replace('_', ' ', $cleanKey)),
                    'input_type'    => 'text',
                    'updated_at'    => $now,
                ]);
            }
        }

        // Flush cached settings immediately
        marketplace_setting('', null, true);

        AuditService::log('admin_update_settings', 'settings', null, 'Admin memperbarui konfigurasi dinamis marketplace & SMTP OTP.');

        return redirect()->to('/admin/settings')->with('success', 'Seluruh konfigurasi marketplace, SMTP Gmail, dan OTP berhasil disimpan!');
    }

    public function testSmtp()
    {
        $targetEmail = strtolower(trim((string) $this->request->getPost('test_email')));
        if ($targetEmail === '' || ! filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to('/admin/settings')->with('error', 'Masukkan alamat email tujuan uji coba yang valid.');
        }

        $cfg  = \App\Libraries\OtpMailService::getDynamicConfig(true);
        $site = (string) marketplace_setting('site_name', 'NEXTMARKET');
        $html = '<div style="font-family:Inter,Arial,sans-serif;padding:24px;border:1px solid #E5E7EB;border-radius:12px;max-width:500px;">'
            . '<h3 style="color:#172033;margin-top:0;">Koneksi SMTP ' . esc($site) . ' Berhasil!</h3>'
            . '<p style="color:#4B5563;font-size:14px;">Email uji coba ini dikirim secara dinamis melalui server <strong>' . esc($cfg['smtp_host'] . ':' . $cfg['smtp_port']) . '</strong> (' . esc(strtoupper($cfg['smtp_crypto'] ?: 'NONE')) . ') menggunakan akun <strong>' . esc($cfg['smtp_user']) . '</strong>.</p>'
            . '<p style="color:#16A34A;font-weight:600;font-size:13px;margin-bottom:0;">Sistem pengiriman OTP pendaftaran siap digunakan.</p>'
            . '</div>';

        $res = \App\Libraries\OtpMailService::sendHtmlEmail(
            $targetEmail,
            'Administrator ' . $site,
            '[' . $site . '] Uji Coba Koneksi Dinamis SMTP & OTP',
            $html
        );

        if (! $res['ok']) {
            return redirect()->to('/admin/settings')->with('error', $res['error'] ?? 'Uji coba pengiriman SMTP gagal.');
        }

        AuditService::log('admin_test_smtp', 'settings', null, 'Uji coba SMTP berhasil dikirim ke ' . $targetEmail);

        $msg = $res['simulated']
            ? 'Mode Simulasi aktif (SMTP dimatikan). Email uji coba dicatat ke email_outbox.log.'
            : ('Email uji coba berhasil terkirim via SMTP Gmail ke ' . $targetEmail . '!');

        return redirect()->to('/admin/settings')->with('success', $msg);
    }

    public function auditLogs(): string
    {
        $q  = trim((string) $this->request->getGet('q'));
        $db = \Config\Database::connect();

        $builder = $db->table('audit_logs al')
            ->select('al.*, u.name AS user_name, u.email AS user_email')
            ->join('users u', 'u.id = al.user_id', 'left');

        if ($q !== '') {
            $builder->groupStart()->like('al.action', $q)->orLike('al.description', $q)->orLike('u.email', $q)->groupEnd();
        }

        $logs = $builder->orderBy('al.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('admin/audit_logs', [
            'title' => 'Audit Log Aktivitas & Keamanan',
            'logs'  => $logs,
            'q'     => $q,
        ]);
    }

    private function queryReportRows(string $startDate, string $endDate): array
    {
        return \Config\Database::connect()->table('sub_orders so')
            ->select('so.*, o.order_number, o.payment_status, ss.store_name, u.name AS buyer_name')
            ->join('orders o', 'o.id = so.order_id')
            ->join('seller_stores ss', 'ss.id = so.store_id')
            ->join('users u', 'u.id = o.user_id')
            ->where('o.payment_status', 'paid')
            ->where('DATE(so.created_at) >=', $startDate)
            ->where('DATE(so.created_at) <=', $endDate)
            ->orderBy('so.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}

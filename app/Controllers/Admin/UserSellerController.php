<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AuditService;
use App\Libraries\NotificationService;

class UserSellerController extends BaseController
{
    public function users(): string
    {
        $role = trim((string) $this->request->getGet('role'));
        $q    = trim((string) $this->request->getGet('q'));
        $db   = \Config\Database::connect();

        $builder = $db->table('users u')
            ->select('u.*, r.slug AS role_slug, r.name AS role_name, ss.store_name')
            ->join('roles r', 'r.id = u.role_id')
            ->join('seller_stores ss', 'ss.user_id = u.id', 'left')
            ->where('u.deleted_at IS NULL');

        if ($role !== '') {
            $builder->where('r.slug', $role);
        }
        if ($q !== '') {
            $builder->groupStart()->like('u.name', $q)->orLike('u.email', $q)->groupEnd();
        }

        $users = $builder->orderBy('u.id', 'DESC')->get()->getResultArray();

        return view('admin/users', [
            'title'      => 'Manajemen Pengguna (Admin, Seller, Buyer)',
            'users'      => $users,
            'activeRole' => $role,
            'q'          => $q,
        ]);
    }

    public function updateUserStatus(int $id)
    {
        $adminId = (int) session()->get('user_id');
        if ($id === $adminId) {
            return redirect()->back()->with('error', 'Anda tidak dapat menangguhkan akun Anda sendiri.');
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['active', 'suspended', 'banned'], true)) {
            return redirect()->back()->with('error', 'Status pengguna tidak valid.');
        }

        \Config\Database::connect()->table('users')->where('id', $id)->update([
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('admin_update_user_status', 'users', $id, 'Admin mengubah status user #' . $id . ' menjadi ' . $status);

        return redirect()->back()->with('success', 'Status akun pengguna berhasil diperbarui menjadi ' . strtoupper($status) . '.');
    }

    public function sellers(): string
    {
        $status  = trim((string) $this->request->getGet('status'));
        $db      = \Config\Database::connect();
        $builder = $db->table('seller_stores ss')
            ->select('ss.*, u.name AS owner_name, u.email AS owner_email, u.phone AS owner_phone, sb.bank_name, sb.bank_account_number, sb.bank_account_holder, sb.bank_verified')
            ->join('users u', 'u.id = ss.user_id')
            ->join('seller_balances sb', 'sb.store_id = ss.id', 'left')
            ->where('ss.deleted_at IS NULL');

        if ($status !== '') {
            $builder->where('ss.verification_status', $status);
        }

        $stores = $builder->orderBy('FIELD(ss.verification_status, "pending", "approved", "rejected")', '', false)
            ->orderBy('ss.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($stores as &$st) {
            $st['documents'] = $db->table('store_documents')->where('store_id', (int) $st['id'])->get()->getResultArray();
        }
        unset($st);

        return view('admin/sellers', [
            'title'        => 'Manajemen & Verifikasi Seller',
            'stores'       => $stores,
            'activeStatus' => $status,
        ]);
    }

    public function verifySeller(int $storeId)
    {
        $decision = (string) $this->request->getPost('decision'); // 'approved' or 'rejected'
        $note     = trim((string) $this->request->getPost('verification_note'));

        if (! in_array($decision, ['approved', 'rejected'], true)) {
            return redirect()->back()->with('error', 'Keputusan verifikasi tidak valid.');
        }

        $db    = \Config\Database::connect();
        $store = $db->table('seller_stores')->where('id', $storeId)->get()->getRowArray();
        if (! $store) {
            return redirect()->back()->with('error', 'Toko tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $db->transException(true)->transStart();

        $db->table('seller_stores')->where('id', $storeId)->update([
            'verification_status' => $decision,
            'verification_note'   => $note ?: null,
            'verified_at'         => $decision === 'approved' ? $now : null,
            'updated_at'          => $now,
        ]);

        $db->table('store_documents')->where('store_id', $storeId)->update([
            'status'      => $decision === 'approved' ? 'verified' : 'rejected',
            'admin_note'  => $note ?: null,
            'verified_at' => $decision === 'approved' ? $now : null,
            'updated_at'  => $now,
        ]);

        if ($decision === 'approved') {
            $db->table('seller_balances')->where('store_id', $storeId)->update(['bank_verified' => 1, 'updated_at' => $now]);
            $db->table('products')->where('store_id', $storeId)->where('moderation_status', 'pending')->update(['moderation_status' => 'approved', 'updated_at' => $now]);
        }

        $db->transComplete();

        NotificationService::notify(
            (int) $store['user_id'],
            'seller_verification',
            'Verifikasi Toko ' . ($decision === 'approved' ? 'Disetujui!' : 'Ditolak'),
            $decision === 'approved'
                ? 'Selamat! Toko "' . $store['store_name'] . '" telah diverifikasi oleh Admin dan siap menerima pesanan.'
                : 'Pengajuan toko Anda belum disetujui. Catatan: ' . ($note ?: 'Lengkapi dokumen identitas.'),
            '/seller/dashboard'
        );

        AuditService::log('admin_verify_seller', 'seller_stores', $storeId, 'Admin memverifikasi toko #' . $storeId . ' => ' . $decision);

        return redirect()->back()->with('success', 'Status verifikasi toko "' . $store['store_name'] . '" diperbarui menjadi ' . strtoupper($decision) . '.');
    }
}

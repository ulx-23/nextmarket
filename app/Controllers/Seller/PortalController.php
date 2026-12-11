<?php

namespace App\Controllers\Seller;

use App\Libraries\AuditService;
use App\Libraries\FinancialLedgerService;
use App\Libraries\ShippingService;
use App\Libraries\UploadService;
use App\Models\StoreModel;
use App\Models\VoucherModel;
use RuntimeException;

class PortalController extends SellerBaseController
{
    public function vouchers()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $vouchers = (new VoucherModel())
            ->where('store_id', $this->storeId)
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('seller/vouchers', [
            'title'    => 'Manajemen Voucher Toko',
            'store'    => $this->store,
            'vouchers' => $vouchers,
        ]);
    }

    public function saveVoucher()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $rules = [
            'code'           => 'required|alpha_numeric|min_length[4]|max_length[30]|is_unique[vouchers.code]',
            'name'           => 'required|min_length[4]|max_length[150]',
            'discount_type'  => 'required|in_list[percentage,fixed]',
            'discount_value' => 'required|numeric|greater_than[0]',
            'min_purchase'   => 'required|numeric',
            'quota'          => 'required|is_natural_no_zero',
            'end_at'         => 'required',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        (new VoucherModel())->insert([
            'store_id'       => $this->storeId,
            'code'           => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'           => trim((string) $this->request->getPost('name')),
            'description'    => 'Voucher resmi toko ' . $this->store['store_name'],
            'scope'          => 'store',
            'discount_type'  => (string) $this->request->getPost('discount_type'),
            'discount_value' => (float) $this->request->getPost('discount_value'),
            'min_purchase'   => (float) $this->request->getPost('min_purchase'),
            'max_discount'   => $this->request->getPost('max_discount') ? (float) $this->request->getPost('max_discount') : null,
            'quota'          => (int) $this->request->getPost('quota'),
            'per_user_limit' => max(1, (int) ($this->request->getPost('per_user_limit') ?: 1)),
            'start_at'       => date('Y-m-d H:i:s'),
            'end_at'         => date('Y-m-d 23:59:59', strtotime((string) $this->request->getPost('end_at'))),
            'is_active'      => 1,
        ]);

        return redirect()->to('/seller/vouchers')->with('success', 'Voucher toko berhasil dibuat!');
    }

    public function toggleVoucher(int $id)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $vm = new VoucherModel();
        $v  = $vm->where('id', $id)->where('store_id', $this->storeId)->first();
        if (! $v) {
            return redirect()->back()->with('error', 'Voucher tidak ditemukan.');
        }

        $vm->update($id, ['is_active' => (int) $v['is_active'] === 1 ? 0 : 1]);
        return redirect()->back()->with('success', 'Status voucher diperbarui.');
    }

    public function reviews()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $db      = \Config\Database::connect();
        $reviews = $db->table('reviews r')
            ->select('r.*, p.name AS product_name, p.slug AS product_slug, u.name AS buyer_name')
            ->join('products p', 'p.id = r.product_id')
            ->join('users u', 'u.id = r.user_id')
            ->where('p.store_id', $this->storeId)
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('seller/reviews', [
            'title'   => 'Ulasan Pembeli',
            'store'   => $this->store,
            'reviews' => $reviews,
        ]);
    }

    public function replyReview(int $reviewId)
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $db  = \Config\Database::connect();
        $rev = $db->table('reviews r')
            ->select('r.*, p.store_id')
            ->join('products p', 'p.id = r.product_id')
            ->where('r.id', $reviewId)
            ->where('p.store_id', $this->storeId)
            ->get()
            ->getRowArray();

        if (! $rev) {
            return redirect()->back()->with('error', 'Ulasan tidak ditemukan.');
        }

        $reply = trim((string) $this->request->getPost('seller_reply'));
        if ($reply === '') {
            return redirect()->back()->with('error', 'Balasan tidak boleh kosong.');
        }

        $db->table('reviews')->where('id', $reviewId)->update([
            'seller_reply' => $reply,
            'replied_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', 'Balasan ulasan berhasil disimpan!');
    }

    public function finance()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $db      = \Config\Database::connect();
        $balance = FinancialLedgerService::ensureSellerBalance($this->storeId);

        $withdrawals = $db->table('seller_withdrawals')
            ->where('store_id', $this->storeId)
            ->orderBy('id', 'DESC')
            ->limit(25)
            ->get()
            ->getResultArray();

        $ledgers = $db->table('ledger_transactions')
            ->where('store_id', $this->storeId)
            ->orderBy('id', 'DESC')
            ->limit(30)
            ->get()
            ->getResultArray();

        return view('seller/finance', [
            'title'       => 'Saldo Toko & Pencairan Dana',
            'store'       => $this->store,
            'balance'     => $balance,
            'withdrawals' => $withdrawals,
            'ledgers'     => $ledgers,
        ]);
    }

    public function updateBank()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $rules = [
            'bank_name'           => 'required|max_length[60]',
            'bank_account_number' => 'required|min_length[6]|max_length[40]',
            'bank_account_holder' => 'required|min_length[3]|max_length[120]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        FinancialLedgerService::ensureSellerBalance($this->storeId);
        \Config\Database::connect()->table('seller_balances')->where('store_id', $this->storeId)->update([
            'bank_name'           => strtoupper(trim((string) $this->request->getPost('bank_name'))),
            'bank_account_number' => trim((string) $this->request->getPost('bank_account_number')),
            'bank_account_holder' => trim((string) $this->request->getPost('bank_account_holder')),
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', 'Informasi rekening pencairan berhasil diperbarui.');
    }

    public function requestWithdrawal()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $amount = (float) $this->request->getPost('amount');
        try {
            $res = FinancialLedgerService::requestWithdrawal($this->storeId, $this->sellerUserId, $amount);
            AuditService::log('seller_request_withdrawal', 'seller_withdrawals', $res['id'], 'Pengajuan pencairan dana #' . $res['withdrawal_number']);
            return redirect()->back()->with('success', 'Pengajuan pencairan #' . $res['withdrawal_number'] . ' sebesar ' . rupiah($amount) . ' berhasil dikirim ke Admin.');
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function settings()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $docs = \Config\Database::connect()->table('store_documents')
            ->where('store_id', $this->storeId)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return view('seller/settings', [
            'title'  => 'Pengaturan & Profil Toko',
            'store'  => $this->store,
            'cities' => ShippingService::getSupportedCities(),
            'docs'   => $docs,
        ]);
    }

    public function updateSettings()
    {
        if ($redir = $this->requireStore()) {
            return $redir;
        }

        $rules = [
            'store_name'   => 'required|min_length[3]|max_length[150]',
            'city_code'    => 'required',
            'full_address' => 'required|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $cities   = ShippingService::getSupportedCities();
        $cityCode = (string) $this->request->getPost('city_code');
        $cityMeta = $cities[$cityCode] ?? $cities['CGK'];

        $updateData = [
            'store_name'   => trim((string) $this->request->getPost('store_name')),
            'tagline'      => trim((string) $this->request->getPost('tagline')),
            'description'  => trim((string) $this->request->getPost('description')),
            'phone'        => trim((string) $this->request->getPost('phone')),
            'province'     => $cityMeta['province'],
            'city'         => $cityMeta['city'],
            'city_code'    => $cityCode,
            'postal_code'  => trim((string) $this->request->getPost('postal_code')),
            'full_address' => trim((string) $this->request->getPost('full_address')),
            'is_open'      => $this->request->getPost('is_open') ? 1 : 0,
        ];

        $logoFile = $this->request->getFile('logo');
        if ($logoFile && $logoFile->isValid() && ! $logoFile->hasMoved()) {
            $up = UploadService::uploadImage($logoFile, 'stores');
            if (! $up['ok']) {
                return redirect()->back()->with('error', 'Logo: ' . $up['error']);
            }
            $updateData['logo'] = $up['path'];
        }

        $bannerFile = $this->request->getFile('banner');
        if ($bannerFile && $bannerFile->isValid() && ! $bannerFile->hasMoved()) {
            $up = UploadService::uploadImage($bannerFile, 'stores', 4096);
            if (! $up['ok']) {
                return redirect()->back()->with('error', 'Banner: ' . $up['error']);
            }
            $updateData['banner'] = $up['path'];
        }

        (new StoreModel())->update($this->storeId, $updateData);
        AuditService::log('seller_update_store', 'seller_stores', $this->storeId, 'Seller memperbarui profil toko.');

        return redirect()->back()->with('success', 'Profil & pengaturan toko berhasil diperbarui!');
    }
}

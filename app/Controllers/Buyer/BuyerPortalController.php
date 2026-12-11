<?php

namespace App\Controllers\Buyer;

use App\Controllers\BaseController;
use App\Libraries\AuditService;
use App\Libraries\FinancialLedgerService;
use App\Libraries\MidtransService;
use App\Libraries\NotificationService;
use App\Libraries\ShippingService;
use App\Libraries\UploadService;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\ReviewModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class BuyerPortalController extends BaseController
{
    public function dashboard(): string
    {
        $uid = (int) session()->get('user_id');
        $db  = \Config\Database::connect();

        $totalOrders   = $db->table('orders')->where('user_id', $uid)->countAllResults();
        $activeOrders  = $db->table('orders')->where('user_id', $uid)->whereIn('order_status', ['awaiting_payment', 'processing', 'shipped'])->countAllResults();
        $wishlistCount = $db->table('wishlist_items wi')->join('wishlists w', 'w.id = wi.wishlist_id')->where('w.user_id', $uid)->countAllResults();
        $unreadNotifs  = nav_unread_notifications();

        $recentOrders = $db->table('orders')
            ->where('user_id', $uid)
            ->orderBy('id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        return view('buyer/dashboard', [
            'title'         => 'Ringkasan Akun Saya',
            'totalOrders'   => $totalOrders,
            'activeOrders'  => $activeOrders,
            'wishlistCount' => $wishlistCount,
            'unreadNotifs'  => $unreadNotifs,
            'recentOrders'  => $recentOrders,
        ]);
    }

    public function profile(): string
    {
        $uid  = (int) session()->get('user_id');
        $user = (new UserModel())->find($uid);

        return view('buyer/profile', [
            'title'   => 'Profil Saya',
            'profile' => $user,
        ]);
    }

    public function updateProfile()
    {
        $uid   = (int) session()->get('user_id');
        $rules = [
            'name'  => 'required|min_length[3]|max_length[120]',
            'phone' => 'required|min_length[8]|max_length[25]',
        ];

        $newPass = (string) $this->request->getPost('new_password');
        if ($newPass !== '') {
            $rules['new_password']         = 'min_length[8]';
            $rules['new_password_confirm'] = 'matches[new_password]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'name'  => trim((string) $this->request->getPost('name')),
            'phone' => trim((string) $this->request->getPost('phone')),
        ];

        if ($newPass !== '') {
            $data['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
        }

        $avatarFile = $this->request->getFile('avatar');
        if ($avatarFile && $avatarFile->isValid() && ! $avatarFile->hasMoved()) {
            $up = UploadService::uploadImage($avatarFile, 'avatars', 2048);
            if (! $up['ok']) {
                return redirect()->back()->with('error', $up['error']);
            }
            $data['avatar'] = $up['path'];
            session()->set('user_avatar', $up['path']);
        }

        (new UserModel())->update($uid, $data);
        session()->set('user_name', $data['name']);

        AuditService::log('buyer_update_profile', 'users', $uid, 'Pengguna memperbarui profil.');

        return redirect()->back()->with('success', 'Profil berhasil diperbarui!');
    }

    public function addresses(): string
    {
        $uid       = (int) session()->get('user_id');
        $addresses = \Config\Database::connect()->table('user_addresses')
            ->where('user_id', $uid)
            ->orderBy('is_default', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        return view('buyer/addresses', [
            'title'     => 'Daftar Alamat Pengiriman',
            'addresses' => $addresses,
            'cities'    => ShippingService::getSupportedCities(),
        ]);
    }

    public function saveAddress()
    {
        $uid   = (int) session()->get('user_id');
        $rules = [
            'label'          => 'required|max_length[50]',
            'recipient_name' => 'required|min_length[3]|max_length[120]',
            'phone'          => 'required|min_length[8]|max_length[25]',
            'city_code'      => 'required',
            'postal_code'    => 'required|max_length[15]',
            'full_address'   => 'required|min_length[8]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $db       = \Config\Database::connect();
        $now      = date('Y-m-d H:i:s');
        $cities   = ShippingService::getSupportedCities();
        $cityCode = (string) $this->request->getPost('city_code');
        $cityMeta = $cities[$cityCode] ?? $cities['CGK'];

        $hasAny    = $db->table('user_addresses')->where('user_id', $uid)->countAllResults() > 0;
        $isDefault = (! $hasAny || $this->request->getPost('is_default')) ? 1 : 0;

        if ($isDefault) {
            $db->table('user_addresses')->where('user_id', $uid)->update(['is_default' => 0]);
        }

        $db->table('user_addresses')->insert([
            'user_id'        => $uid,
            'label'          => trim((string) $this->request->getPost('label')),
            'recipient_name' => trim((string) $this->request->getPost('recipient_name')),
            'phone'          => trim((string) $this->request->getPost('phone')),
            'province'       => $cityMeta['province'],
            'city'           => $cityMeta['city'],
            'city_code'      => $cityCode,
            'district'       => trim((string) $this->request->getPost('district')),
            'postal_code'    => trim((string) $this->request->getPost('postal_code')),
            'full_address'   => trim((string) $this->request->getPost('full_address')),
            'is_default'     => $isDefault,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        if ($this->request->getPost('redirect_to') === 'checkout') {
            return redirect()->to('/checkout')->with('success', 'Alamat pengiriman baru berhasil ditambahkan.');
        }

        return redirect()->to('/buyer/addresses')->with('success', 'Alamat pengiriman berhasil disimpan.');
    }

    public function setDefaultAddress(int $id)
    {
        $uid = (int) session()->get('user_id');
        $db  = \Config\Database::connect();

        $addr = $db->table('user_addresses')->where('id', $id)->where('user_id', $uid)->get()->getRowArray();
        if ($addr) {
            $db->table('user_addresses')->where('user_id', $uid)->update(['is_default' => 0]);
            $db->table('user_addresses')->where('id', $id)->update(['is_default' => 1]);
        }
        return redirect()->back()->with('success', 'Alamat utama diperbarui.');
    }

    public function deleteAddress(int $id)
    {
        $uid = (int) session()->get('user_id');
        \Config\Database::connect()->table('user_addresses')->where('id', $id)->where('user_id', $uid)->delete();
        return redirect()->back()->with('success', 'Alamat dihapus.');
    }

    public function orders(): string
    {
        $uid    = (int) session()->get('user_id');
        $status = trim((string) $this->request->getGet('status'));
        $db     = \Config\Database::connect();

        $builder = $db->table('orders')->where('user_id', $uid);
        if ($status !== '') {
            $builder->where('order_status', $status);
        }
        $orders = $builder->orderBy('id', 'DESC')->get()->getResultArray();

        return view('buyer/orders', [
            'title'        => 'Riwayat Pesanan Saya',
            'orders'       => $orders,
            'activeStatus' => $status,
        ]);
    }

    public function orderDetail(string $orderNumber): string
    {
        $uid   = (int) session()->get('user_id');
        $order = (new OrderModel())->getFullOrderForBuyer($orderNumber, $uid);

        if (! $order) {
            throw PageNotFoundException::forPageNotFound('Pesanan tidak ditemukan.');
        }

        return view('buyer/order_detail', [
            'title' => 'Detail Pesanan #' . $order['order_number'],
            'order' => $order,
        ]);
    }

    public function cancelUnpaidOrder(string $orderNumber)
    {
        $uid   = (int) session()->get('user_id');
        $order = (new OrderModel())->where('order_number', $orderNumber)->where('user_id', $uid)->first();

        if (! $order || $order['payment_status'] !== 'unpaid') {
            return redirect()->back()->with('error', 'Pesanan ini tidak dapat dibatalkan.');
        }

        MidtransService::cancelOrderAndRestoreStock((int) $order['id'], 'cancelled');
        AuditService::log('buyer_cancel_order', 'orders', (int) $order['id'], 'Pembeli membatalkan pesanan #' . $orderNumber);

        return redirect()->back()->with('success', 'Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.');
    }

    /**
     * Buyer confirms sub-order received -> Triggers FinancialLedgerService::releaseEscrowOnCompletion!
     */
    public function completeSubOrder(int $subOrderId)
    {
        $uid = (int) session()->get('user_id');
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $sub = $db->table('sub_orders so')
            ->select('so.*, o.user_id, o.order_number, o.shipping_city, ss.user_id AS seller_user_id')
            ->join('orders o', 'o.id = so.order_id')
            ->join('seller_stores ss', 'ss.id = so.store_id')
            ->where('so.id', $subOrderId)
            ->where('o.user_id', $uid)
            ->get()
            ->getRowArray();

        if (! $sub) {
            return redirect()->back()->with('error', 'Sub-Order tidak ditemukan.');
        }

        if (! in_array($sub['fulfillment_status'], ['shipped', 'delivered'], true)) {
            return redirect()->back()->with('warning', 'Pesanan belum dapat diselesaikan pada tahap ini.');
        }

        // Mark shipment delivered if still in_transit
        $ship = $db->table('shipments')->where('sub_order_id', $subOrderId)->get()->getRowArray();
        if ($ship && $ship['status'] !== 'delivered') {
            $hist = ShippingService::appendTrackingEvent($ship['tracking_history'], 'delivered', 'Pembeli mengonfirmasi pesanan telah diterima dengan baik.', $sub['shipping_city']);
            $db->table('shipments')->where('id', (int) $ship['id'])->update([
                'status'           => 'delivered',
                'tracking_history' => $hist,
                'delivered_at'     => $now,
                'updated_at'       => $now,
            ]);
        }

        // Release Escrow funds to Seller's available_balance!
        FinancialLedgerService::releaseEscrowOnCompletion($subOrderId);

        NotificationService::notify(
            (int) $sub['seller_user_id'],
            'order_completed',
            'Pesanan Selesai & Dana Cair #' . $sub['sub_order_number'],
            'Pembeli mengonfirmasi penerimaan barang. Dana bersih sebesar ' . rupiah($sub['seller_net_amount']) . ' telah masuk ke Saldo Tersedia Anda!',
            '/seller/finance'
        );

        AuditService::log('buyer_complete_sub_order', 'sub_orders', $subOrderId, 'Pembeli menyelesaikan pesanan & melepas Escrow #' . $sub['sub_order_number']);

        return redirect()->to('/buyer/orders/' . $sub['order_number'])
            ->with('success', 'Terima kasih! Pesanan selesai dan Anda kini dapat memberikan ulasan produk.');
    }

    /**
     * Verified Product Review submission (only allowed on completed orders!)
     */
    public function submitReview()
    {
        $uid         = (int) session()->get('user_id');
        $orderItemId = (int) $this->request->getPost('order_item_id');
        $rating      = max(1, min(5, (int) $this->request->getPost('rating')));
        $comment     = trim((string) $this->request->getPost('comment'));

        if (strlen($comment) < 5) {
            return redirect()->back()->with('error', 'Komentar ulasan minimal 5 karakter.');
        }

        $db   = \Config\Database::connect();
        $item = $db->table('order_items oi')
            ->select('oi.*, o.user_id, o.order_number, so.fulfillment_status')
            ->join('orders o', 'o.id = oi.order_id')
            ->join('sub_orders so', 'so.id = oi.sub_order_id')
            ->where('oi.id', $orderItemId)
            ->where('o.user_id', $uid)
            ->get()
            ->getRowArray();

        if (! $item || $item['fulfillment_status'] !== 'completed') {
            return redirect()->back()->with('error', 'Hanya produk dari pesanan yang sudah selesai yang dapat diulas.');
        }

        if ((int) $item['is_reviewed'] === 1) {
            return redirect()->back()->with('warning', 'Anda sudah memberikan ulasan untuk item ini.');
        }

        $now         = date('Y-m-d H:i:s');
        $reviewModel = new ReviewModel();
        $reviewId    = (int) $reviewModel->insert([
            'user_id'              => $uid,
            'product_id'           => (int) $item['product_id'],
            'sub_order_id'         => (int) $item['sub_order_id'],
            'order_item_id'        => $orderItemId,
            'rating'               => $rating,
            'comment'              => $comment,
            'is_verified_purchase' => 1,
            'moderation_status'    => 'approved',
        ], true);

        $photoFile = $this->request->getFile('review_image');
        if ($photoFile && $photoFile->isValid() && ! $photoFile->hasMoved()) {
            $up = UploadService::uploadImage($photoFile, 'reviews', 3072);
            if ($up['ok']) {
                $db->table('review_images')->insert([
                    'review_id'  => $reviewId,
                    'image_path' => $up['path'],
                    'created_at' => $now,
                ]);
            }
        }

        $db->table('order_items')->where('id', $orderItemId)->update(['is_reviewed' => 1]);
        $reviewModel->recalculateRatings((int) $item['product_id']);

        return redirect()->to('/buyer/orders/' . $item['order_number'])
            ->with('success', 'Ulasan terverifikasi berhasil dikirim! Terima kasih atas masukan Anda.');
    }

    /**
     * Buyer submits a Refund or Complaint on a paid Sub-Order.
     */
    public function submitDispute()
    {
        $uid        = (int) session()->get('user_id');
        $subOrderId = (int) $this->request->getPost('sub_order_id');
        $type       = (string) $this->request->getPost('dispute_type'); // 'refund' or 'complaint'
        $reason     = trim((string) $this->request->getPost('reason'));
        $desc       = trim((string) $this->request->getPost('description'));

        if ($reason === '' || strlen($desc) < 8) {
            return redirect()->back()->with('error', 'Harap isi alasan dan kronologi lengkap minimal 8 karakter.');
        }

        $db  = \Config\Database::connect();
        $sub = $db->table('sub_orders so')
            ->select('so.*, o.user_id, o.order_number, o.payment_status, ss.user_id AS seller_user_id')
            ->join('orders o', 'o.id = so.order_id')
            ->join('seller_stores ss', 'ss.id = so.store_id')
            ->where('so.id', $subOrderId)
            ->where('o.user_id', $uid)
            ->get()
            ->getRowArray();

        if (! $sub || $sub['payment_status'] !== 'paid') {
            return redirect()->back()->with('error', 'Pengajuan hanya berlaku untuk pesanan yang sudah dibayar.');
        }

        $evidencePath = null;
        $evFile       = $this->request->getFile('evidence_image');
        if ($evFile && $evFile->isValid() && ! $evFile->hasMoved()) {
            $up = UploadService::uploadImage($evFile, 'reviews', 4096);
            if ($up['ok']) {
                $evidencePath = $up['path'];
            }
        }

        $now = date('Y-m-d H:i:s');

        if ($type === 'refund') {
            $refNum = 'REF-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $db->table('refunds')->insert([
                'refund_number'  => $refNum,
                'sub_order_id'   => $subOrderId,
                'order_id'       => (int) $sub['order_id'],
                'user_id'        => $uid,
                'store_id'       => (int) $sub['store_id'],
                'amount'         => $sub['total_amount'],
                'reason'         => $reason,
                'description'    => $desc,
                'evidence_image' => $evidencePath,
                'status'         => 'requested',
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);

            $db->table('sub_orders')->where('id', $subOrderId)->update(['fulfillment_status' => 'disputed', 'updated_at' => $now]);

            NotificationService::notify((int) $sub['seller_user_id'], 'refund_requested', 'Pengajuan Refund #' . $refNum, 'Pembeli mengajukan refund untuk #' . $sub['sub_order_number'], '/seller/orders/' . $sub['sub_order_number']);
            AuditService::log('buyer_request_refund', 'refunds', $subOrderId, 'Pengajuan refund #' . $refNum);

            return redirect()->to('/buyer/refunds')->with('success', 'Pengajuan Refund #' . $refNum . ' berhasil dikirim dan sedang ditinjau Admin.');
        }

        $tktNum = 'CMP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $db->table('complaints')->insert([
            'ticket_number'  => $tktNum,
            'sub_order_id'   => $subOrderId,
            'user_id'        => $uid,
            'store_id'       => (int) $sub['store_id'],
            'category'       => $reason,
            'subject'        => 'Komplain Sub-Order #' . $sub['sub_order_number'],
            'description'    => $desc,
            'evidence_image' => $evidencePath,
            'status'         => 'open',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        AuditService::log('buyer_create_complaint', 'complaints', $subOrderId, 'Pengajuan komplain #' . $tktNum);

        return redirect()->to('/buyer/refunds')->with('success', 'Tiket Komplain #' . $tktNum . ' berhasil dikirim.');
    }

    public function wishlist(): string
    {
        $uid = (int) session()->get('user_id');
        $db  = \Config\Database::connect();

        $w = $this->ensureWishlist($uid);
        $items = (new ProductModel())->baseStorefrontBuilder()
            ->join('wishlist_items wi', 'wi.product_id = p.id')
            ->where('wi.wishlist_id', (int) $w['id'])
            ->orderBy('wi.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('buyer/wishlist', [
            'title'    => 'Wishlist Produk Favorit',
            'products' => $items,
        ]);
    }

    public function toggleWishlist()
    {
        $uid       = (int) session()->get('user_id');
        $payload   = $this->request->getJSON(true) ?: $this->request->getPost();
        $productId = (int) ($payload['product_id'] ?? 0);

        $db = \Config\Database::connect();
        $w  = $this->ensureWishlist($uid);

        $existing = $db->table('wishlist_items')
            ->where('wishlist_id', (int) $w['id'])
            ->where('product_id', $productId)
            ->get()
            ->getRowArray();

        if ($existing) {
            $db->table('wishlist_items')->where('id', (int) $existing['id'])->delete();
            $inWishlist = false;
            $msg        = 'Dihapus dari Wishlist.';
        } else {
            $db->table('wishlist_items')->insert([
                'wishlist_id' => (int) $w['id'],
                'product_id'  => $productId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            $inWishlist = true;
            $msg        = 'Disimpan ke Wishlist!';
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => 'ok', 'in_wishlist' => $inWishlist, 'message' => $msg]);
        }

        return redirect()->back()->with('success', $msg);
    }

    public function vouchers(): string
    {
        $now      = date('Y-m-d H:i:s');
        $vouchers = \Config\Database::connect()->table('vouchers v')
            ->select('v.*, ss.store_name, ss.slug AS store_slug')
            ->join('seller_stores ss', 'ss.id = v.store_id', 'left')
            ->where('v.is_active', 1)
            ->where('v.start_at <=', $now)
            ->where('v.end_at >=', $now)
            ->orderBy('v.scope', 'ASC')
            ->get()
            ->getResultArray();

        return view('buyer/vouchers', [
            'title'    => 'Dompet Voucher & Promo',
            'vouchers' => $vouchers,
        ]);
    }

    public function reviews(): string
    {
        $uid     = (int) session()->get('user_id');
        $reviews = \Config\Database::connect()->table('reviews r')
            ->select('r.*, p.name AS product_name, p.slug AS product_slug, ss.store_name')
            ->join('products p', 'p.id = r.product_id')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->where('r.user_id', $uid)
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('buyer/reviews', [
            'title'   => 'Ulasan Saya',
            'reviews' => $reviews,
        ]);
    }

    public function refunds(): string
    {
        $uid = (int) session()->get('user_id');
        $db  = \Config\Database::connect();

        $refunds = $db->table('refunds r')
            ->select('r.*, so.sub_order_number, ss.store_name')
            ->join('sub_orders so', 'so.id = r.sub_order_id')
            ->join('seller_stores ss', 'ss.id = r.store_id')
            ->where('r.user_id', $uid)
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        $complaints = $db->table('complaints c')
            ->select('c.*, so.sub_order_number, ss.store_name')
            ->join('sub_orders so', 'so.id = c.sub_order_id')
            ->join('seller_stores ss', 'ss.id = c.store_id')
            ->where('c.user_id', $uid)
            ->orderBy('c.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('buyer/refunds', [
            'title'      => 'Pengajuan Refund & Komplain',
            'refunds'    => $refunds,
            'complaints' => $complaints,
        ]);
    }

    public function notifications(): string
    {
        $uid    = (int) session()->get('user_id');
        $notifs = \Config\Database::connect()->table('notifications')
            ->where('user_id', $uid)
            ->orderBy('id', 'DESC')
            ->limit(40)
            ->get()
            ->getResultArray();

        return view('buyer/notifications', [
            'title' => 'Pusat Notifikasi',
            'notifs' => $notifs,
        ]);
    }

    public function markAllNotificationsRead()
    {
        $uid = (int) session()->get('user_id');
        \Config\Database::connect()->table('notifications')
            ->where('user_id', $uid)
            ->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => date('Y-m-d H:i:s')]);

        return redirect()->back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    private function ensureWishlist(int $userId): array
    {
        $db = \Config\Database::connect();
        $w  = $db->table('wishlists')->where('user_id', $userId)->get()->getRowArray();
        if (! $w) {
            $now = date('Y-m-d H:i:s');
            $db->table('wishlists')->insert(['user_id' => $userId, 'created_at' => $now, 'updated_at' => $now]);
            $w = $db->table('wishlists')->where('user_id', $userId)->get()->getRowArray();
        }
        return $w;
    }
}

<?php

/**
 * NEXTMARKET Global View & Domain Helper Functions
 */

if (! function_exists('rupiah')) {
    function rupiah($amount, bool $withPrefix = true): string
    {
        $num = (float) ($amount ?? 0);
        $formatted = number_format($num, 0, ',', '.');
        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (! function_exists('discount_percent')) {
    function discount_percent($basePrice, $discountPrice): int
    {
        $base = (float) $basePrice;
        $disc = (float) $discountPrice;
        if ($base <= 0 || $disc <= 0 || $disc >= $base) {
            return 0;
        }
        return (int) round((($base - $disc) / $base) * 100);
    }
}

if (! function_exists('effective_price')) {
    function effective_price(array $product): float
    {
        if (! empty($product['flash_price']) && (float) $product['flash_price'] > 0) {
            return (float) $product['flash_price'];
        }
        if (! empty($product['discount_price']) && (float) $product['discount_price'] > 0 && (float) $product['discount_price'] < (float) $product['base_price']) {
            return (float) $product['discount_price'];
        }
        return (float) ($product['base_price'] ?? $product['price'] ?? 0);
    }
}

if (! function_exists('format_sold_count')) {
    function format_sold_count(int $count): string
    {
        if ($count >= 10000) {
            return number_format($count / 1000, 0, ',', '.') . 'rb+';
        }
        if ($count >= 1000) {
            return rtrim(rtrim(number_format($count / 1000, 1, ',', '.'), '0'), ',') . 'rb+';
        }
        return (string) $count;
    }
}

if (! function_exists('media_url')) {
    function media_url(?string $path, string $type = 'product', string $label = 'NEXTMARKET'): string
    {
        if (! empty($path)) {
            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
                return $path;
            }
            $cleanPath = ltrim($path, '/');
            if (is_file(FCPATH . $cleanPath)) {
                return base_url($cleanPath);
            }
        }

        $palettes = [
            'product' => ['#F8FAFC', '#FFF3EE', '#F4511E', '#172033'],
            'store'   => ['#172033', '#222F49', '#F4511E', '#FFFFFF'],
            'avatar'  => ['#FFF3EE', '#FFE4D6', '#F4511E', '#172033'],
            'banner'  => ['#172033', '#1E293B', '#F4511E', '#FFFFFF'],
        ];
        [$bg1, $bg2, $accent, $textCol] = $palettes[$type] ?? $palettes['product'];
        $cleanLabel = trim($label ?: 'NM');
        $words = preg_split('/\s+/', $cleanLabel) ?: ['N', 'M'];
        $initials = mb_strtoupper(mb_substr($words[0] ?? 'N', 0, 1) . mb_substr($words[1] ?? (mb_strlen($words[0] ?? '') > 1 ? mb_substr($words[0], 1, 1) : ''), 0, 1));
        if ($initials === '') {
            $initials = 'NM';
        }

        $w = $type === 'banner' ? 1200 : 400;
        $h = 400;

        if ($type === 'product') {
            $short = htmlspecialchars(mb_strimwidth($cleanLabel, 0, 26, '...'), ENT_QUOTES, 'UTF-8');
            $safeInit = htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');
            $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">'
                . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#F8FAFC"/><stop offset="100%" stop-color="#F1F5F9"/></linearGradient></defs>'
                . '<rect width="400" height="400" fill="url(#g)"/>'
                . '<circle cx="200" cy="175" r="84" fill="#FFF3EE" stroke="#FFD6C6" stroke-width="2"/>'
                . '<rect x="156" y="138" width="88" height="74" rx="16" fill="#FFFFFF" stroke="#F4511E" stroke-width="2.5"/>'
                . '<path d="M180 138 V128 A20 20 0 0 1 220 128 V138" fill="none" stroke="#172033" stroke-width="2.5" stroke-linecap="round"/>'
                . '<text x="200" y="182" dominant-baseline="middle" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,sans-serif" font-weight="800" font-size="24" fill="#F4511E">' . $safeInit . '</text>'
                . '<text x="200" y="308" dominant-baseline="middle" text-anchor="middle" font-family="Inter,sans-serif" font-weight="600" font-size="15" fill="#1F2937">' . $short . '</text>'
                . '<text x="200" y="334" dominant-baseline="middle" text-anchor="middle" font-family="Inter,sans-serif" font-weight="500" font-size="12" fill="#6B7280">NEXTMARKET Official</text>'
                . '</svg>';
            return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
        }

        $fontSize = $type === 'banner' ? 40 : 128;
        $text = $type === 'banner'
            ? htmlspecialchars($cleanLabel, ENT_QUOTES, 'UTF-8')
            : htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
            . '<defs><linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="' . $bg1 . '"/><stop offset="100%" stop-color="' . $bg2 . '"/></linearGradient></defs>'
            . '<rect width="100%" height="100%" fill="url(#bg)"/>'
            . '<circle cx="' . ($w * 0.85) . '" cy="' . ($h * 0.18) . '" r="' . ($h * 0.28) . '" fill="' . $accent . '" opacity="0.18"/>'
            . '<text x="50%" y="53%" dominant-baseline="middle" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,Arial,sans-serif" font-weight="800" font-size="' . $fontSize . '" fill="' . $textCol . '">'
            . $text . '</text></svg>';

        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }
}

if (! function_exists('current_user')) {
    function current_user(): ?array
    {
        $session = session();
        if (! $session->get('is_logged_in')) {
            return null;
        }
        return [
            'id'         => (int) $session->get('user_id'),
            'name'       => (string) $session->get('user_name'),
            'email'      => (string) $session->get('user_email'),
            'role'       => (string) $session->get('user_role'),
            'avatar'     => $session->get('user_avatar'),
            'store_id'   => $session->get('store_id') ? (int) $session->get('store_id') : null,
            'store_name' => $session->get('store_name'),
        ];
    }
}

if (! function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return (bool) session()->get('is_logged_in');
    }
}

if (! function_exists('has_role')) {
    function has_role(string|array $roles): bool
    {
        $currentRole = (string) session()->get('user_role');
        if ($currentRole === '') {
            return false;
        }
        return is_array($roles) ? in_array($currentRole, $roles, true) : $currentRole === $roles;
    }
}

if (! function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        $s = strtolower((string) $status);
        $map = [
            'active'               => ['nm-badge-success', 'Aktif'],
            'approved'             => ['nm-badge-success', 'Disetujui'],
            'verified'             => ['nm-badge-success', 'Terverifikasi'],
            'paid'                 => ['nm-badge-success', 'Lunas'],
            'settlement'           => ['nm-badge-success', 'Settlement'],
            'capture'              => ['nm-badge-success', 'Capture'],
            'completed'            => ['nm-badge-success', 'Selesai'],
            'delivered'            => ['nm-badge-success', 'Terkirim'],
            'released'             => ['nm-badge-success', 'Dana Cair'],
            'settled'              => ['nm-badge-success', 'Selesai'],
            'resolved'             => ['nm-badge-success', 'Selesai'],
            'processed'            => ['nm-badge-success', 'Diproses'],
            'pending'              => ['nm-badge-warning', 'Menunggu'],
            'unpaid'               => ['nm-badge-warning', 'Belum Dibayar'],
            'awaiting_payment'     => ['nm-badge-warning', 'Menunggu Pembayaran'],
            'pending_confirmation' => ['nm-badge-info', 'Perlu Konfirmasi'],
            'processing'           => ['nm-badge-info', 'Diproses'],
            'packed'               => ['nm-badge-info', 'Dikemas'],
            'ready_to_ship'        => ['nm-badge-info', 'Siap Dikirim'],
            'shipped'              => ['nm-badge-info', 'Dikirim'],
            'in_transit'           => ['nm-badge-info', 'Dalam Perjalanan'],
            'out_for_delivery'     => ['nm-badge-info', 'Kurir Mengantar'],
            'held'                 => ['nm-badge-warning', 'Dana Tertahan (Escrow)'],
            'requested'            => ['nm-badge-warning', 'Diajukan'],
            'open'                 => ['nm-badge-warning', 'Terbuka'],
            'investigating'        => ['nm-badge-info', 'Investigasi'],
            'inactive'             => ['nm-badge-neutral', 'Nonaktif'],
            'draft'                => ['nm-badge-neutral', 'Draft'],
            'closed'               => ['nm-badge-neutral', 'Ditutup'],
            'expire'               => ['nm-badge-neutral', 'Kedaluwarsa'],
            'expired'              => ['nm-badge-neutral', 'Kedaluwarsa'],
            'cancel'               => ['nm-badge-danger', 'Dibatalkan'],
            'cancelled'            => ['nm-badge-danger', 'Dibatalkan'],
            'deny'                 => ['nm-badge-danger', 'Ditolak'],
            'failed'               => ['nm-badge-danger', 'Gagal'],
            'rejected'             => ['nm-badge-danger', 'Ditolak'],
            'suspended'            => ['nm-badge-danger', 'Ditangguhkan'],
            'banned'               => ['nm-badge-danger', 'Diblokir'],
            'refund'               => ['nm-badge-danger', 'Refund'],
            'refunded'             => ['nm-badge-danger', 'Refund'],
            'disputed'             => ['nm-badge-danger', 'Komplain'],
            'hidden'               => ['nm-badge-neutral', 'Disembunyikan'],
        ];

        [$cls, $label] = $map[$s] ?? ['nm-badge-neutral', ucfirst(str_replace('_', ' ', $s ?: '-'))];
        return '<span class="nm-badge ' . esc($cls, 'attr') . '">' . esc($label) . '</span>';
    }
}

if (! function_exists('time_ago')) {
    function time_ago(?string $datetime): string
    {
        if (empty($datetime)) {
            return '-';
        }
        $ts = strtotime($datetime);
        if (! $ts) {
            return $datetime;
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'Baru saja';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' menit lalu';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' jam lalu';
        }
        if ($diff < 604800) {
            return floor($diff / 86400) . ' hari lalu';
        }
        return date('d M Y H:i', $ts);
    }
}

if (! function_exists('marketplace_setting')) {
    function marketplace_setting(string $key, mixed $default = null, bool $refresh = false): mixed
    {
        static $cache = null;
        if ($refresh) {
            $cache = null;
        }
        if ($cache === null) {
            $cache = [];
            try {
                $db = \Config\Database::connect();
                if ($db->tableExists('settings')) {
                    $rows = $db->table('settings')->get()->getResultArray();
                    foreach ($rows as $row) {
                        $cache[$row['setting_key']] = $row['setting_value'];
                    }
                }
            } catch (\Throwable $e) {
                return $default;
            }
        }
        return array_key_exists($key, $cache) ? $cache[$key] : $default;
    }
}

if (! function_exists('nav_cart_count')) {
    function nav_cart_count(): int
    {
        if (! is_logged_in()) {
            return 0;
        }
        try {
            $db = \Config\Database::connect();
            $row = $db->table('cart_items ci')
                ->selectSum('ci.quantity', 'total_qty')
                ->join('carts c', 'c.id = ci.cart_id')
                ->where('c.user_id', (int) session()->get('user_id'))
                ->get()
                ->getRowArray();
            return (int) ($row['total_qty'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (! function_exists('nav_unread_notifications')) {
    function nav_unread_notifications(): int
    {
        if (! is_logged_in()) {
            return 0;
        }
        try {
            $db = \Config\Database::connect();
            return (int) $db->table('notifications')
                ->where('user_id', (int) session()->get('user_id'))
                ->where('is_read', 0)
                ->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (! function_exists('nav_unread_chats')) {
    function nav_unread_chats(): int
    {
        if (! is_logged_in()) {
            return 0;
        }
        try {
            $db = \Config\Database::connect();
            $uid = (int) session()->get('user_id');
            $storeId = session()->get('store_id') ? (int) session()->get('store_id') : 0;

            $buyerUnread = $db->table('conversations')
                ->selectSum('buyer_unread_count', 'cnt')
                ->where('buyer_id', $uid)
                ->get()->getRowArray();
            $total = (int) ($buyerUnread['cnt'] ?? 0);

            if ($storeId > 0) {
                $sellerUnread = $db->table('conversations')
                    ->selectSum('seller_unread_count', 'cnt')
                    ->where('store_id', $storeId)
                    ->get()->getRowArray();
                $total += (int) ($sellerUnread['cnt'] ?? 0);
            }
            return $total;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

if (! function_exists('user_wishlist_ids')) {
    function user_wishlist_ids(): array
    {
        static $cachedUserId = null;
        static $ids = [];

        if (! is_logged_in()) {
            return [];
        }

        $uid = (int) session()->get('user_id');
        if ($cachedUserId === $uid) {
            return $ids;
        }

        $cachedUserId = $uid;
        $ids = [];
        try {
            $db = \Config\Database::connect();
            $rows = $db->table('wishlist_items wi')
                ->select('wi.product_id')
                ->join('wishlists w', 'w.id = wi.wishlist_id')
                ->where('w.user_id', $uid)
                ->get()
                ->getResultArray();
            foreach ($rows as $r) {
                $ids[(int) $r['product_id']] = true;
            }
        } catch (\Throwable $e) {
            $ids = [];
        }
        return $ids;
    }
}

if (! function_exists('is_wishlisted')) {
    function is_wishlisted(int $productId): bool
    {
        $map = user_wishlist_ids();
        return isset($map[$productId]);
    }
}

if (! function_exists('active_categories')) {
    function active_categories(int $limit = 14): array
    {
        static $cats = null;
        if ($cats === null) {
            try {
                $db = \Config\Database::connect();
                $cats = $db->table('categories')
                    ->where('is_active', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->limit($limit)
                    ->get()
                    ->getResultArray();
            } catch (\Throwable $e) {
                $cats = [];
            }
        }
        return $cats;
    }
}

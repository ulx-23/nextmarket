<?php
$user         = current_user();
$cartCount    = nav_cart_count();
$notifCount   = nav_unread_notifications();
$chatCount    = nav_unread_chats();
$navCats      = active_categories(20);
$siteName     = marketplace_setting('site_name', 'NEXTMARKET');
$supportEmail = marketplace_setting('support_email', 'care@nextmarket.id');
$supportPhone = marketplace_setting('support_phone', '021-5088-9900');
$pageTitle    = ($metaTitle ?? $title ?? $siteName) . ' — ' . $siteName;
$pageDesc     = $metaDescription ?? marketplace_setting('site_tagline', 'Marketplace Multi-Vendor Terpercaya di Indonesia');
$ogImage      = $ogImage ?? base_url('favicon.ico');
$uriStr       = uri_string();

// Map available category slugs for safe direct linking
$catBySlug = [];
foreach ($navCats as $nc) {
    $catBySlug[$nc['slug']] = $nc;
}
$catUrl = static function (string $slug, string $fallbackQuery = '') use ($catBySlug): string {
    if (isset($catBySlug[$slug])) {
        return base_url('category/' . $slug);
    }
    return $fallbackQuery !== ''
        ? base_url('products?q=' . rawurlencode($fallbackQuery))
        : base_url('products');
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($pageTitle) ?></title>
    <meta name="description" content="<?= esc($pageDesc, 'attr') ?>">
    <meta property="og:title" content="<?= esc($pageTitle, 'attr') ?>">
    <meta property="og:description" content="<?= esc($pageDesc, 'attr') ?>">
    <meta property="og:image" content="<?= esc($ogImage, 'attr') ?>">
    <meta property="og:url" content="<?= esc(current_url(), 'attr') ?>">
    <meta property="og:type" content="website">
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="base-url" content="<?= esc(rtrim(base_url(), '/'), 'attr') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/nextmarket.css?v=' . (@filemtime(FCPATH . 'assets/css/nextmarket.css') ?: '2')) ?>" rel="stylesheet">
    <?= $this->renderSection('styles') ?>
</head>
<body class="d-flex flex-column min-vh-100 has-mobile-nav">

    <!-- 1. Thin Elegant Top Utility Navigation -->
    <div class="nm-topbar py-1 d-none d-lg-block">
        <div class="container d-flex justify-content-between align-items-center py-1">
            <div class="d-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-shield-check text-nm-primary"></i>
                    <span>100% Proteksi Rekening Bersama (Escrow)</span>
                </span>
                <span class="nm-topbar-divider"></span>
                <?php if ($user && ($user['role'] ?? '') === 'seller'): ?>
                    <a href="<?= base_url('seller/dashboard') ?>" class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-shop-window text-nm-primary"></i>
                        <span>Seller Center</span>
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('register/seller') ?>" class="d-inline-flex align-items-center gap-1">
                        <i class="bi bi-shop text-nm-primary"></i>
                        <span>Jualan di NEXTMARKET</span>
                    </a>
                <?php endif; ?>
                <span class="nm-topbar-divider"></span>
                <a href="<?= base_url('stores') ?>" class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-patch-check"></i>
                    <span>Official Store</span>
                </a>
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= base_url('vouchers') ?>" class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-ticket-perforated text-warning"></i>
                    <span>Promo & Voucher</span>
                </a>
                <span class="nm-topbar-divider"></span>
                <a href="<?= base_url('page/cara-berbelanja') ?>">Cara Belanja</a>
                <span class="nm-topbar-divider"></span>
                <a href="<?= base_url('page/pusat-bantuan') ?>" class="d-inline-flex align-items-center gap-1">
                    <i class="bi bi-headset"></i>
                    <span>Pusat Bantuan</span>
                </a>
            </div>
        </div>
    </div>

    <!-- 2. Main Sticky Commercial Header -->
    <header class="nm-navbar">
        <div class="container">
            <div class="d-flex align-items-center gap-2 gap-lg-3 py-2 my-1">
                <!-- Mobile Drawer Button -->
                <button class="nm-icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#nmMobileMenuDrawer" aria-label="Buka Menu">
                    <i class="bi bi-list fs-4"></i>
                </button>

                <!-- Left: Brand Logo + Mega Menu Trigger -->
                <a href="<?= base_url('/') ?>" class="nm-brand-logo me-lg-1">
                    <span class="nm-brand-icon"><i class="bi bi-bag-check-fill"></i></span>
                    <span>NEXT<span class="text-nm-primary">MARKET</span></span>
                </a>

                <div class="dropdown d-none d-lg-block">
                    <button class="nm-cat-trigger dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-grid-fill text-nm-primary"></i>
                        <span>Kategori</span>
                    </button>
                    <div class="dropdown-menu nm-megamenu">
                        <div class="row g-3">
                            <div class="col-8">
                                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 border-bottom">
                                    <span class="small fw-bold text-uppercase text-muted" style="font-size: 0.72rem; letter-spacing: 0.06em;">Jelajahi Kategori Produk</span>
                                    <a href="<?= base_url('products') ?>" class="small fw-semibold text-nm-primary">Lihat Katalog Lengkap &rarr;</a>
                                </div>
                                <div class="row row-cols-2 g-1">
                                    <?php foreach (array_slice($navCats, 0, 12) as $cat): ?>
                                        <div class="col">
                                            <a class="nm-mega-link" href="<?= base_url('category/' . esc($cat['slug'], 'url')) ?>">
                                                <span class="nm-mega-icon"><i class="bi <?= esc($cat['icon'] ?: 'bi-grid') ?>"></i></span>
                                                <span class="text-truncate"><?= esc($cat['name']) ?></span>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                    <div class="col">
                                        <a class="nm-mega-link" href="<?= esc($catUrl('perlengkapan-bayi', 'Bayi'), 'attr') ?>">
                                            <span class="nm-mega-icon"><i class="bi bi-balloon-heart"></i></span>
                                            <span class="text-truncate">Perlengkapan Bayi</span>
                                        </a>
                                    </div>
                                    <div class="col">
                                        <a class="nm-mega-link" href="<?= base_url('products') ?>">
                                            <span class="nm-mega-icon"><i class="bi bi-three-dots"></i></span>
                                            <span class="text-truncate">Kategori Lainnya</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4 border-start ps-3 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size: 0.72rem; letter-spacing: 0.06em;">Akses Cepat</div>
                                    <div class="d-grid gap-1 small">
                                        <a href="<?= base_url('stores') ?>" class="nm-mega-link py-2">
                                            <i class="bi bi-patch-check-fill text-success"></i>
                                            <span>Official Store Resmi</span>
                                        </a>
                                        <a href="<?= base_url('products?discount_only=1') ?>" class="nm-mega-link py-2">
                                            <i class="bi bi-lightning-charge-fill text-nm-primary"></i>
                                            <span>Flash Sale & Diskon</span>
                                        </a>
                                        <a href="<?= base_url('vouchers') ?>" class="nm-mega-link py-2">
                                            <i class="bi bi-ticket-perforated-fill text-warning"></i>
                                            <span>Klaim Kode Voucher</span>
                                        </a>
                                        <a href="<?= base_url('products?sort=bestseller') ?>" class="nm-mega-link py-2">
                                            <i class="bi bi-fire text-danger"></i>
                                            <span>Produk Terlaris</span>
                                        </a>
                                    </div>
                                </div>
                                <div class="rounded-3 p-3 mt-2 text-white" style="background-color: var(--nm-secondary);">
                                    <div class="badge bg-nm-primary mb-1" style="font-size: 0.65rem;">MITRA SELLER</div>
                                    <div class="fw-bold small mb-1">Buka Toko Gratis</div>
                                    <div class="text-white-50 mb-2" style="font-size: 0.74rem;">Jangkau jutaan pembeli dengan pencairan Escrow otomatis.</div>
                                    <a href="<?= base_url('register/seller') ?>" class="btn btn-nm-primary btn-sm w-100 py-1" style="font-size: 0.78rem;">Daftar Sekarang</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Center: Search Bar with Live Autocomplete (Desktop inline) -->
                <div class="nm-search-wrapper d-none d-lg-block mx-lg-2">
                    <form action="<?= base_url('products') ?>" method="get" class="nm-search-box" role="search">
                        <i class="bi bi-search text-muted me-2"></i>
                        <input type="text"
                               name="q"
                               id="nmLiveSearchInput"
                               value="<?= esc($searchQuery ?? ($_GET['q'] ?? ''), 'attr') ?>"
                               class="nm-search-input"
                               placeholder="Cari smartphone 5G, fashion lokal, skincare BPOM, atau official store..."
                               autocomplete="off"
                               aria-label="Cari produk di NEXTMARKET">
                        <button type="submit" class="nm-search-btn">
                            <i class="bi bi-search d-lg-none"></i>
                            <span class="d-none d-lg-inline">Cari</span>
                        </button>
                    </form>
                    <div id="nmLiveSearchDropdown" class="nm-search-dropdown"></div>
                </div>

                <!-- Right: Cart, Notifications & User Actions -->
                <div class="d-flex align-items-center gap-1 gap-sm-2 ms-auto">
                    <a href="<?= base_url('cart') ?>" class="nm-icon-btn" title="Keranjang Belanja" aria-label="Keranjang Belanja">
                        <i class="bi bi-cart3"></i>
                        <span id="nmNavCartBadge" class="nm-count-badge <?= $cartCount > 0 ? '' : 'd-none' ?>"><?= $cartCount ?></span>
                    </a>

                    <?php if ($user): ?>
                        <a href="<?= base_url('buyer/wishlist') ?>" class="nm-icon-btn d-none d-sm-inline-flex" title="Wishlist Favorit" aria-label="Wishlist">
                            <i class="bi bi-heart"></i>
                        </a>

                        <a href="<?= base_url('chat') ?>" class="nm-icon-btn" title="Chat Penjual" aria-label="Chat">
                            <i class="bi bi-chat-dots"></i>
                            <?php if ($chatCount > 0): ?>
                                <span class="nm-count-badge bg-danger"><?= $chatCount ?></span>
                            <?php endif; ?>
                        </a>

                        <a href="<?= base_url('buyer/notifications') ?>" class="nm-icon-btn d-none d-sm-inline-flex" title="Notifikasi" aria-label="Notifikasi">
                            <i class="bi bi-bell"></i>
                            <?php if ($notifCount > 0): ?>
                                <span class="nm-count-badge bg-danger"><?= $notifCount ?></span>
                            <?php endif; ?>
                        </a>

                        <div class="dropdown ms-1">
                            <button class="nm-user-pill dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="<?= esc(media_url($user['avatar'], 'avatar', $user['name']), 'attr') ?>" alt="<?= esc($user['name'], 'attr') ?>" width="28" height="28" class="rounded-circle object-fit-cover border">
                                <span class="small fw-semibold d-none d-xl-inline text-truncate" style="max-width: 115px;"><?= esc($user['name']) ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border rounded-4 p-2 mt-2" style="min-width: 245px; border-color: var(--nm-border) !important;">
                                <li class="px-3 py-2 border-bottom mb-1">
                                    <div class="fw-bold small text-dark text-truncate"><?= esc($user['name']) ?></div>
                                    <div class="text-muted text-truncate" style="font-size: 0.74rem;"><?= esc($user['email']) ?></div>
                                    <span class="badge bg-nm-primary-soft text-nm-primary mt-1 text-uppercase" style="font-size: 0.66rem;"><?= esc($user['role']) ?></span>
                                </li>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item rounded-3 py-2 small fw-semibold text-nm-primary" href="<?= base_url('admin/dashboard') ?>"><i class="bi bi-shield-lock me-2"></i>Admin Control Center</a></li>
                                <?php endif; ?>
                                <?php if ($user['role'] === 'seller'): ?>
                                    <li><a class="dropdown-item rounded-3 py-2 small fw-semibold text-nm-primary" href="<?= base_url('seller/dashboard') ?>"><i class="bi bi-shop-window me-2"></i>Seller Center</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item rounded-3 py-2 small" href="<?= base_url('buyer/dashboard') ?>"><i class="bi bi-grid-1x2 me-2 text-muted"></i>Ringkasan Akun</a></li>
                                <li><a class="dropdown-item rounded-3 py-2 small" href="<?= base_url('buyer/orders') ?>"><i class="bi bi-bag-check me-2 text-muted"></i>Pesanan Saya</a></li>
                                <li><a class="dropdown-item rounded-3 py-2 small" href="<?= base_url('buyer/wishlist') ?>"><i class="bi bi-heart me-2 text-muted"></i>Wishlist Saya</a></li>
                                <li><a class="dropdown-item rounded-3 py-2 small" href="<?= base_url('buyer/vouchers') ?>"><i class="bi bi-ticket-perforated me-2 text-muted"></i>Dompet Voucher</a></li>
                                <li><a class="dropdown-item rounded-3 py-2 small" href="<?= base_url('buyer/profile') ?>"><i class="bi bi-person-gear me-2 text-muted"></i>Pengaturan Profil</a></li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form action="<?= base_url('logout') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="dropdown-item rounded-3 py-2 small text-danger fw-medium"><i class="bi bi-box-arrow-right me-2"></i>Keluar Akun</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="vr mx-1 d-none d-sm-block text-muted opacity-25"></div>
                        <a href="<?= base_url('login') ?>" class="btn btn-nm-outline btn-sm px-3 py-2">Masuk</a>
                        <a href="<?= base_url('register') ?>" class="btn btn-nm-primary btn-sm px-3 py-2 d-none d-sm-inline-flex">Daftar</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mobile & Tablet Accessible Search Bar (< 992px) -->
            <div class="d-lg-none pb-2">
                <form action="<?= base_url('products') ?>" method="get" class="nm-search-box" role="search">
                    <i class="bi bi-search text-muted me-2"></i>
                    <input type="text"
                           name="q"
                           value="<?= esc($searchQuery ?? ($_GET['q'] ?? ''), 'attr') ?>"
                           class="nm-search-input"
                           placeholder="Cari produk atau toko di NEXTMARKET..."
                           aria-label="Cari produk">
                    <button type="submit" class="nm-search-btn px-3 py-1">Cari</button>
                </form>
            </div>
        </div>

        <!-- 3. Clean Category Navigation Strip -->
        <div class="nm-catbar d-none d-lg-block">
            <div class="container">
                <nav class="nm-catbar-scroll" aria-label="Navigasi Kategori Utama">
                    <a href="<?= esc($catUrl('elektronik'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/elektronik' ? 'active' : '' ?>">
                        <i class="bi bi-tv"></i><span>Elektronik</span>
                    </a>
                    <a href="<?= esc($catUrl('fashion-pria'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/fashion-pria' ? 'active' : '' ?>">
                        <i class="bi bi-person-standing"></i><span>Fashion Pria</span>
                    </a>
                    <a href="<?= esc($catUrl('fashion-wanita'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/fashion-wanita' ? 'active' : '' ?>">
                        <i class="bi bi-handbag"></i><span>Fashion Wanita</span>
                    </a>
                    <a href="<?= esc($catUrl('kecantikan'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/kecantikan' ? 'active' : '' ?>">
                        <i class="bi bi-stars"></i><span>Kecantikan</span>
                    </a>
                    <a href="<?= esc($catUrl('rumah-tangga'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/rumah-tangga' ? 'active' : '' ?>">
                        <i class="bi bi-house-heart"></i><span>Rumah Tangga</span>
                    </a>
                    <a href="<?= esc($catUrl('olahraga'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/olahraga' ? 'active' : '' ?>">
                        <i class="bi bi-bicycle"></i><span>Olahraga</span>
                    </a>
                    <a href="<?= esc($catUrl('otomotif'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/otomotif' ? 'active' : '' ?>">
                        <i class="bi bi-car-front"></i><span>Otomotif</span>
                    </a>
                    <a href="<?= esc($catUrl('makanan'), 'attr') ?>" class="nm-catbar-link <?= in_array($uriStr, ['category/makanan', 'category/minuman'], true) ? 'active' : '' ?>">
                        <i class="bi bi-cup-straw"></i><span>Makanan & Minuman</span>
                    </a>
                    <a href="<?= esc($catUrl('perlengkapan-bayi', 'Bayi'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/perlengkapan-bayi' ? 'active' : '' ?>">
                        <i class="bi bi-balloon-heart"></i><span>Perlengkapan Bayi</span>
                    </a>
                    <a href="<?= esc($catUrl('smartphone'), 'attr') ?>" class="nm-catbar-link <?= $uriStr === 'category/smartphone' ? 'active' : '' ?>">
                        <i class="bi bi-phone"></i><span>Smartphone</span>
                    </a>
                    <a href="<?= base_url('products') ?>" class="nm-catbar-link <?= $uriStr === 'products' ? 'active' : '' ?>">
                        <i class="bi bi-grid"></i><span>Lainnya</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>

    <!-- Mobile Navigation Offcanvas Drawer -->
    <div class="offcanvas offcanvas-start" tabindex="-1" id="nmMobileMenuDrawer" aria-labelledby="nmMobileMenuLabel" style="width: 300px;">
        <div class="offcanvas-header border-bottom" style="background-color: var(--nm-secondary); color: #fff;">
            <div id="nmMobileMenuLabel" class="nm-brand-logo text-white" style="font-size: 1.2rem;">
                <span class="nm-brand-icon" style="width:32px;height:32px;font-size:0.95rem;"><i class="bi bi-bag-check-fill"></i></span>
                <span>NEXT<span class="text-nm-primary">MARKET</span></span>
            </div>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body p-3">
            <?php if ($user): ?>
                <div class="p-3 rounded-3 bg-nm-primary-soft mb-3 d-flex align-items-center gap-3">
                    <img src="<?= esc(media_url($user['avatar'], 'avatar', $user['name']), 'attr') ?>" alt="" width="42" height="42" class="rounded-circle border bg-white object-fit-cover">
                    <div class="min-w-0">
                        <div class="fw-bold small text-truncate"><?= esc($user['name']) ?></div>
                        <a href="<?= base_url('buyer/dashboard') ?>" class="small text-nm-primary fw-semibold">Lihat Akun Saya &rarr;</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="d-grid grid-cols-2 gap-2 mb-3">
                    <div class="row g-2">
                        <div class="col-6"><a href="<?= base_url('login') ?>" class="btn btn-nm-outline btn-sm w-100 py-2">Masuk</a></div>
                        <div class="col-6"><a href="<?= base_url('register') ?>" class="btn btn-nm-primary btn-sm w-100 py-2">Daftar</a></div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size: 0.72rem; letter-spacing: 0.06em;">Menu Utama</div>
            <div class="d-grid gap-1 mb-3">
                <a href="<?= base_url('/') ?>" class="nm-mega-link"><i class="bi bi-house-door text-nm-primary"></i><span>Beranda</span></a>
                <a href="<?= base_url('stores') ?>" class="nm-mega-link"><i class="bi bi-patch-check text-success"></i><span>Official Store</span></a>
                <a href="<?= base_url('vouchers') ?>" class="nm-mega-link"><i class="bi bi-ticket-perforated text-warning"></i><span>Promo & Voucher</span></a>
                <a href="<?= base_url('register/seller') ?>" class="nm-mega-link"><i class="bi bi-shop text-nm-primary"></i><span>Jualan di NEXTMARKET</span></a>
                <a href="<?= base_url('page/cara-berbelanja') ?>" class="nm-mega-link"><i class="bi bi-journal-check text-muted"></i><span>Cara Belanja</span></a>
                <a href="<?= base_url('page/pusat-bantuan') ?>" class="nm-mega-link"><i class="bi bi-headset text-muted"></i><span>Pusat Bantuan</span></a>
            </div>

            <div class="small fw-bold text-uppercase text-muted mb-2 pt-2 border-top" style="font-size: 0.72rem; letter-spacing: 0.06em;">Kategori Belanja</div>
            <div class="d-grid gap-1">
                <?php foreach ($navCats as $cat): ?>
                    <a href="<?= base_url('category/' . esc($cat['slug'], 'url')) ?>" class="nm-mega-link py-2">
                        <i class="bi <?= esc($cat['icon'] ?: 'bi-grid') ?> text-nm-primary"></i>
                        <span><?= esc($cat['name']) ?></span>
                    </a>
                <?php endforeach; ?>
                <a href="<?= esc($catUrl('perlengkapan-bayi', 'Bayi'), 'attr') ?>" class="nm-mega-link py-2">
                    <i class="bi bi-balloon-heart text-nm-primary"></i>
                    <span>Perlengkapan Bayi</span>
                </a>
                <a href="<?= base_url('products') ?>" class="nm-mega-link py-2 fw-semibold text-nm-primary">
                    <i class="bi bi-grid-fill"></i>
                    <span>Lihat Semua Produk</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Floating Toast Notification Container -->
    <div id="nmToastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1095; margin-top: 64px;"></div>

    <!-- Main Page Content -->
    <main class="flex-grow-1 py-4">
        <div class="container">
            <?= view('components/alerts') ?>
        </div>
        <?= $this->renderSection('content') ?>
    </main>

    <!-- 4. Commercial Marketplace Footer -->
    <footer class="nm-footer pt-5 pb-4 mt-5">
        <div class="container">
            <div class="row g-4 pb-4 border-bottom border-light border-opacity-10">
                <div class="col-lg-4 pe-lg-4">
                    <a href="<?= base_url('/') ?>" class="nm-brand-logo text-white mb-3">
                        <span class="nm-brand-icon"><i class="bi bi-bag-check-fill"></i></span>
                        <span>NEXT<span class="text-nm-primary">MARKET</span></span>
                    </a>
                    <p class="small text-white-50 mb-3 lh-base">
                        Marketplace e-commerce multi-vendor modern yang menghadirkan produk terkurasi dari Official Store & penjual terverifikasi dengan perlindungan dana Rekening Bersama (Escrow) 100% aman.
                    </p>
                    <div class="small text-white-50 d-grid gap-1 mb-3">
                        <div><i class="bi bi-envelope text-nm-primary me-2"></i><?= esc((string) $supportEmail) ?></div>
                        <div><i class="bi bi-telephone text-nm-primary me-2"></i><?= esc((string) $supportPhone) ?> (08.00 – 22.00 WIB)</div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="https://instagram.com" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light border-opacity-25 rounded-3" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                        <a href="https://facebook.com" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light border-opacity-25 rounded-3" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                        <a href="https://twitter.com" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light border-opacity-25 rounded-3" aria-label="X"><i class="bi bi-twitter-x"></i></a>
                        <a href="https://youtube.com" target="_blank" rel="noopener" class="btn btn-sm btn-outline-light border-opacity-25 rounded-3" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    </div>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 0.9rem;">Tentang NEXTMARKET</h6>
                    <ul class="list-unstyled d-grid gap-2 mb-0">
                        <li><a href="<?= base_url('page/tentang-kami') ?>">Tentang Kami</a></li>
                        <li><a href="<?= base_url('stores') ?>">Official Store</a></li>
                        <li><a href="<?= base_url('products') ?>">Katalog Produk</a></li>
                        <li><a href="<?= base_url('vouchers') ?>">Promo & Voucher</a></li>
                        <li><a href="<?= base_url('page/kebijakan-privasi') ?>">Kebijakan Privasi</a></li>
                        <li><a href="<?= base_url('page/syarat-ketentuan') ?>">Syarat & Ketentuan</a></li>
                    </ul>
                </div>

                <div class="col-6 col-md-4 col-lg-3">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 0.9rem;">Bantuan & Kemitraan</h6>
                    <ul class="list-unstyled d-grid gap-2 mb-0">
                        <li><a href="<?= base_url('page/pusat-bantuan') ?>">Pusat Bantuan Pelanggan</a></li>
                        <li><a href="<?= base_url('page/cara-berbelanja') ?>">Panduan Cara Berbelanja</a></li>
                        <li><a href="<?= base_url('page/cara-menjadi-seller') ?>">Panduan Mitra Seller</a></li>
                        <li><a href="<?= base_url('register/seller') ?>">Buka Toko Gratis</a></li>
                        <li><a href="<?= base_url('buyer/orders') ?>">Lacak Status Pesanan</a></li>
                        <li><a href="<?= base_url('page/kontak') ?>">Hubungi Kami</a></li>
                    </ul>
                </div>

                <div class="col-md-4 col-lg-3">
                    <h6 class="text-white fw-bold mb-3" style="font-size: 0.9rem;">Pembayaran Terproteksi</h6>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="nm-payment-chip"><i class="bi bi-shield-lock-fill text-success"></i>Escrow Protection</span>
                        <span class="nm-payment-chip">Midtrans Snap</span>
                        <span class="nm-payment-chip">BCA / Mandiri / BRI VA</span>
                        <span class="nm-payment-chip">QRIS & GoPay</span>
                    </div>
                    <h6 class="text-white fw-bold mb-2" style="font-size: 0.9rem;">Mitra Pengiriman</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="nm-payment-chip">JNE Express</span>
                        <span class="nm-payment-chip">J&T Express</span>
                        <span class="nm-payment-chip">SiCepat</span>
                        <span class="nm-payment-chip">Pos Indonesia</span>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 pt-3 small text-white-50">
                <div>&copy; <?= date('Y') ?> <strong>NEXTMARKET Indonesia</strong>. Seluruh Hak Cipta Dilindungi Undang-Undang.</div>
                <div class="d-flex align-items-center gap-3">
                    <span><i class="bi bi-lock-fill text-success me-1"></i>SSL & SHA-512 Verified Transactions</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Mobile Fixed Bottom Navigation Bar (< 992px) -->
    <nav class="nm-mobile-nav d-lg-none" aria-label="Navigasi Bawah Mobile">
        <div class="nm-mobile-nav-grid">
            <a href="<?= base_url('/') ?>" class="nm-mobile-nav-item <?= $uriStr === '' ? 'active' : '' ?>">
                <i class="bi <?= $uriStr === '' ? 'bi-house-door-fill' : 'bi-house-door' ?>"></i>
                <span>Beranda</span>
            </a>
            <a href="#nmMobileMenuDrawer" data-bs-toggle="offcanvas" class="nm-mobile-nav-item <?= str_starts_with($uriStr, 'category') || $uriStr === 'products' ? 'active' : '' ?>">
                <i class="bi bi-grid"></i>
                <span>Kategori</span>
            </a>
            <a href="<?= base_url('vouchers') ?>" class="nm-mobile-nav-item <?= str_contains($uriStr, 'vouchers') ? 'active' : '' ?>">
                <i class="bi bi-ticket-perforated"></i>
                <span>Promo</span>
            </a>
            <a href="<?= base_url('cart') ?>" class="nm-mobile-nav-item <?= $uriStr === 'cart' ? 'active' : '' ?>">
                <i class="bi bi-cart3"></i>
                <span>Keranjang</span>
                <span id="nmMobileCartBadge" class="nm-count-badge <?= $cartCount > 0 ? '' : 'd-none' ?>" style="top:-2px;right:14%;"><?= $cartCount ?></span>
            </a>
            <a href="<?= base_url($user ? 'buyer/dashboard' : 'login') ?>" class="nm-mobile-nav-item <?= str_starts_with($uriStr, 'buyer') || $uriStr === 'login' ? 'active' : '' ?>">
                <i class="bi <?= $user ? 'bi-person-check' : 'bi-person' ?>"></i>
                <span><?= $user ? 'Akun' : 'Masuk' ?></span>
            </a>
        </div>
    </nav>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="<?= base_url('assets/js/nextmarket.js?v=' . (@filemtime(FCPATH . 'assets/js/nextmarket.js') ?: '2')) ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>

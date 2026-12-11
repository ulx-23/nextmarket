<?php
$user      = current_user();
$uriString = uri_string();
$chatCount = nav_unread_chats();
$nc        = nav_unread_notifications();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(($title ?? 'Seller Center') . ' — NEXTMARKET Seller') ?></title>
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="base-url" content="<?= esc(rtrim(base_url(), '/'), 'attr') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/nextmarket.css?v=' . (@filemtime(FCPATH . 'assets/css/nextmarket.css') ?: '2')) ?>" rel="stylesheet">
</head>
<body>
<div id="nmSidebarBackdrop" class="nm-sidebar-backdrop"></div>
<div id="nmToastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1095;"></div>

<div class="nm-dashboard-wrapper">
    <!-- Seller Sidebar -->
    <aside id="nmDashboardSidebar" class="nm-sidebar">
        <div class="nm-sidebar-header d-flex align-items-center justify-content-between">
            <a href="<?= base_url('seller/dashboard') ?>" class="nm-brand-logo text-white">
                <span class="nm-brand-icon"><i class="bi bi-shop-window"></i></span>
                <div class="lh-1">
                    <div class="fs-6">NEXT<span class="text-nm-primary">SELLER</span></div>
                    <small class="text-white-50 fw-normal" style="font-size: 0.68rem;">Merchant Portal</small>
                </div>
            </a>
        </div>

        <nav class="nm-sidebar-nav">
            <div class="nm-sidebar-label">Ringkasan & Pesanan</div>
            <a href="<?= base_url('seller/dashboard') ?>" class="nm-sidebar-link <?= $uriString === 'seller/dashboard' ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2"></i><span>Dashboard Toko</span>
            </a>
            <a href="<?= base_url('seller/orders') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'seller/orders') ? 'active' : '' ?>">
                <i class="bi bi-receipt-cutoff"></i><span>Manajemen Pesanan</span>
            </a>

            <div class="nm-sidebar-label">Katalog & Promosi</div>
            <a href="<?= base_url('seller/products') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'seller/products') ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i><span>Produk & Stok</span>
            </a>
            <a href="<?= base_url('seller/vouchers') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'seller/vouchers') ? 'active' : '' ?>">
                <i class="bi bi-ticket-perforated"></i><span>Voucher Toko</span>
            </a>

            <div class="nm-sidebar-label">Pelanggan & Keuangan</div>
            <a href="<?= base_url('chat') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'chat') ? 'active' : '' ?>">
                <i class="bi bi-chat-dots"></i><span>Chat Pembeli</span>
                <?php if ($chatCount > 0): ?><span class="badge rounded-pill bg-danger ms-auto"><?= $chatCount ?></span><?php endif; ?>
            </a>
            <a href="<?= base_url('seller/reviews') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'seller/reviews') ? 'active' : '' ?>">
                <i class="bi bi-star-half"></i><span>Ulasan Pembeli</span>
            </a>
            <a href="<?= base_url('seller/finance') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'seller/finance') ? 'active' : '' ?>">
                <i class="bi bi-wallet2"></i><span>Saldo & Pencairan</span>
            </a>

            <div class="nm-sidebar-label">Operasional</div>
            <a href="<?= base_url('seller/settings') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'seller/settings') ? 'active' : '' ?>">
                <i class="bi bi-gear"></i><span>Profil & Dokumen KYC</span>
            </a>

            <div class="mt-3 pt-3 border-top border-light border-opacity-10">
                <a href="<?= base_url('/') ?>" class="nm-sidebar-link">
                    <i class="bi bi-globe2"></i><span>Lihat Storefront</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Main Content Area -->
    <div class="nm-dashboard-main">
        <header class="nm-dashboard-topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button id="nmSidebarToggle" class="btn btn-nm-ghost btn-sm d-lg-none" type="button" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <h5 class="mb-0 fw-bold text-truncate" style="font-size: 1.08rem;"><?= esc($title ?? 'Seller Dashboard') ?></h5>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <a href="<?= base_url('buyer/notifications') ?>" class="nm-icon-btn" title="Notifikasi">
                    <i class="bi bi-bell"></i>
                    <?php if ($nc > 0): ?>
                        <span class="nm-count-badge bg-danger"><?= $nc ?></span>
                    <?php endif; ?>
                </a>
                <div class="d-none d-md-flex align-items-center gap-2 px-3 py-1 rounded-pill border bg-light small">
                    <i class="bi bi-shop text-nm-primary"></i>
                    <span class="fw-semibold text-truncate" style="max-width: 160px;"><?= esc($user['store_name'] ?? $user['name'] ?? '') ?></span>
                </div>
                <form action="<?= base_url('logout') ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-nm-ghost text-danger btn-sm px-3" title="Keluar">
                        <i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline ms-1">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <div class="p-3 p-md-4 flex-grow-1">
            <?= view('components/alerts') ?>
            <?= $this->renderSection('content') ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= base_url('assets/js/nextmarket.js?v=' . (@filemtime(FCPATH . 'assets/js/nextmarket.js') ?: '2')) ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>

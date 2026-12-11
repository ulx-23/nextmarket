<?php
$user      = current_user();
$uriString = uri_string();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(($title ?? 'Admin Panel') . ' — NEXTMARKET Admin') ?></title>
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
    <!-- Admin Sidebar -->
    <aside id="nmDashboardSidebar" class="nm-sidebar">
        <div class="nm-sidebar-header">
            <a href="<?= base_url('admin/dashboard') ?>" class="nm-brand-logo text-white">
                <span class="nm-brand-icon"><i class="bi bi-shield-lock-fill"></i></span>
                <div class="lh-1">
                    <div class="fs-6">NEXT<span class="text-nm-primary">ADMIN</span></div>
                    <small class="text-white-50 fw-normal" style="font-size: 0.68rem;">Enterprise Control</small>
                </div>
            </a>
        </div>

        <nav class="nm-sidebar-nav">
            <div class="nm-sidebar-label">Analitik & Laporan</div>
            <a href="<?= base_url('admin/dashboard') ?>" class="nm-sidebar-link <?= $uriString === 'admin/dashboard' ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2-fill"></i><span>Dashboard Utama</span>
            </a>
            <a href="<?= base_url('admin/reports') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/reports') ? 'active' : '' ?>">
                <i class="bi bi-file-earmark-bar-graph"></i><span>Laporan & Ekspor</span>
            </a>

            <div class="nm-sidebar-label">Pengguna & Mitra KYC</div>
            <a href="<?= base_url('admin/users') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/users') ? 'active' : '' ?>">
                <i class="bi bi-people"></i><span>Manajemen Pengguna</span>
            </a>
            <a href="<?= base_url('admin/sellers') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/sellers') ? 'active' : '' ?>">
                <i class="bi bi-patch-check"></i><span>Verifikasi Seller</span>
            </a>

            <div class="nm-sidebar-label">Katalog & Kampanye</div>
            <a href="<?= base_url('admin/categories') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/categories') ? 'active' : '' ?>">
                <i class="bi bi-tags"></i><span>Kategori Produk</span>
            </a>
            <a href="<?= base_url('admin/products') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/products') ? 'active' : '' ?>">
                <i class="bi bi-box-seam"></i><span>Moderasi Produk</span>
            </a>
            <a href="<?= base_url('admin/vouchers') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/vouchers') ? 'active' : '' ?>">
                <i class="bi bi-ticket-detailed"></i><span>Voucher & Flash Sale</span>
            </a>
            <a href="<?= base_url('admin/banners') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/banners') ? 'active' : '' ?>">
                <i class="bi bi-images"></i><span>Banner Promosi</span>
            </a>

            <div class="nm-sidebar-label">Transaksi & Escrow</div>
            <a href="<?= base_url('admin/orders') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/orders') ? 'active' : '' ?>">
                <i class="bi bi-cart-check"></i><span>Pesanan & Pengiriman</span>
            </a>
            <a href="<?= base_url('admin/finance') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/finance') ? 'active' : '' ?>">
                <i class="bi bi-bank"></i><span>Komisi, Escrow & Payout</span>
            </a>
            <a href="<?= base_url('admin/disputes') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/disputes') ? 'active' : '' ?>">
                <i class="bi bi-exclamation-diamond"></i><span>Refund & Komplain</span>
            </a>
            <a href="<?= base_url('admin/reviews') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/reviews') ? 'active' : '' ?>">
                <i class="bi bi-chat-square-quote"></i><span>Moderasi Ulasan</span>
            </a>

            <div class="nm-sidebar-label">Sistem & Keamanan</div>
            <a href="<?= base_url('admin/settings') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/settings') ? 'active' : '' ?>">
                <i class="bi bi-sliders"></i><span>Pengaturan Platform</span>
            </a>
            <a href="<?= base_url('admin/audit-logs') ?>" class="nm-sidebar-link <?= str_starts_with($uriString, 'admin/audit-logs') ? 'active' : '' ?>">
                <i class="bi bi-journal-code"></i><span>Security Audit Log</span>
            </a>

            <div class="mt-3 pt-3 border-top border-light border-opacity-10">
                <a href="<?= base_url('/') ?>" class="nm-sidebar-link">
                    <i class="bi bi-globe2"></i><span>Lihat Storefront</span>
                </a>
            </div>
        </nav>
    </aside>

    <!-- Main Panel -->
    <div class="nm-dashboard-main">
        <header class="nm-dashboard-topbar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button id="nmSidebarToggle" class="btn btn-nm-ghost btn-sm d-lg-none" type="button" aria-label="Menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-truncate" style="font-size: 1.08rem;"><?= esc($title ?? 'Admin Control Center') ?></h5>
            </div>
            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <a href="<?= base_url('/') ?>" target="_blank" class="btn btn-nm-ghost btn-sm d-none d-md-inline-flex">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Storefront
                </a>
                <span class="badge bg-nm-primary-soft text-nm-primary px-3 py-2 rounded-pill d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-shield-check"></i>
                    <span><?= esc($user['name'] ?? 'Administrator') ?></span>
                </span>
                <form action="<?= base_url('logout') ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-nm-ghost text-danger btn-sm px-3">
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

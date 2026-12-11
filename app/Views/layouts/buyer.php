<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$user      = current_user();
$uriString = uri_string();
$menuItems = [
    ['url' => 'buyer/dashboard',     'icon' => 'bi-grid-1x2',               'label' => 'Ringkasan Akun'],
    ['url' => 'buyer/orders',        'icon' => 'bi-bag-check',              'label' => 'Pesanan Saya'],
    ['url' => 'buyer/wishlist',      'icon' => 'bi-heart',                  'label' => 'Wishlist'],
    ['url' => 'buyer/vouchers',      'icon' => 'bi-ticket-perforated',      'label' => 'Dompet Voucher'],
    ['url' => 'chat',                'icon' => 'bi-chat-dots',              'label' => 'Chat Penjual'],
    ['url' => 'buyer/reviews',       'icon' => 'bi-star',                   'label' => 'Ulasan Saya'],
    ['url' => 'buyer/refunds',       'icon' => 'bi-arrow-counterclockwise', 'label' => 'Refund & Komplain'],
    ['url' => 'buyer/addresses',     'icon' => 'bi-geo-alt',                'label' => 'Buku Alamat'],
    ['url' => 'buyer/notifications', 'icon' => 'bi-bell',                   'label' => 'Notifikasi'],
    ['url' => 'buyer/profile',       'icon' => 'bi-person-gear',            'label' => 'Pengaturan Profil'],
];
?>
<div class="container">
    <!-- Mobile Horizontal Account Navigation (< 992px) -->
    <div class="d-lg-none mb-3">
        <div class="nm-card p-2">
            <div class="nm-catbar-scroll px-1">
                <?php foreach ($menuItems as $item):
                    $active = str_starts_with($uriString, $item['url']);
                ?>
                    <a href="<?= base_url($item['url']) ?>" class="nm-catbar-link <?= $active ? 'active fw-semibold' : '' ?>">
                        <i class="bi <?= $item['icon'] ?>"></i>
                        <span><?= esc($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Desktop Account Sidebar -->
        <div class="col-lg-3 d-none d-lg-block">
            <div class="nm-card p-3 position-sticky" style="top: 96px;">
                <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
                    <img src="<?= esc(media_url($user['avatar'] ?? null, 'avatar', $user['name'] ?? 'U'), 'attr') ?>"
                         alt="<?= esc($user['name'] ?? '', 'attr') ?>"
                         width="50" height="50"
                         class="rounded-circle object-fit-cover border">
                    <div class="min-w-0">
                        <div class="fw-bold text-truncate small"><?= esc($user['name'] ?? '') ?></div>
                        <div class="text-muted text-truncate" style="font-size: 0.74rem;"><?= esc($user['email'] ?? '') ?></div>
                        <a href="<?= base_url('buyer/profile') ?>" class="small text-nm-primary fw-semibold" style="font-size: 0.75rem;">
                            <i class="bi bi-pencil-square me-1"></i>Ubah Profil
                        </a>
                    </div>
                </div>
                <nav class="nav flex-column gap-1">
                    <?php foreach ($menuItems as $item): ?>
                        <?php $active = str_starts_with($uriString, $item['url']); ?>
                        <a href="<?= base_url($item['url']) ?>" class="nav-link rounded-3 px-3 py-2 small d-flex align-items-center gap-2 <?= $active ? 'bg-nm-primary-soft text-nm-primary fw-semibold' : 'text-dark' ?>">
                            <i class="bi <?= $item['icon'] ?> <?= $active ? 'text-nm-primary' : 'text-muted' ?>"></i>
                            <span><?= esc($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                    <?php if (($user['role'] ?? '') === 'buyer'): ?>
                        <hr class="my-2">
                        <a href="<?= base_url('register/seller') ?>" class="btn btn-nm-outline btn-sm w-100 py-2">
                            <i class="bi bi-shop me-1"></i>Buka Toko Seller
                        </a>
                    <?php endif; ?>
                </nav>
            </div>
        </div>

        <div class="col-lg-9">
            <?= $this->renderSection('buyer_content') ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

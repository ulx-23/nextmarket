<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(($title ?? 'Autentikasi') . ' — NEXTMARKET') ?></title>
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="base-url" content="<?= esc(rtrim(base_url(), '/'), 'attr') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/nextmarket.css?v=' . (@filemtime(FCPATH . 'assets/css/nextmarket.css') ?: '2')) ?>" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
    <!-- Minimal Auth Header -->
    <header class="bg-white border-bottom py-3">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="<?= base_url('/') ?>" class="nm-brand-logo">
                <span class="nm-brand-icon"><i class="bi bi-bag-check-fill"></i></span>
                <span>NEXT<span class="text-nm-primary">MARKET</span></span>
            </a>
            <div class="d-flex align-items-center gap-3 small">
                <a href="<?= base_url('/') ?>" class="text-muted fw-medium d-none d-sm-inline"><i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda</a>
                <a href="<?= base_url('page/pusat-bantuan') ?>" class="text-nm-primary fw-semibold"><i class="bi bi-headset me-1"></i>Butuh Bantuan?</a>
            </div>
        </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-center py-4 py-md-5">
        <div class="container">
            <?= $this->renderSection('content') ?>
        </div>
    </main>

    <footer class="py-3 text-center small text-muted border-top bg-white">
        <div class="container">
            &copy; <?= date('Y') ?> <strong>NEXTMARKET Indonesia</strong> • Transaksi Aman Dilindungi Rekening Bersama (Escrow)
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/js/nextmarket.js?v=' . (@filemtime(FCPATH . 'assets/js/nextmarket.js') ?: '2')) ?>"></script>
</body>
</html>

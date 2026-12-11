<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container">
    <!-- Voucher Hero Banner -->
    <div class="nm-card p-4 p-md-5 mb-4 text-white" style="background: linear-gradient(135deg, #172033 0%, #24314D 65%, #F4511E 100%);">
        <div class="row g-3 align-items-center">
            <div class="col-lg-8">
                <span class="badge bg-warning text-dark fw-bold px-3 py-1 rounded-pill mb-2">
                    <i class="bi bi-ticket-perforated-fill me-1"></i>PUSAT VOUCHER RESMI
                </span>
                <h1 class="fw-bolder mb-2" style="font-size: 1.7rem;">Promo & Kode Voucher Belanja Hari Ini</h1>
                <p class="small text-white-50 mb-0" style="max-width: 560px;">
                    Salin kode voucher di bawah ini dan kombinasikan <strong>Voucher Toko</strong> + <strong>Voucher NEXTMARKET</strong> saat checkout untuk penghematan maksimal!
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="<?= base_url('products?discount_only=1') ?>" class="btn btn-light fw-semibold px-4 py-2 rounded-3">
                    <i class="bi bi-lightning-charge-fill text-nm-primary me-1"></i>Lihat Produk Diskon
                </a>
            </div>
        </div>
    </div>

    <!-- Marketplace Vouchers -->
    <section class="mb-5">
        <div class="nm-section-header">
            <div>
                <h2 class="nm-section-title">
                    <i class="bi bi-ticket-perforated-fill text-nm-primary"></i>
                    <span>Voucher Marketplace NEXTMARKET</span>
                </h2>
                <p class="nm-section-subtitle">Berlaku lintas toko untuk potongan belanja maupun gratis ongkos kirim.</p>
            </div>
        </div>

        <?php if (empty($marketplaceVouchers)): ?>
            <div class="nm-card p-4 text-center text-muted small">Belum ada voucher marketplace aktif saat ini.</div>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($marketplaceVouchers as $v): ?>
                    <div class="col-md-6 col-xl-4">
                        <?= view('components/voucher_card', ['voucher' => $v]) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Official Store Vouchers -->
    <?php if (! empty($storeVouchers)): ?>
        <section class="mb-5">
            <div class="nm-section-header">
                <div>
                    <h2 class="nm-section-title">
                        <i class="bi bi-shop text-nm-primary"></i>
                        <span>Voucher Khusus Official Store</span>
                    </h2>
                    <p class="nm-section-subtitle">Dapat digabungkan bersamaan dengan voucher marketplace saat checkout.</p>
                </div>
                <a href="<?= base_url('stores') ?>" class="nm-section-link">
                    <span>Jelajahi Toko</span>
                    <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                </a>
            </div>

            <div class="row g-3">
                <?php foreach ($storeVouchers as $v): ?>
                    <div class="col-md-6 col-xl-4">
                        <?= view('components/voucher_card', ['voucher' => $v]) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- How to Use Guide -->
    <div class="nm-card p-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-question-circle-fill text-nm-primary me-2"></i>Cara Menggunakan Kode Voucher</h6>
        <div class="row g-3 small">
            <div class="col-md-4 d-flex gap-3">
                <span class="badge bg-nm-primary-soft text-nm-primary rounded-3 d-inline-flex align-items-center justify-content-center fw-bold" style="width:32px;height:32px;flex-shrink:0;">1</span>
                <div>
                    <div class="fw-semibold text-dark">Salin Kode Promo</div>
                    <div class="text-muted">Klik tombol <strong>Salin</strong> pada kartu voucher yang sesuai dengan minimum belanja Anda.</div>
                </div>
            </div>
            <div class="col-md-4 d-flex gap-3">
                <span class="badge bg-nm-primary-soft text-nm-primary rounded-3 d-inline-flex align-items-center justify-content-center fw-bold" style="width:32px;height:32px;flex-shrink:0;">2</span>
                <div>
                    <div class="fw-semibold text-dark">Pilih Produk ke Keranjang</div>
                    <div class="text-muted">Masukkan produk favorit Anda ke keranjang lalu lanjutkan ke halaman Checkout.</div>
                </div>
            </div>
            <div class="col-md-4 d-flex gap-3">
                <span class="badge bg-nm-primary-soft text-nm-primary rounded-3 d-inline-flex align-items-center justify-content-center fw-bold" style="width:32px;height:32px;flex-shrink:0;">3</span>
                <div>
                    <div class="fw-semibold text-dark">Tempel di Kolom Voucher</div>
                    <div class="text-muted">Masukkan kode pada kolom Voucher Toko atau Voucher NEXTMARKET dan potongan langsung dihitung!</div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

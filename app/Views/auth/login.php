<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="nm-card overflow-hidden border-0 shadow-lg" style="border-radius: var(--nm-radius-lg);">
            <div class="row g-0">
                <!-- Left Brand Trust Panel -->
                <div class="col-lg-5 d-none d-lg-flex nm-auth-brand-panel">
                    <div>
                        <span class="badge bg-nm-primary px-3 py-1 rounded-pill mb-3">OFFICIAL MARKETPLACE</span>
                        <h3 class="fw-bolder mb-3" style="line-height: 1.28;">Belanja Lebih Nyaman dengan Jaminan Escrow 100%</h3>
                        <p class="small text-white-50 mb-4">
                            Nikmati kemudahan berbelanja ribuan produk original dari Official Store maupun mengelola bisnis online Anda dalam satu akun terintegrasi.
                        </p>
                        <div class="d-grid gap-3 small">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-shield-check text-nm-primary fs-5"></i>
                                <span>Dana aman di Rekening Bersama hingga pesanan tiba</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-ticket-perforated text-warning fs-5"></i>
                                <span>Gratis ongkir & voucher diskon setiap hari</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-patch-check text-success fs-5"></i>
                                <span>Penjual terverifikasi KYC & ulasan asli pembeli</span>
                            </div>
                        </div>
                    </div>
                    <div class="small text-white-50 pt-4 border-top border-light border-opacity-10">
                        Ingin membuka toko? <a href="<?= base_url('register/seller') ?>" class="text-white fw-semibold text-decoration-underline">Daftar Mitra Seller &rarr;</a>
                    </div>
                </div>

                <!-- Right Login Form -->
                <div class="col-lg-7 p-4 p-md-5 bg-white">
                    <div class="mb-4">
                        <h2 class="fw-bolder mb-1" style="font-size: 1.5rem;">Masuk ke Akun Anda</h2>
                        <p class="text-muted small mb-0">Masukkan email dan kata sandi terdaftar untuk melanjutkan.</p>
                    </div>

                    <?= view('components/alerts') ?>

                    <form action="<?= base_url('login') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alamat Email</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" value="<?= old('email') ?>" class="form-control border-start-0 ps-0" placeholder="nama@email.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Kata Sandi</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" class="form-control border-start-0 border-end-0 ps-0" placeholder="Masukkan kata sandi" required>
                                <button type="button" class="btn btn-light border border-start-0 text-muted" onclick="NextMarket.togglePassword(this)" aria-label="Tampilkan sandi">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-nm-primary w-100 py-2 mb-3">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Masuk Sekarang
                        </button>
                    </form>

                    <div class="text-center small text-muted pt-3 border-top">
                        Belum memiliki akun? <a href="<?= base_url('register') ?>" class="text-nm-primary fw-semibold">Daftar Pembeli</a>
                        <span class="mx-1">•</span>
                        <a href="<?= base_url('register/seller') ?>" class="text-dark fw-semibold">Buka Toko Seller</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

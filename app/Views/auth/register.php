<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-10 col-xl-9">
        <div class="nm-card overflow-hidden border-0 shadow-lg" style="border-radius: var(--nm-radius-lg);">
            <div class="row g-0">
                <!-- Left Brand Trust Panel -->
                <div class="col-lg-5 d-none d-lg-flex nm-auth-brand-panel">
                    <div>
                        <span class="badge bg-nm-primary px-3 py-1 rounded-pill mb-3">MEMBER BARU</span>
                        <h3 class="fw-bolder mb-3" style="line-height: 1.28;">Gabung Bersama Jutaan Pembeli Cerdas</h3>
                        <p class="small text-white-50 mb-4">
                            Buat akun gratis dalam hitungan detik untuk menyimpan wishlist, mengklaim voucher gratis ongkir, dan melacak pengiriman real-time.
                        </p>
                        <div class="rounded-3 p-3 bg-white bg-opacity-10 small">
                            <div class="fw-bold text-warning mb-1"><i class="bi bi-gift-fill me-1"></i>Voucher Pengguna Aktif</div>
                            <div class="text-white-50">Gunakan kode <strong class="text-white">NEXTHEMAT10</strong> & <strong class="text-white">NEXTONGKIR</strong> pada transaksi pertama Anda!</div>
                        </div>
                    </div>
                    <div class="small text-white-50 pt-4 border-top border-light border-opacity-10">
                        Sudah punya akun? <a href="<?= base_url('login') ?>" class="text-white fw-semibold text-decoration-underline">Masuk di sini &rarr;</a>
                    </div>
                </div>

                <!-- Right Registration Form -->
                <div class="col-lg-7 p-4 p-md-5 bg-white">
                    <div class="mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <h2 class="fw-bolder mb-0" style="font-size: 1.5rem;">Daftar Akun Pembeli</h2>
                            <?php if (! empty($otpEnabled)): ?>
                                <span class="nm-badge nm-badge-info"><i class="bi bi-envelope-check"></i> Verifikasi OTP Email</span>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted small mb-0">
                            <?= ! empty($otpEnabled) ? 'Isi data Anda, lalu verifikasi 6 digit kode OTP yang dikirim ke email Anda.' : 'Lengkapi data diri Anda untuk mulai berbelanja dengan aman.' ?>
                        </p>
                    </div>

                    <?= view('components/alerts') ?>

                    <form action="<?= base_url('register') ?>" method="post">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Nama Lengkap</label>
                            <input type="text" name="name" value="<?= old('name') ?>" class="form-control" placeholder="Contoh: Budi Santoso" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Alamat Email</label>
                                <input type="email" name="email" value="<?= old('email') ?>" class="form-control" placeholder="nama@email.com" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Nomor WhatsApp / HP</label>
                                <input type="text" name="phone" value="<?= old('phone') ?>" class="form-control" placeholder="0812xxxxxxxx" required>
                            </div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Kata Sandi</label>
                                <div class="input-group">
                                    <input type="password" name="password" class="form-control border-end-0" placeholder="Min. 8 karakter" required>
                                    <button type="button" class="btn btn-light border border-start-0 text-muted" onclick="NextMarket.togglePassword(this)" aria-label="Tampilkan sandi">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold">Konfirmasi Kata Sandi</label>
                                <input type="password" name="password_confirm" class="form-control" placeholder="Ulangi kata sandi" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-nm-primary w-100 py-2 mb-3">
                            <i class="bi bi-person-plus-fill me-1"></i>Buat Akun Pembeli
                        </button>
                    </form>

                    <div class="text-center small text-muted pt-3 border-top">
                        Sudah punya akun? <a href="<?= base_url('login') ?>" class="text-nm-primary fw-semibold">Masuk</a>
                        <span class="mx-1">•</span>
                        Ingin berjualan? <a href="<?= base_url('register/seller') ?>" class="text-dark fw-semibold">Daftar Mitra Seller</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

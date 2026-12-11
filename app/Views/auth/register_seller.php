<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <div class="nm-card p-4 p-md-5 shadow-lg border-0">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-3 mb-4 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="nm-stat-icon bg-nm-primary-soft text-nm-primary"><i class="bi bi-shop-window"></i></span>
                    <div>
                        <h2 class="fw-bolder mb-0" style="font-size: 1.4rem;">Pembukaan Toko Mitra Seller</h2>
                        <p class="text-muted small mb-0">Buka toko resmi tanpa biaya pendaftaran dengan sistem pencairan Escrow transparan.</p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (! empty($otpEnabled)): ?>
                        <span class="nm-badge nm-badge-info"><i class="bi bi-envelope-check"></i> Verifikasi OTP Email</span>
                    <?php endif; ?>
                    <span class="nm-badge nm-badge-success">KYC Terverifikasi</span>
                </div>
            </div>

            <?= view('components/alerts') ?>

            <form action="<?= base_url('register/seller') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>

                <?php if (empty($user)): ?>
                    <div class="rounded-4 p-3 p-md-4 border bg-light mb-4">
                        <h6 class="fw-bold text-dark mb-3"><span class="badge bg-nm-primary me-2">1</span>Informasi Akun Pemilik Toko</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Lengkap Pemilik</label>
                                <input type="text" name="name" value="<?= old('name') ?>" class="form-control bg-white" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nomor HP / WhatsApp Aktif</label>
                                <input type="text" name="phone" value="<?= old('phone') ?>" class="form-control bg-white" required>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label small fw-semibold">Email Bisnis / Akun Seller</label>
                                <input type="email" name="email" value="<?= old('email') ?>" class="form-control bg-white" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Kata Sandi</label>
                                <input type="password" name="password" class="form-control bg-white" placeholder="Minimal 8 karakter" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Konfirmasi Kata Sandi</label>
                                <input type="password" name="password_confirm" class="form-control bg-white" required>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="rounded-3 p-3 mb-4 bg-nm-primary-soft border small d-flex align-items-center gap-2" style="border-color: var(--nm-primary-border) !important;">
                        <i class="bi bi-person-check-fill text-nm-primary fs-5"></i>
                        <span>Pengajuan toko ditautkan ke akun aktif: <strong><?= esc($user['name']) ?></strong> (<?= esc($user['email']) ?>)</span>
                    </div>
                <?php endif; ?>

                <div class="rounded-4 p-3 p-md-4 border bg-light mb-4">
                    <h6 class="fw-bold text-dark mb-3"><span class="badge bg-nm-primary me-2">2</span>Profil & Lokasi Pengiriman Toko</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Toko</label>
                            <input type="text" name="store_name" value="<?= old('store_name') ?>" class="form-control bg-white" placeholder="Contoh: Galeri Kreasi Nusantara" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Tagline Toko</label>
                            <input type="text" name="tagline" value="<?= old('tagline') ?>" class="form-control bg-white" placeholder="Produk Original & Pengiriman Cepat">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label small fw-semibold">Kota Pengiriman Asal</label>
                            <select name="city_code" class="form-select bg-white" required>
                                <?php foreach ($cities as $code => $c): ?>
                                    <option value="<?= esc($code, 'attr') ?>" <?= old('city_code') === $code ? 'selected' : '' ?>>
                                        <?= esc($c['city'] . ' — ' . $c['province']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Kode Pos</label>
                            <input type="text" name="postal_code" value="<?= old('postal_code') ?>" class="form-control bg-white" placeholder="12190">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Alamat Lengkap Toko / Gudang</label>
                            <textarea name="full_address" rows="2" class="form-control bg-white" required><?= old('full_address') ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Deskripsi Singkat Toko</label>
                            <textarea name="description" rows="2" class="form-control bg-white"><?= old('description') ?></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Logo Toko (JPG/PNG/WEBP, Opsional)</label>
                            <input type="file" name="logo" accept="image/*" class="form-control bg-white">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Banner Toko (JPG/PNG/WEBP, Opsional)</label>
                            <input type="file" name="banner" accept="image/*" class="form-control bg-white">
                        </div>
                    </div>
                </div>

                <div class="rounded-4 p-3 p-md-4 border bg-light mb-4">
                    <h6 class="fw-bold text-dark mb-3"><span class="badge bg-nm-primary me-2">3</span>Verifikasi Identitas & Rekening Pencairan</h6>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nomor KTP / NPWP</label>
                            <input type="text" name="document_number" value="<?= old('document_number') ?>" class="form-control bg-white" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lampiran KTP / NPWP (Opsional)</label>
                            <input type="file" name="document_file" accept=".pdf,image/*" class="form-control bg-white">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Bank Tujuan</label>
                            <select name="bank_name" class="form-select bg-white" required>
                                <option value="BCA">BCA</option>
                                <option value="MANDIRI">Bank Mandiri</option>
                                <option value="BNI">BNI</option>
                                <option value="BRI">BRI</option>
                                <option value="BSI">BSI</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Nomor Rekening</label>
                            <input type="text" name="bank_account_number" value="<?= old('bank_account_number') ?>" class="form-control bg-white" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Nama Pemilik Rekening</label>
                            <input type="text" name="bank_account_holder" value="<?= old('bank_account_holder') ?>" class="form-control bg-white" required>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-nm-primary w-100 py-2">
                    <i class="bi bi-send-check-fill me-1"></i>Ajukan Pembukaan Toko Sekarang
                </button>
            </form>

            <div class="text-center small text-muted mt-4 pt-3 border-top">
                Sudah memiliki akun seller? <a href="<?= base_url('login') ?>" class="text-nm-primary fw-semibold">Masuk ke Seller Center</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<?php
$generalFinance = [];
$smtpOtp        = [];
$byKey          = [];

foreach ($settings as $s) {
    $byKey[$s['setting_key']] = $s['setting_value'];
    if (($s['setting_group'] ?? '') === 'smtp_otp' || str_starts_with($s['setting_key'], 'smtp_') || str_starts_with($s['setting_key'], 'otp_')) {
        $smtpOtp[] = $s;
    } else {
        $generalFinance[] = $s;
    }
}
?>
<div class="row g-4">
    <!-- Left / Main Form: All Dynamic Platform + Gmail SMTP & OTP Settings -->
    <div class="col-lg-8">
        <form action="<?= base_url('admin/settings') ?>" method="post">
            <?= csrf_field() ?>

            <!-- 1. Dynamic Gmail SMTP & Registration OTP Card -->
            <div class="nm-card p-4 mb-4" style="border-top: 3px solid var(--nm-primary);">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
                    <div>
                        <h6 class="fw-bold mb-1">
                            <i class="bi bi-envelope-check-fill text-nm-primary me-2"></i>Pengaturan Dinamis SMTP Gmail & Verifikasi OTP Pendaftaran
                        </h6>
                        <span class="small text-muted">Atur kredensial server SMTP Gmail dan kebijakan kode OTP pendaftaran secara real-time tanpa mengubah kode.</span>
                    </div>
                    <span class="nm-badge <?= ($byKey['otp_registration_enabled'] ?? '1') === '1' ? 'nm-badge-success' : 'nm-badge-neutral' ?>">
                        <?= ($byKey['otp_registration_enabled'] ?? '1') === '1' ? 'OTP Aktif' : 'OTP Nonaktif' ?>
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Verifikasi OTP Saat Pendaftaran Baru</label>
                        <select name="settings[otp_registration_enabled]" class="form-select">
                            <option value="1" <?= ($byKey['otp_registration_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Aktif — Wajib Verifikasi Kode OTP Email</option>
                            <option value="0" <?= ($byKey['otp_registration_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Nonaktif — Daftar Langsung Tanpa OTP</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Masa Berlaku Kode OTP (Menit)</label>
                        <input type="number" min="2" max="60" name="settings[otp_expiry_minutes]" value="<?= esc($byKey['otp_expiry_minutes'] ?? '10', 'attr') ?>" class="form-control">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Mode Pengiriman Email SMTP</label>
                        <select name="settings[smtp_enabled]" class="form-select">
                            <option value="1" <?= ($byKey['smtp_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Aktif — Kirim Live via Server SMTP</option>
                            <option value="0" <?= ($byKey['smtp_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Simulasi Lokal — Catat di Log Outbox</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SMTP Server Host</label>
                        <input type="text" name="settings[smtp_host]" value="<?= esc($byKey['smtp_host'] ?? 'smtp.gmail.com', 'attr') ?>" class="form-control font-monospace" placeholder="smtp.gmail.com">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">SMTP Port</label>
                        <input type="number" name="settings[smtp_port]" value="<?= esc($byKey['smtp_port'] ?? '587', 'attr') ?>" class="form-control font-monospace" placeholder="587">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Enkripsi Koneksi SMTP</label>
                        <?php $currCrypto = strtolower((string) ($byKey['smtp_crypto'] ?? 'tls')); ?>
                        <select name="settings[smtp_crypto]" class="form-select">
                            <option value="tls" <?= $currCrypto === 'tls' ? 'selected' : '' ?>>STARTTLS (TLS — Port 587 Disarankan Gmail)</option>
                            <option value="ssl" <?= $currCrypto === 'ssl' ? 'selected' : '' ?>>SSL Implicit (SSL — Port 465)</option>
                            <option value="none" <?= ($currCrypto === 'none' || $currCrypto === '') ? 'selected' : '' ?>>Tanpa Enkripsi</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email Akun SMTP Gmail</label>
                        <input type="email" name="settings[smtp_user]" value="<?= esc($byKey['smtp_user'] ?? '', 'attr') ?>" class="form-control" placeholder="akun@gmail.com">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">App Password Gmail (16 Karakter)</label>
                        <div class="input-group">
                            <input type="password" name="settings[smtp_pass]" value="<?= esc($byKey['smtp_pass'] ?? '', 'attr') ?>" class="form-control font-monospace border-end-0" placeholder="xxxx xxxx xxxx xxxx">
                            <button type="button" class="btn btn-light border border-start-0 text-muted" onclick="NextMarket.togglePassword(this)" aria-label="Tampilkan App Password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="form-text" style="font-size: 0.72rem;">Spasi otomatis dinormalisasi saat autentikasi ke server Google SMTP.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Alamat Email Pengirim (From Email)</label>
                        <input type="email" name="settings[smtp_from_email]" value="<?= esc($byKey['smtp_from_email'] ?? '', 'attr') ?>" class="form-control" placeholder="akun@gmail.com">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Tampilan Pengirim (From Name)</label>
                        <input type="text" name="settings[smtp_from_name]" value="<?= esc($byKey['smtp_from_name'] ?? 'NEXTMARKET Official', 'attr') ?>" class="form-control" placeholder="NEXTMARKET Official">
                    </div>
                </div>
            </div>

            <!-- 2. General Platform Identity & Financial Fees Card -->
            <div class="nm-card p-4">
                <div class="pb-3 mb-4 border-bottom">
                    <h6 class="fw-bold mb-1"><i class="bi bi-sliders text-nm-primary me-2"></i>Identitas Marketplace, Komisi & Biaya Layanan</h6>
                    <span class="small text-muted">Pengaturan nama platform, kontak bantuan pelanggan, tarif komisi penjual, dan batas pencairan.</span>
                </div>

                <div class="row g-3">
                    <?php foreach ($generalFinance as $s): ?>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold"><?= esc($s['label'] ?: $s['setting_key']) ?></label>
                            <input type="<?= esc($s['input_type'] ?: 'text', 'attr') ?>"
                                   step="any"
                                   name="settings[<?= esc($s['setting_key'], 'attr') ?>]"
                                   value="<?= esc($s['setting_value'] ?? '', 'attr') ?>"
                                   class="form-control">
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="mt-4 pt-3 border-top d-flex justify-content-end">
                    <button type="submit" class="btn btn-nm-primary px-4 py-2">
                        <i class="bi bi-check2-circle me-1"></i>Simpan Seluruh Pengaturan Dinamis
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Right Sidebar: Live SMTP Connection Tester & Gmail App Password Guide -->
    <div class="col-lg-4">
        <div class="nm-card p-4 mb-4">
            <h6 class="fw-bold mb-2"><i class="bi bi-send-check-fill text-nm-primary me-2"></i>Uji Coba Pengiriman SMTP</h6>
            <p class="small text-muted mb-3">
                Pastikan Anda menekan <strong>Simpan Pengaturan</strong> terlebih dahulu jika baru mengubah kredensial, lalu masukkan email tujuan di bawah ini untuk menguji pengiriman nyata.
            </p>
            <form action="<?= base_url('admin/settings/test-smtp') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email Tujuan Uji Coba</label>
                    <input type="email" name="test_email" value="<?= esc($byKey['smtp_user'] ?? '', 'attr') ?>" class="form-control form-control-sm" placeholder="emailtujuan@gmail.com" required>
                </div>
                <button type="submit" class="btn btn-nm-dark btn-sm w-100 py-2">
                    <i class="bi bi-envelope-paper me-1"></i>Kirim Email Uji Coba Sekarang
                </button>
            </form>
        </div>

        <div class="nm-card p-4 bg-light">
            <h6 class="fw-bold mb-2 small text-uppercase text-muted" style="letter-spacing: 0.05em;">
                <i class="bi bi-google text-nm-primary me-1"></i>Panduan Gmail App Password
            </h6>
            <ol class="small text-secondary ps-3 mb-0 d-grid gap-2">
                <li>Aktifkan <strong>Verifikasi 2 Langkah (2-Step Verification)</strong> pada akun Google Anda.</li>
                <li>Buka menu <em>Google Account &rarr; Security &rarr; App Passwords</em>.</li>
                <li>Buat App Password baru dan salin 16 karakter kode sandi aplikasi ke kolom <strong>App Password Gmail</strong>.</li>
                <li>Gunakan Host <code>smtp.gmail.com</code>, Port <code>587</code>, dan Enkripsi <code>STARTTLS (TLS)</code>.</li>
            </ol>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

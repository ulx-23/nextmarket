<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="nm-card p-4">
    <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
        <img src="<?= esc(media_url($profile['avatar'] ?? null, 'avatar', $profile['name'] ?? 'U'), 'attr') ?>"
             alt="<?= esc($profile['name'] ?? '', 'attr') ?>"
             width="64" height="64"
             class="rounded-circle border object-fit-cover">
        <div>
            <h5 class="fw-bold mb-1">Pengaturan Profil & Keamanan</h5>
            <span class="small text-muted">Kelola informasi pribadi, foto profil, dan kata sandi akun Anda.</span>
        </div>
    </div>

    <form action="<?= base_url('buyer/profile') ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nama Lengkap</label>
                <input type="text" name="name" value="<?= esc($profile['name'] ?? '', 'attr') ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Alamat Email (Terverifikasi)</label>
                <input type="email" value="<?= esc($profile['email'] ?? '', 'attr') ?>" class="form-control bg-light text-muted" readonly>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Nomor Telepon / WhatsApp</label>
                <input type="text" name="phone" value="<?= esc($profile['phone'] ?? '', 'attr') ?>" class="form-control" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Ganti Foto Profil (JPG/PNG/WEBP)</label>
                <input type="file" name="avatar" accept="image/*" class="form-control">
            </div>

            <div class="col-12 pt-3 border-top mt-3">
                <h6 class="fw-bold small text-dark mb-1"><i class="bi bi-key text-nm-primary me-1"></i>Perbarui Kata Sandi (Opsional)</h6>
                <p class="text-muted mb-2" style="font-size: 0.78rem;">Kosongkan kedua kolom di bawah ini jika tidak ingin mengganti kata sandi.</p>
            </div>
            <div class="col-md-6">
                <input type="password" name="new_password" class="form-control" placeholder="Kata sandi baru (minimal 8 karakter)">
            </div>
            <div class="col-md-6">
                <input type="password" name="new_password_confirm" class="form-control" placeholder="Konfirmasi kata sandi baru">
            </div>
            <div class="col-12 mt-3">
                <button type="submit" class="btn btn-nm-primary px-4 py-2">
                    <i class="bi bi-check2-circle me-1"></i>Simpan Perubahan Profil
                </button>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

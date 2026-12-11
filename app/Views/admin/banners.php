<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-images text-nm-primary me-2"></i>Tambah Banner Promosi</h6>
            <form action="<?= base_url('admin/banners/save') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Judul Banner</label>
                    <input type="text" name="title" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Deskripsi Singkat</label>
                    <input type="text" name="subtitle" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Penempatan</label>
                        <select name="position" class="form-select form-select-sm">
                            <option value="hero">Hero Carousel</option>
                            <option value="promo">Side Promo</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Label Badge</label>
                        <input type="text" name="badge_text" value="SPESIAL" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">URL Tujuan</label>
                    <input type="text" name="link_url" value="/products" class="form-control form-control-sm font-monospace">
                </div>
                <button type="submit" class="btn btn-nm-primary btn-sm w-100 py-2">Simpan Banner</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3">Daftar Banner Aktif Homepage</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead><tr><th>Judul Banner</th><th>Posisi</th><th>Target URL</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                        <?php foreach ($banners as $b): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?= esc($b['title']) ?></td>
                                <td><span class="badge bg-dark text-uppercase"><?= esc($b['position']) ?></span></td>
                                <td><code><?= esc($b['link_url']) ?></code></td>
                                <td><?= status_badge((int) $b['is_active'] === 1 ? 'active' : 'inactive') ?></td>
                                <td class="text-end">
                                    <form action="<?= base_url('admin/banners/toggle/' . (int) $b['id']) ?>" method="post" class="d-inline m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-nm-ghost btn-sm"><?= (int) $b['is_active'] === 1 ? 'Off' : 'On' ?></button>
                                    </form>
                                    <form action="<?= base_url('admin/banners/delete/' . (int) $b['id']) ?>" method="post" class="d-inline m-0" data-confirm="Hapus banner promosi ini?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

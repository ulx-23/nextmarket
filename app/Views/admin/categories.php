<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-tags-fill text-nm-primary me-2"></i>Tambah / Edit Kategori</h6>
            <form action="<?= base_url('admin/categories/save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="catIdInput" value="0">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Kategori</label>
                    <input type="text" name="name" id="catNameInput" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kelas Ikon Bootstrap (<code>bi-*</code>)</label>
                    <input type="text" name="icon" id="catIconInput" value="bi-grid" class="form-control form-control-sm font-monospace">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Urutan Tampil</label>
                    <input type="number" name="sort_order" id="catSortInput" value="15" class="form-control form-control-sm">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" id="catDescInput" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <button type="submit" class="btn btn-nm-primary btn-sm w-100 py-2">Simpan Kategori</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="nm-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Daftar Kategori Marketplace</h6>
                <span class="nm-badge nm-badge-neutral"><?= count($categories) ?> Kategori</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr><th>Urutan</th><th>Kategori</th><th>Slug</th><th>Produk</th><th>Status</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $c): ?>
                            <tr>
                                <td class="tabular-nums"><?= (int) $c['sort_order'] ?></td>
                                <td class="fw-bold text-dark"><i class="bi <?= esc($c['icon']) ?> text-nm-primary me-2"></i><?= esc($c['name']) ?></td>
                                <td class="text-muted font-monospace"><?= esc($c['slug']) ?></td>
                                <td class="tabular-nums"><?= (int) $c['product_count'] ?></td>
                                <td><?= status_badge((int) $c['is_active'] === 1 ? 'active' : 'inactive') ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-nm-ghost btn-sm" onclick="fillCatEdit(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, 'UTF-8') ?>)">Edit</button>
                                    <form action="<?= base_url('admin/categories/toggle/' . (int) $c['id']) ?>" method="post" class="d-inline m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-nm-outline btn-sm"><?= (int) $c['is_active'] === 1 ? 'Off' : 'On' ?></button>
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

<?= $this->section('scripts') ?>
<script>
function fillCatEdit(c) {
    document.getElementById('catIdInput').value = c.id;
    document.getElementById('catNameInput').value = c.name;
    document.getElementById('catIconInput').value = c.icon;
    document.getElementById('catSortInput').value = c.sort_order;
    document.getElementById('catDescInput').value = c.description || '';
}
</script>
<?= $this->endSection() ?>

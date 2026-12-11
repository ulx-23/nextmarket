<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= base_url('admin/users') ?>" class="btn btn-sm rounded-pill px-3 <?= $activeRole === '' ? 'btn-nm-primary' : 'btn-nm-ghost' ?>">Semua</a>
            <a href="<?= base_url('admin/users?role=buyer') ?>" class="btn btn-sm rounded-pill px-3 <?= $activeRole === 'buyer' ? 'btn-nm-primary' : 'btn-nm-ghost' ?>">Pembeli</a>
            <a href="<?= base_url('admin/users?role=seller') ?>" class="btn btn-sm rounded-pill px-3 <?= $activeRole === 'seller' ? 'btn-nm-primary' : 'btn-nm-ghost' ?>">Seller</a>
            <a href="<?= base_url('admin/users?role=admin') ?>" class="btn btn-sm rounded-pill px-3 <?= $activeRole === 'admin' ? 'btn-nm-primary' : 'btn-nm-ghost' ?>">Admin</a>
        </div>
        <form method="get" class="d-flex gap-2 m-0">
            <?php if ($activeRole): ?><input type="hidden" name="role" value="<?= esc($activeRole, 'attr') ?>"><?php endif; ?>
            <input type="text" name="q" value="<?= esc($q, 'attr') ?>" class="form-control form-control-sm" placeholder="Cari nama atau email...">
            <button type="submit" class="btn btn-nm-dark btn-sm px-3">Cari</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>ID</th><th>Pengguna</th><th>Peran</th><th>Toko Terkait</th><th>Status Akun</th><th class="text-end">Tindakan</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="font-monospace text-muted">#<?= (int) $u['id'] ?></td>
                        <td>
                            <div class="fw-bold text-dark"><?= esc($u['name']) ?></div>
                            <small class="text-muted"><?= esc($u['email']) ?> • <?= esc($u['phone'] ?: '-') ?></small>
                        </td>
                        <td><span class="badge bg-dark text-uppercase"><?= esc($u['role_slug']) ?></span></td>
                        <td><?= esc($u['store_name'] ?: '-') ?></td>
                        <td><?= status_badge($u['status']) ?></td>
                        <td class="text-end">
                            <?php if ((int) $u['id'] !== (int) session()->get('user_id')): ?>
                                <form action="<?= base_url('admin/users/status/' . (int) $u['id']) ?>" method="post" class="d-inline-flex gap-1 m-0">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                                        <option value="active" <?= $u['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                                        <option value="suspended" <?= $u['status'] === 'suspended' ? 'selected' : '' ?>>Suspend</option>
                                        <option value="banned" <?= $u['status'] === 'banned' ? 'selected' : '' ?>>Ban</option>
                                    </select>
                                    <button type="submit" class="btn btn-nm-outline btn-sm">Simpan</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

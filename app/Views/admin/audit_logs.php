<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h6 class="fw-bold mb-0"><i class="bi bi-journal-code text-nm-primary me-2"></i>Jejak Security Audit Log & Aktivitas Sistem</h6>
            <span class="small text-muted">Rekam jejak autentikasi, modifikasi transaksi, dan tindakan administratif.</span>
        </div>
        <form method="get" class="d-flex gap-2 m-0">
            <input type="text" name="q" value="<?= esc($q, 'attr') ?>" class="form-control form-control-sm" placeholder="Filter aksi atau email...">
            <button type="submit" class="btn btn-nm-dark btn-sm px-3">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aksi</th><th>Entitas</th><th>Deskripsi</th><th>Alamat IP</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="text-muted text-nowrap"><?= date('d M H:i:s', strtotime($l['created_at'])) ?></td>
                        <td class="fw-medium"><?= esc($l['user_email'] ?: 'Guest / System') ?></td>
                        <td><span class="nm-badge nm-badge-neutral"><?= esc($l['user_role'] ?: 'guest') ?></span></td>
                        <td><code><?= esc($l['action']) ?></code></td>
                        <td class="font-monospace"><?= esc($l['entity_type'] . ($l['entity_id'] ? '#' . $l['entity_id'] : '')) ?></td>
                        <td><?= esc($l['description']) ?></td>
                        <td class="text-muted font-monospace"><?= esc($l['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

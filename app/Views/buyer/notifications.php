<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-bell-fill text-nm-primary me-2"></i>Pusat Notifikasi</h5>
            <span class="small text-muted">Pembaruan status transaksi, pengiriman, dan informasi akun.</span>
        </div>
        <form action="<?= base_url('buyer/notifications/read-all') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-nm-ghost btn-sm"><i class="bi bi-check2-all me-1"></i>Tandai Semua Dibaca</button>
        </form>
    </div>

    <?php if (empty($notifs)): ?>
        <div class="text-center py-5 text-muted small">
            <i class="bi bi-bell-slash fs-2 d-block mb-2"></i>
            Belum ada notifikasi terbaru.
        </div>
    <?php else: ?>
        <div class="d-grid gap-2">
            <?php foreach ($notifs as $n):
                $unread = ((int) $n['is_read'] === 0);
            ?>
                <a href="<?= $n['action_url'] ? base_url(ltrim($n['action_url'], '/')) : '#' ?>"
                   class="border rounded-3 p-3 d-block text-decoration-none <?= $unread ? 'bg-nm-primary-soft' : 'bg-white' ?>"
                   style="<?= $unread ? 'border-color: var(--nm-primary-border) !important;' : '' ?>">
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <strong class="text-dark d-flex align-items-center gap-2">
                            <?php if ($unread): ?><span class="rounded-circle bg-nm-primary d-inline-block" style="width:8px;height:8px;"></span><?php endif; ?>
                            <span><?= esc($n['title']) ?></span>
                        </strong>
                        <span class="text-muted" style="font-size: 0.75rem;"><?= time_ago($n['created_at']) ?></span>
                    </div>
                    <div class="small text-secondary"><?= esc($n['message']) ?></div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="nm-card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-arrow-counterclockwise text-nm-primary me-2"></i>Pengajuan Refund Pengembalian Dana</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>No. Refund</th><th>Sub-Order & Toko</th><th>Alasan</th><th>Nominal</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if (empty($refunds)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengajuan refund aktif.</td></tr>
                <?php else: foreach ($refunds as $rf): ?>
                    <tr>
                        <td class="fw-bold font-monospace"><?= esc($rf['refund_number']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= esc($rf['sub_order_number']) ?></div>
                            <div class="text-muted"><?= esc($rf['store_name']) ?></div>
                        </td>
                        <td>
                            <div><?= esc($rf['reason']) ?></div>
                            <?php if ($rf['admin_note']): ?><div class="text-nm-primary fw-medium">Catatan Admin: <?= esc($rf['admin_note']) ?></div><?php endif; ?>
                        </td>
                        <td class="fw-bold tabular-nums"><?= rupiah($rf['amount']) ?></td>
                        <td><?= status_badge($rf['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="nm-card p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-life-preserver text-nm-primary me-2"></i>Tiket Komplain Mediasi</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>No. Tiket</th><th>Sub-Order</th><th>Kategori</th><th>Resolusi Admin</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada tiket komplain.</td></tr>
                <?php else: foreach ($complaints as $cp): ?>
                    <tr>
                        <td class="fw-bold font-monospace"><?= esc($cp['ticket_number']) ?></td>
                        <td><?= esc($cp['sub_order_number']) ?></td>
                        <td><?= esc($cp['category']) ?></td>
                        <td><?= esc($cp['resolution_note'] ?: 'Menunggu tanggapan mediasi Admin') ?></td>
                        <td><?= status_badge($cp['status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

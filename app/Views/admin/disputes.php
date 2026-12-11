<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-arrow-counterclockwise text-nm-primary me-2"></i>Manajemen Pengajuan Refund (Escrow Reversal)</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>No. Refund</th><th>Sub-Order & Toko</th><th>Pembeli</th><th>Alasan & Kronologi</th><th>Nominal</th><th>Status</th><th class="text-end">Keputusan</th></tr>
            </thead>
            <tbody>
                <?php if (empty($refunds)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pengajuan refund.</td></tr>
                <?php else: foreach ($refunds as $rf): ?>
                    <tr>
                        <td class="fw-bold font-monospace"><?= esc($rf['refund_number']) ?></td>
                        <td><div class="fw-semibold"><?= esc($rf['sub_order_number']) ?></div><div class="text-muted"><?= esc($rf['store_name']) ?></div></td>
                        <td><?= esc($rf['buyer_name']) ?></td>
                        <td>
                            <div class="fw-semibold text-dark"><?= esc($rf['reason']) ?></div>
                            <small class="text-muted"><?= esc($rf['description']) ?></small>
                        </td>
                        <td class="fw-bold text-danger tabular-nums"><?= rupiah($rf['amount']) ?></td>
                        <td><?= status_badge($rf['status']) ?></td>
                        <td class="text-end">
                            <?php if ($rf['status'] === 'requested'): ?>
                                <form action="<?= base_url('admin/disputes/refunds/' . (int) $rf['id']) ?>" method="post" class="d-inline-flex gap-1 m-0">
                                    <?= csrf_field() ?>
                                    <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Catatan..." style="width:130px;">
                                    <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">Setujui Refund</button>
                                    <button type="submit" name="action" value="reject" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="nm-card p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-diamond text-nm-primary me-2"></i>Mediasi Tiket Komplain Pembeli</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>Tiket</th><th>Sub-Order & Toko</th><th>Pembeli</th><th>Keluhan</th><th>Status</th><th class="text-end">Resolusi Admin</th></tr>
            </thead>
            <tbody>
                <?php if (empty($complaints)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada tiket komplain aktif.</td></tr>
                <?php else: foreach ($complaints as $cp): ?>
                    <tr>
                        <td class="fw-bold font-monospace"><?= esc($cp['ticket_number']) ?></td>
                        <td><div class="fw-semibold"><?= esc($cp['sub_order_number']) ?></div><div class="text-muted"><?= esc($cp['store_name']) ?></div></td>
                        <td><?= esc($cp['buyer_name']) ?></td>
                        <td><div class="fw-semibold text-dark"><?= esc($cp['category']) ?></div><small class="text-muted"><?= esc($cp['description']) ?></small></td>
                        <td><?= status_badge($cp['status']) ?></td>
                        <td class="text-end">
                            <?php if ($cp['status'] === 'open'): ?>
                                <form action="<?= base_url('admin/disputes/complaints/' . (int) $cp['id']) ?>" method="post" class="d-inline-flex gap-1 m-0">
                                    <?= csrf_field() ?>
                                    <input type="text" name="resolution_note" class="form-control form-control-sm" placeholder="Solusi mediasi..." required style="width:165px;">
                                    <button type="submit" name="status" value="resolved" class="btn btn-nm-primary btn-sm">Selesaikan</button>
                                </form>
                            <?php else: ?>
                                <small class="text-muted"><?= esc($cp['resolution_note']) ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-ticket-perforated-fill text-nm-primary me-2"></i>Buat Voucher Toko Baru</h6>
            <form action="<?= base_url('seller/vouchers/save') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kode Voucher</label>
                    <input type="text" name="code" class="form-control form-control-sm text-uppercase font-monospace" placeholder="TOKOHEMAT20" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Promo</label>
                    <input type="text" name="name" class="form-control form-control-sm" placeholder="Diskon Pelanggan Setia" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Tipe Potongan</label>
                        <select name="discount_type" class="form-select form-select-sm">
                            <option value="percentage">Persentase (%)</option>
                            <option value="fixed">Nominal (Rp)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Nilai Diskon</label>
                        <input type="number" name="discount_value" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Min. Belanja (Rp)</label>
                        <input type="number" name="min_purchase" value="100000" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Maks. Diskon (Rp)</label>
                        <input type="number" name="max_discount" class="form-control form-control-sm" placeholder="Opsional">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kuota Klaim</label>
                        <input type="number" name="quota" value="50" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Berlaku Sampai</label>
                        <input type="date" name="end_at" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="form-control form-control-sm" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-nm-primary btn-sm w-100 py-2">Terbitkan Voucher Toko</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3">Daftar Voucher Promosi Toko</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Promo</th>
                            <th>Potongan</th>
                            <th>Kuota</th>
                            <th>Berakhir</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vouchers)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada voucher toko yang dibuat.</td></tr>
                        <?php else: foreach ($vouchers as $v): ?>
                            <tr>
                                <td class="fw-bold text-nm-primary font-monospace"><?= esc($v['code']) ?></td>
                                <td><?= esc($v['name']) ?><div class="text-muted" style="font-size:0.74rem;">Min. <?= rupiah($v['min_purchase']) ?></div></td>
                                <td class="fw-semibold"><?= $v['discount_type'] === 'percentage' ? (float) $v['discount_value'] . '%' : rupiah($v['discount_value']) ?></td>
                                <td class="tabular-nums"><?= (int) $v['used_count'] ?> / <?= (int) $v['quota'] ?></td>
                                <td class="text-muted"><?= date('d M Y', strtotime($v['end_at'])) ?></td>
                                <td><?= status_badge((int) $v['is_active'] === 1 ? 'active' : 'inactive') ?></td>
                                <td class="text-end">
                                    <form action="<?= base_url('seller/vouchers/toggle/' . (int) $v['id']) ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-nm-ghost btn-sm"><?= (int) $v['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

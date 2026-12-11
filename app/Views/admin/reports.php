<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom">
        <form method="get" class="d-flex flex-wrap align-items-center gap-2 m-0">
            <label class="small fw-semibold text-muted">Periode Laporan:</label>
            <input type="date" name="start_date" value="<?= esc($startDate, 'attr') ?>" class="form-control form-control-sm" style="width: auto;">
            <span class="small text-muted">s/d</span>
            <input type="date" name="end_date" value="<?= esc($endDate, 'attr') ?>" class="form-control form-control-sm" style="width: auto;">
            <button type="submit" class="btn btn-nm-dark btn-sm px-3">Tampilkan</button>
        </form>
        <div class="d-flex gap-2">
            <a href="<?= base_url('admin/reports/export/excel?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" class="btn btn-success btn-sm px-3">
                <i class="bi bi-file-earmark-excel me-1"></i>Unduh Excel (.xls)
            </a>
            <a href="<?= base_url('admin/reports/export/pdf?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" class="btn btn-danger btn-sm px-3">
                <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="nm-stat-card bg-light">
                <div class="small text-muted">Total Penjualan Kotor (GMV)</div>
                <h5 class="fw-bolder mb-0 tabular-nums"><?= rupiah($totals['gross']) ?></h5>
            </div>
        </div>
        <div class="col-md-4">
            <div class="nm-stat-card bg-light">
                <div class="small text-muted">Pendapatan Komisi Marketplace</div>
                <h5 class="fw-bolder text-nm-primary mb-0 tabular-nums"><?= rupiah($totals['commission']) ?></h5>
            </div>
        </div>
        <div class="col-md-4">
            <div class="nm-stat-card bg-light">
                <div class="small text-muted">Pendapatan Bersih Mitra Seller</div>
                <h5 class="fw-bolder text-success mb-0 tabular-nums"><?= rupiah($totals['net_seller']) ?></h5>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>Tanggal</th><th>Sub-Order</th><th>Toko</th><th>Pembeli</th><th>Nilai Kotor</th><th>Komisi</th><th>Net Seller</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">Tidak ada transaksi lunas pada rentang tanggal ini.</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td class="text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                        <td class="fw-bold font-monospace"><?= esc($r['sub_order_number']) ?></td>
                        <td><?= esc($r['store_name']) ?></td>
                        <td><?= esc($r['buyer_name']) ?></td>
                        <td class="tabular-nums"><?= rupiah($r['total_amount']) ?></td>
                        <td class="text-nm-primary fw-semibold tabular-nums"><?= rupiah($r['commission_amount']) ?></td>
                        <td class="text-success fw-bold tabular-nums"><?= rupiah($r['seller_net_amount']) ?></td>
                        <td><?= status_badge($r['fulfillment_status']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

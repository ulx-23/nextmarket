<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<!-- Top Period Filter & Export Bar -->
<div class="nm-card p-3 px-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <form method="get" class="d-flex flex-wrap align-items-center gap-2 m-0">
        <span class="small fw-semibold text-muted"><i class="bi bi-calendar-range text-nm-primary me-1"></i>Periode Analitik:</span>
        <input type="date" name="start_date" value="<?= esc($startDate, 'attr') ?>" class="form-control form-control-sm" style="width: auto;">
        <span class="small text-muted">s/d</span>
        <input type="date" name="end_date" value="<?= esc($endDate, 'attr') ?>" class="form-control form-control-sm" style="width: auto;">
        <button type="submit" class="btn btn-nm-dark btn-sm px-3">Terapkan</button>
    </form>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('admin/reports/export/excel?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" class="btn btn-nm-ghost text-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i>Ekspor Excel
        </a>
        <a href="<?= base_url('admin/reports/export/pdf?start_date=' . urlencode($startDate) . '&end_date=' . urlencode($endDate)) ?>" class="btn btn-nm-ghost text-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i>Ekspor PDF
        </a>
    </div>
</div>

<!-- Executive Admin KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Total Nilai Transaksi (GMV)</div>
                <h4 class="fw-bolder text-nm-primary mb-1 tabular-nums"><?= rupiah($stats['gmv_transactions']) ?></h4>
                <small class="text-muted"><strong><?= (int) $stats['total_orders'] ?></strong> Total Pesanan</small>
            </div>
            <span class="nm-stat-icon bg-nm-primary-soft text-nm-primary"><i class="bi bi-currency-exchange"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Pendapatan Platform</div>
                <h4 class="fw-bolder text-success mb-1 tabular-nums"><?= rupiah($stats['marketplace_revenue']) ?></h4>
                <small class="text-muted">Komisi: <?= rupiah($stats['total_commissions']) ?></small>
            </div>
            <span class="nm-stat-icon bg-success-subtle text-success"><i class="bi bi-bank"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Ekosistem Pengguna</div>
                <h4 class="fw-bolder mb-1 tabular-nums"><?= (int) $stats['total_users'] ?></h4>
                <small class="text-muted"><?= (int) $stats['total_buyers'] ?> Pembeli • <?= (int) $stats['total_sellers'] ?> Seller</small>
            </div>
            <span class="nm-stat-icon bg-info-subtle text-info"><i class="bi bi-people"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Antrean Verifikasi</div>
                <h4 class="fw-bolder text-warning mb-1 tabular-nums"><?= (int) $stats['pending_sellers'] ?> Toko KYC</h4>
                <small class="text-muted"><?= (int) $stats['pending_orders'] ?> Order Aktif • <?= (int) $stats['total_products'] ?> Produk</small>
            </div>
            <span class="nm-stat-icon bg-warning-subtle text-warning"><i class="bi bi-patch-check"></i></span>
        </div>
    </div>
</div>

<!-- Analytics Charts Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="nm-card p-4 h-100">
            <div class="mb-3">
                <h6 class="fw-bold mb-0">Grafik GMV Penjualan & Pendapatan Komisi Harian</h6>
                <span class="small text-muted">Perbandingan nilai transaksi kotor dan pendapatan bersih marketplace.</span>
            </div>
            <canvas id="adminRevenueChart" height="115"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="nm-card p-4 h-100">
            <div class="mb-3">
                <h6 class="fw-bold mb-0">Distribusi Kategori Terlaris</h6>
                <span class="small text-muted">Berdasarkan unit produk terjual.</span>
            </div>
            <canvas id="adminCategoryChart" height="200"></canvas>
        </div>
    </div>
</div>

<!-- Operational Tables Row 1 -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="nm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                <h6 class="fw-bold mb-0">Transaksi Pesanan Terbaru</h6>
                <a href="<?= base_url('admin/orders') ?>" class="nm-section-link py-1 px-2" style="font-size: 0.78rem;">Semua Order &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr><th>Order</th><th>Pembeli</th><th>Total</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td class="fw-bold font-monospace"><?= esc($ro['order_number']) ?></td>
                                <td><?= esc($ro['buyer_name']) ?></td>
                                <td class="fw-bold tabular-nums"><?= rupiah($ro['grand_total']) ?></td>
                                <td><?= status_badge($ro['payment_status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="nm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                <h6 class="fw-bold mb-0">Mitra Seller & Pengajuan KYC</h6>
                <a href="<?= base_url('admin/sellers') ?>" class="nm-section-link py-1 px-2" style="font-size: 0.78rem;">Verifikasi KYC &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr><th>Nama Toko</th><th>Pemilik</th><th>Kota</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentSellers as $rs): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($rs['store_name']) ?></td>
                                <td><?= esc($rs['owner_name']) ?></td>
                                <td class="text-muted"><?= esc($rs['city']) ?></td>
                                <td><?= status_badge($rs['verification_status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Operational Tables Row 2 -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="nm-card p-4 h-100">
            <div class="pb-3 mb-3 border-bottom">
                <h6 class="fw-bold mb-0">Produk Terlaris Marketplace</h6>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead><tr><th>Produk</th><th>Toko</th><th class="text-end">Unit Terjual</th></tr></thead>
                    <tbody>
                        <?php foreach ($topProducts as $tp): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($tp['name']) ?></td>
                                <td class="text-muted"><?= esc($tp['store_name']) ?></td>
                                <td class="text-end fw-bold text-nm-primary tabular-nums"><?= (int) $tp['sold_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="nm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                <h6 class="fw-bold mb-0">Produk Terbaru Diunggah</h6>
                <a href="<?= base_url('admin/products') ?>" class="nm-section-link py-1 px-2" style="font-size: 0.78rem;">Moderasi &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead><tr><th>Produk</th><th>Kategori</th><th>Moderasi</th></tr></thead>
                    <tbody>
                        <?php foreach ($recentProducts as $rp): ?>
                            <tr>
                                <td class="fw-semibold text-truncate" style="max-width:220px;"><?= esc($rp['name']) ?></td>
                                <td class="text-muted"><?= esc($rp['category_name']) ?></td>
                                <td><?= status_badge($rp['moderation_status']) ?></td>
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
new Chart(document.getElementById('adminRevenueChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($dailyLabels) ?>,
        datasets: [
            { label: 'GMV Penjualan (Rp)', data: <?= json_encode($dailySales) ?>, backgroundColor: '#F4511E', borderRadius: 6 },
            { label: 'Pendapatan Komisi & Biaya (Rp)', data: <?= json_encode($dailyRev) ?>, backgroundColor: '#16A34A', borderRadius: 6 }
        ]
    },
    options: {
        responsive: true,
        scales: {
            y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
            x: { grid: { display: false } }
        }
    }
});

new Chart(document.getElementById('adminCategoryChart'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($topCats, 'name')) ?>,
        datasets: [{
            data: <?= json_encode(array_map('intval', array_column($topCats, 'total_sold'))) ?>,
            backgroundColor: ['#F4511E', '#172033', '#16A34A', '#0284C7', '#D97706', '#6366F1'],
            borderWidth: 2,
            borderColor: '#FFFFFF'
        }]
    },
    options: {
        responsive: true,
        cutout: '64%'
    }
});
</script>
<?= $this->endSection() ?>

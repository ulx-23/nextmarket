<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<!-- Verification Status Banner -->
<?php if ($store['verification_status'] !== 'approved'): ?>
    <div class="nm-card p-3 px-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="background-color: #FFFBEB; border-color: #FDE68A;">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <i class="bi bi-hourglass-split text-warning"></i>
                <strong class="small text-dark">Status Verifikasi KYC Toko:</strong>
                <?= status_badge($store['verification_status']) ?>
            </div>
            <div class="small text-secondary">Pengajuan toko Anda sedang ditinjau oleh Admin NEXTMARKET. Katalog produk akan otomatis tampil di pencarian publik segera setelah disetujui.</div>
            <?php if (! empty($store['verification_note'])): ?>
                <div class="small text-danger fw-medium mt-1">Catatan Admin: <?= esc($store['verification_note']) ?></div>
            <?php endif; ?>
        </div>
        <a href="<?= base_url('seller/settings') ?>" class="btn btn-nm-dark btn-sm px-3">Periksa Dokumen</a>
    </div>
<?php endif; ?>

<!-- Executive KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Saldo Tersedia</div>
                <h4 class="fw-bolder text-success mb-1 tabular-nums"><?= rupiah($balance['available_balance']) ?></h4>
                <small class="text-muted">Escrow Tertahan: <strong class="text-dark"><?= rupiah($balance['held_balance']) ?></strong></small>
            </div>
            <span class="nm-stat-icon bg-success-subtle text-success"><i class="bi bi-wallet2"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Pendapatan Bersih</div>
                <h4 class="fw-bolder mb-1 tabular-nums"><?= rupiah($balance['total_net_earned']) ?></h4>
                <small class="text-muted">Komisi Platform: <?= rupiah($balance['total_commission_paid']) ?></small>
            </div>
            <span class="nm-stat-icon bg-nm-primary-soft text-nm-primary"><i class="bi bi-graph-up-arrow"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Total Pesanan Masuk</div>
                <h4 class="fw-bolder mb-1 tabular-nums"><?= (int) $totalOrders ?></h4>
                <small class="text-warning fw-semibold"><i class="bi bi-clock-history me-1"></i><?= (int) $pendingOrders ?> Perlu Diproses</small>
            </div>
            <span class="nm-stat-icon bg-warning-subtle text-warning"><i class="bi bi-receipt-cutoff"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-start justify-content-between gap-2">
            <div>
                <div class="small text-muted fw-medium mb-1">Produk Aktif</div>
                <h4 class="fw-bolder mb-1 tabular-nums"><?= (int) $totalProducts ?></h4>
                <small class="text-muted">Rating Toko: <i class="bi bi-star-fill text-warning"></i> <strong class="text-dark"><?= number_format((float) $store['rating_avg'], 2) ?></strong></small>
            </div>
            <span class="nm-stat-icon bg-info-subtle text-info"><i class="bi bi-box-seam"></i></span>
        </div>
    </div>
</div>

<!-- Sales Analytics Chart & Low Stock Alerts -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="nm-card p-4 h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Tren Pendapatan Bersih (7 Hari Terakhir)</h6>
                    <span class="small text-muted">Akumulasi sub-order lunas setelah komisi marketplace.</span>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= base_url('seller/products/create') ?>" class="btn btn-nm-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Tambah Produk</a>
                    <a href="<?= base_url('store/' . esc($store['slug'], 'url')) ?>" target="_blank" class="btn btn-nm-ghost btn-sm">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Etalase
                    </a>
                </div>
            </div>
            <canvas id="sellerSalesChart" height="115"></canvas>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="nm-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Peringatan Stok Menipis</h6>
                <span class="nm-badge nm-badge-danger"><?= count($lowStockItems) ?></span>
            </div>
            <?php if (empty($lowStockItems)): ?>
                <div class="text-muted small py-5 text-center">
                    <i class="bi bi-check-circle text-success fs-3 d-block mb-2"></i>
                    Seluruh stok produk aman di atas batas minimum.
                </div>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <?php foreach ($lowStockItems as $ls): ?>
                        <div class="border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center small bg-light">
                            <div class="min-w-0 me-2">
                                <div class="fw-semibold text-dark text-truncate"><?= esc($ls['product_name']) ?></div>
                                <div class="text-muted font-monospace" style="font-size: 0.72rem;"><?= esc($ls['variant_name'] ?: $ls['product_sku']) ?></div>
                            </div>
                            <span class="nm-badge nm-badge-danger">Sisa <?= (int) $ls['stock'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Recent Orders & Best Selling Store Products -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="nm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                <h6 class="fw-bold mb-0">Pesanan Masuk Terbaru</h6>
                <a href="<?= base_url('seller/orders') ?>" class="nm-section-link py-1 px-2" style="font-size: 0.78rem;">Semua Pesanan &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr>
                            <th>Sub-Order</th>
                            <th>Penerima</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentOrders)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pesanan masuk.</td></tr>
                        <?php else: foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td class="fw-bold font-monospace"><?= esc($ro['sub_order_number']) ?></td>
                                <td><?= esc($ro['recipient_name']) ?></td>
                                <td class="fw-bold tabular-nums"><?= rupiah($ro['total_amount']) ?></td>
                                <td><?= status_badge($ro['fulfillment_status']) ?></td>
                                <td class="text-end"><a href="<?= base_url('seller/orders/' . esc($ro['sub_order_number'], 'url')) ?>" class="btn btn-nm-outline btn-sm py-1 px-2">Kelola</a></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="nm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                <h6 class="fw-bold mb-0">Produk Terlaris Toko</h6>
                <a href="<?= base_url('seller/products') ?>" class="small text-nm-primary fw-semibold">Kelola Katalog</a>
            </div>
            <div class="d-grid gap-3">
                <?php foreach ($topProducts as $tp): ?>
                    <div class="d-flex justify-content-between align-items-center small">
                        <div class="min-w-0 me-2">
                            <div class="fw-semibold text-dark text-truncate"><?= esc($tp['name']) ?></div>
                            <span class="text-nm-primary fw-bold tabular-nums"><?= rupiah(effective_price($tp)) ?></span>
                        </div>
                        <span class="nm-badge nm-badge-neutral"><?= (int) $tp['sold_count'] ?> Terjual</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
new Chart(document.getElementById('sellerSalesChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Pendapatan Bersih (Rp)',
            data: <?= json_encode($chartValues) ?>,
            borderColor: '#F4511E',
            backgroundColor: 'rgba(244, 81, 30, 0.10)',
            fill: true,
            tension: 0.35,
            borderWidth: 2.5,
            pointRadius: 4,
            pointBackgroundColor: '#F4511E'
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#F1F5F9' } },
            x: { grid: { display: false } }
        }
    }
});
</script>
<?= $this->endSection() ?>

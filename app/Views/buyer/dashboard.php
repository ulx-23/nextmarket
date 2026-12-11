<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<!-- Buyer KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Total Pesanan</div>
                <h4 class="fw-bolder mb-0 tabular-nums"><?= (int) $totalOrders ?></h4>
            </div>
            <span class="nm-stat-icon bg-light text-dark"><i class="bi bi-bag-check"></i></span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Pesanan Aktif</div>
                <h4 class="fw-bolder text-nm-primary mb-0 tabular-nums"><?= (int) $activeOrders ?></h4>
            </div>
            <span class="nm-stat-icon bg-nm-primary-soft text-nm-primary"><i class="bi bi-truck"></i></span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Wishlist</div>
                <h4 class="fw-bolder text-danger mb-0 tabular-nums"><?= (int) $wishlistCount ?></h4>
            </div>
            <span class="nm-stat-icon bg-danger-subtle text-danger"><i class="bi bi-heart"></i></span>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Notifikasi</div>
                <h4 class="fw-bolder text-info mb-0 tabular-nums"><?= (int) $unreadNotifs ?></h4>
            </div>
            <span class="nm-stat-icon bg-info-subtle text-info"><i class="bi bi-bell"></i></span>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="nm-card p-4">
    <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
        <div>
            <h5 class="fw-bold mb-0" style="font-size: 1.08rem;">Transaksi Pesanan Terbaru</h5>
            <span class="small text-muted">Pantau status pembayaran dan pengiriman pesanan terakhir Anda.</span>
        </div>
        <a href="<?= base_url('buyer/orders') ?>" class="nm-section-link">
            <span>Semua Pesanan</span>
            <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Tanggal</th>
                    <th>Total Bayar</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentOrders)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-bag fs-2 d-block mb-2"></i>
                            Belum ada riwayat pesanan. <a href="<?= base_url('products') ?>" class="text-nm-primary fw-semibold">Mulai belanja sekarang &rarr;</a>
                        </td>
                    </tr>
                <?php else: foreach ($recentOrders as $o): ?>
                    <tr>
                        <td class="fw-bold font-monospace">#<?= esc($o['order_number']) ?></td>
                        <td class="text-muted"><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                        <td class="fw-bold text-nm-primary tabular-nums"><?= rupiah($o['grand_total']) ?></td>
                        <td><?= status_badge($o['payment_status']) ?></td>
                        <td><?= status_badge($o['order_status']) ?></td>
                        <td class="text-end">
                            <a href="<?= base_url('buyer/orders/' . esc($o['order_number'], 'url')) ?>" class="btn btn-nm-outline btn-sm py-1 px-3">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

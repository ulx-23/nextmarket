<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4 mb-4">
    <div class="d-flex flex-wrap gap-2 pb-3 mb-3 border-bottom">
        <?php foreach (['' => 'Semua Order', 'awaiting_payment' => 'Belum Bayar', 'processing' => 'Diproses', 'shipped' => 'Dikirim', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $k => $lbl): ?>
            <a href="<?= base_url('admin/orders' . ($k ? '?status=' . $k : '')) ?>"
               class="btn btn-sm rounded-pill px-3 <?= $activeStatus === $k ? 'btn-nm-primary' : 'btn-nm-ghost' ?>"><?= esc($lbl) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>No. Order</th><th>Pembeli</th><th>Kanal Bayar</th><th>Total Bayar</th><th>Status Bayar</th><th>Status Order</th><th>Waktu</th></tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td class="fw-bold font-monospace"><?= esc($o['order_number']) ?></td>
                        <td><?= esc($o['buyer_name']) ?></td>
                        <td><code><?= esc(($o['gateway'] ?? '-') . ' / ' . ($o['payment_channel'] ?: 'pending')) ?></code></td>
                        <td class="fw-bold text-nm-primary tabular-nums"><?= rupiah($o['grand_total']) ?></td>
                        <td><?= status_badge($o['payment_status']) ?></td>
                        <td><?= status_badge($o['order_status']) ?></td>
                        <td class="text-muted"><?= date('d M Y H:i', strtotime($o['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="nm-card p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-truck text-nm-primary me-2"></i>Monitoring Pengiriman & Nomor Resi Sub-Order</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>Sub-Order</th><th>Toko Asal</th><th>Rute Pengiriman</th><th>Kurir</th><th>No. Resi</th><th>Status</th></tr>
            </thead>
            <tbody>
                <?php foreach ($shipments as $s): ?>
                    <tr>
                        <td class="fw-semibold font-monospace"><?= esc($s['sub_order_number']) ?></td>
                        <td><?= esc($s['store_name']) ?></td>
                        <td><?= esc($s['origin_city'] . ' → ' . $s['destination_city']) ?></td>
                        <td><?= esc($s['courier_name'] . ' ' . $s['service_code']) ?></td>
                        <td><code class="text-dark fw-semibold"><?= esc($s['tracking_number'] ?: '-') ?></code></td>
                        <td><?= status_badge($s['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

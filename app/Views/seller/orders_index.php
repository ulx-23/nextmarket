<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap gap-2 pb-3 mb-4 border-bottom">
        <?php
        $tabs = [
            ''                     => 'Semua Pesanan',
            'pending_confirmation' => 'Perlu Konfirmasi',
            'packed'               => 'Dikemas',
            'shipped'              => 'Dikirim',
            'completed'            => 'Selesai',
            'refunded'             => 'Refund',
        ];
        foreach ($tabs as $key => $label):
        ?>
            <a href="<?= base_url('seller/orders' . ($key ? '?status=' . $key : '')) ?>"
               class="btn btn-sm rounded-pill px-3 <?= $activeStatus === $key ? 'btn-nm-primary' : 'btn-nm-ghost' ?>">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr>
                    <th>No. Sub-Order</th>
                    <th>Penerima & Kota</th>
                    <th>Ekspedisi & Resi</th>
                    <th>Pendapatan Bersih</th>
                    <th>Pembayaran</th>
                    <th>Pengiriman</th>
                    <th>Escrow</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($subOrders)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-5">Tidak ada pesanan pada filter status ini.</td></tr>
                <?php else: foreach ($subOrders as $so): ?>
                    <tr>
                        <td>
                            <div class="fw-bold font-monospace"><?= esc($so['sub_order_number']) ?></div>
                            <small class="text-muted"><?= date('d M Y H:i', strtotime($so['created_at'])) ?></small>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark"><?= esc($so['recipient_name']) ?></div>
                            <small class="text-muted"><i class="bi bi-geo-alt"></i> <?= esc($so['shipping_city']) ?></small>
                        </td>
                        <td>
                            <div><?= esc($so['courier_name'] . ' ' . $so['service_code']) ?></div>
                            <small class="text-nm-primary fw-semibold font-monospace"><?= esc($so['tracking_number'] ?: 'Belum input resi') ?></small>
                        </td>
                        <td class="fw-bold text-success tabular-nums"><?= rupiah($so['seller_net_amount']) ?></td>
                        <td><?= status_badge($so['payment_status']) ?></td>
                        <td><?= status_badge($so['fulfillment_status']) ?></td>
                        <td><?= status_badge($so['escrow_status']) ?></td>
                        <td class="text-end">
                            <a href="<?= base_url('seller/orders/' . esc($so['sub_order_number'], 'url')) ?>" class="btn btn-nm-primary btn-sm px-3">Kelola</a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

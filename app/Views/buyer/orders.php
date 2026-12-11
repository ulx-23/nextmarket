<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h5 class="fw-bold mb-0">Riwayat Pesanan & Pembayaran</h5>
        <a href="<?= base_url('products') ?>" class="btn btn-nm-ghost btn-sm"><i class="bi bi-bag-plus me-1"></i>Belanja Lagi</a>
    </div>

    <!-- Status Filter Pills -->
    <div class="d-flex flex-wrap gap-2 pb-3 mb-4 border-bottom">
        <?php
        $tabs = [
            ''                 => 'Semua',
            'awaiting_payment' => 'Belum Bayar',
            'processing'       => 'Diproses',
            'shipped'          => 'Dikirim',
            'completed'        => 'Selesai',
            'cancelled'        => 'Dibatalkan',
        ];
        foreach ($tabs as $k => $lbl):
        ?>
            <a href="<?= base_url('buyer/orders' . ($k ? '?status=' . $k : '')) ?>"
               class="btn btn-sm rounded-pill px-3 <?= $activeStatus === $k ? 'btn-nm-primary' : 'btn-nm-ghost' ?>">
                <?= esc($lbl) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($orders)): ?>
        <div class="text-center py-5 text-muted small">
            <i class="bi bi-inbox fs-1 d-block mb-2"></i>
            Tidak ada pesanan pada status ini.
        </div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($orders as $o): ?>
                <div class="border rounded-4 p-3 px-4 bg-white">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="fw-bold font-monospace">#<?= esc($o['order_number']) ?></span>
                                <?= status_badge($o['payment_status']) ?>
                                <?= status_badge($o['order_status']) ?>
                            </div>
                            <div class="small text-muted">
                                <i class="bi bi-calendar3 me-1"></i><?= date('d M Y H:i', strtotime($o['created_at'])) ?> •
                                <i class="bi bi-person me-1"></i>Penerima: <strong><?= esc($o['recipient_name']) ?></strong>
                            </div>
                        </div>

                        <div class="text-md-end ms-auto">
                            <div class="small text-muted">Total Tagihan</div>
                            <div class="fs-6 fw-bolder text-nm-primary tabular-nums mb-2"><?= rupiah($o['grand_total']) ?></div>
                            <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                                <?php if ($o['payment_status'] === 'unpaid'): ?>
                                    <a href="<?= base_url('checkout/payment/' . esc($o['order_number'], 'url')) ?>" class="btn btn-nm-primary btn-sm px-3">
                                        <i class="bi bi-credit-card me-1"></i>Bayar Sekarang
                                    </a>
                                <?php endif; ?>
                                <a href="<?= base_url('buyer/orders/' . esc($o['order_number'], 'url')) ?>" class="btn btn-nm-outline btn-sm px-3">
                                    Detail & Lacak
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="nm-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <a href="<?= base_url('seller/orders') ?>" class="btn btn-nm-ghost btn-sm py-0 px-2"><i class="bi bi-arrow-left"></i></a>
                        <h5 class="fw-bolder mb-0 font-monospace">Sub-Order #<?= esc($sub['sub_order_number']) ?></h5>
                    </div>
                    <span class="small text-muted">Induk Order: <?= esc($sub['order_number']) ?> • Dibuat <?= date('d M Y H:i', strtotime($sub['created_at'])) ?></span>
                </div>
                <div class="d-flex gap-2">
                    <?= status_badge($sub['payment_status']) ?>
                    <?= status_badge($sub['fulfillment_status']) ?>
                </div>
            </div>

            <!-- Fulfillment Workflow Box -->
            <?php if ($sub['payment_status'] === 'paid'): ?>
                <div class="rounded-4 p-3 px-4 mb-4 border" style="background-color: var(--nm-primary-soft); border-color: var(--nm-primary-border) !important;">
                    <h6 class="fw-bold mb-2"><i class="bi bi-truck text-nm-primary me-2"></i>Pemrosesan & Pengiriman Paket</h6>

                    <?php if ($sub['fulfillment_status'] === 'pending_confirmation'): ?>
                        <form action="<?= base_url('seller/orders/' . esc($sub['sub_order_number'], 'url') . '/confirm') ?>" method="post" class="mb-2">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-nm-primary btn-sm px-3">
                                <i class="bi bi-box-seam me-1"></i>Konfirmasi & Kemas Pesanan
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if (in_array($sub['fulfillment_status'], ['pending_confirmation', 'packed'], true)): ?>
                        <form action="<?= base_url('seller/orders/' . esc($sub['sub_order_number'], 'url') . '/ship') ?>" method="post" class="d-flex flex-wrap flex-sm-nowrap gap-2 mt-2">
                            <?= csrf_field() ?>
                            <input type="text" name="tracking_number" class="form-control form-control-sm bg-white" placeholder="Masukkan Nomor Resi Kurir (Contoh: JNE99182301)" required>
                            <button type="submit" class="btn btn-nm-dark btn-sm px-3 text-nowrap">Input Resi & Kirim</button>
                        </form>
                    <?php endif; ?>

                    <?php if ($sub['fulfillment_status'] === 'shipped'): ?>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <span class="small">Paket dalam perjalanan dengan No. Resi: <strong class="font-monospace"><?= esc($shipment['tracking_number'] ?? '-') ?></strong></span>
                            <form action="<?= base_url('seller/orders/' . esc($sub['sub_order_number'], 'url') . '/deliver') ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-success btn-sm">Simulasikan Paket Tiba (Kurir)</button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if ($sub['fulfillment_status'] === 'delivered'): ?>
                        <div class="small text-secondary">Paket telah tiba di alamat pembeli. Menunggu konfirmasi selesai dari pembeli untuk pencairan dana Escrow.</div>
                    <?php endif; ?>

                    <?php if ($sub['fulfillment_status'] === 'completed'): ?>
                        <div class="small text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Transaksi selesai! Dana bersih <?= rupiah($sub['seller_net_amount']) ?> telah dicairkan ke Saldo Tersedia Anda.</div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Ordered Items -->
            <h6 class="fw-bold mb-3">Rincian Produk Dipesan</h6>
            <div class="d-grid gap-3 mb-4">
                <?php foreach ($items as $it): ?>
                    <div class="d-flex align-items-center gap-3 border-bottom pb-3">
                        <img src="<?= esc(media_url($it['product_image'], 'product', $it['product_name']), 'attr') ?>" alt="" width="58" height="58" class="rounded-3 border object-fit-cover bg-light">
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold small text-dark text-truncate"><?= esc($it['product_name']) ?></div>
                            <div class="text-muted small"><?= esc($it['variant_label'] ?: ('SKU: ' . $it['sku'])) ?></div>
                            <div class="small text-muted"><?= (int) $it['quantity'] ?> x <?= rupiah($it['unit_price']) ?></div>
                        </div>
                        <div class="fw-bold tabular-nums"><?= rupiah($it['subtotal']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Financial Calculation -->
            <div class="bg-light border rounded-3 p-3 small">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal Produk</span><span class="tabular-nums"><?= rupiah($sub['subtotal']) ?></span></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Ongkos Kirim</span><span class="tabular-nums"><?= rupiah($sub['shipping_cost']) ?></span></div>
                <?php if ((float) $sub['store_discount'] > 0): ?>
                    <div class="d-flex justify-content-between mb-1 text-danger"><span>Diskon Voucher Toko</span><span class="tabular-nums">- <?= rupiah($sub['store_discount']) ?></span></div>
                <?php endif; ?>
                <div class="d-flex justify-content-between mb-1 text-muted"><span>Komisi Marketplace (<?= esc($sub['commission_rate']) ?>%)</span><span class="tabular-nums">- <?= rupiah($sub['commission_amount']) ?></span></div>
                <hr class="my-2">
                <div class="d-flex justify-content-between fw-bolder fs-6 text-success">
                    <span>Pendapatan Bersih Seller</span>
                    <span class="tabular-nums"><?= rupiah($sub['seller_net_amount']) ?></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Sidebar: Shipping Address & Tracking -->
    <div class="col-lg-4">
        <div class="nm-card p-4 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-geo-alt-fill text-nm-primary me-1"></i>Tujuan Pengiriman</h6>
            <div class="small">
                <div class="fw-bold text-dark"><?= esc($sub['recipient_name']) ?></div>
                <div class="text-muted mb-2"><?= esc($sub['recipient_phone']) ?></div>
                <div class="text-secondary"><?= esc($sub['shipping_address']) ?></div>
                <div class="text-secondary"><?= esc($sub['shipping_city'] . ', ' . $sub['shipping_province'] . ' ' . $sub['shipping_postal_code']) ?></div>
                <?php if (! empty($sub['buyer_note'])): ?>
                    <div class="rounded-3 p-2 px-3 mt-3 bg-warning-subtle text-dark border border-warning-subtle small">
                        <strong>Catatan Pembeli:</strong> <?= esc($sub['buyer_note']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($shipment): ?>
            <div class="nm-card p-4">
                <h6 class="fw-bold mb-2"><i class="bi bi-clock-history text-nm-primary me-1"></i>Log Pengiriman</h6>
                <div class="small text-muted mb-3">
                    <?= esc($shipment['courier_name'] . ' — ' . $shipment['service_code']) ?>
                    <?php if ($shipment['tracking_number']): ?>
                        <div>Resi: <strong class="text-dark font-monospace"><?= esc($shipment['tracking_number']) ?></strong></div>
                    <?php endif; ?>
                </div>
                <?php $events = json_decode($shipment['tracking_history'] ?? '[]', true) ?: []; ?>
                <div class="nm-timeline small">
                    <?php foreach ($events as $ev): ?>
                        <div class="nm-timeline-item">
                            <span class="nm-timeline-dot"></span>
                            <div class="fw-semibold text-dark"><?= esc($ev['title'] ?? '') ?></div>
                            <div class="text-muted" style="font-size: 0.75rem;"><?= esc(($ev['location'] ?? '') . ' • ' . ($ev['timestamp'] ?? '')) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

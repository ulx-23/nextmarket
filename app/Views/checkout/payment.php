<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$payment = $order['payment'] ?? [];
?>
<div class="container">
    <!-- Checkout Progress Stepper -->
    <div class="nm-card p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h1 class="fw-bolder mb-0" style="font-size: 1.3rem;">
            <i class="bi bi-credit-card-2-front text-nm-primary me-2"></i>Pembayaran Pesanan
        </h1>
        <div class="nm-stepper">
            <div class="nm-step done"><span class="nm-step-num"><i class="bi bi-check2"></i></span><span>Keranjang</span></div>
            <div class="nm-step-line"></div>
            <div class="nm-step done"><span class="nm-step-num"><i class="bi bi-check2"></i></span><span>Checkout</span></div>
            <div class="nm-step-line"></div>
            <div class="nm-step active"><span class="nm-step-num">3</span><span>Pembayaran</span></div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="nm-card p-4 p-md-5 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
                    <div>
                        <span class="small text-muted d-block">Nomor Tagihan Pesanan</span>
                        <h4 class="fw-bolder mb-0 font-monospace">#<?= esc($order['order_number']) ?></h4>
                    </div>
                    <div><?= status_badge($order['payment_status']) ?></div>
                </div>

                <!-- Grand Total Highlight Panel -->
                <div class="rounded-4 p-4 text-center mb-4 border" style="background-color: var(--nm-primary-soft); border-color: var(--nm-primary-border) !important;">
                    <div class="small text-muted mb-1">Total Pembayaran</div>
                    <h2 class="fw-bolder text-nm-primary mb-2 tabular-nums" style="font-size: 2rem;"><?= rupiah($order['grand_total']) ?></h2>
                    <div class="small text-muted d-flex flex-wrap justify-content-center gap-2">
                        <span>Token: <code class="text-dark"><?= esc($payment['snap_token'] ?? '-') ?></code></span>
                        <?php if (! empty($payment['expired_at'])): ?>
                            <span>•</span>
                            <span>Batas Waktu: <strong class="text-dark"><?= date('d M Y H:i', strtotime($payment['expired_at'])) ?> WIB</strong></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($order['payment_status'] === 'unpaid'): ?>
                    <?php if ($isLiveMidtrans): ?>
                        <div class="text-center mb-4">
                            <button id="btnMidtransSnap" class="btn btn-nm-primary px-5 py-3">
                                <i class="bi bi-shield-lock-fill me-2"></i>Bayar Sekarang via Midtrans Snap
                            </button>
                        </div>
                        <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?= esc($clientKey, 'attr') ?>"></script>
                        <script>
                        document.getElementById('btnMidtransSnap')?.addEventListener('click', function () {
                            window.snap.pay('<?= esc($payment['snap_token'] ?? '', 'js') ?>', {
                                onSuccess: function () { window.location.href = '<?= base_url('buyer/orders/' . esc($order['order_number'], 'url')) ?>'; },
                                onPending: function () { window.location.reload(); },
                                onError: function () { NextMarket.showToast('Pembayaran gagal diproses.', 'danger'); }
                            });
                        });
                        </script>
                    <?php else: ?>
                        <!-- Development Midtrans Sandbox Webhook Simulator -->
                        <div class="border rounded-4 p-4 mb-4 bg-light" style="border-color: #FDE68A !important;">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <span class="nm-badge nm-badge-warning">SANDBOX SIMULATOR</span>
                                <strong class="small text-dark">Midtrans SHA-512 Webhook Payment Simulator</strong>
                            </div>
                            <p class="small text-muted mb-3">
                                Kredensial live Midtrans belum diisi pada <code>.env</code>. Pilih kanal dan status pembayaran di bawah ini untuk menjalankan verifikasi tanda tangan webhook <strong>SHA-512</strong> serta pencatatan dana <strong>Escrow</strong> secara nyata di backend.
                            </p>
                            <form action="<?= base_url('checkout/payment/' . esc($order['order_number'], 'url') . '/simulate') ?>" method="post">
                                <?= csrf_field() ?>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Metode Pembayaran</label>
                                        <select name="sim_channel" class="form-select form-select-sm bg-white">
                                            <option value="bca_va">BCA Virtual Account</option>
                                            <option value="mandiri_echannel">Mandiri Bill Payment</option>
                                            <option value="qris">QRIS / GoPay</option>
                                            <option value="credit_card">Kartu Kredit 3DS</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Simulasi Status Transaksi</label>
                                        <select name="sim_status" class="form-select form-select-sm bg-white">
                                            <option value="settlement">Settlement (Pembayaran Berhasil)</option>
                                            <option value="pending">Pending (Menunggu Transfer)</option>
                                            <option value="expire">Expire (Kedaluwarsa — Kembalikan Stok)</option>
                                            <option value="cancel">Cancel (Dibatalkan — Kembalikan Stok)</option>
                                            <option value="deny">Deny (Ditolak Sistem Fraud)</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-nm-primary w-100 py-2">
                                    <i class="bi bi-check2-circle me-1"></i>Konfirmasi & Verifikasi Pembayaran Sekarang
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Multi-Seller Sub-Orders Breakdown -->
                <h6 class="fw-bold mb-3">Rincian Paket per Toko (<?= count($order['sub_orders']) ?> Paket)</h6>
                <div class="d-grid gap-3">
                    <?php foreach ($order['sub_orders'] as $sub): ?>
                        <div class="border rounded-3 p-3 small">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 fw-bold pb-2 mb-2 border-bottom">
                                <span><i class="bi bi-shop text-nm-primary me-1"></i><?= esc($sub['store_name']) ?> <span class="text-muted fw-normal">(#<?= esc($sub['sub_order_number']) ?>)</span></span>
                                <?= status_badge($sub['fulfillment_status']) ?>
                            </div>
                            <?php foreach ($sub['items'] as $it): ?>
                                <div class="d-flex justify-content-between text-muted mb-1">
                                    <span><?= esc($it['product_name']) ?> (x<?= (int) $it['quantity'] ?>)</span>
                                    <span class="tabular-nums text-dark"><?= rupiah($it['subtotal']) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="d-flex justify-content-between pt-2 mt-2 border-top">
                                <span class="text-muted">Ongkos Kirim (<?= esc($sub['shipment']['courier_name'] ?? '-') ?>)</span>
                                <span class="tabular-nums fw-medium"><?= rupiah($sub['shipping_cost']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 pt-3 border-top">
                    <a href="<?= base_url('buyer/orders') ?>" class="btn btn-nm-ghost btn-sm px-3 py-2">
                        <i class="bi bi-list-ul me-1"></i>Daftar Pesanan Saya
                    </a>
                    <a href="<?= base_url('buyer/orders/' . esc($order['order_number'], 'url')) ?>" class="btn btn-nm-outline btn-sm px-3 py-2">
                        Lihat Detail & Lacak Pengiriman <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

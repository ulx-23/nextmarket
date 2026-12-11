<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<!-- Order Summary Header -->
<div class="nm-card p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <a href="<?= base_url('buyer/orders') ?>" class="btn btn-nm-ghost btn-sm py-0 px-2"><i class="bi bi-arrow-left"></i></a>
                <h5 class="fw-bolder mb-0 font-monospace">Pesanan #<?= esc($order['order_number']) ?></h5>
            </div>
            <span class="small text-muted">Dibuat pada <?= date('d M Y H:i', strtotime($order['created_at'])) ?> WIB</span>
        </div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <?= status_badge($order['payment_status']) ?>
            <?= status_badge($order['order_status']) ?>
            <?php if ($order['payment_status'] === 'unpaid'): ?>
                <a href="<?= base_url('checkout/payment/' . esc($order['order_number'], 'url')) ?>" class="btn btn-nm-primary btn-sm px-3">Bayar Sekarang</a>
                <form action="<?= base_url('buyer/orders/' . esc($order['order_number'], 'url') . '/cancel') ?>" method="post" class="m-0" data-confirm="Batalkan pesanan ini dan kembalikan stok produk?">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-danger btn-sm">Batalkan</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3 small">
        <div class="col-md-7">
            <div class="fw-bold mb-1"><i class="bi bi-geo-alt-fill text-nm-primary me-1"></i>Alamat Pengiriman</div>
            <div class="fw-semibold text-dark"><?= esc($order['recipient_name']) ?> <span class="text-muted fw-normal">(<?= esc($order['recipient_phone']) ?>)</span></div>
            <div class="text-muted mt-1"><?= esc($order['shipping_address']) ?>, <?= esc($order['shipping_city'] . ', ' . $order['shipping_province'] . ' ' . $order['shipping_postal_code']) ?></div>
        </div>
        <div class="col-md-5">
            <div class="bg-light border rounded-3 p-3">
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal Produk</span><span class="tabular-nums"><?= rupiah($order['subtotal_products']) ?></span></div>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Total Ongkos Kirim</span><span class="tabular-nums"><?= rupiah($order['total_shipping']) ?></span></div>
                <?php $totDisc = (float) $order['marketplace_discount'] + (float) $order['store_discount_total'] + (float) $order['shipping_discount']; ?>
                <?php if ($totDisc > 0): ?>
                    <div class="d-flex justify-content-between mb-1 text-success fw-medium"><span>Total Potongan Voucher</span><span class="tabular-nums">- <?= rupiah($totDisc) ?></span></div>
                <?php endif; ?>
                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Biaya Layanan</span><span class="tabular-nums"><?= rupiah($order['service_fee']) ?></span></div>
                <div class="d-flex justify-content-between fw-bolder text-nm-primary border-top pt-2 mt-2">
                    <span>Total Pembayaran</span><span class="tabular-nums"><?= rupiah($order['grand_total']) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Per-Seller Sub-Orders, Tracking, Escrow Release, Reviews & Dispute -->
<?php foreach ($order['sub_orders'] as $sub): ?>
    <div class="nm-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-2">
                <a href="<?= base_url('store/' . esc($sub['store_slug'], 'url')) ?>" class="fw-bold text-dark">
                    <i class="bi bi-shop text-nm-primary me-1"></i><?= esc($sub['store_name']) ?>
                </a>
                <i class="bi bi-patch-check-fill text-success small"></i>
                <span class="small text-muted font-monospace">#<?= esc($sub['sub_order_number']) ?></span>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <?= status_badge($sub['fulfillment_status']) ?>
                <?= status_badge($sub['escrow_status']) ?>

                <?php if (in_array($sub['fulfillment_status'], ['shipped', 'delivered'], true)): ?>
                    <form action="<?= base_url('buyer/sub-orders/' . (int) $sub['id'] . '/complete') ?>" method="post" class="m-0" data-confirm="Konfirmasi bahwa barang telah diterima dalam kondisi baik? Dana Escrow akan dicairkan ke penjual.">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success btn-sm fw-semibold">
                            <i class="bi bi-check2-all me-1"></i>Pesanan Diterima
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($order['payment_status'] === 'paid' && ! in_array($sub['fulfillment_status'], ['refunded', 'cancelled'], true) && empty($sub['refund'])): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="openDisputeModal(<?= (int) $sub['id'] ?>, '<?= esc($sub['sub_order_number'], 'js') ?>')">
                        Komplain / Refund
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Ordered Products + Review Button -->
        <div class="d-grid gap-3 mb-3">
            <?php foreach ($sub['items'] as $it): ?>
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <img src="<?= esc(media_url($it['product_image'], 'product', $it['product_name']), 'attr') ?>" alt="" width="62" height="62" class="rounded-3 border object-fit-cover bg-light">
                    <div class="flex-grow-1 min-w-0">
                        <a href="<?= base_url('product/' . esc($it['product_slug'], 'url')) ?>" class="fw-semibold small text-dark d-block text-truncate"><?= esc($it['product_name']) ?></a>
                        <?php if ($it['variant_label']): ?><div class="text-muted" style="font-size: 0.75rem;">Variasi: <?= esc($it['variant_label']) ?></div><?php endif; ?>
                        <div class="small text-muted"><?= (int) $it['quantity'] ?> x <?= rupiah($it['unit_price']) ?></div>
                    </div>
                    <div class="text-end ms-auto">
                        <div class="fw-bold small tabular-nums mb-1"><?= rupiah($it['subtotal']) ?></div>
                        <?php if ($sub['fulfillment_status'] === 'completed' && (int) $it['is_reviewed'] === 0): ?>
                            <button type="button" class="btn btn-nm-primary btn-sm py-1 px-2" style="font-size: 0.75rem;" onclick="openReviewModal(<?= (int) $it['id'] ?>, '<?= esc($it['product_name'], 'js') ?>')">
                                <i class="bi bi-star-fill me-1"></i>Beri Ulasan
                            </button>
                        <?php elseif ((int) $it['is_reviewed'] === 1): ?>
                            <span class="nm-badge nm-badge-success">Sudah Diulas</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Shipment Tracking Timeline -->
        <?php if (! empty($sub['shipment'])): $sh = $sub['shipment']; ?>
            <div class="bg-light border rounded-3 p-3 small">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-3 border-bottom">
                    <span><i class="bi bi-truck text-nm-primary me-1"></i><strong>Ekspedisi:</strong> <?= esc($sh['courier_name'] . ' — ' . $sh['service_code']) ?> (<?= esc($sh['etd_days']) ?>)</span>
                    <span><strong>No. Resi:</strong> <code class="fs-6 text-nm-primary fw-bold"><?= esc($sh['tracking_number'] ?: 'Menunggu Pengiriman') ?></code></span>
                </div>
                <?php $events = json_decode($sh['tracking_history'] ?? '[]', true) ?: []; ?>
                <div class="nm-timeline">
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
<?php endforeach; ?>

<!-- Verified Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('buyer/reviews/submit') ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="order_item_id" id="revOrderItemId">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="bi bi-star-fill text-warning me-1"></i>Tulis Ulasan Pembelian Terverifikasi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="revProductName" class="fw-semibold small text-nm-primary mb-3"></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Penilaian Produk</label>
                    <select name="rating" class="form-select">
                        <option value="5">★★★★★ (5 - Sangat Puas)</option>
                        <option value="4">★★★★☆ (4 - Puas)</option>
                        <option value="3">★★★☆☆ (3 - Cukup)</option>
                        <option value="2">★★☆☆☆ (2 - Kurang)</option>
                        <option value="1">★☆☆☆☆ (1 - Tidak Sesuai)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pengalaman Belanja Anda</label>
                    <textarea name="comment" rows="3" class="form-control" placeholder="Bagikan pendapat Anda mengenai kualitas produk, kemasan, dan pengiriman..." required></textarea>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Unggah Foto Produk (Opsional)</label>
                    <input type="file" name="review_image" accept="image/*" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-nm-ghost btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-nm-primary btn-sm px-4">Kirim Ulasan</button>
            </div>
        </form>
    </div>
</div>

<!-- Dispute (Refund / Complaint) Modal -->
<div class="modal fade" id="disputeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('buyer/disputes/submit') ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="sub_order_id" id="dispSubOrderId">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-diamond text-danger me-1"></i>Ajukan Komplain / Pengembalian Dana</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="dispSubLabel" class="small fw-bold text-danger mb-3"></div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Pengajuan</label>
                    <select name="dispute_type" class="form-select">
                        <option value="refund">Pengajuan Refund Pengembalian Dana (Escrow)</option>
                        <option value="complaint">Tiket Komplain Mediasi Pesanan</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alasan Utama</label>
                    <select name="reason" class="form-select">
                        <option value="Barang rusak / cacat produksi">Barang rusak / cacat produksi</option>
                        <option value="Produk tidak sesuai deskripsi / variasi">Produk tidak sesuai deskripsi / variasi</option>
                        <option value="Jumlah item kurang">Jumlah item kurang</option>
                        <option value="Kendala keterlambatan pengiriman">Kendala keterlambatan pengiriman</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kronologi Lengkap</label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Jelaskan kendala secara rinci..." required></textarea>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Bukti Foto Unboxing (Opsional)</label>
                    <input type="file" name="evidence_image" accept="image/*" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-nm-ghost btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm px-4">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openReviewModal(itemId, prodName) {
    document.getElementById('revOrderItemId').value = itemId;
    document.getElementById('revProductName').textContent = prodName;
    new bootstrap.Modal(document.getElementById('reviewModal')).show();
}
function openDisputeModal(subId, subNum) {
    document.getElementById('dispSubOrderId').value = subId;
    document.getElementById('dispSubLabel').textContent = 'Sub-Order #' + subNum;
    new bootstrap.Modal(document.getElementById('disputeModal')).show();
}
</script>
<?= $this->endSection() ?>

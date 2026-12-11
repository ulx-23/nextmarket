<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container">
    <!-- Checkout Progress Stepper -->
    <div class="nm-card p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h1 class="fw-bolder mb-0" style="font-size: 1.3rem;">
            <i class="bi bi-shield-check text-nm-primary me-2"></i>Checkout Pengiriman & Voucher
        </h1>
        <div class="nm-stepper">
            <div class="nm-step done"><span class="nm-step-num"><i class="bi bi-check2"></i></span><span>Keranjang</span></div>
            <div class="nm-step-line"></div>
            <div class="nm-step active"><span class="nm-step-num">2</span><span>Checkout</span></div>
            <div class="nm-step-line"></div>
            <div class="nm-step"><span class="nm-step-num">3</span><span>Pembayaran</span></div>
        </div>
    </div>

    <form action="<?= base_url('checkout/place') ?>" method="post" id="nmCheckoutForm">
        <?= csrf_field() ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <!-- 1. Shipping Address Selection -->
                <div class="nm-card p-4 mb-4" style="border-top: 3px solid var(--nm-primary);">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h6 class="fw-bold mb-0"><i class="bi bi-geo-alt-fill text-nm-primary me-2"></i>Alamat Tujuan Pengiriman</h6>
                        <button type="button" class="btn btn-nm-outline btn-sm" data-bs-toggle="modal" data-bs-target="#addAddressModal">
                            <i class="bi bi-plus-lg me-1"></i>Tambah Alamat Baru
                        </button>
                    </div>

                    <?php if (empty($addresses)): ?>
                        <div class="alert alert-warning small mb-0 rounded-3">
                            <i class="bi bi-exclamation-triangle me-1"></i>Anda belum memiliki alamat pengiriman. Klik <strong>Tambah Alamat Baru</strong> untuk melanjutkan pesanan.
                        </div>
                    <?php else: ?>
                        <select name="address_id" class="form-select mb-3" onchange="window.location.href='<?= base_url('checkout') ?>?address_id=' + this.value" required>
                            <?php foreach ($addresses as $addr): ?>
                                <option value="<?= (int) $addr['id'] ?>" <?= ($activeAddress['id'] ?? 0) == $addr['id'] ? 'selected' : '' ?>>
                                    [<?= esc($addr['label']) ?>] <?= esc($addr['recipient_name']) ?> (<?= esc($addr['phone']) ?>) — <?= esc($addr['city'] . ', ' . $addr['province']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($activeAddress): ?>
                            <div class="rounded-3 p-3 bg-light border small">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-dark"><?= esc($activeAddress['label']) ?></span>
                                    <strong><?= esc($activeAddress['recipient_name']) ?></strong>
                                    <span class="text-muted">• <?= esc($activeAddress['phone']) ?></span>
                                </div>
                                <div class="text-muted">
                                    <?= esc($activeAddress['full_address']) ?>, <?= esc($activeAddress['city']) ?>, <?= esc($activeAddress['province']) ?> <?= esc($activeAddress['postal_code']) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- 2. Per-Seller Sub-Order Packages -->
                <?php $pkgIdx = 1; foreach ($groups as $storeId => $g): ?>
                    <div class="nm-card p-4 mb-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-nm-primary-soft text-nm-primary">Paket <?= $pkgIdx++ ?></span>
                                <span class="fw-bold"><i class="bi bi-shop text-nm-primary me-1"></i><?= esc($g['store_name']) ?></span>
                                <i class="bi bi-patch-check-fill text-success small"></i>
                            </div>
                            <span class="small text-muted">
                                <i class="bi bi-geo-alt"></i> <?= esc($g['store_city']) ?> • Berat <?= (int) $g['total_weight'] ?>g
                            </span>
                        </div>

                        <div class="d-grid gap-3 mb-3">
                            <?php foreach ($g['items'] as $it): ?>
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= esc(media_url($it['primary_image'], 'product', $it['product_name']), 'attr') ?>" alt="" width="58" height="58" class="rounded-3 border object-fit-cover bg-light">
                                    <div class="flex-grow-1 min-w-0">
                                        <div class="fw-semibold small text-truncate"><?= esc($it['product_name']) ?></div>
                                        <?php if ($it['variant_name']): ?><div class="text-muted" style="font-size: 0.76rem;">Variasi: <?= esc($it['variant_name']) ?></div><?php endif; ?>
                                        <div class="small text-muted"><?= (int) $it['quantity'] ?> x <?= rupiah($it['unit_price']) ?></div>
                                    </div>
                                    <div class="fw-bold small tabular-nums"><?= rupiah($it['line_subtotal']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Courier, Store Voucher & Note -->
                        <div class="row g-3 pt-3 border-top bg-light rounded-3 p-3 mx-0">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1"><i class="bi bi-truck text-nm-primary me-1"></i>Layanan Pengiriman</label>
                                <select name="shipping_option[<?= (int) $storeId ?>]" class="form-select form-select-sm bg-white nm-ship-select" data-store-id="<?= (int) $storeId ?>" onchange="recalcCheckoutTotals()">
                                    <?php foreach ($g['shipping_rates']['options'] as $opt): ?>
                                        <option value="<?= esc($opt['key'], 'attr') ?>" data-cost="<?= (float) $opt['cost'] ?>">
                                            <?= esc($opt['courier_name'] . ' ' . $opt['service_code']) ?> — <?= rupiah($opt['cost']) ?> (<?= esc($opt['etd']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($g['shipping_rates']['is_simulated']): ?>
                                    <div class="text-muted mt-1" style="font-size: 0.71rem;"><i class="bi bi-info-circle"></i> <?= esc($g['shipping_rates']['label']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1"><i class="bi bi-ticket-perforated text-nm-primary me-1"></i>Kode Voucher Toko (Opsional)</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="store_voucher[<?= (int) $storeId ?>]" id="storeVoucher_<?= (int) $storeId ?>" class="form-control text-uppercase bg-white" placeholder="Contoh: TECH25K">
                                    <button type="button" class="btn btn-nm-ghost bg-white" onclick="applyStoreVoucher(<?= (int) $storeId ?>, <?= (float) $g['subtotal'] ?>)">Gunakan</button>
                                </div>
                                <div id="storeVoucherMsg_<?= (int) $storeId ?>" class="small mt-1"></div>
                            </div>
                            <div class="col-12 mt-2">
                                <input type="text" name="buyer_note[<?= (int) $storeId ?>]" class="form-control form-control-sm bg-white" placeholder="Catatan opsional untuk penjual (misal: packing ekstra)...">
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 3. Marketplace Voucher, Payment Method & Final Summary -->
            <div class="col-lg-4">
                <div class="nm-card p-4 position-sticky" style="top: 96px;">
                    <h6 class="fw-bold mb-3">Promo Marketplace & Ringkasan</h6>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kode Voucher NEXTMARKET</label>
                        <div class="input-group input-group-sm">
                            <input type="text" name="marketplace_voucher" id="mpVoucherInput" class="form-control text-uppercase" placeholder="NEXTHEMAT10 / NEXTONGKIR">
                            <button type="button" class="btn btn-nm-outline" onclick="applyMarketplaceVoucher()">Pakai</button>
                        </div>
                        <div id="mpVoucherMsg" class="small mt-1"></div>
                    </div>

                    <div class="border rounded-3 p-3 bg-light small mb-3">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="fw-bold"><i class="bi bi-credit-card-2-front text-nm-primary me-1"></i>Metode Pembayaran</span>
                            <span class="nm-badge nm-badge-success py-0 px-2" style="font-size: 0.65rem;">Escrow</span>
                        </div>
                        <div class="text-muted" style="font-size: 0.78rem;">Midtrans Payment Gateway (BCA / Mandiri / BNI / BRI VA, QRIS, GoPay, Kartu Kredit)</div>
                    </div>

                    <div class="small d-grid gap-2 mb-3">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Subtotal Produk</span>
                            <span class="fw-semibold tabular-nums"><?= rupiah($subtotalProducts) ?></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Total Ongkos Kirim</span>
                            <span id="nmSumShipping" class="fw-semibold tabular-nums"><?= rupiah($defaultShipping) ?></span>
                        </div>
                        <div class="d-flex justify-content-between text-success fw-semibold" id="nmRowDiscount" style="display: none !important;">
                            <span>Potongan Voucher</span>
                            <span id="nmSumDiscount" class="tabular-nums">- Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Biaya Layanan Platform</span>
                            <span class="tabular-nums"><?= rupiah($serviceFee) ?></span>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold">Total Tagihan</span>
                        <span id="nmSumGrandTotal" class="fs-5 fw-bolder text-nm-primary tabular-nums">
                            <?= rupiah($subtotalProducts + $defaultShipping + $serviceFee) ?>
                        </span>
                    </div>

                    <button type="submit" class="btn btn-nm-primary w-100 py-2" <?= empty($addresses) ? 'disabled' : '' ?>>
                        <i class="bi bi-lock-fill me-1"></i>Buat Pesanan & Bayar
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Quick Add Address Modal -->
<div class="modal fade" id="addAddressModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= base_url('buyer/addresses/save') ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect_to" value="checkout">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold"><i class="bi bi-geo-alt-fill text-nm-primary me-1"></i>Tambah Alamat Pengiriman</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Label Alamat</label>
                        <input type="text" name="label" value="Rumah" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-8">
                        <label class="form-label small fw-semibold">Nama Penerima</label>
                        <input type="text" name="recipient_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">No. Telepon / HP</label>
                        <input type="text" name="phone" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kode Pos</label>
                        <input type="text" name="postal_code" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Kota / Provinsi</label>
                        <select name="city_code" class="form-select form-select-sm" required>
                            <?php foreach ($cities as $code => $c): ?>
                                <option value="<?= esc($code, 'attr') ?>"><?= esc($c['city'] . ' — ' . $c['province']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="full_address" rows="2" class="form-control form-control-sm" placeholder="Nama jalan, nomor rumah, RT/RW, patokan..." required></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-nm-ghost btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-nm-primary btn-sm px-4">Simpan Alamat</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const baseProductSubtotal = <?= (float) $subtotalProducts ?>;
const buyerServiceFee = <?= (float) $serviceFee ?>;
let storeDiscounts = {};
let mpDiscount = 0;

function formatIDR(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function getCurrentShippingTotal() {
    let total = 0;
    document.querySelectorAll('.nm-ship-select').forEach((sel) => {
        const opt = sel.options[sel.selectedIndex];
        total += parseFloat(opt?.dataset.cost || '0');
    });
    return total;
}

function recalcCheckoutTotals() {
    const ship = getCurrentShippingTotal();
    const totalStoreDisc = Object.values(storeDiscounts).reduce((a, b) => a + b, 0);
    const totalDisc = totalStoreDisc + mpDiscount;
    const grand = Math.max(1000, baseProductSubtotal + ship + buyerServiceFee - totalDisc);

    document.getElementById('nmSumShipping').textContent = formatIDR(ship);
    document.getElementById('nmSumGrandTotal').textContent = formatIDR(grand);
    const discRow = document.getElementById('nmRowDiscount');
    if (totalDisc > 0) {
        discRow.style.setProperty('display', 'flex', 'important');
        document.getElementById('nmSumDiscount').textContent = '- ' + formatIDR(totalDisc);
    } else {
        discRow.style.setProperty('display', 'none', 'important');
    }
}

async function applyStoreVoucher(storeId, storeSubtotal) {
    const code = document.getElementById(`storeVoucher_${storeId}`).value.trim();
    const msgEl = document.getElementById(`storeVoucherMsg_${storeId}`);
    const res = await NextMarket.request('/checkout/validate-voucher', {
        method: 'POST',
        body: JSON.stringify({ code, subtotal: storeSubtotal, shipping: 0, store_id: storeId })
    });
    if (res.status === 'ok' && res.scope === 'store') {
        storeDiscounts[storeId] = parseFloat(res.discount_amount || 0);
        msgEl.className = 'small mt-1 text-success fw-semibold';
        msgEl.textContent = `Voucher diterapkan! Hemat ${formatIDR(storeDiscounts[storeId])}`;
    } else {
        storeDiscounts[storeId] = 0;
        msgEl.className = 'small mt-1 text-danger';
        msgEl.textContent = res.message || 'Kode voucher toko tidak berlaku.';
    }
    recalcCheckoutTotals();
}

async function applyMarketplaceVoucher() {
    const code = document.getElementById('mpVoucherInput').value.trim();
    const msgEl = document.getElementById('mpVoucherMsg');
    const totalStoreDisc = Object.values(storeDiscounts).reduce((a, b) => a + b, 0);
    const res = await NextMarket.request('/checkout/validate-voucher', {
        method: 'POST',
        body: JSON.stringify({ code, subtotal: Math.max(0, baseProductSubtotal - totalStoreDisc), shipping: getCurrentShippingTotal() })
    });
    if (res.status === 'ok' && res.scope === 'marketplace') {
        mpDiscount = parseFloat(res.discount_amount || 0);
        msgEl.className = 'small mt-1 text-success fw-semibold';
        msgEl.textContent = `Voucher berhasil! Potongan ${formatIDR(mpDiscount)}`;
    } else {
        mpDiscount = 0;
        msgEl.className = 'small mt-1 text-danger';
        msgEl.textContent = res.message || 'Kode voucher tidak berlaku.';
    }
    recalcCheckoutTotals();
}
</script>
<?= $this->endSection() ?>

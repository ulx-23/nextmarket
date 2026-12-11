<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container">
    <!-- Checkout Progress Stepper -->
    <div class="nm-card p-3 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <h1 class="fw-bolder mb-0" style="font-size: 1.3rem;">
            <i class="bi bi-cart3 text-nm-primary me-2"></i>Keranjang Belanja
        </h1>
        <div class="nm-stepper">
            <div class="nm-step active"><span class="nm-step-num">1</span><span>Keranjang</span></div>
            <div class="nm-step-line"></div>
            <div class="nm-step"><span class="nm-step-num">2</span><span>Checkout</span></div>
            <div class="nm-step-line"></div>
            <div class="nm-step"><span class="nm-step-num">3</span><span>Pembayaran</span></div>
        </div>
    </div>

    <?php if (empty($groups)): ?>
        <div class="nm-card p-5 text-center">
            <div class="nm-cat-icon mx-auto mb-3" style="width: 72px; height: 72px; font-size: 2rem;">
                <i class="bi bi-cart-x"></i>
            </div>
            <h5 class="fw-bold mb-2">Keranjang Belanja Anda Masih Kosong</h5>
            <p class="text-muted small mx-auto mb-4" style="max-width: 400px;">
                Yuk jelajahi ribuan produk pilihan dari Official Store terverifikasi dan nikmati proteksi transaksi Escrow 100% aman.
            </p>
            <a href="<?= base_url('products') ?>" class="btn btn-nm-primary px-4 py-2">
                <i class="bi bi-bag-plus me-1"></i>Mulai Belanja Sekarang
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <!-- Select All Bar -->
                <div class="nm-card p-3 px-4 mb-3 d-flex align-items-center justify-content-between">
                    <form action="<?= base_url('cart/update') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="select_all">
                        <input type="hidden" name="checked" value="<?= $allSelected ? '0' : '1' ?>">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" <?= $allSelected ? 'checked' : '' ?> onchange="this.form.submit()" id="chkAllCart">
                            <label class="form-check-label fw-semibold small" for="chkAllCart">Pilih Semua Produk di Keranjang</label>
                        </div>
                    </form>
                    <span class="nm-badge nm-badge-neutral"><?= count($groups) ?> Toko</span>
                </div>

                <!-- Per-Seller Store Groups -->
                <?php foreach ($groups as $storeId => $g): ?>
                    <div class="nm-card p-3 p-md-4 mb-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                            <a href="<?= base_url('store/' . esc($g['store_slug'], 'url')) ?>" class="fw-bold small text-dark d-inline-flex align-items-center gap-2">
                                <span class="badge bg-nm-primary-soft text-nm-primary rounded-2 p-1"><i class="bi bi-shop"></i></span>
                                <span><?= esc($g['store_name']) ?></span>
                                <i class="bi bi-patch-check-fill text-success"></i>
                            </a>
                            <span class="small text-muted"><i class="bi bi-geo-alt text-nm-primary"></i> Dikirim dari <?= esc($g['store_city']) ?></span>
                        </div>

                        <div class="d-grid gap-3">
                            <?php foreach ($g['items'] as $it): ?>
                                <div class="d-flex flex-wrap flex-sm-nowrap align-items-center gap-3 pb-3 border-bottom">
                                    <!-- Item Selection Checkbox -->
                                    <form action="<?= base_url('cart/update') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_select">
                                        <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                                        <input class="form-check-input" type="checkbox" <?= (int) $it['is_selected'] === 1 ? 'checked' : '' ?> onchange="this.form.submit()" aria-label="Pilih produk">
                                    </form>

                                    <a href="<?= base_url('product/' . esc($it['product_slug'], 'url')) ?>" class="flex-shrink-0">
                                        <img src="<?= esc(media_url($it['primary_image'], 'product', $it['product_name']), 'attr') ?>"
                                             alt="<?= esc($it['product_name'], 'attr') ?>"
                                             width="74" height="74"
                                             class="rounded-3 border object-fit-cover bg-light">
                                    </a>

                                    <div class="flex-grow-1 min-w-0">
                                        <a href="<?= base_url('product/' . esc($it['product_slug'], 'url')) ?>" class="fw-semibold small text-dark d-block text-truncate mb-1">
                                            <?= esc($it['product_name']) ?>
                                        </a>
                                        <?php if (! empty($it['variant_name'])): ?>
                                            <span class="badge bg-light text-dark border fw-medium mb-1">Variasi: <?= esc($it['variant_name']) ?></span>
                                        <?php endif; ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="fw-bolder text-nm-primary tabular-nums"><?= rupiah($it['unit_price']) ?></span>
                                            <span class="text-muted" style="font-size: 0.73rem;">• Stok <?= (int) ($it['stock'] ?? 0) ?></span>
                                        </div>
                                    </div>

                                    <!-- Quantity Stepper & Delete -->
                                    <div class="d-flex align-items-center gap-2 ms-auto">
                                        <form action="<?= base_url('cart/update') ?>" method="post" class="d-inline-flex align-items-center m-0">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="qty">
                                            <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                                            <div class="input-group input-group-sm" style="width: 112px;">
                                                <button class="btn btn-light border" type="submit" name="quantity" value="<?= max(1, (int) $it['quantity'] - 1) ?>" aria-label="Kurangi">-</button>
                                                <input type="text" class="form-control text-center fw-bold bg-white" value="<?= (int) $it['quantity'] ?>" readonly aria-label="Jumlah">
                                                <button class="btn btn-light border" type="submit" name="quantity" value="<?= (int) $it['quantity'] + 1 ?>" aria-label="Tambah">+</button>
                                            </div>
                                        </form>

                                        <form action="<?= base_url('cart/remove/' . (int) $it['id']) ?>" method="post" class="m-0">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-nm-ghost text-danger btn-sm px-2" title="Hapus dari keranjang" aria-label="Hapus">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-3 small">
                            <span class="text-muted">Subtotal Toko (Berat <?= number_format((int) $g['total_weight'] / 1000, 2, ',', '.') ?> kg)</span>
                            <strong class="text-dark tabular-nums"><?= rupiah($g['subtotal']) ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Sticky Order Summary -->
            <div class="col-lg-4">
                <div class="nm-card p-4 position-sticky" style="top: 96px;">
                    <h6 class="fw-bold mb-3">Ringkasan Belanja</h6>
                    <div class="d-flex justify-content-between small mb-2">
                        <span class="text-muted">Produk Dipilih (<?= (int) $selectedCount ?> unit)</span>
                        <span class="fw-semibold tabular-nums"><?= rupiah($selectedSubtotal) ?></span>
                    </div>
                    <div class="rounded-3 p-2 px-3 bg-nm-primary-soft small text-nm-primary mb-3">
                        <i class="bi bi-ticket-perforated-fill me-1"></i>Gunakan kode voucher toko & gratis ongkir pada halaman Checkout.
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold">Total Harga</span>
                        <span class="fs-5 fw-bolder text-nm-primary tabular-nums"><?= rupiah($selectedSubtotal) ?></span>
                    </div>
                    <a href="<?= base_url('checkout') ?>" class="btn btn-nm-primary w-100 py-2 mb-2 <?= $selectedCount <= 0 ? 'disabled' : '' ?>">
                        <span>Lanjut ke Checkout (<?= (int) $selectedCount ?>)</span>
                        <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                    <div class="text-center small text-muted mt-2" style="font-size: 0.75rem;">
                        <i class="bi bi-shield-check text-success me-1"></i>Dilindungi Rekening Bersama (Escrow)
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

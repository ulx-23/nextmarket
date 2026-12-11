<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$pid      = (int) $product['id'];
$baseP    = (float) $product['base_price'];
$effP     = effective_price($product);
$discPct  = discount_percent($baseP, $effP);
$mainImg  = media_url($product['primary_image'] ?? null, 'product', $product['name']);
$variants = $product['variants'] ?? [];
$stock    = (int) ($product['total_stock'] ?? 0);
$initStock = ! empty($variants) ? (int) $variants[0]['stock'] : $stock;

// Rating breakdown counts for verified reviews summary
$starCounts = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $rv) {
    $rt = max(1, min(5, (int) ($rv['rating'] ?? 5)));
    $starCounts[$rt]++;
}
$totalRevCount = count($reviews);
?>
<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= base_url('/') ?>" class="text-muted">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('products') ?>" class="text-muted">Katalog</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('category/' . esc($product['category_slug'], 'url')) ?>" class="text-muted"><?= esc($product['category_name']) ?></a></li>
            <li class="breadcrumb-item active text-dark fw-medium text-truncate" style="max-width: 300px;"><?= esc($product['name']) ?></li>
        </ol>
    </nav>

    <!-- ===================================================================
         UPPER SHOWCASE: GALLERY (LEFT) + PURCHASE BOX (RIGHT)
         =================================================================== -->
    <div class="nm-card p-3 p-md-4 mb-4">
        <div class="row g-4">
            <!-- Left: Product Photo Gallery + Zoom + Thumbnails -->
            <div class="col-lg-5">
                <div class="position-sticky" style="top: 96px;">
                    <div id="nmGalleryStage" class="nm-gallery-stage mb-3" data-bs-toggle="modal" data-bs-target="#nmProductLightbox" title="Klik untuk memperbesar foto">
                        <img id="nmMainProductImg" src="<?= esc($mainImg, 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>">
                        <span class="position-absolute bottom-0 end-0 m-2 px-2 py-1 rounded-2 bg-dark bg-opacity-75 text-white" style="font-size: 0.72rem;">
                            <i class="bi bi-zoom-in me-1"></i>Perbesar
                        </span>
                    </div>

                    <?php if (! empty($product['images'])): ?>
                        <div class="d-flex gap-2 overflow-auto pb-1">
                            <?php foreach ($product['images'] as $iIdx => $img): ?>
                                <?php $u = media_url($img['image_path'], 'product', $product['name']); ?>
                                <button type="button"
                                        class="nm-gallery-thumb <?= $iIdx === 0 ? 'active' : '' ?>"
                                        onclick="NextMarket.switchGalleryImage('<?= esc($u, 'js') ?>', this)"
                                        aria-label="Gambar produk <?= $iIdx + 1 ?>">
                                    <img src="<?= esc($u, 'attr') ?>" alt="" class="w-100 h-100 object-fit-cover">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right: Product Details, Pricing, Variants, Quantity & Actions -->
            <div class="col-lg-7">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="nm-official-tag px-2 py-1">
                        <i class="bi bi-patch-check-fill"></i>
                        <span>Official Verified Store</span>
                    </span>
                    <?php if ($flashSale): ?>
                        <span class="badge bg-nm-primary text-white rounded-pill px-3 py-1 fw-bold">
                            <i class="bi bi-lightning-charge-fill me-1"></i>FLASH SALE AKTIF • Sisa <?= (int) $flashSale['quota'] - (int) $flashSale['sold'] ?>
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="fw-bolder mb-2" style="font-size: clamp(1.25rem, 2vw, 1.55rem); line-height: 1.32;">
                    <?= esc($product['name']) ?>
                </h1>

                <!-- Rating, Sold Count & SKU Bar -->
                <div class="d-flex flex-wrap align-items-center gap-2 gap-sm-3 small text-muted mb-3 pb-3 border-bottom">
                    <a href="#ulasan-pembeli" class="d-inline-flex align-items-center gap-1 text-dark fw-semibold">
                        <i class="bi bi-star-fill text-warning"></i>
                        <span><?= number_format((float) $product['rating_avg'], 2) ?></span>
                        <span class="text-muted fw-normal">(<?= (int) $product['review_count'] ?> ulasan)</span>
                    </a>
                    <span class="text-muted opacity-50">|</span>
                    <span>Terjual <strong class="text-dark"><?= (int) $product['sold_count'] ?></strong></span>
                    <span class="text-muted opacity-50">|</span>
                    <span>SKU: <strong id="nmDisplaySku" class="text-dark font-monospace"><?= esc(! empty($variants) ? $variants[0]['sku'] : $product['sku']) ?></strong></span>
                </div>

                <!-- Price & Discount Box -->
                <div class="rounded-4 p-3 px-4 mb-4 border" style="background-color: var(--nm-primary-soft); border-color: var(--nm-primary-border) !important;">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h2 id="nmDisplayPrice" class="fw-bolder text-nm-primary mb-0 tabular-nums" style="font-size: 1.85rem;">
                            <?= rupiah($effP) ?>
                        </h2>
                        <?php if ($discPct > 0): ?>
                            <span id="nmDisplayDiscBadge" class="badge bg-danger rounded-2 px-2 py-1">Hemat <?= $discPct ?>%</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($effP < $baseP): ?>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span id="nmDisplayBasePrice" class="text-muted text-decoration-line-through small tabular-nums"><?= rupiah($baseP) ?></span>
                            <span class="small text-nm-primary fw-medium">Harga spesial sudah termasuk PPN</span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (! empty($product['short_description'])): ?>
                    <p class="small text-secondary mb-4"><?= esc($product['short_description']) ?></p>
                <?php endif; ?>

                <!-- Variant Selector -->
                <?php if (! empty($variants)): ?>
                    <div class="mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label small fw-bold text-uppercase text-muted mb-0" style="font-size: 0.74rem; letter-spacing: 0.05em;">Pilih Variasi Produk</label>
                            <span id="nmSelectedVariantLabel" class="small fw-semibold text-nm-primary">
                                <?= esc(trim(($variants[0]['color'] ?: '') . ($variants[0]['size'] ? ' • ' . $variants[0]['size'] : ''), ' •') ?: $variants[0]['variant_name']) ?>
                            </span>
                        </div>
                        <div class="d-flex flex-wrap gap-2" id="nmVariantGroup">
                            <?php foreach ($variants as $idx => $v):
                                $vEff = $flashSale
                                    ? (float) $flashSale['flash_price']
                                    : ((! empty($v['discount_price']) && (float) $v['discount_price'] > 0 && (float) $v['discount_price'] < (float) $v['price']) ? (float) $v['discount_price'] : (float) $v['price']);
                                $vLabel = trim(($v['color'] ?: '') . ($v['size'] ? ' • ' . $v['size'] : ''), ' •') ?: $v['variant_name'];
                            ?>
                                <button type="button"
                                        class="nm-variant-pill <?= $idx === 0 ? 'active' : '' ?>"
                                        data-variant-id="<?= (int) $v['id'] ?>"
                                        data-variant-label="<?= esc($vLabel, 'attr') ?>"
                                        data-sku="<?= esc($v['sku'], 'attr') ?>"
                                        data-price="<?= esc(rupiah($vEff), 'attr') ?>"
                                        data-stock="<?= (int) $v['stock'] ?>"
                                        onclick="selectProductVariant(this)">
                                    <?= esc($vLabel) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quantity & Stock Status -->
                <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                    <div>
                        <label for="nmBuyQty" class="form-label small fw-bold text-uppercase text-muted d-block mb-1" style="font-size: 0.74rem; letter-spacing: 0.05em;">Jumlah Pembelian</label>
                        <div class="input-group input-group-sm" style="width: 136px;">
                            <button class="btn btn-light border px-3" type="button" onclick="stepQty(-1)" aria-label="Kurangi jumlah"><i class="bi bi-dash"></i></button>
                            <input type="number" id="nmBuyQty" value="1" min="1" max="<?= max(1, $initStock) ?>" class="form-control text-center fw-bold">
                            <button class="btn btn-light border px-3" type="button" onclick="stepQty(1)" aria-label="Tambah jumlah"><i class="bi bi-plus"></i></button>
                        </div>
                    </div>
                    <div class="pt-3 small">
                        <span class="text-muted">Stok Tersedia:</span>
                        <strong id="nmDisplayStock" class="ms-1 <?= $initStock > 5 ? 'text-success' : ($initStock > 0 ? 'text-warning' : 'text-danger') ?>">
                            <?= $initStock ?>
                        </strong>
                        <span class="text-muted">unit</span>
                    </div>
                </div>

                <!-- Primary Action Buttons -->
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <button type="button" class="btn btn-nm-outline px-4 py-2 flex-grow-1 flex-sm-grow-0" onclick="handlePurchase(false)" <?= $stock <= 0 ? 'disabled' : '' ?>>
                        <i class="bi bi-cart-plus me-1"></i>Tambah ke Keranjang
                    </button>
                    <button type="button" class="btn btn-nm-primary px-4 py-2 flex-grow-1 flex-sm-grow-0" onclick="handlePurchase(true)" <?= $stock <= 0 ? 'disabled' : '' ?>>
                        <i class="bi bi-lightning-fill me-1"></i>Beli Sekarang
                    </button>
                    <button type="button"
                            class="btn btn-nm-ghost px-3 py-2 <?= $inWishlist ? 'active text-danger border-danger-subtle' : '' ?>"
                            data-wishlist-product="<?= $pid ?>"
                            onclick="NextMarket.toggleWishlist(<?= $pid ?>, this)"
                            title="Simpan ke Wishlist">
                        <i class="bi <?= $inWishlist ? 'bi-heart-fill text-danger' : 'bi-heart' ?> me-1"></i>Wishlist
                    </button>
                </div>

                <!-- Shipping Estimator Box -->
                <div class="rounded-3 p-3 border bg-light small">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-truck text-nm-primary fs-6"></i>
                            <span>Dikirim dari <strong><?= esc($product['store_city']) ?></strong> • Berat <strong><?= (int) $product['weight_gram'] ?>g</strong></span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label for="nmEstDestCity" class="text-muted mb-0">Tujuan:</label>
                            <select id="nmEstDestCity" class="form-select form-select-sm bg-white" style="width: auto;" onchange="updateShippingEstimate()">
                                <?php foreach ($cities as $code => $c): ?>
                                    <option value="<?= esc($code, 'attr') ?>" <?= $c['city'] === $destCity ? 'selected' : '' ?>><?= esc($c['city']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div id="nmShipEstResult" class="text-muted">
                        <?php if (! empty($shipPreview['options'][0])): $opt0 = $shipPreview['options'][0]; ?>
                            Estimasi ongkir mulai <strong class="text-dark"><?= rupiah($opt0['cost']) ?></strong> (<?= esc($opt0['courier_name'] . ' ' . $opt0['service_code'] . ', ' . $opt0['etd']) ?>)
                            <?php if ($shipPreview['is_simulated']): ?>
                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1">Tarif Zona</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================================
         SELLER INFORMATION STRIP
         =================================================================== -->
    <div class="nm-card p-3 p-md-4 mb-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-6 d-flex align-items-center gap-3 min-w-0">
                <a href="<?= base_url('store/' . esc($product['store_slug'], 'url')) ?>" class="flex-shrink-0">
                    <img src="<?= esc(media_url($product['store_logo'] ?? null, 'store', $product['store_name']), 'attr') ?>"
                         alt="<?= esc($product['store_name'], 'attr') ?>"
                         width="64" height="64"
                         class="rounded-3 border object-fit-cover">
                </a>
                <div class="flex-grow-1 min-w-0 overflow-hidden">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <a href="<?= base_url('store/' . esc($product['store_slug'], 'url')) ?>" class="fw-bold fs-6 text-dark text-truncate">
                            <?= esc($product['store_name']) ?>
                        </a>
                        <span class="nm-badge nm-badge-success py-0 px-2" style="font-size: 0.68rem;">Official</span>
                    </div>
                    <div class="small text-muted text-truncate">
                        <?= esc($product['store_tagline'] ?: ('Toko Terverifikasi • ' . $product['store_city'])) ?>
                    </div>
                </div>
            </div>

            <div class="col-md-3 border-start-md">
                <div class="d-flex justify-content-around text-center small">
                    <div>
                        <div class="fw-bolder text-dark"><i class="bi bi-star-fill text-warning me-1"></i><?= number_format((float) $product['store_rating'], 2) ?></div>
                        <div class="text-muted" style="font-size: 0.74rem;">Rating Toko</div>
                    </div>
                    <div>
                        <div class="fw-bolder text-dark"><?= (int) $product['store_sales'] ?></div>
                        <div class="text-muted" style="font-size: 0.74rem;">Penjualan</div>
                    </div>
                    <div>
                        <div class="fw-bolder text-dark"><?= esc($product['store_city']) ?></div>
                        <div class="text-muted" style="font-size: 0.74rem;">Lokasi</div>
                    </div>
                </div>
            </div>

            <div class="col-md-3 d-flex gap-2 justify-content-md-end">
                <form action="<?= base_url('chat/start') ?>" method="post" class="m-0 flex-grow-1 flex-md-grow-0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="store_id" value="<?= (int) $product['store_id'] ?>">
                    <input type="hidden" name="product_id" value="<?= $pid ?>">
                    <button type="submit" class="btn btn-nm-ghost btn-sm px-3 py-2 w-100">
                        <i class="bi bi-chat-dots text-nm-primary me-1"></i>Chat Penjual
                    </button>
                </form>
                <a href="<?= base_url('store/' . esc($product['store_slug'], 'url')) ?>" class="btn btn-nm-outline btn-sm px-3 py-2 flex-grow-1 flex-md-grow-0">
                    <i class="bi bi-shop me-1"></i>Kunjungi Toko
                </a>
            </div>
        </div>
    </div>

    <!-- ===================================================================
         SPECIFICATIONS & DESCRIPTION + STORE VOUCHERS & ESCROW GUARANTEE
         =================================================================== -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="nm-card p-4 h-100">
                <ul class="nav nav-pills gap-2 pb-3 mb-3 border-bottom" id="nmProdDetailTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="btn btn-sm btn-nm-primary px-3 py-2 active" id="tab-desc-btn" data-bs-toggle="pill" data-bs-target="#tab-desc-pane" type="button" role="tab" onclick="switchDetailTab(this)">
                            Deskripsi & Spesifikasi
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="btn btn-sm btn-nm-ghost px-3 py-2" id="tab-spec-btn" data-bs-toggle="pill" data-bs-target="#tab-spec-pane" type="button" role="tab" onclick="switchDetailTab(this)">
                            Tabel Spesifikasi Lengkap
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tab-desc-pane" role="tabpanel">
                        <?php if (! empty($specs)): ?>
                            <h6 class="fw-bold mb-2 small text-uppercase text-muted" style="letter-spacing: 0.04em;">Ringkasan Spesifikasi</h6>
                            <div class="table-responsive mb-4">
                                <table class="table table-sm table-bordered small mb-0">
                                    <tbody>
                                        <tr>
                                            <th class="bg-light px-3 py-2" style="width: 30%;">Kategori</th>
                                            <td class="px-3 py-2"><a href="<?= base_url('category/' . esc($product['category_slug'], 'url')) ?>" class="text-nm-primary fw-semibold"><?= esc($product['category_name']) ?></a></td>
                                        </tr>
                                        <tr>
                                            <th class="bg-light px-3 py-2">Stok & Berat</th>
                                            <td class="px-3 py-2"><?= $stock ?> unit tersedia • <?= (int) $product['weight_gram'] ?> gram</td>
                                        </tr>
                                        <?php foreach ($specs as $k => $v): ?>
                                            <tr>
                                                <th class="bg-light px-3 py-2"><?= esc((string) $k) ?></th>
                                                <td class="px-3 py-2"><?= esc((string) $v) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <h6 class="fw-bold mb-2 small text-uppercase text-muted" style="letter-spacing: 0.04em;">Deskripsi Produk</h6>
                        <div class="lh-lg text-secondary small" style="font-size: 0.92rem;">
                            <?= $product['description'] ?>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="tab-spec-pane" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-bordered small mb-0">
                                <tbody>
                                    <tr><th class="bg-light px-3 py-2" style="width: 32%;">Nama Produk</th><td class="px-3 py-2"><?= esc($product['name']) ?></td></tr>
                                    <tr><th class="bg-light px-3 py-2">SKU Utama</th><td class="px-3 py-2 font-monospace"><?= esc($product['sku']) ?></td></tr>
                                    <tr><th class="bg-light px-3 py-2">Kategori</th><td class="px-3 py-2"><?= esc($product['category_name']) ?></td></tr>
                                    <tr><th class="bg-light px-3 py-2">Dikirim Dari</th><td class="px-3 py-2"><?= esc($product['store_city'] . ', ' . ($product['store_province'] ?? 'Indonesia')) ?></td></tr>
                                    <tr><th class="bg-light px-3 py-2">Berat Kemasan</th><td class="px-3 py-2"><?= (int) $product['weight_gram'] ?> gram</td></tr>
                                    <?php foreach ($specs as $k => $v): ?>
                                        <tr>
                                            <th class="bg-light px-3 py-2"><?= esc((string) $k) ?></th>
                                            <td class="px-3 py-2"><?= esc((string) $v) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Store Vouchers & Buyer Protection -->
        <div class="col-lg-4">
            <div class="nm-card p-4 h-100">
                <?php if (! empty($storeVouchers)): ?>
                    <h6 class="fw-bold mb-3"><i class="bi bi-ticket-perforated-fill text-nm-primary me-1"></i>Voucher Toko Tersedia</h6>
                    <div class="d-grid gap-2 mb-4">
                        <?php foreach ($storeVouchers as $sv): ?>
                            <?= view('components/voucher_card', ['voucher' => $sv]) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h6 class="fw-bold mb-3"><i class="bi bi-shield-check text-success me-1"></i>Proteksi Pembeli NEXTMARKET</h6>
                <div class="d-grid gap-3 small">
                    <div class="d-flex gap-2">
                        <i class="bi bi-lock-fill text-success mt-1"></i>
                        <div>
                            <div class="fw-semibold text-dark">Rekening Bersama (Escrow)</div>
                            <div class="text-muted">Dana pembayaran ditahan aman hingga Anda mengonfirmasi pesanan diterima.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <i class="bi bi-arrow-counterclockwise text-nm-primary mt-1"></i>
                        <div>
                            <div class="fw-semibold text-dark">Garansi Refund & Mediasi</div>
                            <div class="text-muted">Pengajuan pengembalian dana mudah apabila produk rusak atau tidak sesuai.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <i class="bi bi-patch-check-fill text-info mt-1"></i>
                        <div>
                            <div class="fw-semibold text-dark">Produk & Ulasan Terverifikasi</div>
                            <div class="text-muted">Hanya pembeli yang telah menyelesaikan transaksi yang dapat menulis ulasan.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================================
         VERIFIED BUYER REVIEWS & RATING SCORECARD
         =================================================================== -->
    <div id="ulasan-pembeli" class="nm-card p-4 mb-5">
        <h5 class="fw-bold mb-4">Rating & Ulasan Pembeli Terverifikasi</h5>

        <div class="row g-4">
            <!-- Rating Summary Box -->
            <div class="col-md-4 col-lg-3">
                <div class="rounded-4 p-4 text-center border bg-light">
                    <div class="fw-bolder text-dark lh-1 mb-2" style="font-size: 2.6rem; font-family: var(--nm-font-display);">
                        <?= number_format((float) $product['rating_avg'], 1) ?><span class="fs-6 text-muted fw-normal"> / 5.0</span>
                    </div>
                    <div class="text-warning mb-1">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi <?= $i <= round((float) $product['rating_avg']) ? 'bi-star-fill' : 'bi-star' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="small text-muted mb-3"><?= max($totalRevCount, (int) $product['review_count']) ?> penilaian • <?= $totalRevCount ?> ulasan tertulis</div>

                    <div class="d-grid gap-1 text-start small">
                        <?php for ($st = 5; $st >= 1; $st--):
                            $pct = $totalRevCount > 0 ? round(($starCounts[$st] / $totalRevCount) * 100) : ($st === 5 && (float) $product['rating_avg'] >= 4.5 ? 100 : 0);
                        ?>
                            <div class="d-flex align-items-center gap-2">
                                <span class="text-muted" style="width: 28px; font-size: 0.74rem;"><?= $st ?> <i class="bi bi-star-fill text-warning"></i></span>
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-warning" style="width: <?= $pct ?>%;"></div>
                                </div>
                                <span class="text-muted" style="width: 22px; font-size: 0.72rem; text-align: right;"><?= $starCounts[$st] ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <!-- Individual Verified Reviews -->
            <div class="col-md-8 col-lg-9">
                <?php if (empty($reviews)): ?>
                    <div class="p-4 text-center border rounded-4 bg-light h-100 d-flex flex-column justify-content-center align-items-center">
                        <i class="bi bi-chat-square-quote fs-2 text-muted mb-2"></i>
                        <div class="fw-semibold small">Belum Ada Ulasan Tertulis</div>
                        <p class="text-muted small mb-0">Jadilah pembeli pertama yang membagikan pengalaman belanja produk ini.</p>
                    </div>
                <?php else: ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="border rounded-4 p-3">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <img src="<?= esc(media_url($rev['buyer_avatar'], 'avatar', $rev['buyer_name']), 'attr') ?>" alt="" width="34" height="34" class="rounded-circle border">
                                        <div>
                                            <div class="d-flex align-items-center gap-2">
                                                <strong class="small"><?= esc($rev['buyer_name']) ?></strong>
                                                <?php if ((int) $rev['is_verified_purchase'] === 1): ?>
                                                    <span class="nm-badge nm-badge-success py-0 px-2" style="font-size: 0.66rem;">Pembelian Terverifikasi</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="text-warning" style="font-size: 0.76rem;">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <i class="bi <?= $i <= (int) $rev['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?= time_ago($rev['created_at']) ?></small>
                                </div>

                                <p class="small mb-2 text-dark"><?= esc($rev['comment']) ?></p>

                                <?php if (! empty($rev['images'])): ?>
                                    <div class="d-flex flex-wrap gap-2 mb-2">
                                        <?php foreach ($rev['images'] as $ri): ?>
                                            <a href="<?= esc(media_url($ri['image_path'], 'product'), 'attr') ?>" target="_blank" rel="noopener">
                                                <img src="<?= esc(media_url($ri['image_path'], 'product'), 'attr') ?>" alt="Foto ulasan" width="68" height="68" class="rounded-3 border object-fit-cover">
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (! empty($rev['seller_reply'])): ?>
                                    <div class="rounded-3 p-2 px-3 mt-2 small bg-nm-primary-soft border-start border-3" style="border-color: var(--nm-primary) !important;">
                                        <div class="fw-bold text-nm-primary mb-1" style="font-size: 0.76rem;"><i class="bi bi-reply-fill me-1"></i>Respon Official Store:</div>
                                        <div class="text-dark"><?= esc($rev['seller_reply']) ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===================================================================
         RELATED PRODUCTS
         =================================================================== -->
    <?php if (! empty($relatedProducts)): ?>
        <section class="mb-4">
            <div class="nm-section-header">
                <div>
                    <h2 class="nm-section-title">
                        <i class="bi bi-collection text-nm-primary"></i>
                        <span>Produk Serupa</span>
                    </h2>
                    <p class="nm-section-subtitle">Pilihan lain dalam kategori <?= esc($product['category_name']) ?> yang mungkin Anda sukai.</p>
                </div>
                <a href="<?= base_url('category/' . esc($product['category_slug'], 'url')) ?>" class="nm-section-link">
                    <span>Lihat Kategori</span>
                    <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                </a>
            </div>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-2 g-md-3">
                <?php foreach ($relatedProducts as $rp): ?>
                    <div class="col"><?= view('components/product_card', ['product' => $rp]) ?></div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<!-- Product Image Zoom Lightbox Modal -->
<div class="modal fade" id="nmProductLightbox" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 overflow-hidden bg-white">
            <div class="modal-header border-bottom py-2 px-3">
                <span class="small fw-bold text-truncate"><?= esc($product['name']) ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-3 text-center bg-light">
                <img id="nmLightboxImg" src="<?= esc($mainImg, 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>" class="img-fluid rounded-3" style="max-height: 75vh;">
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
let selectedVariantId = <?= ! empty($variants) ? (int) $variants[0]['id'] : 'null' ?>;

function switchDetailTab(clickedBtn) {
    document.querySelectorAll('#nmProdDetailTabs button').forEach((b) => {
        b.classList.remove('btn-nm-primary');
        b.classList.add('btn-nm-ghost');
    });
    clickedBtn.classList.remove('btn-nm-ghost');
    clickedBtn.classList.add('btn-nm-primary');
}

function selectProductVariant(btn) {
    document.querySelectorAll('#nmVariantGroup .nm-variant-pill').forEach((el) => el.classList.remove('active'));
    btn.classList.add('active');
    selectedVariantId = parseInt(btn.dataset.variantId, 10);
    document.getElementById('nmDisplayPrice').textContent = btn.dataset.price;
    document.getElementById('nmDisplaySku').textContent = btn.dataset.sku;
    const lblEl = document.getElementById('nmSelectedVariantLabel');
    if (lblEl) lblEl.textContent = btn.dataset.variantLabel || '';
    const st = parseInt(btn.dataset.stock, 10);
    const stEl = document.getElementById('nmDisplayStock');
    stEl.textContent = st;
    stEl.className = 'ms-1 ' + (st > 5 ? 'text-success' : (st > 0 ? 'text-warning' : 'text-danger'));
    const qtyInp = document.getElementById('nmBuyQty');
    qtyInp.max = Math.max(1, st);
    if (parseInt(qtyInp.value, 10) > Math.max(1, st)) {
        qtyInp.value = Math.max(1, st);
    }
}

function stepQty(delta) {
    const inp = document.getElementById('nmBuyQty');
    const max = parseInt(inp.max || '99', 10);
    const next = Math.min(max, Math.max(1, (parseInt(inp.value || '1', 10) + delta)));
    inp.value = next;
}

function handlePurchase(buyNow) {
    const qty = parseInt(document.getElementById('nmBuyQty').value || '1', 10);
    NextMarket.addToCart(<?= $pid ?>, qty, selectedVariantId, buyNow);
}

async function updateShippingEstimate() {
    const dest = document.getElementById('nmEstDestCity').value;
    const res = await NextMarket.request(`/api/shipping/estimate?origin=<?= esc($product['store_city_code'] ?: 'CGK', 'js') ?>&dest=${encodeURIComponent(dest)}&weight=<?= (int) $product['weight_gram'] ?>`);
    if (res.status === 'ok' && res.data.options.length > 0) {
        const opt = res.data.options[0];
        const simBadge = res.data.is_simulated ? '<span class="badge bg-warning-subtle text-warning border border-warning-subtle ms-1">Tarif Zona</span>' : '';
        document.getElementById('nmShipEstResult').innerHTML =
            `Estimasi ongkir mulai <strong class="text-dark">Rp ${Number(opt.cost).toLocaleString('id-ID')}</strong> (${opt.courier_name} ${opt.service_code}, ${opt.etd}) ${simBadge}`;
    }
}
</script>
<?= $this->endSection() ?>

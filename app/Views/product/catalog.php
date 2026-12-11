<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$formAction = ! empty($activeCat) ? base_url('category/' . esc($activeCat['slug'], 'url')) : base_url('products');
$hasActiveFilters = ! empty($filters['min_price']) || ! empty($filters['max_price']) || ! empty($filters['city']) || ! empty($filters['rating']) || ! empty($filters['discount_only']) || ! empty($filters['in_stock']) || (empty($activeCat) && ! empty($filters['category']));
?>
<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= base_url('/') ?>" class="text-muted">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('products') ?>" class="text-muted">Katalog Produk</a></li>
            <?php if (! empty($activeCat)): ?>
                <li class="breadcrumb-item active fw-semibold text-dark"><?= esc($activeCat['name']) ?></li>
            <?php elseif (! empty($filters['q'])): ?>
                <li class="breadcrumb-item active fw-semibold text-dark">Pencarian: "<?= esc($filters['q']) ?>"</li>
            <?php endif; ?>
        </ol>
    </nav>

    <!-- Category Header Card if browsing a Category -->
    <?php if (! empty($activeCat)): ?>
        <div class="nm-card p-3 p-md-4 mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3" style="border-left: 4px solid var(--nm-primary);">
            <div class="d-flex align-items-center gap-3">
                <span class="nm-cat-icon m-0" style="width: 54px; height: 54px; font-size: 1.5rem;">
                    <i class="bi <?= esc($activeCat['icon'] ?: 'bi-grid') ?>"></i>
                </span>
                <div>
                    <h1 class="fw-bolder mb-1" style="font-size: 1.35rem;">Kategori <?= esc($activeCat['name']) ?></h1>
                    <p class="small text-muted mb-0"><?= esc($activeCat['description'] ?: ('Koleksi produk ' . $activeCat['name'] . ' original dari toko terverifikasi di NEXTMARKET.')) ?></p>
                </div>
            </div>
            <span class="nm-badge nm-badge-neutral px-3 py-2"><?= (int) $result['total'] ?> Produk Tersedia</span>
        </div>
    <?php endif; ?>

    <!-- Matched Stores Strip -->
    <?php if (! empty($matchedStores)): ?>
        <div class="nm-card p-3 px-4 mb-4">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="small fw-bold text-uppercase text-muted" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                    <i class="bi bi-shop text-nm-primary me-1"></i>Official Store Terkait Pencarian
                </span>
                <a href="<?= base_url('stores?q=' . rawurlencode((string) ($filters['q'] ?? ''))) ?>" class="small text-nm-primary fw-semibold">Lihat Semua Toko</a>
            </div>
            <div class="row g-2">
                <?php foreach ($matchedStores as $ms): ?>
                    <div class="col-md-4">
                        <a href="<?= base_url('store/' . esc($ms['slug'], 'url')) ?>" class="border rounded-3 p-2 px-3 d-flex align-items-center gap-3 bg-white text-decoration-none">
                            <img src="<?= esc(media_url($ms['logo'], 'store', $ms['store_name']), 'attr') ?>" alt="" width="44" height="44" class="rounded-3 border object-fit-cover">
                            <div class="min-w-0">
                                <div class="fw-bold small text-dark text-truncate">
                                    <?= esc($ms['store_name']) ?> <i class="bi bi-patch-check-fill text-success"></i>
                                </div>
                                <div class="text-muted" style="font-size: 0.75rem;">
                                    <i class="bi bi-geo-alt text-nm-primary"></i> <?= esc($ms['city']) ?> • <i class="bi bi-star-fill text-warning"></i> <?= number_format((float) ($ms['rating_avg'] ?? 4.8), 1) ?>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Desktop Filter Sidebar -->
        <div class="col-lg-3 d-none d-lg-block">
            <form action="<?= $formAction ?>" method="get" class="nm-card p-3 p-xl-4 position-sticky" style="top: 96px;">
                <div class="d-flex justify-content-between align-items-center pb-2 mb-3 border-bottom">
                    <h6 class="fw-bold mb-0"><i class="bi bi-sliders text-nm-primary me-2"></i>Filter Pencarian</h6>
                    <?php if ($hasActiveFilters): ?>
                        <a href="<?= $formAction ?>" class="small text-nm-primary fw-semibold">Reset</a>
                    <?php endif; ?>
                </div>

                <?php if (! empty($filters['q'])): ?>
                    <input type="hidden" name="q" value="<?= esc($filters['q'], 'attr') ?>">
                <?php endif; ?>

                <?php if (empty($activeCat)): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori Produk</label>
                        <select name="category" class="form-select form-select-sm">
                            <option value="">Semua Kategori</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= esc($c['slug'], 'attr') ?>" <?= ($filters['category'] ?? '') === $c['slug'] ? 'selected' : '' ?>>
                                    <?= esc($c['name']) ?> (<?= (int) $c['product_count'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Rentang Harga (Rp)</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="number" name="min_price" value="<?= esc((string) ($filters['min_price'] ?? ''), 'attr') ?>" class="form-control form-control-sm" placeholder="Terendah">
                        <span class="text-muted small">-</span>
                        <input type="number" name="max_price" value="<?= esc((string) ($filters['max_price'] ?? ''), 'attr') ?>" class="form-control form-control-sm" placeholder="Tertinggi">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Lokasi Pengiriman</label>
                    <select name="city" class="form-select form-select-sm">
                        <option value="">Seluruh Indonesia</option>
                        <?php foreach ($storeCities as $city): ?>
                            <option value="<?= esc($city, 'attr') ?>" <?= ($filters['city'] ?? '') === $city ? 'selected' : '' ?>><?= esc($city) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Penilaian Produk</label>
                    <select name="rating" class="form-select form-select-sm">
                        <option value="">Semua Rating</option>
                        <option value="4.5" <?= ($filters['rating'] ?? '') == '4.5' ? 'selected' : '' ?>>★ 4.5 ke atas</option>
                        <option value="4" <?= ($filters['rating'] ?? '') == '4' ? 'selected' : '' ?>>★ 4.0 ke atas</option>
                        <option value="3" <?= ($filters['rating'] ?? '') == '3' ? 'selected' : '' ?>>★ 3.0 ke atas</option>
                    </select>
                </div>

                <div class="mb-4 pt-2 border-top">
                    <label class="form-label small fw-semibold d-block mb-2">Penawaran & Ketersediaan</label>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="discount_only" value="1" id="chkDisc" <?= ! empty($filters['discount_only']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="chkDisc">Sedang Diskon / Promo</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="chkStock" <?= ! empty($filters['in_stock']) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="chkStock">Stok Tersedia Saja</label>
                    </div>
                </div>

                <input type="hidden" name="sort" value="<?= esc((string) ($filters['sort'] ?? 'relevance'), 'attr') ?>">
                <button type="submit" class="btn btn-nm-primary btn-sm w-100 py-2">Terapkan Filter</button>
            </form>
        </div>

        <!-- Product Grid & Toolbar -->
        <div class="col-lg-9">
            <div class="nm-card p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <!-- Mobile Filter Offcanvas Trigger -->
                    <button type="button" class="btn btn-nm-ghost btn-sm d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#nmCatalogFilterDrawer">
                        <i class="bi bi-sliders text-nm-primary me-1"></i>Filter
                    </button>
                    <div class="small text-muted">
                        Menampilkan <strong class="text-dark"><?= count($result['items']) ?></strong> dari <strong class="text-dark"><?= (int) $result['total'] ?></strong> produk
                        <?php if (! empty($filters['q'])): ?>untuk <strong class="text-nm-primary">"<?= esc($filters['q']) ?>"</strong><?php endif; ?>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 ms-auto">
                    <label for="nmCatalogSort" class="small text-muted d-none d-sm-inline mb-0">Urutkan:</label>
                    <form method="get" class="m-0">
                        <?php foreach ($filters as $fk => $fv): if ($fk !== 'sort' && $fv !== '' && $fv !== null): ?>
                            <input type="hidden" name="<?= esc($fk, 'attr') ?>" value="<?= esc((string) $fv, 'attr') ?>">
                        <?php endif; endforeach; ?>
                        <select id="nmCatalogSort" name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="relevance" <?= ($filters['sort'] ?? '') === 'relevance' ? 'selected' : '' ?>>Paling Sesuai</option>
                            <option value="bestseller" <?= ($filters['sort'] ?? '') === 'bestseller' ? 'selected' : '' ?>>Terlaris</option>
                            <option value="newest" <?= ($filters['sort'] ?? '') === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                            <option value="price_asc" <?= ($filters['sort'] ?? '') === 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
                            <option value="price_desc" <?= ($filters['sort'] ?? '') === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
                            <option value="rating" <?= ($filters['sort'] ?? '') === 'rating' ? 'selected' : '' ?>>Ulasan Terbaik</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (empty($result['items'])): ?>
                <div class="nm-card p-5 text-center">
                    <div class="nm-cat-icon mx-auto mb-3" style="width: 64px; height: 64px; font-size: 1.75rem;">
                        <i class="bi bi-search"></i>
                    </div>
                    <h5 class="fw-bold mb-2">Produk Tidak Ditemukan</h5>
                    <p class="text-muted small mx-auto mb-4" style="max-width: 420px;">
                        Kami tidak menemukan produk yang cocok dengan kombinasi filter atau kata kunci Anda. Coba reset filter atau gunakan kata kunci yang lebih umum.
                    </p>
                    <a href="<?= base_url('products') ?>" class="btn btn-nm-primary btn-sm px-4 py-2">Tampilkan Semua Produk</a>
                </div>
            <?php else: ?>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-md-3">
                    <?php foreach ($result['items'] as $p): ?>
                        <div class="col"><?= view('components/product_card', ['product' => $p]) ?></div>
                    <?php endforeach; ?>
                </div>

                <?= view('components/pagination', ['page' => $result['page'], 'totalPages' => $result['total_pages']]) ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Mobile Filter Offcanvas (< 992px) -->
<div class="offcanvas offcanvas-bottom rounded-top-4 d-lg-none" tabindex="-1" id="nmCatalogFilterDrawer" style="height: 82vh;">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title fw-bold"><i class="bi bi-sliders text-nm-primary me-2"></i>Filter Produk</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body">
        <form action="<?= $formAction ?>" method="get">
            <?php if (! empty($filters['q'])): ?>
                <input type="hidden" name="q" value="<?= esc($filters['q'], 'attr') ?>">
            <?php endif; ?>
            <?php if (empty($activeCat)): ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= esc($c['slug'], 'attr') ?>" <?= ($filters['category'] ?? '') === $c['slug'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Rentang Harga (Rp)</label>
                <div class="d-flex gap-2">
                    <input type="number" name="min_price" value="<?= esc((string) ($filters['min_price'] ?? ''), 'attr') ?>" class="form-control form-control-sm" placeholder="Min">
                    <input type="number" name="max_price" value="<?= esc((string) ($filters['max_price'] ?? ''), 'attr') ?>" class="form-control form-control-sm" placeholder="Maks">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Lokasi Toko</label>
                <select name="city" class="form-select form-select-sm">
                    <option value="">Seluruh Indonesia</option>
                    <?php foreach ($storeCities as $city): ?>
                        <option value="<?= esc($city, 'attr') ?>" <?= ($filters['city'] ?? '') === $city ? 'selected' : '' ?>><?= esc($city) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="discount_only" value="1" id="mChkDisc" <?= ! empty($filters['discount_only']) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="mChkDisc">Sedang Diskon</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="in_stock" value="1" id="mChkStock" <?= ! empty($filters['in_stock']) ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="mChkStock">Stok Tersedia</label>
                </div>
            </div>
            <div class="d-flex gap-2 pt-2">
                <a href="<?= $formAction ?>" class="btn btn-nm-ghost btn-sm w-50 py-2">Reset</a>
                <button type="submit" class="btn btn-nm-primary btn-sm w-50 py-2">Terapkan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

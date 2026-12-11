<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
// Pair hero slides with real featured product visuals so every slide features high-craft product imagery
$showcasePool = ! empty($featuredProducts) ? array_values($featuredProducts) : array_values($newestProducts ?? []);
?>
<div class="container">

    <!-- ===================================================================
         SECTION 2: HERO BANNER CAROUSEL + RIGHT PROMO/VOUCHER/SELLER CARDS
         =================================================================== -->
    <section class="mb-4 pb-1" aria-label="Promosi Utama">
        <div class="row g-3 align-items-stretch">
            <!-- Left Area: Modern Carousel Banner -->
            <div class="col-lg-8">
                <div id="nmHeroCarousel" class="carousel slide nm-hero-carousel h-100" data-bs-ride="carousel" data-bs-interval="6000">
                    <?php if (count($heroBanners) > 1): ?>
                        <div class="carousel-indicators">
                            <?php foreach ($heroBanners as $idx => $b): ?>
                                <button type="button"
                                        data-bs-target="#nmHeroCarousel"
                                        data-bs-slide-to="<?= $idx ?>"
                                        class="<?= $idx === 0 ? 'active' : '' ?>"
                                        aria-label="Slide <?= $idx + 1 ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="carousel-inner h-100">
                        <?php foreach ($heroBanners as $idx => $b):
                            $spotProd = $showcasePool[$idx % max(1, count($showcasePool))] ?? null;
                        ?>
                            <div class="carousel-item h-100 <?= $idx === 0 ? 'active' : '' ?>">
                                <div class="nm-hero-slide h-100" style="background: <?= esc($b['bg_gradient'] ?: 'linear-gradient(135deg, #172033 0%, #24314D 100%)', 'attr') ?>;">
                                    <div class="nm-hero-content">
                                        <?php if (! empty($b['badge_text'])): ?>
                                            <div class="nm-hero-pill">
                                                <i class="bi bi-stars text-warning"></i>
                                                <span><?= esc($b['badge_text']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <h1 class="nm-hero-title"><?= esc($b['title']) ?></h1>
                                        <p class="nm-hero-desc"><?= esc($b['subtitle']) ?></p>
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <a href="<?= base_url(ltrim((string) $b['link_url'], '/')) ?>" class="btn btn-nm-primary px-4 py-2">
                                                <span><?= esc($b['cta_text'] ?: 'Belanja Sekarang') ?></span>
                                                <i class="bi bi-arrow-right ms-1"></i>
                                            </a>
                                            <a href="<?= base_url('vouchers') ?>" class="btn btn-outline-light btn-sm px-3 py-2 rounded-3 border-opacity-25">
                                                <i class="bi bi-ticket-perforated me-1"></i>Cek Voucher
                                            </a>
                                        </div>
                                    </div>

                                    <?php if ($spotProd): ?>
                                        <a href="<?= base_url('product/' . esc($spotProd['slug'], 'url')) ?>" class="nm-hero-showcase text-decoration-none">
                                            <img src="<?= esc(media_url($spotProd['primary_image'] ?? null, 'product', $spotProd['name']), 'attr') ?>" alt="<?= esc($spotProd['name'], 'attr') ?>">
                                            <div class="d-flex align-items-center gap-1 mb-1">
                                                <span class="nm-official-tag"><i class="bi bi-patch-check-fill"></i> Official</span>
                                                <span class="ms-auto small fw-bold text-warning"><i class="bi bi-star-fill"></i> <?= number_format((float) ($spotProd['rating_avg'] ?? 4.9), 1) ?></span>
                                            </div>
                                            <div class="fw-semibold small text-dark text-truncate"><?= esc($spotProd['name']) ?></div>
                                            <div class="fw-bolder text-nm-primary small mt-1"><?= rupiah(effective_price($spotProd)) ?></div>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($heroBanners) > 1): ?>
                        <button class="carousel-control-prev" type="button" data-bs-target="#nmHeroCarousel" data-bs-slide="prev" aria-label="Slide Sebelumnya">
                            <i class="bi bi-chevron-left text-white"></i>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#nmHeroCarousel" data-bs-slide="next" aria-label="Slide Berikutnya">
                            <i class="bi bi-chevron-right text-white"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Area: Promo Voucher, Shopping Benefits & Seller Spotlight -->
            <div class="col-lg-4 d-flex flex-column gap-3">
                <?php if (! empty($promoBanners)): ?>
                    <?php foreach ($promoBanners as $pIdx => $pb): ?>
                        <div class="nm-side-promo <?= $pIdx === 0 ? 'is-orange' : 'is-dark' ?>">
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="badge bg-white text-dark fw-bold px-2 py-1 rounded-pill" style="font-size: 0.68rem;">
                                        <?= esc($pb['badge_text'] ?: 'PROMO KHUSUS') ?>
                                    </span>
                                    <i class="bi <?= $pIdx === 0 ? 'bi-ticket-perforated-fill' : 'bi-shop-window' ?> fs-4 opacity-50"></i>
                                </div>
                                <h5 class="fw-bold mb-1" style="font-size: 1.08rem;"><?= esc($pb['title']) ?></h5>
                                <p class="small mb-3 opacity-85" style="color: rgba(255,255,255,0.86);"><?= esc($pb['subtitle']) ?></p>
                            </div>
                            <div class="d-flex align-items-center justify-content-between">
                                <a href="<?= base_url(ltrim((string) $pb['link_url'], '/')) ?>" class="btn btn-light btn-sm fw-semibold rounded-3 px-3">
                                    <?= esc($pb['cta_text'] ?: 'Lihat Detail') ?> <i class="bi bi-arrow-right-short"></i>
                                </a>
                                <span class="small opacity-75" style="font-size: 0.72rem;">
                                    <?= $pIdx === 0 ? '100% Kuota Aktif' : 'Verifikasi Cepat' ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ===================================================================
         SECTION 3: VOUCHER & PROMO AKTIF
         =================================================================== -->
    <?php if (! empty($activeVouchers)): ?>
        <section class="mb-5">
            <div class="nm-card p-3 p-md-4">
                <div class="nm-section-header mb-3">
                    <div>
                        <h2 class="nm-section-title">
                            <i class="bi bi-ticket-perforated-fill text-nm-primary"></i>
                            <span>Voucher & Promo Aktif</span>
                        </h2>
                        <p class="nm-section-subtitle">Salin kode voucher dan nikmati potongan harga serta gratis ongkir saat checkout.</p>
                    </div>
                    <a href="<?= base_url('vouchers') ?>" class="nm-section-link">
                        <span>Lihat Semua Voucher</span>
                        <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                    </a>
                </div>

                <div class="row g-3">
                    <?php foreach ($activeVouchers as $v): ?>
                        <div class="col-md-6 col-xl-3">
                            <?= view('components/voucher_card', ['voucher' => $v]) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===================================================================
         SECTION 4: KATEGORI PILIHAN
         =================================================================== -->
    <section class="mb-5">
        <div class="nm-section-header">
            <div>
                <h2 class="nm-section-title">
                    <i class="bi bi-grid-fill text-nm-primary"></i>
                    <span>Kategori Pilihan</span>
                </h2>
                <p class="nm-section-subtitle">Temukan produk original berdasarkan kategori kebutuhan harian Anda.</p>
            </div>
            <a href="<?= base_url('products') ?>" class="nm-section-link">
                <span>Lihat Semua</span>
                <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
            </a>
        </div>

        <div class="row row-cols-2 row-cols-sm-4 row-cols-md-5 row-cols-lg-7 g-2 g-md-3">
            <?php foreach ($categories as $cat): ?>
                <div class="col">
                    <a href="<?= base_url('category/' . esc($cat['slug'], 'url')) ?>" class="nm-cat-item">
                        <div class="nm-cat-icon">
                            <i class="bi <?= esc($cat['icon'] ?: 'bi-grid') ?>"></i>
                        </div>
                        <div class="nm-cat-name text-truncate w-100"><?= esc($cat['name']) ?></div>
                        <?php if (isset($cat['product_count'])): ?>
                            <div class="nm-cat-count"><?= (int) $cat['product_count'] ?> produk</div>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ===================================================================
         SECTION 5: PRODUK FLASH SALE
         =================================================================== -->
    <?php if ($flashSale && ! empty($flashProducts)): ?>
        <section class="mb-5">
            <div class="nm-card p-3 p-md-4" style="border-color: var(--nm-primary-border); background: linear-gradient(180deg, #FFF7F3 0%, #FFFFFF 38%);">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-2 border-bottom" style="border-color: #FFE4D6 !important;">
                    <div class="d-flex flex-wrap align-items-center gap-2 gap-md-3">
                        <h2 class="nm-section-title text-nm-primary mb-0">
                            <i class="bi bi-lightning-charge-fill"></i>
                            <span><?= esc($flashSale['title']) ?></span>
                        </h2>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-muted fw-medium">Berakhir dalam</span>
                            <div id="nmFlashCountdown" data-endtime="<?= esc($flashSale['end_time'], 'attr') ?>"></div>
                        </div>
                    </div>
                    <a href="<?= base_url('products?discount_only=1') ?>" class="nm-section-link">
                        <span>Lihat Semua</span>
                        <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                    </a>
                </div>

                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-2 g-md-3">
                    <?php foreach ($flashProducts as $fp): ?>
                        <div class="col">
                            <?= view('components/product_card', ['product' => $fp]) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===================================================================
         SECTION 6: PRODUK TERLARIS
         =================================================================== -->
    <?php if (! empty($bestSellers)): ?>
        <section class="mb-5">
            <div class="nm-section-header">
                <div>
                    <h2 class="nm-section-title">
                        <i class="bi bi-fire text-nm-primary"></i>
                        <span>Produk Terlaris</span>
                    </h2>
                    <p class="nm-section-subtitle">Produk paling banyak dibeli dengan rating kepuasan tertinggi minggu ini.</p>
                </div>
                <a href="<?= base_url('products?sort=bestseller') ?>" class="nm-section-link">
                    <span>Lihat Semua</span>
                    <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                </a>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-2 g-md-3">
                <?php foreach ($bestSellers as $p): ?>
                    <div class="col"><?= view('components/product_card', ['product' => $p]) ?></div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===================================================================
         SECTION 7: REKOMENDASI PRODUK
         =================================================================== -->
    <?php if (! empty($featuredProducts)): ?>
        <section class="mb-5">
            <div class="nm-section-header">
                <div>
                    <h2 class="nm-section-title">
                        <i class="bi bi-award-fill text-nm-primary"></i>
                        <span>Rekomendasi Produk Pilihan</span>
                    </h2>
                    <p class="nm-section-subtitle">Kurasi produk unggulan berkualitas terbaik dari mitra penjual terverifikasi.</p>
                </div>
                <a href="<?= base_url('products') ?>" class="nm-section-link">
                    <span>Lihat Semua</span>
                    <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                </a>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-2 g-md-3">
                <?php foreach ($featuredProducts as $p): ?>
                    <div class="col"><?= view('components/product_card', ['product' => $p]) ?></div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===================================================================
         SECTION 8: OFFICIAL STORE
         =================================================================== -->
    <?php if (! empty($officialStores)): ?>
        <section class="mb-5">
            <div class="nm-section-header">
                <div>
                    <h2 class="nm-section-title">
                        <i class="bi bi-patch-check-fill text-success"></i>
                        <span>Official Store Terverifikasi</span>
                    </h2>
                    <p class="nm-section-subtitle">Belanja bebas khawatir langsung dari toko resmi yang telah lolos verifikasi KYC NEXTMARKET.</p>
                </div>
                <a href="<?= base_url('stores') ?>" class="nm-section-link">
                    <span>Lihat Semua Toko</span>
                    <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                </a>
            </div>

            <div class="row g-3">
                <?php foreach ($officialStores as $st): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="nm-store-card">
                            <div>
                                <div class="d-flex align-items-center gap-3 mb-3 min-w-0">
                                    <img src="<?= esc(media_url($st['logo'], 'store', $st['store_name']), 'attr') ?>"
                                         alt="<?= esc($st['store_name'], 'attr') ?>"
                                         width="54" height="54"
                                         class="rounded-3 border object-fit-cover flex-shrink-0">
                                    <div class="flex-grow-1 min-w-0 overflow-hidden">
                                        <div class="d-flex align-items-center gap-1">
                                            <a href="<?= base_url('store/' . esc($st['slug'], 'url')) ?>" class="fw-bold text-dark text-truncate">
                                                <?= esc($st['store_name']) ?>
                                            </a>
                                            <i class="bi bi-patch-check-fill text-success flex-shrink-0" title="Official Verified"></i>
                                        </div>
                                        <div class="small text-muted text-truncate" style="font-size: 0.78rem;">
                                            <i class="bi bi-geo-alt text-nm-primary"></i> <?= esc($st['city']) ?> •
                                            <i class="bi bi-star-fill text-warning"></i> <?= number_format((float) $st['rating_avg'], 1) ?> •
                                            <?= (int) $st['product_count'] ?> Produk
                                        </div>
                                    </div>
                                </div>

                                <?php if (! empty($st['preview_products'])): ?>
                                    <div class="row g-2 mb-3">
                                        <?php foreach ($st['preview_products'] as $pp): ?>
                                            <div class="col-4">
                                                <a href="<?= base_url('product/' . esc($pp['slug'], 'url')) ?>" class="d-block border rounded-3 overflow-hidden bg-light" title="<?= esc($pp['name'], 'attr') ?>">
                                                    <div style="aspect-ratio: 1/1;">
                                                        <img src="<?= esc(media_url($pp['primary_image'] ?? null, 'product', $pp['name']), 'attr') ?>" alt="<?= esc($pp['name'], 'attr') ?>" class="w-100 h-100 object-fit-cover" loading="lazy">
                                                    </div>
                                                    <div class="p-1 text-center bg-white border-top fw-bold text-nm-primary text-truncate" style="font-size: 0.7rem;">
                                                        <?= rupiah(effective_price($pp)) ?>
                                                    </div>
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <a href="<?= base_url('store/' . esc($st['slug'], 'url')) ?>" class="btn btn-nm-outline btn-sm w-100 py-2">
                                <i class="bi bi-shop me-1"></i>Kunjungi Official Store
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===================================================================
         SECTION 9: PRODUK TERBARU
         =================================================================== -->
    <?php if (! empty($newestProducts)): ?>
        <section class="mb-5">
            <div class="nm-section-header">
                <div>
                    <h2 class="nm-section-title">
                        <i class="bi bi-sparkles text-nm-primary"></i>
                        <span>Produk Terbaru</span>
                    </h2>
                    <p class="nm-section-subtitle">Rilis katalog terbaru yang siap dikirim langsung ke alamat Anda.</p>
                </div>
                <a href="<?= base_url('products?sort=newest') ?>" class="nm-section-link">
                    <span>Lihat Semua</span>
                    <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
                </a>
            </div>

            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-2 g-md-3">
                <?php foreach ($newestProducts as $p): ?>
                    <div class="col"><?= view('components/product_card', ['product' => $p]) ?></div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- ===================================================================
         SECTION 10: PROMO BERDASARKAN KATEGORI
         =================================================================== -->
    <section class="mb-5">
        <div class="nm-section-header">
            <div>
                <h2 class="nm-section-title">
                    <i class="bi bi-tags-fill text-nm-primary"></i>
                    <span>Promo Berdasarkan Kategori</span>
                </h2>
                <p class="nm-section-subtitle">Penawaran harga spesial dari berbagai kategori favorit pelanggan.</p>
            </div>
            <a href="<?= base_url('products?discount_only=1') ?>" class="nm-section-link">
                <span>Lihat Semua Promo</span>
                <i class="bi bi-arrow-right-short fs-5 lh-1"></i>
            </a>
        </div>

        <!-- Category Spotlight Cards -->
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <a href="<?= base_url('category/smartphone') ?>" class="nm-card p-3 px-4 d-flex align-items-center justify-content-between text-decoration-none h-100" style="border-left: 4px solid var(--nm-primary);">
                    <div>
                        <span class="badge bg-nm-primary-soft text-nm-primary mb-1">GADGET & TECH</span>
                        <h6 class="fw-bold mb-1 text-dark">Smartphone, Laptop & Audio</h6>
                        <span class="small text-muted">Garansi resmi & kode voucher TECH25K</span>
                    </div>
                    <span class="nm-cat-icon m-0"><i class="bi bi-phone"></i></span>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= base_url('category/fashion-wanita') ?>" class="nm-card p-3 px-4 d-flex align-items-center justify-content-between text-decoration-none h-100" style="border-left: 4px solid var(--nm-secondary);">
                    <div>
                        <span class="badge bg-light text-dark border mb-1">FASHION & BEAUTY</span>
                        <h6 class="fw-bold mb-1 text-dark">Koleksi Lokal & Skincare BPOM</h6>
                        <span class="small text-muted">Diskon ekstra s/d 15% kode ARUNIKA15</span>
                    </div>
                    <span class="nm-cat-icon m-0"><i class="bi bi-handbag"></i></span>
                </a>
            </div>
            <div class="col-md-4">
                <a href="<?= base_url('category/rumah-tangga') ?>" class="nm-card p-3 px-4 d-flex align-items-center justify-content-between text-decoration-none h-100" style="border-left: 4px solid var(--nm-success);">
                    <div>
                        <span class="badge bg-success-subtle text-success mb-1">LIVING & KULINER</span>
                        <h6 class="fw-bold mb-1 text-dark">Rumah Tangga & Kopi Nusantara</h6>
                        <span class="small text-muted">Gratis ongkir pakai kode NEXTONGKIR</span>
                    </div>
                    <span class="nm-cat-icon m-0"><i class="bi bi-house-heart"></i></span>
                </a>
            </div>
        </div>

        <?php if (! empty($discountProducts)): ?>
            <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-2 g-md-3">
                <?php foreach ($discountProducts as $p): ?>
                    <div class="col"><?= view('components/product_card', ['product' => $p]) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ===================================================================
         SECTION 11: KEUNGGULAN NEXTMARKET
         =================================================================== -->
    <section class="mb-5">
        <div class="nm-card p-4">
            <div class="row g-4">
                <div class="col-sm-6 col-lg-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="nm-stat-icon bg-nm-primary-soft text-nm-primary"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <h6 class="fw-bold mb-1" style="font-size: 0.94rem;">100% Proteksi Escrow</h6>
                            <p class="small text-muted mb-0">Dana pembayaran ditahan aman dan baru diteruskan ke penjual setelah barang diterima.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="nm-stat-icon bg-success-subtle text-success"><i class="bi bi-patch-check"></i></span>
                        <div>
                            <h6 class="fw-bold mb-1" style="font-size: 0.94rem;">Penjual Terverifikasi KYC</h6>
                            <p class="small text-muted mb-0">Seluruh toko diwajibkan melewati verifikasi identitas dan rekening oleh Admin.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="nm-stat-icon bg-info-subtle text-info"><i class="bi bi-truck"></i></span>
                        <div>
                            <h6 class="fw-bold mb-1" style="font-size: 0.94rem;">Pengiriman Multi-Kurir</h6>
                            <p class="small text-muted mb-0">Dukungan pelacakan resi transparan ke berbagai kota di seluruh Indonesia.</p>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="d-flex align-items-start gap-3">
                        <span class="nm-stat-icon bg-warning-subtle text-warning"><i class="bi bi-arrow-repeat"></i></span>
                        <div>
                            <h6 class="fw-bold mb-1" style="font-size: 0.94rem;">Jaminan Refund Mudah</h6>
                            <p class="small text-muted mb-0">Pusat resolusi komplain adil jika pesanan rusak atau tidak sesuai deskripsi.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================================================================
         SECTION 12: NEWSLETTER & SELLER CTA BANNER
         =================================================================== -->
    <section class="mb-2">
        <div class="rounded-4 p-4 p-md-5 text-white" style="background-color: var(--nm-secondary);">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <span class="badge bg-nm-primary mb-2 px-3 py-1 rounded-pill">INFO PROMO EKSKLUSIF</span>
                    <h3 class="fw-bolder mb-2" style="font-size: 1.5rem;">Jangan Lewatkan Info Flash Sale & Voucher Mingguan</h3>
                    <p class="small text-white-50 mb-0" style="max-width: 540px;">
                        Dapatkan pembaruan kampanye diskon bulanan, kode gratis ongkir terbaru, serta kurasi produk Official Store langsung di kotak masuk Anda.
                    </p>
                </div>
                <div class="col-lg-5">
                    <form onsubmit="event.preventDefault(); NextMarket.showToast('Terima kasih! Email Anda telah terdaftar untuk info promo NEXTMARKET.'); this.reset();" class="d-flex flex-column flex-sm-row gap-2">
                        <input type="email" class="form-control py-2 px-3 border-0" placeholder="Masukkan alamat email Anda..." required aria-label="Email Newsletter">
                        <button type="submit" class="btn btn-nm-primary px-4 py-2 flex-shrink-0">Berlangganan</button>
                    </form>
                    <div class="small text-white-50 mt-2" style="font-size: 0.74rem;">
                        Ingin mulai berjualan? <a href="<?= base_url('register/seller') ?>" class="text-white fw-semibold text-decoration-underline">Buka Toko Seller Gratis &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

</div>
<?= $this->endSection() ?>

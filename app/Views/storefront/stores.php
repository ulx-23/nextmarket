<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container">
    <!-- Directory Header -->
    <div class="nm-card p-4 mb-4" style="background: linear-gradient(135deg, #172033 0%, #24314D 100%); color: #fff;">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <span class="badge bg-nm-primary mb-2 px-3 py-1 rounded-pill">OFFICIAL DIRECTORY</span>
                <h1 class="fw-bolder mb-1" style="font-size: 1.55rem;">Official Store & Mitra Toko Terverifikasi</h1>
                <p class="small text-white-50 mb-0">Seluruh toko di direktori ini telah melewati verifikasi dokumen KYC & rekening bank oleh tim NEXTMARKET.</p>
            </div>
            <div class="col-lg-5">
                <form method="get" class="d-flex flex-wrap flex-sm-nowrap gap-2">
                    <input type="text" name="q" value="<?= esc($q, 'attr') ?>" class="form-control form-control-sm border-0 py-2" placeholder="Cari nama toko atau kota...">
                    <select name="city" class="form-select form-select-sm border-0 py-2" style="max-width: 160px;" onchange="this.form.submit()">
                        <option value="">Semua Kota</option>
                        <?php foreach ($storeCities as $ct): ?>
                            <option value="<?= esc($ct, 'attr') ?>" <?= $activeCity === $ct ? 'selected' : '' ?>><?= esc($ct) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-nm-primary btn-sm px-3">Cari</button>
                </form>
            </div>
        </div>
    </div>

    <?php if (empty($stores)): ?>
        <div class="nm-card p-5 text-center">
            <i class="bi bi-shop fs-1 text-muted"></i>
            <h5 class="fw-bold mt-3">Toko Tidak Ditemukan</h5>
            <p class="small text-muted">Coba kata kunci atau filter kota yang berbeda.</p>
            <a href="<?= base_url('stores') ?>" class="btn btn-nm-primary btn-sm px-4">Lihat Semua Toko</a>
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($stores as $st): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="nm-store-card">
                        <div>
                            <div class="d-flex align-items-center gap-3 mb-3 min-w-0">
                                <img src="<?= esc(media_url($st['logo'], 'store', $st['store_name']), 'attr') ?>"
                                     alt="<?= esc($st['store_name'], 'attr') ?>"
                                     width="60" height="60"
                                     class="rounded-3 border object-fit-cover flex-shrink-0">
                                <div class="flex-grow-1 min-w-0 overflow-hidden">
                                    <div class="d-flex align-items-center gap-1 mb-1">
                                        <a href="<?= base_url('store/' . esc($st['slug'], 'url')) ?>" class="fw-bold text-dark text-truncate">
                                            <?= esc($st['store_name']) ?>
                                        </a>
                                        <i class="bi bi-patch-check-fill text-success flex-shrink-0"></i>
                                    </div>
                                    <div class="small text-muted text-truncate"><?= esc($st['tagline'] ?: $st['description']) ?></div>
                                    <div class="small text-muted mt-1" style="font-size: 0.75rem;">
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
                                            <a href="<?= base_url('product/' . esc($pp['slug'], 'url')) ?>" class="d-block border rounded-3 overflow-hidden bg-light">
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

                        <div class="d-flex gap-2">
                            <a href="<?= base_url('store/' . esc($st['slug'], 'url')) ?>" class="btn btn-nm-primary btn-sm flex-grow-1 py-2">
                                <i class="bi bi-shop me-1"></i>Kunjungi Toko
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

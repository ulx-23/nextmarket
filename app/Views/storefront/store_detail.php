<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= base_url('/') ?>" class="text-muted">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= base_url('stores') ?>" class="text-muted">Official Store</a></li>
            <li class="breadcrumb-item active text-dark fw-semibold"><?= esc($store['store_name']) ?></li>
        </ol>
    </nav>

    <!-- Store Hero Header -->
    <div class="nm-card overflow-hidden mb-4">
        <div class="p-4 text-white" style="background: linear-gradient(135deg, #172033 0%, #24314D 100%);">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8 d-flex flex-wrap flex-sm-nowrap align-items-center gap-3 gap-md-4">
                    <img src="<?= esc(media_url($store['logo'], 'store', $store['store_name']), 'attr') ?>"
                         alt="<?= esc($store['store_name'], 'attr') ?>"
                         width="84" height="84"
                         class="rounded-4 border border-2 border-white object-fit-cover bg-white flex-shrink-0">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h1 class="fw-bolder mb-0" style="font-size: 1.4rem;"><?= esc($store['store_name']) ?></h1>
                            <span class="badge bg-success rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                                <i class="bi bi-patch-check-fill me-1"></i>Official Verified
                            </span>
                        </div>
                        <p class="small text-white-50 mb-2"><?= esc($store['tagline'] ?: $store['description']) ?></p>
                        <div class="d-flex flex-wrap gap-3 small">
                            <span><i class="bi bi-geo-alt-fill text-nm-primary me-1"></i><?= esc($store['city'] . ', ' . $store['province']) ?></span>
                            <span><i class="bi bi-star-fill text-warning me-1"></i><strong><?= number_format((float) $store['rating_avg'], 2) ?></strong> Rating</span>
                            <span><i class="bi bi-bag-check-fill text-info me-1"></i><strong><?= (int) $store['total_sales'] ?></strong> Terjual</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 d-flex gap-2 justify-content-lg-end">
                    <form action="<?= base_url('chat/start') ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="store_id" value="<?= (int) $store['id'] ?>">
                        <button type="submit" class="btn btn-nm-primary px-4 py-2">
                            <i class="bi bi-chat-dots-fill me-1"></i>Chat Penjual
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php if (! empty($store['description'])): ?>
            <div class="px-4 py-3 bg-white small text-muted border-top d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-nm-primary"></i>
                <span><strong>Tentang Toko:</strong> <?= esc($store['description']) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <!-- Store Vouchers -->
    <?php if (! empty($vouchers)): ?>
        <div class="nm-card p-3 p-md-4 mb-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-ticket-perforated-fill text-nm-primary me-2"></i>Voucher Khusus <?= esc($store['store_name']) ?></h6>
            <div class="row g-3">
                <?php foreach ($vouchers as $v): ?>
                    <div class="col-md-6 col-xl-4">
                        <?= view('components/voucher_card', ['voucher' => $v]) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Store Catalog & Sort Toolbar -->
    <div class="nm-card p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h5 class="fw-bold mb-0" style="font-size: 1.05rem;">Etalase Produk <span class="text-muted fw-normal">(<?= (int) $result['total'] ?>)</span></h5>
        <form method="get" class="d-flex flex-wrap flex-sm-nowrap gap-2 m-0">
            <div class="input-group input-group-sm" style="min-width: 210px;">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" value="<?= esc($q, 'attr') ?>" class="form-control" placeholder="Cari di etalase toko ini...">
            </div>
            <select name="sort" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                <option value="bestseller" <?= $sort === 'bestseller' ? 'selected' : '' ?>>Terlaris</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Harga Terendah</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Harga Tertinggi</option>
            </select>
        </form>
    </div>

    <?php if (empty($result['items'])): ?>
        <div class="nm-card p-5 text-center">
            <i class="bi bi-box-seam fs-1 text-muted"></i>
            <h6 class="fw-bold mt-2">Tidak ada produk yang cocok di etalase ini.</h6>
        </div>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-4 row-cols-lg-6 g-2 g-md-3">
            <?php foreach ($result['items'] as $p): ?>
                <div class="col"><?= view('components/product_card', ['product' => $p]) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?= view('components/pagination', ['page' => $result['page'], 'totalPages' => $result['total_pages']]) ?>
</div>
<?= $this->endSection() ?>

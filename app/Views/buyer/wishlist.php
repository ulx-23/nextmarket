<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-heart-fill text-danger me-2"></i>Wishlist Produk Favorit</h5>
            <span class="small text-muted">Simpan produk incaran Anda dan pantau promo harga terbaiknya.</span>
        </div>
        <span class="nm-badge nm-badge-neutral"><?= count($products) ?> Produk</span>
    </div>

    <?php if (empty($products)): ?>
        <div class="text-center py-5 text-muted small">
            <div class="nm-cat-icon mx-auto mb-3" style="width: 60px; height: 60px; font-size: 1.5rem;">
                <i class="bi bi-heart"></i>
            </div>
            <h6 class="fw-bold text-dark">Belum Ada Produk di Wishlist</h6>
            <p class="mb-3">Klik ikon hati pada kartu produk untuk menyimpan produk favorit Anda.</p>
            <a href="<?= base_url('products') ?>" class="btn btn-nm-primary btn-sm px-4 py-2">Jelajahi Produk</a>
        </div>
    <?php else: ?>
        <div class="row row-cols-2 row-cols-md-3 row-cols-xl-4 g-2 g-md-3">
            <?php foreach ($products as $p): ?>
                <div class="col"><?= view('components/product_card', ['product' => $p]) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="nm-card p-4">
    <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-star-fill text-warning me-2"></i>Riwayat Ulasan Produk Saya</h5>
            <span class="small text-muted">Ulasan pembelian terverifikasi yang telah Anda bagikan.</span>
        </div>
        <span class="nm-badge nm-badge-neutral"><?= count($reviews) ?> Ulasan</span>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="text-center py-5 text-muted small">
            <i class="bi bi-chat-square-quote fs-2 d-block mb-2"></i>
            Anda belum memberikan ulasan produk.
        </div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($reviews as $r): ?>
                <div class="border rounded-3 p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small mb-2">
                        <a href="<?= base_url('product/' . esc($r['product_slug'], 'url')) ?>" class="fw-bold text-nm-primary">
                            <?= esc($r['product_name']) ?>
                        </a>
                        <span class="text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
                    </div>
                    <div class="text-warning small mb-2">
                        <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi <?= $i <= (int) $r['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i><?php endfor; ?>
                    </div>
                    <p class="small mb-0 text-dark"><?= esc($r['comment']) ?></p>
                    <?php if (! empty($r['seller_reply'])): ?>
                        <div class="bg-nm-primary-soft border-start border-3 rounded-3 p-2 px-3 small mt-2" style="border-color: var(--nm-primary) !important;">
                            <strong class="text-nm-primary">Balasan <?= esc($r['store_name']) ?>:</strong> <?= esc($r['seller_reply']) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

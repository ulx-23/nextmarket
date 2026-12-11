<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
        <div>
            <h6 class="fw-bold mb-0"><i class="bi bi-star-fill text-warning me-2"></i>Ulasan Pembeli Terhadap Produk Toko</h6>
            <span class="small text-muted">Berikan tanggapan ramah untuk meningkatkan reputasi toko Anda.</span>
        </div>
        <span class="nm-badge nm-badge-neutral"><?= count($reviews) ?> Ulasan</span>
    </div>

    <?php if (empty($reviews)): ?>
        <div class="text-center py-5 text-muted small">Belum ada ulasan pembeli yang masuk.</div>
    <?php else: ?>
        <div class="d-grid gap-3">
            <?php foreach ($reviews as $r): ?>
                <div class="border rounded-4 p-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                        <div>
                            <strong class="small text-dark"><?= esc($r['buyer_name']) ?></strong>
                            <span class="text-muted small mx-1">mengulas</span>
                            <a href="<?= base_url('product/' . esc($r['product_slug'], 'url')) ?>" target="_blank" class="small fw-semibold text-nm-primary"><?= esc($r['product_name']) ?></a>
                        </div>
                        <small class="text-muted"><?= time_ago($r['created_at']) ?></small>
                    </div>
                    <div class="text-warning small mb-2">
                        <?php for ($i = 1; $i <= 5; $i++): ?><i class="bi <?= $i <= (int) $r['rating'] ? 'bi-star-fill' : 'bi-star' ?>"></i><?php endfor; ?>
                    </div>
                    <p class="small mb-3 text-dark"><?= esc($r['comment']) ?></p>

                    <form action="<?= base_url('seller/reviews/reply/' . (int) $r['id']) ?>" method="post" class="d-flex flex-wrap flex-sm-nowrap gap-2 m-0">
                        <?= csrf_field() ?>
                        <input type="text" name="seller_reply" value="<?= esc($r['seller_reply'] ?? '', 'attr') ?>" class="form-control form-control-sm" placeholder="Tulis balasan resmi toko untuk pembeli..." required>
                        <button type="submit" class="btn btn-nm-primary btn-sm px-3 text-nowrap"><?= ! empty($r['seller_reply']) ? 'Perbarui Balasan' : 'Kirim Balasan' ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

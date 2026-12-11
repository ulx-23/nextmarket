<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-chat-square-quote text-nm-primary me-2"></i>Moderasi Ulasan & Rating Pembeli</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>Pembeli</th><th>Produk & Toko</th><th>Rating</th><th>Komentar Ulasan</th><th>Status</th><th class="text-end">Moderasi</th></tr>
            </thead>
            <tbody>
                <?php foreach ($reviews as $r): ?>
                    <tr>
                        <td class="fw-semibold text-dark"><?= esc($r['buyer_name']) ?></td>
                        <td><div class="fw-bold"><?= esc($r['product_name']) ?></div><small class="text-muted"><?= esc($r['store_name']) ?></small></td>
                        <td class="text-warning fw-bold text-nowrap"><?= (int) $r['rating'] ?> <i class="bi bi-star-fill"></i></td>
                        <td><?= esc($r['comment']) ?></td>
                        <td><?= status_badge($r['moderation_status']) ?></td>
                        <td class="text-end">
                            <form action="<?= base_url('admin/reviews/moderate/' . (int) $r['id']) ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm <?= $r['moderation_status'] === 'approved' ? 'btn-outline-danger' : 'btn-success' ?>">
                                    <?= $r['moderation_status'] === 'approved' ? 'Sembunyikan' : 'Tampilkan' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

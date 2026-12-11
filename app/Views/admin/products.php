<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
        <div class="d-flex flex-wrap gap-2">
            <?php foreach (['' => 'Semua Produk', 'pending' => 'Menunggu Moderasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $k => $lbl): ?>
                <a href="<?= base_url('admin/products' . ($k ? '?mod=' . $k : '')) ?>"
                   class="btn btn-sm rounded-pill px-3 <?= $activeMod === $k ? 'btn-nm-primary' : 'btn-nm-ghost' ?>"><?= esc($lbl) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="get" class="d-flex gap-2 m-0">
            <input type="text" name="q" value="<?= esc($q, 'attr') ?>" class="form-control form-control-sm" placeholder="Cari produk atau SKU...">
            <button type="submit" class="btn btn-nm-dark btn-sm px-3">Cari</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>Produk</th><th>Toko & Kategori</th><th>Harga</th><th>Pilihan</th><th>Moderasi</th><th class="text-end">Keputusan</th></tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= esc(media_url($p['primary_image'], 'product', $p['name']), 'attr') ?>" alt="" width="44" height="44" class="rounded-3 border object-fit-cover bg-light">
                                <div>
                                    <a href="<?= base_url('product/' . esc($p['slug'], 'url')) ?>" target="_blank" class="fw-bold text-dark"><?= esc($p['name']) ?></a>
                                    <div class="text-muted font-monospace" style="font-size: 0.74rem;">SKU: <?= esc($p['sku']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><div class="fw-medium"><?= esc($p['store_name']) ?></div><small class="text-muted"><?= esc($p['category_name']) ?></small></td>
                        <td class="fw-bold text-nm-primary tabular-nums"><?= rupiah(effective_price($p)) ?></td>
                        <td>
                            <form action="<?= base_url('admin/products/moderate/' . (int) $p['id']) ?>" method="post" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_featured">
                                <button type="submit" class="btn btn-sm <?= (int) $p['is_featured'] === 1 ? 'btn-warning text-dark fw-bold' : 'btn-nm-ghost' ?>" title="Rekomendasi Pilihan">
                                    <i class="bi bi-star-fill"></i>
                                </button>
                            </form>
                        </td>
                        <td><?= status_badge($p['moderation_status']) ?></td>
                        <td class="text-end">
                            <form action="<?= base_url('admin/products/moderate/' . (int) $p['id']) ?>" method="post" class="d-inline-flex gap-1 m-0">
                                <?= csrf_field() ?>
                                <button type="submit" name="action" value="approved" class="btn btn-success btn-sm">Approve</button>
                                <button type="submit" name="action" value="rejected" class="btn btn-outline-danger btn-sm">Tolak</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

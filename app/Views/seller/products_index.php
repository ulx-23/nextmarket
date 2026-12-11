<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-4 border-bottom">
        <form method="get" class="d-flex gap-2 m-0">
            <div class="input-group input-group-sm" style="min-width: 240px;">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="q" value="<?= esc($q, 'attr') ?>" class="form-control" placeholder="Cari nama produk atau SKU...">
            </div>
            <button type="submit" class="btn btn-nm-ghost btn-sm px-3">Cari</button>
        </form>
        <a href="<?= base_url('seller/products/create') ?>" class="btn btn-nm-primary btn-sm px-3 py-2">
            <i class="bi bi-plus-lg me-1"></i>Tambah Produk Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Terjual</th>
                    <th>Tayang</th>
                    <th>Moderasi</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-5">
                            <i class="bi bi-box-seam fs-2 d-block mb-2"></i>
                            Belum ada produk di katalog toko Anda. Klik <strong>Tambah Produk Baru</strong> untuk mulai berjualan.
                        </td>
                    </tr>
                <?php else: foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= esc(media_url($p['primary_image'], 'product', $p['name']), 'attr') ?>" alt="" width="48" height="48" class="rounded-3 border object-fit-cover bg-light">
                                <div>
                                    <div class="fw-bold text-dark"><?= esc($p['name']) ?></div>
                                    <div class="text-muted font-monospace" style="font-size: 0.74rem;">
                                        SKU: <?= esc($p['sku']) ?>
                                        <?php if ((int) $p['has_variants'] === 1): ?>
                                            • <span class="text-nm-primary fw-semibold">Multi-Variasi</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="text-muted"><?= esc($p['category_name']) ?></td>
                        <td>
                            <div class="fw-bold text-nm-primary tabular-nums"><?= rupiah(effective_price($p)) ?></div>
                            <?php if (! empty($p['discount_price']) && (float) $p['discount_price'] < (float) $p['base_price']): ?>
                                <small class="text-muted text-decoration-line-through tabular-nums"><?= rupiah($p['base_price']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="fw-bold tabular-nums <?= (int) $p['total_stock'] <= 5 ? 'text-danger' : 'text-dark' ?>">
                                <?= (int) $p['total_stock'] ?>
                            </span>
                        </td>
                        <td class="tabular-nums"><?= (int) $p['sold_count'] ?></td>
                        <td><?= status_badge($p['status']) ?></td>
                        <td><?= status_badge($p['moderation_status']) ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="<?= base_url('product/' . esc($p['slug'], 'url')) ?>" target="_blank" class="btn btn-nm-ghost btn-sm px-2" title="Pratinjau Storefront"><i class="bi bi-eye"></i></a>
                                <a href="<?= base_url('seller/products/edit/' . (int) $p['id']) ?>" class="btn btn-nm-outline btn-sm px-2" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form action="<?= base_url('seller/products/delete/' . (int) $p['id']) ?>" method="post" class="m-0" data-confirm="Hapus produk ini dari katalog toko?">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-outline-danger btn-sm px-2" title="Hapus"><i class="bi bi-trash3"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

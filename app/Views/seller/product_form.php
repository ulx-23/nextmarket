<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<?php
$isEdit = ! empty($product);
$action = $isEdit ? base_url('seller/products/update/' . (int) $product['id']) : base_url('seller/products/store');
?>
<div class="nm-card p-4">
    <div class="d-flex justify-content-between align-items-center pb-3 mb-4 border-bottom">
        <div>
            <h5 class="fw-bold mb-0"><?= $isEdit ? 'Perbarui Informasi Produk' : 'Tambah Produk Katalog Baru' ?></h5>
            <span class="small text-muted">Pastikan foto produk jelas, deskripsi akurat, dan stok sesuai ketersediaan gudang.</span>
        </div>
        <a href="<?= base_url('seller/products') ?>" class="btn btn-nm-ghost btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    </div>

    <form action="<?= $action ?>" method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-card-text text-nm-primary me-2"></i>Informasi Utama Produk</h6>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Produk</label>
                    <input type="text" name="name" value="<?= esc(old('name', $product['name'] ?? ''), 'attr') ?>" class="form-control" placeholder="Contoh: Mechanical Keyboard Wireless RGB Hot-Swap" required>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori Marketplace</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) old('category_id', $product['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= esc($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kode SKU Utama</label>
                        <input type="text" name="sku" value="<?= esc(old('sku', $product['sku'] ?? ('SKU-' . strtoupper(bin2hex(random_bytes(2))))), 'attr') ?>" class="form-control font-monospace" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Ringkasan Singkat</label>
                    <input type="text" name="short_description" value="<?= esc(old('short_description', $product['short_description'] ?? ''), 'attr') ?>" class="form-control" placeholder="Highlight singkat keunggulan produk (maks 300 karakter)">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi Lengkap Produk</label>
                    <textarea name="description" rows="5" class="form-control" required><?= esc(old('description', strip_tags($product['description'] ?? ''))) ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label small fw-semibold">Tabel Spesifikasi (Format <code>Nama: Nilai</code> per baris)</label>
                    <textarea name="specs_text" rows="4" class="form-control font-monospace small" placeholder="Garansi: Resmi 12 Bulan&#10;Material: Aluminium Alloy"><?= esc(old('specs_text', $specsText)) ?></textarea>
                </div>

                <!-- Dynamic Product Variants -->
                <div class="border rounded-4 p-3 p-md-4 bg-light">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <h6 class="fw-bold mb-0"><i class="bi bi-layers text-nm-primary me-1"></i>Variasi Produk (Warna & Ukuran — Opsional)</h6>
                        <?php if (! $isEdit): ?>
                            <button type="button" class="btn btn-nm-outline btn-sm bg-white" onclick="addVariantRow()">
                                <i class="bi bi-plus-lg me-1"></i>Tambah Variasi
                            </button>
                        <?php endif; ?>
                    </div>
                    <p class="small text-muted mb-3">Biarkan kosong jika produk menggunakan harga dan stok tunggal.</p>
                    <div id="nmVariantsContainer" class="d-grid gap-2">
                        <?php foreach ($variants as $v): ?>
                            <div class="row g-2 align-items-center">
                                <input type="hidden" name="existing_variant_id[]" value="<?= (int) $v['id'] ?>">
                                <div class="col-md-3">
                                    <input type="text" class="form-control form-control-sm bg-white" value="<?= esc($v['color'] ?? '', 'attr') ?>" readonly>
                                </div>
                                <div class="col-md-2">
                                    <input type="text" class="form-control form-control-sm bg-white" value="<?= esc($v['size'] ?? '', 'attr') ?>" readonly>
                                </div>
                                <div class="col-md-3">
                                    <input type="text" class="form-control form-control-sm font-monospace bg-white" value="<?= esc($v['sku'], 'attr') ?>" readonly>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="variant_price[]" class="form-control form-control-sm bg-white" value="<?= (float) $v['price'] ?>" placeholder="Harga">
                                </div>
                                <div class="col-md-2">
                                    <input type="number" name="variant_stock[]" class="form-control form-control-sm bg-white" value="<?= (int) $v['stock'] ?>" placeholder="Stok">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Pricing, Stock, Weight & Multi-Image Upload -->
            <div class="col-lg-4">
                <div class="border rounded-4 p-3 p-md-4 bg-light">
                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-tag text-nm-primary me-2"></i>Harga, Stok & Galeri Foto</h6>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Harga Normal (Rp)</label>
                        <input type="number" name="base_price" value="<?= esc(old('base_price', $product['base_price'] ?? ''), 'attr') ?>" class="form-control bg-white" min="100" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Harga Diskon (Rp — Opsional)</label>
                        <input type="number" name="discount_price" value="<?= esc(old('discount_price', $product['discount_price'] ?? ''), 'attr') ?>" class="form-control bg-white" placeholder="Kosongkan jika tanpa diskon">
                    </div>

                    <?php if (empty($variants)): ?>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Stok Tersedia (Tanpa Variasi)</label>
                            <input type="number" name="stock" value="<?= esc(old('stock', $baseStock), 'attr') ?>" class="form-control bg-white" min="0">
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Berat Kemasan (Gram)</label>
                        <input type="number" name="weight_gram" value="<?= esc(old('weight_gram', $product['weight_gram'] ?? 500), 'attr') ?>" class="form-control bg-white" min="50" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status Penjualan</label>
                        <select name="status" class="form-select bg-white">
                            <option value="active" <?= ($product['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif (Ditampilkan)</option>
                            <option value="draft" <?= ($product['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                            <option value="inactive" <?= ($product['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Foto Produk (Rasio 1:1 Disarankan)</label>
                        <input type="file" name="images[]" multiple accept="image/*" class="form-control bg-white">
                        <?php if (! empty($images)): ?>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <?php foreach ($images as $im): ?>
                                    <img src="<?= esc(media_url($im['image_path'], 'product'), 'attr') ?>" alt="" width="60" height="60" class="rounded-3 border object-fit-cover bg-white">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-nm-primary py-2">
                            <i class="bi bi-check2-circle me-1"></i><?= $isEdit ? 'Simpan Perubahan' : 'Terbitkan Produk' ?>
                        </button>
                        <a href="<?= base_url('seller/products') ?>" class="btn btn-nm-ghost bg-white py-2">Batal</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function addVariantRow() {
    const container = document.getElementById('nmVariantsContainer');
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-center';
    row.innerHTML = `
        <div class="col-md-3"><input type="text" name="variant_color[]" class="form-control form-control-sm bg-white" placeholder="Warna (Hitam)"></div>
        <div class="col-md-2"><input type="text" name="variant_size[]" class="form-control form-control-sm bg-white" placeholder="Ukuran (L)"></div>
        <div class="col-md-3"><input type="text" name="variant_sku[]" class="form-control form-control-sm bg-white" placeholder="SKU Variasi"></div>
        <div class="col-md-2"><input type="number" name="variant_price[]" class="form-control form-control-sm bg-white" placeholder="Harga"></div>
        <div class="col-md-2 d-flex gap-1">
            <input type="number" name="variant_stock[]" class="form-control form-control-sm bg-white" value="10" placeholder="Stok">
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="this.closest('.row').remove()">&times;</button>
        </div>`;
    container.appendChild(row);
}
</script>
<?= $this->endSection() ?>

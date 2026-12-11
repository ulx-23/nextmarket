<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-shop text-nm-primary me-2"></i>Profil & Pengaturan Operasional Toko</h6>
            <form action="<?= base_url('seller/settings') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nama Toko</label>
                        <input type="text" name="store_name" value="<?= esc($store['store_name'], 'attr') ?>" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor Kontak Toko</label>
                        <input type="text" name="phone" value="<?= esc($store['phone'] ?? '', 'attr') ?>" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Tagline Toko</label>
                        <input type="text" name="tagline" value="<?= esc($store['tagline'] ?? '', 'attr') ?>" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Kota Pengiriman Asal</label>
                        <select name="city_code" class="form-select">
                            <?php foreach ($cities as $code => $c): ?>
                                <option value="<?= esc($code, 'attr') ?>" <?= ($store['city_code'] ?? '') === $code ? 'selected' : '' ?>>
                                    <?= esc($c['city'] . ' — ' . $c['province']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Kode Pos</label>
                        <input type="text" name="postal_code" value="<?= esc($store['postal_code'] ?? '', 'attr') ?>" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap Toko / Gudang</label>
                        <textarea name="full_address" rows="2" class="form-control" required><?= esc($store['full_address'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Deskripsi Toko</label>
                        <textarea name="description" rows="3" class="form-control"><?= esc($store['description'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Perbarui Logo Toko</label>
                        <input type="file" name="logo" accept="image/*" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Perbarui Banner Toko</label>
                        <input type="file" name="banner" accept="image/*" class="form-control">
                    </div>
                    <div class="col-12 pt-2">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_open" value="1" id="chkOpen" <?= (int) $store['is_open'] === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold small" for="chkOpen">Toko Buka & Siap Menerima Pesanan</label>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn btn-nm-primary px-4 py-2">
                    <i class="bi bi-check2-circle me-1"></i>Simpan Pengaturan Toko
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-patch-check text-nm-primary me-2"></i>Status KYC & Dokumen</h6>
            <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light border mb-3 small">
                <span class="fw-semibold">Verifikasi Toko</span>
                <?= status_badge($store['verification_status']) ?>
            </div>
            <div class="d-grid gap-2">
                <?php foreach ($docs as $d): ?>
                    <div class="border rounded-3 p-3 small">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-bold text-uppercase"><?= esc($d['document_type']) ?></span>
                            <?= status_badge($d['status']) ?>
                        </div>
                        <div class="text-muted font-monospace">No: <?= esc($d['document_number'] ?: '-') ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="row g-4">
    <div class="col-lg-5">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-nm-primary me-1"></i>Tambah Alamat Pengiriman</h6>
            <form action="<?= base_url('buyer/addresses/save') ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-2">
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Label</label>
                        <input type="text" name="label" value="Rumah" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Nama Penerima</label>
                        <input type="text" name="recipient_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold">No. Telepon</label>
                        <input type="text" name="phone" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Kode Pos</label>
                        <input type="text" name="postal_code" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Kota & Provinsi</label>
                        <select name="city_code" class="form-select form-select-sm" required>
                            <?php foreach ($cities as $code => $c): ?>
                                <option value="<?= esc($code, 'attr') ?>"><?= esc($c['city'] . ' — ' . $c['province']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Kecamatan</label>
                        <input type="text" name="district" class="form-control form-control-sm" placeholder="Contoh: Kebayoran Baru">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Alamat Lengkap</label>
                        <textarea name="full_address" rows="2" class="form-control form-control-sm" placeholder="Jalan, nomor rumah, RT/RW..." required></textarea>
                    </div>
                    <div class="col-12 my-1">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" value="1" id="chkDef" checked>
                            <label class="form-check-label small" for="chkDef">Jadikan alamat pengiriman utama</label>
                        </div>
                    </div>
                    <div class="col-12 mt-2">
                        <button type="submit" class="btn btn-nm-primary btn-sm w-100 py-2">Simpan ke Buku Alamat</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="nm-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-journal-bookmark text-nm-primary me-1"></i>Buku Alamat Tersimpan</h6>
                <span class="nm-badge nm-badge-neutral"><?= count($addresses) ?> Alamat</span>
            </div>
            <?php if (empty($addresses)): ?>
                <div class="text-center py-4 text-muted small">Belum ada alamat pengiriman tersimpan.</div>
            <?php else: ?>
                <div class="d-grid gap-3">
                    <?php foreach ($addresses as $a): ?>
                        <div class="border rounded-3 p-3 small <?= (int) $a['is_default'] === 1 ? 'bg-nm-primary-soft' : 'bg-white' ?>" style="<?= (int) $a['is_default'] === 1 ? 'border-color: var(--nm-primary-border) !important;' : '' ?>">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <span class="badge bg-dark"><?= esc($a['label']) ?></span>
                                    <strong class="text-dark"><?= esc($a['recipient_name']) ?></strong>
                                    <span class="text-muted">• <?= esc($a['phone']) ?></span>
                                    <?php if ((int) $a['is_default'] === 1): ?>
                                        <span class="nm-badge nm-badge-success py-0 px-2">Utama</span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-1">
                                    <?php if ((int) $a['is_default'] !== 1): ?>
                                        <form action="<?= base_url('buyer/addresses/default/' . (int) $a['id']) ?>" method="post" class="m-0">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-nm-ghost bg-white btn-sm py-0 px-2" style="font-size: 0.75rem;">Jadikan Utama</button>
                                        </form>
                                    <?php endif; ?>
                                    <form action="<?= base_url('buyer/addresses/delete/' . (int) $a['id']) ?>" method="post" class="m-0" data-confirm="Hapus alamat pengiriman ini?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2"><i class="bi bi-trash3"></i></button>
                                    </form>
                                </div>
                            </div>
                            <div class="text-secondary"><?= esc($a['full_address']) ?>, <?= esc($a['city'] . ', ' . $a['province'] . ' ' . $a['postal_code']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

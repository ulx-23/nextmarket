<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-4 mb-4">
    <!-- Create Marketplace Voucher -->
    <div class="col-lg-4">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-ticket-perforated-fill text-nm-primary me-2"></i>Terbitkan Voucher Marketplace</h6>
            <form action="<?= base_url('admin/vouchers/save') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kode Voucher</label>
                    <input type="text" name="code" class="form-control form-control-sm text-uppercase font-monospace" placeholder="NEXTPROMO25" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama Kampanye Promo</label>
                    <input type="text" name="name" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Jenis Potongan</label>
                        <select name="discount_type" class="form-select form-select-sm">
                            <option value="percentage">Persentase (%)</option>
                            <option value="fixed">Nominal (Rp)</option>
                            <option value="free_shipping">Gratis Ongkir (Rp)</option>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Nilai</label>
                        <input type="number" name="discount_value" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Min. Belanja</label>
                        <input type="number" name="min_purchase" value="100000" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Maks. Diskon</label>
                        <input type="number" name="max_discount" class="form-control form-control-sm">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kuota Total</label>
                        <input type="number" name="quota" value="200" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Berakhir</label>
                        <input type="date" name="end_at" value="<?= date('Y-m-d', strtotime('+60 days')) ?>" class="form-control form-control-sm" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-nm-primary btn-sm w-100 py-2">Terbitkan Voucher</button>
            </form>
        </div>
    </div>

    <!-- All Vouchers Table -->
    <div class="col-lg-8">
        <div class="nm-card p-4">
            <h6 class="fw-bold mb-3">Daftar Voucher Marketplace & Official Store</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr><th>Kode</th><th>Cakupan</th><th>Tipe & Nilai</th><th>Pemakaian</th><th>Status</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vouchers as $v): ?>
                            <tr>
                                <td class="fw-bold text-nm-primary font-monospace"><?= esc($v['code']) ?></td>
                                <td><?= $v['scope'] === 'marketplace' ? '<span class="badge bg-nm-primary">Marketplace</span>' : esc($v['store_name']) ?></td>
                                <td><?= esc($v['discount_type']) ?>: <strong><?= $v['discount_type'] === 'percentage' ? (float) $v['discount_value'] . '%' : rupiah($v['discount_value']) ?></strong></td>
                                <td class="tabular-nums"><?= (int) $v['used_count'] ?> / <?= (int) $v['quota'] ?></td>
                                <td><?= status_badge((int) $v['is_active'] === 1 ? 'active' : 'inactive') ?></td>
                                <td class="text-end">
                                    <form action="<?= base_url('admin/vouchers/toggle/' . (int) $v['id']) ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-nm-ghost btn-sm"><?= (int) $v['is_active'] === 1 ? 'Off' : 'On' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Flash Sale Campaign Management -->
<?php if (! empty($flashSales)): $fs = $flashSales[0]; ?>
<div class="nm-card p-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-lightning-charge-fill text-nm-primary me-2"></i>Kampanye Flash Sale Aktif: <?= esc($fs['title']) ?></h6>
    <form action="<?= base_url('admin/flash-sales/add-product') ?>" method="post" class="row g-2 align-items-end mb-4 p-3 rounded-3 bg-light border mx-0">
        <?= csrf_field() ?>
        <input type="hidden" name="flash_sale_id" value="<?= (int) $fs['id'] ?>">
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Pilih Produk Katalog</label>
            <select name="product_id" class="form-select form-select-sm bg-white">
                <?php foreach ($allProducts as $ap): ?>
                    <option value="<?= (int) $ap['id'] ?>"><?= esc($ap['name']) ?> (Normal: <?= rupiah($ap['base_price']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Harga Flash Sale (Rp)</label>
            <input type="number" name="flash_price" class="form-control form-control-sm bg-white" required>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Kuota</label>
            <input type="number" name="quota" value="25" class="form-control form-control-sm bg-white" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-nm-primary btn-sm w-100 py-2">+ Tambahkan</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead><tr><th>Produk</th><th>Harga Normal</th><th>Harga Flash Sale</th><th>Terjual / Kuota</th></tr></thead>
            <tbody>
                <?php foreach ($fs['items'] as $it): ?>
                    <tr>
                        <td class="fw-semibold text-dark"><?= esc($it['product_name']) ?></td>
                        <td class="text-muted text-decoration-line-through tabular-nums"><?= rupiah($it['base_price']) ?></td>
                        <td class="fw-bold text-nm-primary tabular-nums"><?= rupiah($it['flash_price']) ?></td>
                        <td class="tabular-nums"><?= (int) $it['sold'] ?> / <?= (int) $it['quota'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

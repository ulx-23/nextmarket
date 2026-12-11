<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap gap-2 pb-3 mb-4 border-bottom">
        <?php foreach (['' => 'Semua Toko', 'pending' => 'Menunggu Verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $k => $lbl): ?>
            <a href="<?= base_url('admin/sellers' . ($k ? '?status=' . $k : '')) ?>"
               class="btn btn-sm rounded-pill px-3 <?= $activeStatus === $k ? 'btn-nm-primary' : 'btn-nm-ghost' ?>">
                <?= esc($lbl) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="d-grid gap-3">
        <?php foreach ($stores as $st): ?>
            <div class="border rounded-4 p-3 px-4 bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h6 class="fw-bold mb-0 text-dark"><?= esc($st['store_name']) ?></h6>
                            <?= status_badge($st['verification_status']) ?>
                        </div>
                        <div class="small text-muted">
                            Pemilik: <strong class="text-dark"><?= esc($st['owner_name']) ?></strong> (<?= esc($st['owner_email']) ?>) • Lokasi: <?= esc($st['city'] . ', ' . $st['province']) ?>
                        </div>
                        <div class="small mt-1">
                            Rekening Pencairan: <strong><?= esc(($st['bank_name'] ?: '-') . ' ' . ($st['bank_account_number'] ?: '') . ' a/n ' . ($st['bank_account_holder'] ?: '-')) ?></strong>
                        </div>
                        <?php foreach ($st['documents'] as $doc): ?>
                            <div class="small text-muted mt-1">
                                Dokumen KYC (<?= esc(strtoupper($doc['document_type'])) ?>): <code class="text-dark"><?= esc($doc['document_number'] ?: '-') ?></code>
                                <?php if (! empty($doc['file_path'])): ?>
                                    • <a href="<?= base_url($doc['file_path']) ?>" target="_blank" class="text-nm-primary fw-semibold">Lihat Lampiran</a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form action="<?= base_url('admin/sellers/verify/' . (int) $st['id']) ?>" method="post" class="d-flex flex-wrap gap-2 align-items-center m-0">
                        <?= csrf_field() ?>
                        <input type="text" name="verification_note" class="form-control form-control-sm" placeholder="Catatan verifikasi KYC..." style="width: 215px;">
                        <button type="submit" name="decision" value="approved" class="btn btn-success btn-sm px-3"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                        <button type="submit" name="decision" value="rejected" class="btn btn-outline-danger btn-sm px-3">Tolak</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>

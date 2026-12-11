<?= $this->extend('layouts/buyer') ?>

<?= $this->section('buyer_content') ?>
<div class="nm-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-4 border-bottom">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-ticket-perforated-fill text-nm-primary me-2"></i>Dompet Voucher & Promo Aktif</h5>
            <span class="small text-muted">Salin kode voucher untuk dipakai pada transaksi berikutnya.</span>
        </div>
        <a href="<?= base_url('cart') ?>" class="btn btn-nm-outline btn-sm"><i class="bi bi-cart3 me-1"></i>Ke Keranjang</a>
    </div>

    <?php if (empty($vouchers)): ?>
        <div class="text-center py-5 text-muted small">Belum ada voucher aktif saat ini.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($vouchers as $v): ?>
                <div class="col-md-6">
                    <?= view('components/voucher_card', ['voucher' => $v]) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

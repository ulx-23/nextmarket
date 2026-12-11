<?= $this->extend('layouts/admin') ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Total Dana Escrow Tertahan</div>
                <h4 class="fw-bolder text-warning mb-0 tabular-nums"><?= rupiah($summary['total_held']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-warning-subtle text-warning"><i class="bi bi-shield-lock"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Total Saldo Tersedia Seller</div>
                <h4 class="fw-bolder text-info mb-0 tabular-nums"><?= rupiah($summary['total_available']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-info-subtle text-info"><i class="bi bi-wallet2"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Komisi Marketplace</div>
                <h4 class="fw-bolder text-success mb-0 tabular-nums"><?= rupiah($summary['total_commissions']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-success-subtle text-success"><i class="bi bi-bank"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Total Pencairan Dibayarkan</div>
                <h4 class="fw-bolder mb-0 tabular-nums"><?= rupiah($summary['total_withdrawn']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-light text-dark"><i class="bi bi-cash-coin"></i></span>
        </div>
    </div>
</div>

<!-- Withdrawal Payout Approval -->
<div class="nm-card p-4 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-cash-coin text-nm-primary me-2"></i>Persetujuan Pencairan Dana Seller</h6>
    <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
            <thead>
                <tr><th>No. Pencairan</th><th>Toko Seller</th><th>Rekening Tujuan</th><th>Nominal Bersih</th><th>Status</th><th class="text-end">Tindakan Admin</th></tr>
            </thead>
            <tbody>
                <?php if (empty($withdrawals)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengajuan pencairan dana.</td></tr>
                <?php else: foreach ($withdrawals as $w): ?>
                    <tr>
                        <td>
                            <div class="fw-bold font-monospace"><?= esc($w['withdrawal_number']) ?></div>
                            <small class="text-muted"><?= date('d M Y H:i', strtotime($w['created_at'])) ?></small>
                        </td>
                        <td class="fw-semibold text-dark"><?= esc($w['store_name']) ?></td>
                        <td><?= esc($w['bank_name'] . ' • ' . $w['bank_account_number'] . ' a/n ' . $w['bank_account_holder']) ?></td>
                        <td class="fw-bold text-success tabular-nums"><?= rupiah($w['net_payout']) ?></td>
                        <td><?= status_badge($w['status']) ?></td>
                        <td class="text-end">
                            <?php if ($w['status'] === 'pending'): ?>
                                <form action="<?= base_url('admin/finance/withdrawals/' . (int) $w['id']) ?>" method="post" class="d-inline-flex gap-1 m-0">
                                    <?= csrf_field() ?>
                                    <input type="text" name="reference_code" class="form-control form-control-sm" placeholder="Ref Transfer" style="width:125px;">
                                    <button type="submit" name="action" value="paid" class="btn btn-success btn-sm">Transfer & Cairkan</button>
                                    <button type="submit" name="action" value="rejected" class="btn btn-outline-danger btn-sm">Tolak</button>
                                </form>
                            <?php else: ?>
                                <small class="text-muted font-monospace"><?= esc($w['reference_code'] ?: '-') ?></small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Seller Balances & Ledger -->
<div class="row g-4">
    <div class="col-lg-5">
        <div class="nm-card p-4 h-100">
            <h6 class="fw-bold mb-3">Rekapitulasi Saldo Seller</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead><tr><th>Toko</th><th>Escrow</th><th>Tersedia</th><th>Komisi</th></tr></thead>
                    <tbody>
                        <?php foreach ($balances as $b): ?>
                            <tr>
                                <td class="fw-semibold text-dark"><?= esc($b['store_name']) ?></td>
                                <td class="tabular-nums"><?= rupiah($b['held_balance']) ?></td>
                                <td class="fw-bold text-success tabular-nums"><?= rupiah($b['available_balance']) ?></td>
                                <td class="text-muted tabular-nums"><?= rupiah($b['total_commission_paid']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="nm-card p-4 h-100">
            <h6 class="fw-bold mb-3">Buku Besar Ledger Keuangan Marketplace</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead><tr><th>Waktu</th><th>Tipe</th><th>Keterangan</th><th class="text-end">Nominal</th></tr></thead>
                    <tbody>
                        <?php foreach ($ledgers as $lg): ?>
                            <tr>
                                <td class="text-muted text-nowrap"><?= date('d/m H:i', strtotime($lg['created_at'])) ?></td>
                                <td><code><?= esc($lg['entry_type']) ?></code></td>
                                <td><?= esc($lg['description']) ?></td>
                                <td class="text-end fw-bold tabular-nums <?= $lg['direction'] === 'credit' ? 'text-success' : 'text-danger' ?>">
                                    <?= $lg['direction'] === 'credit' ? '+' : '-' ?> <?= rupiah($lg['amount']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

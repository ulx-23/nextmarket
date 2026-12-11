<?= $this->extend('layouts/seller') ?>

<?= $this->section('content') ?>
<!-- Financial Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Saldo Tersedia</div>
                <h4 class="fw-bolder text-success mb-0 tabular-nums"><?= rupiah($balance['available_balance']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-success-subtle text-success"><i class="bi bi-wallet2"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Dana Tertahan (Escrow)</div>
                <h4 class="fw-bolder text-warning mb-0 tabular-nums"><?= rupiah($balance['held_balance']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-warning-subtle text-warning"><i class="bi bi-shield-lock"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Proses Pencairan</div>
                <h4 class="fw-bolder text-info mb-0 tabular-nums"><?= rupiah($balance['pending_withdrawal']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-info-subtle text-info"><i class="bi bi-hourglass-split"></i></span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="nm-stat-card d-flex align-items-center justify-content-between gap-2">
            <div>
                <div class="small text-muted">Total Sudah Dicairkan</div>
                <h4 class="fw-bolder mb-0 tabular-nums"><?= rupiah($balance['total_withdrawn']) ?></h4>
            </div>
            <span class="nm-stat-icon bg-light text-dark"><i class="bi bi-cash-coin"></i></span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Withdrawal Request Card -->
    <div class="col-lg-6">
        <div class="nm-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-cash-stack text-nm-primary me-2"></i>Ajukan Pencairan Saldo</h6>
            <form action="<?= base_url('seller/finance/withdraw') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Penarikan (Rp)</label>
                    <input type="number" name="amount" min="50000" max="<?= (float) $balance['available_balance'] ?>" value="<?= max(50000, (int) $balance['available_balance']) ?>" class="form-control" required>
                    <div class="form-text small">Minimum penarikan <?= rupiah(marketplace_setting('min_withdrawal_amount', 50000)) ?> • Biaya transfer <?= rupiah(marketplace_setting('withdrawal_admin_fee', 2500)) ?></div>
                </div>
                <button type="submit" class="btn btn-nm-primary btn-sm px-4 py-2" <?= (float) $balance['available_balance'] < 50000 ? 'disabled' : '' ?>>
                    <i class="bi bi-send-check me-1"></i>Tarik Saldo Sekarang
                </button>
            </form>
        </div>
    </div>

    <!-- Bank Account Card -->
    <div class="col-lg-6">
        <div class="nm-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-bank text-nm-primary me-2"></i>Rekening Bank Tujuan</h6>
                <?= (int) $balance['bank_verified'] === 1 ? status_badge('verified') : status_badge('pending') ?>
            </div>
            <form action="<?= base_url('seller/finance/bank') ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-2 mb-3">
                    <div class="col-sm-4">
                        <input type="text" name="bank_name" value="<?= esc($balance['bank_name'] ?? 'BCA', 'attr') ?>" class="form-control form-control-sm" placeholder="Bank" required>
                    </div>
                    <div class="col-sm-4">
                        <input type="text" name="bank_account_number" value="<?= esc($balance['bank_account_number'] ?? '', 'attr') ?>" class="form-control form-control-sm" placeholder="No. Rekening" required>
                    </div>
                    <div class="col-sm-4">
                        <input type="text" name="bank_account_holder" value="<?= esc($balance['bank_account_holder'] ?? '', 'attr') ?>" class="form-control form-control-sm" placeholder="Pemilik" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-nm-dark btn-sm px-3">Simpan Rekening</button>
            </form>
        </div>
    </div>
</div>

<!-- Withdrawal History & Ledger -->
<div class="row g-4">
    <div class="col-lg-5">
        <div class="nm-card p-4 h-100">
            <h6 class="fw-bold mb-3">Riwayat Pencairan Dana</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr><th>No. Pencairan</th><th>Nominal Bersih</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($withdrawals)): ?>
                            <tr><td colspan="3" class="text-center text-muted py-4">Belum ada pengajuan pencairan.</td></tr>
                        <?php else: foreach ($withdrawals as $w): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold font-monospace"><?= esc($w['withdrawal_number']) ?></div>
                                    <small class="text-muted"><?= date('d M Y', strtotime($w['created_at'])) ?></small>
                                </td>
                                <td class="fw-bold tabular-nums"><?= rupiah($w['net_payout']) ?></td>
                                <td><?= status_badge($w['status']) ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="nm-card p-4 h-100">
            <h6 class="fw-bold mb-3">Mutasi Buku Besar (Ledger) Toko</h6>
            <div class="table-responsive">
                <table class="table table-hover align-middle small mb-0">
                    <thead>
                        <tr><th>Waktu</th><th>Keterangan</th><th>Saldo</th><th class="text-end">Mutasi</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($ledgers)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada mutasi ledger.</td></tr>
                        <?php else: foreach ($ledgers as $lg): ?>
                            <tr>
                                <td class="text-muted text-nowrap"><?= date('d/m H:i', strtotime($lg['created_at'])) ?></td>
                                <td><?= esc($lg['description']) ?></td>
                                <td><span class="nm-badge nm-badge-neutral"><?= esc($lg['bucket']) ?></span></td>
                                <td class="text-end fw-bold tabular-nums <?= $lg['direction'] === 'credit' ? 'text-success' : 'text-danger' ?>">
                                    <?= $lg['direction'] === 'credit' ? '+' : '-' ?> <?= rupiah($lg['amount']) ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

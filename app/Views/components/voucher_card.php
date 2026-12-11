<?php
/** @var array $voucher */
$isMarketplace = (($voucher['scope'] ?? 'marketplace') === 'marketplace');
$discType      = (string) ($voucher['discount_type'] ?? 'fixed');
$discVal       = (float) ($voucher['discount_value'] ?? 0);

if ($discType === 'percentage') {
    $stubHeadline = rtrim(rtrim(number_format($discVal, 1, ',', '.'), '0'), ',') . '%';
    $stubSub      = 'DISKON';
    $valueLabel   = 'Diskon ' . $stubHeadline . (! empty($voucher['max_discount']) ? ' s/d ' . rupiah($voucher['max_discount']) : '');
} elseif ($discType === 'free_shipping') {
    $stubHeadline = 'ONGKIR';
    $stubSub      = 'GRATIS';
    $valueLabel   = 'Potongan Ongkir ' . rupiah($discVal);
} else {
    $stubHeadline = $discVal >= 1000 ? round($discVal / 1000) . 'RB' : rupiah($discVal, false);
    $stubSub      = 'POTONGAN';
    $valueLabel   = 'Potongan ' . rupiah($discVal);
}

$endDate = ! empty($voucher['end_at']) ? date('d M Y', strtotime($voucher['end_at'])) : '-';
?>
<div class="nm-voucher-card">
    <div class="nm-voucher-stub <?= $isMarketplace ? '' : 'is-store' ?>">
        <span class="fw-bold text-uppercase" style="font-size: 0.62rem; letter-spacing: 0.06em; opacity: 0.85;"><?= esc($stubSub) ?></span>
        <div class="fw-bolder lh-1 my-1" style="font-size: 1.15rem; font-family: var(--nm-font-display);"><?= esc($stubHeadline) ?></div>
        <span class="badge rounded-pill <?= $isMarketplace ? 'bg-nm-primary text-white' : 'bg-dark text-white' ?>" style="font-size: 0.58rem;">
            <?= $isMarketplace ? 'MARKET' : 'TOKO' ?>
        </span>
    </div>

    <div class="nm-voucher-body">
        <div>
            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                <span class="nm-voucher-code"><?= esc($voucher['code']) ?></span>
                <?php if (! $isMarketplace && ! empty($voucher['store_name'])): ?>
                    <span class="text-muted text-truncate" style="font-size: 0.7rem; max-width: 115px;" title="<?= esc($voucher['store_name'], 'attr') ?>">
                        <i class="bi bi-shop"></i> <?= esc($voucher['store_name']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="fw-bold text-dark text-truncate" style="font-size: 0.84rem;" title="<?= esc($voucher['name'], 'attr') ?>">
                <?= esc($voucher['name']) ?>
            </div>
            <div class="text-nm-primary fw-semibold" style="font-size: 0.75rem;"><?= esc($valueLabel) ?></div>
        </div>

        <div class="d-flex align-items-end justify-content-between gap-2 pt-1 border-top" style="border-color: #F1F5F9 !important;">
            <div class="text-muted lh-sm" style="font-size: 0.7rem;">
                <div>Min. transaksi <strong class="text-dark"><?= rupiah($voucher['min_purchase'] ?? 0) ?></strong></div>
                <div>Berlaku s/d <?= esc($endDate) ?></div>
            </div>
            <button type="button"
                    class="btn btn-nm-primary btn-sm py-1 px-2 flex-shrink-0"
                    style="font-size: 0.75rem;"
                    onclick="NextMarket.copyVoucher('<?= esc($voucher['code'], 'js') ?>', this)">
                <i class="bi bi-copy me-1"></i>Salin
            </button>
        </div>
    </div>
</div>

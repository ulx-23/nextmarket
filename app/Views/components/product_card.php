<?php
/** @var array $product */
$pid        = (int) ($product['id'] ?? 0);
$baseP      = (float) ($product['base_price'] ?? 0);
$effP       = effective_price($product);
$hasFlash   = ! empty($product['flash_price']) && (float) $product['flash_price'] > 0;
$discPct    = discount_percent($baseP, $effP);
$imgUrl     = media_url($product['primary_image'] ?? null, 'product', $product['name'] ?? 'NM');
$rating     = (float) ($product['rating_avg'] ?? 0);
$soldCount  = (int) ($product['sold_count'] ?? 0);
$totalStock = array_key_exists('total_stock', $product) ? (int) $product['total_stock'] : null;
$isOfficial = (($product['store_verified'] ?? 'approved') === 'approved');
$wishlisted = $pid > 0 && is_wishlisted($pid);
$detailUrl  = base_url('product/' . esc($product['slug'], 'url'));

$flashQuota = isset($product['flash_quota']) ? (int) $product['flash_quota'] : 0;
$flashSold  = isset($product['flash_sold']) ? (int) $product['flash_sold'] : 0;
$flashPct   = $flashQuota > 0 ? min(100, max(10, (int) round(($flashSold / $flashQuota) * 100))) : 0;
?>
<article class="nm-product-card">
    <div class="nm-product-thumb">
        <?php if ($hasFlash): ?>
            <span class="nm-flash-badge">
                <i class="bi bi-lightning-charge-fill"></i>
                <span>FLASH<?= $discPct > 0 ? ' -' . $discPct . '%' : '' ?></span>
            </span>
        <?php elseif ($discPct > 0): ?>
            <span class="nm-discount-badge">-<?= $discPct ?>%</span>
        <?php endif; ?>

        <button type="button"
                class="nm-wishlist-btn <?= $wishlisted ? 'active' : '' ?>"
                data-wishlist-product="<?= $pid ?>"
                onclick="NextMarket.toggleWishlist(<?= $pid ?>, this)"
                title="<?= $wishlisted ? 'Hapus dari Wishlist' : 'Simpan ke Wishlist' ?>"
                aria-label="Simpan ke Wishlist">
            <i class="bi <?= $wishlisted ? 'bi-heart-fill text-danger' : 'bi-heart' ?>"></i>
        </button>

        <?php if ($totalStock !== null && $totalStock <= 0): ?>
            <span class="nm-stock-pill is-low">Stok Habis</span>
        <?php elseif ($totalStock !== null && $totalStock <= 5): ?>
            <span class="nm-stock-pill is-low">Sisa <?= $totalStock ?> stok</span>
        <?php endif; ?>

        <a href="<?= $detailUrl ?>" class="d-block w-100 h-100" aria-label="<?= esc($product['name'], 'attr') ?>">
            <img src="<?= esc($imgUrl, 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>" loading="lazy" decoding="async">
        </a>
    </div>

    <div class="nm-product-body">
        <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
            <?php if ($isOfficial): ?>
                <span class="nm-official-tag">
                    <i class="bi bi-patch-check-fill"></i>
                    <span>Official</span>
                </span>
            <?php else: ?>
                <span class="small text-muted text-truncate" style="font-size: 0.7rem;"><?= esc($product['category_name'] ?? '') ?></span>
            <?php endif; ?>

            <?php if ($totalStock !== null && $totalStock > 5): ?>
                <span class="text-success fw-medium" style="font-size: 0.68rem;">Ready</span>
            <?php endif; ?>
        </div>

        <a href="<?= $detailUrl ?>" class="nm-product-title" title="<?= esc($product['name'], 'attr') ?>">
            <?= esc($product['name']) ?>
        </a>

        <div class="mt-auto">
            <div class="nm-product-price"><?= rupiah($effP) ?></div>

            <?php if ($effP < $baseP && $discPct > 0): ?>
                <div class="d-flex align-items-center gap-1 mt-1">
                    <span class="nm-price-original"><?= rupiah($baseP) ?></span>
                    <span class="nm-price-disc-chip">-<?= $discPct ?>%</span>
                </div>
            <?php else: ?>
                <div style="height: 1.18rem;"></div>
            <?php endif; ?>

            <?php if ($hasFlash && $flashQuota > 0): ?>
                <div class="mt-2">
                    <div class="nm-flash-progress">
                        <div class="nm-flash-progress-bar" style="width: <?= $flashPct ?>%;"></div>
                    </div>
                    <div class="d-flex justify-content-between mt-1" style="font-size: 0.68rem;">
                        <span class="text-nm-primary fw-semibold"><i class="bi bi-fire"></i> Terjual <?= $flashSold ?></span>
                        <span class="text-muted">Sisa <?= max(0, $flashQuota - $flashSold) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <div class="d-flex align-items-center justify-content-between mt-2 pt-2 border-top text-muted" style="font-size: 0.75rem; border-color: #F1F5F9 !important;">
                <span class="d-inline-flex align-items-center gap-1 text-truncate">
                    <i class="bi bi-star-fill text-warning"></i>
                    <strong class="text-dark"><?= $rating > 0 ? number_format($rating, 1) : 'Baru' ?></strong>
                    <span class="text-muted">|</span>
                    <span><?= format_sold_count($soldCount) ?> terjual</span>
                </span>
            </div>

            <div class="text-muted text-truncate mt-1 d-flex align-items-center gap-1" style="font-size: 0.73rem;">
                <i class="bi bi-geo-alt text-nm-primary"></i>
                <span class="text-truncate"><?= esc($product['store_city'] ?? 'Indonesia') ?></span>
            </div>
        </div>
    </div>
</article>

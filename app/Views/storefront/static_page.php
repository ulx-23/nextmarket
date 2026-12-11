<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$navPages = $allPages ?? [];
$currSlug = $activeSlug ?? '';
?>
<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb small mb-0">
            <li class="breadcrumb-item"><a href="<?= base_url('/') ?>" class="text-muted">Beranda</a></li>
            <li class="breadcrumb-item active text-dark fw-semibold"><?= esc($heading) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Info Hub Navigation Sidebar -->
        <?php if (! empty($navPages)): ?>
            <div class="col-lg-3">
                <div class="nm-card p-3 position-sticky" style="top: 96px;">
                    <div class="small fw-bold text-uppercase text-muted px-2 pb-2 mb-2 border-bottom" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                        Pusat Informasi
                    </div>
                    <nav class="nav flex-column gap-1">
                        <?php foreach ($navPages as $pSlug => $pMeta):
                            $isAct = ($pSlug === $currSlug);
                        ?>
                            <a href="<?= base_url('page/' . esc($pSlug, 'url')) ?>"
                               class="nav-link rounded-3 px-3 py-2 small d-flex align-items-center gap-2 <?= $isAct ? 'bg-nm-primary-soft text-nm-primary fw-semibold' : 'text-dark' ?>">
                                <i class="bi <?= esc($pMeta['icon'] ?? 'bi-file-text') ?> <?= $isAct ? 'text-nm-primary' : 'text-muted' ?>"></i>
                                <span><?= esc($pMeta['title']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Static / Help Center Content -->
        <div class="<?= ! empty($navPages) ? 'col-lg-9' : 'col-lg-8 mx-auto' ?>">
            <div class="nm-card p-4 p-md-5">
                <div class="d-flex align-items-center gap-3 pb-3 mb-4 border-bottom">
                    <span class="nm-stat-icon bg-nm-primary-soft text-nm-primary">
                        <i class="bi <?= esc($icon ?? 'bi-info-circle') ?>"></i>
                    </span>
                    <div>
                        <h1 class="fw-bolder mb-1" style="font-size: 1.5rem;"><?= esc($heading) ?></h1>
                        <?php if (! empty($subtitle)): ?>
                            <p class="small text-muted mb-0"><?= esc($subtitle) ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="text-secondary lh-lg small" style="font-size: 0.94rem;">
                    <?= $content ?>
                </div>

                <?php if (! empty($faqs)): ?>
                    <h6 class="fw-bold mt-4 mb-3">Pertanyaan yang Sering Diajukan (FAQ)</h6>
                    <div class="accordion" id="nmHelpAccordion">
                        <?php foreach ($faqs as $fIdx => $fq): ?>
                            <div class="accordion-item border rounded-3 mb-2 overflow-hidden">
                                <h2 class="accordion-header">
                                    <button class="accordion-button <?= $fIdx === 0 ? '' : 'collapsed' ?> fw-semibold small py-3" type="button" data-bs-toggle="collapse" data-bs-target="#nmFaq_<?= $fIdx ?>">
                                        <?= esc($fq['q']) ?>
                                    </button>
                                </h2>
                                <div id="nmFaq_<?= $fIdx ?>" class="accordion-collapse collapse <?= $fIdx === 0 ? 'show' : '' ?>" data-bs-parent="#nmHelpAccordion">
                                    <div class="accordion-body small text-secondary lh-lg bg-light">
                                        <?= $fq['a'] ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <a href="<?= base_url('/') ?>" class="btn btn-nm-ghost btn-sm px-3 py-2">
                        <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
                    </a>
                    <a href="<?= base_url('products') ?>" class="btn btn-nm-primary btn-sm px-3 py-2">
                        Jelajahi Katalog Produk <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-dismissible fade show border shadow-xs rounded-3 mb-3 d-flex align-items-center gap-2 py-2 px-3" role="alert" style="background-color: #ECFDF5; border-color: #BBF7D0 !important; color: #166534;">
        <i class="bi bi-check-circle-fill fs-5 text-success"></i>
        <div class="small fw-medium flex-grow-1"><?= esc(session()->getFlashdata('success')) ?></div>
        <button type="button" class="btn-close position-static p-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-dismissible fade show border shadow-xs rounded-3 mb-3 d-flex align-items-center gap-2 py-2 px-3" role="alert" style="background-color: #FEF2F2; border-color: #FECACA !important; color: #991B1B;">
        <i class="bi bi-exclamation-octagon-fill fs-5 text-danger"></i>
        <div class="small fw-medium flex-grow-1"><?= esc(session()->getFlashdata('error')) ?></div>
        <button type="button" class="btn-close position-static p-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('warning')): ?>
    <div class="alert alert-dismissible fade show border shadow-xs rounded-3 mb-3 d-flex align-items-center gap-2 py-2 px-3" role="alert" style="background-color: #FFFBEB; border-color: #FDE68A !important; color: #92400E;">
        <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
        <div class="small fw-medium flex-grow-1"><?= esc(session()->getFlashdata('warning')) ?></div>
        <button type="button" class="btn-close position-static p-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php $errors = session()->getFlashdata('errors'); ?>
<?php if (! empty($errors) && is_array($errors)): ?>
    <div class="alert alert-dismissible fade show border shadow-xs rounded-3 mb-3 py-3 px-3" role="alert" style="background-color: #FEF2F2; border-color: #FECACA !important; color: #991B1B;">
        <div class="d-flex justify-content-between align-items-start">
            <div>
                <div class="fw-bold small mb-1"><i class="bi bi-shield-exclamation me-1"></i>Mohon periksa kembali data yang Anda masukkan:</div>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($errors as $err): ?>
                        <li><?= esc($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <button type="button" class="btn-close position-static p-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    </div>
<?php endif; ?>

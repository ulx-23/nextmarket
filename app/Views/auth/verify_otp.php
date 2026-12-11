<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6 col-xl-5">
        <div class="nm-card p-4 p-md-5 shadow-lg border-0 text-center" style="border-radius: var(--nm-radius-lg);">
            <div class="nm-cat-icon mx-auto mb-3" style="width: 64px; height: 64px; font-size: 1.75rem;">
                <i class="bi bi-envelope-check-fill"></i>
            </div>

            <span class="badge bg-nm-primary-soft text-nm-primary px-3 py-1 rounded-pill mb-2">VERIFIKASI KEAMANAN EMAIL</span>
            <h2 class="fw-bolder mb-2" style="font-size: 1.45rem;">Masukkan Kode OTP</h2>
            <p class="text-muted small mb-4">
                Kami telah mengirimkan 6 digit kode verifikasi ke alamat email:<br>
                <strong class="text-dark"><?= esc($maskedEmail) ?></strong>
            </p>

            <?= view('components/alerts') ?>

            <?php if (! empty($pending['simulated']) && ! empty($pending['debug_code'])): ?>
                <div class="alert alert-warning small rounded-3 py-2 px-3 mb-3 text-start">
                    <i class="bi bi-info-circle-fill me-1"></i><strong>Mode Simulasi Lokal Aktif:</strong> Pengiriman SMTP dimatikan oleh Admin. Kode OTP simulasi Anda: <code class="fw-bold fs-6 text-dark"><?= esc($pending['debug_code']) ?></code>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('register/verify-otp') ?>" method="post" id="nmOtpVerifyForm">
                <?= csrf_field() ?>
                <input type="hidden" name="otp_code" id="nmOtpCombined">

                <div class="d-flex justify-content-center gap-2 mb-3" id="nmOtpInputs">
                    <?php for ($i = 0; $i < 6; $i++): ?>
                        <input type="text"
                               name="otp_digits[]"
                               inputmode="numeric"
                               pattern="[0-9]*"
                               maxlength="1"
                               class="form-control text-center fw-bolder fs-4 nm-otp-box"
                               style="width: 48px; height: 54px; border-radius: 12px;"
                               autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>"
                               aria-label="Digit OTP <?= $i + 1 ?>"
                               <?= $i === 0 ? 'autofocus' : '' ?>
                               required>
                    <?php endfor; ?>
                </div>

                <div class="small text-muted mb-4">
                    Masa berlaku kode: <strong id="nmOtpExpiryTimer" class="text-nm-primary tabular-nums">--:--</strong>
                </div>

                <button type="submit" class="btn btn-nm-primary w-100 py-2 mb-3">
                    <i class="bi bi-shield-check me-1"></i>Verifikasi & Aktifkan Akun
                </button>
            </form>

            <div class="d-flex flex-column gap-2 pt-3 border-top small">
                <form action="<?= base_url('register/resend-otp') ?>" method="post" class="m-0">
                    <?= csrf_field() ?>
                    <span class="text-muted">Belum menerima email OTP?</span>
                    <button type="submit" id="nmResendOtpBtn" class="btn btn-link btn-sm p-0 ms-1 fw-semibold text-nm-primary text-decoration-none" <?= $resendCooldown > 0 ? 'disabled' : '' ?>>
                        <?= $resendCooldown > 0 ? 'Kirim Ulang (' . (int) $resendCooldown . 'd)' : 'Kirim Ulang Kode' ?>
                    </button>
                </form>
                <div>
                    <a href="<?= base_url('register/cancel-otp') ?>" class="text-muted text-decoration-underline">
                        <i class="bi bi-arrow-left me-1"></i>Ganti alamat email pendaftaran
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const boxes = Array.from(document.querySelectorAll('.nm-otp-box'));
    const combined = document.getElementById('nmOtpCombined');
    const form = document.getElementById('nmOtpVerifyForm');

    const syncCode = () => {
        if (combined) combined.value = boxes.map((b) => b.value.replace(/\D/g, '')).join('');
    };

    boxes.forEach((box, idx) => {
        box.addEventListener('input', (e) => {
            box.value = box.value.replace(/\D/g, '').slice(0, 1);
            syncCode();
            if (box.value && idx < boxes.length - 1) {
                boxes[idx + 1].focus();
            }
        });

        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && idx > 0) {
                boxes[idx - 1].focus();
            }
        });

        box.addEventListener('paste', (e) => {
            const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '').slice(0, 6);
            if (!pasted) return;
            e.preventDefault();
            pasted.split('').forEach((ch, pIdx) => {
                if (boxes[pIdx]) boxes[pIdx].value = ch;
            });
            syncCode();
            const nextIdx = Math.min(pasted.length, boxes.length - 1);
            boxes[nextIdx]?.focus();
        });
    });

    form?.addEventListener('submit', syncCode);

    // Expiry countdown
    let rem = <?= (int) $remainingSeconds ?>;
    const expEl = document.getElementById('nmOtpExpiryTimer');
    const tickExp = () => {
        if (!expEl) return;
        const m = String(Math.floor(rem / 60)).padStart(2, '0');
        const s = String(rem % 60).padStart(2, '0');
        expEl.textContent = rem > 0 ? `${m}:${s}` : 'Kedaluwarsa';
        if (rem > 0) rem--;
    };
    tickExp();
    setInterval(tickExp, 1000);

    // Resend button cooldown
    let cd = <?= (int) $resendCooldown ?>;
    const resendBtn = document.getElementById('nmResendOtpBtn');
    if (resendBtn && cd > 0) {
        const timer = setInterval(() => {
            cd--;
            if (cd <= 0) {
                clearInterval(timer);
                resendBtn.disabled = false;
                resendBtn.textContent = 'Kirim Ulang Kode';
            } else {
                resendBtn.textContent = `Kirim Ulang (${cd}d)`;
            }
        }, 1000);
    }
});
</script>
<?= $this->endSection() ?>

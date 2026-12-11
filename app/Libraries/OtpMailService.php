<?php

namespace App\Libraries;

class OtpMailService
{
    /**
     * Load dynamic SMTP & OTP settings from `settings` table with `.env` fallback.
     *
     * @return array<string, mixed>
     */
    public static function getDynamicConfig(bool $refresh = false): array
    {
        if ($refresh) {
            marketplace_setting('', null, true);
        }

        $host   = trim((string) marketplace_setting('smtp_host', env('email.SMTPHost', 'smtp.gmail.com')));
        $port   = (int) marketplace_setting('smtp_port', env('email.SMTPPort', 587));
        $crypto = strtolower(trim((string) marketplace_setting('smtp_crypto', env('email.SMTPCrypto', 'tls'))));
        if ($crypto === 'none') {
            $crypto = '';
        }
        // On port 465 implicit SSL/TLS is used without STARTTLS
        if ($port === 465 && $crypto === 'tls') {
            $crypto = 'ssl';
        }

        $user    = trim((string) marketplace_setting('smtp_user', env('email.SMTPUser', '')));
        $rawPass = (string) marketplace_setting('smtp_pass', env('email.SMTPPass', ''));

        // Normalize Google 16-character App Passwords pasted with spaces (e.g. "jtom urjo hlyh lkgf")
        $pass = (str_contains(strtolower($host), 'gmail.com') || str_contains(strtolower($host), 'googlemail.com'))
            ? (string) preg_replace('/\s+/', '', $rawPass)
            : trim($rawPass);

        $fromEmail = trim((string) marketplace_setting('smtp_from_email', env('email.fromEmail', ''))) ?: $user;
        $fromName  = trim((string) marketplace_setting('smtp_from_name', env('email.fromName', 'NEXTMARKET Official'))) ?: 'NEXTMARKET Official';

        return [
            'otp_registration_enabled' => ((string) marketplace_setting('otp_registration_enabled', '1') === '1'),
            'otp_expiry_minutes'       => max(2, min(60, (int) marketplace_setting('otp_expiry_minutes', '10'))),
            'smtp_enabled'             => ((string) marketplace_setting('smtp_enabled', '1') === '1'),
            'smtp_host'                => $host,
            'smtp_port'                => $port > 0 ? $port : 587,
            'smtp_crypto'              => $crypto,
            'smtp_user'                => $user,
            'smtp_pass'                => $pass,
            'smtp_from_email'          => $fromEmail,
            'smtp_from_name'           => $fromName,
        ];
    }

    /**
     * Check whether registration requires email OTP verification.
     */
    public static function isOtpRegistrationEnabled(): bool
    {
        if (ENVIRONMENT === 'testing') {
            return ((string) marketplace_setting('otp_force_in_testing', '0') === '1');
        }
        $cfg = self::getDynamicConfig();
        return (bool) $cfg['otp_registration_enabled'];
    }

    /**
     * Send an HTML email dynamically via configured Gmail / custom SMTP server.
     *
     * @return array{ok: bool, simulated: bool, error: ?string}
     */
    public static function sendHtmlEmail(string $toEmail, string $toName, string $subject, string $htmlBody): array
    {
        $cfg = self::getDynamicConfig();

        // In automated testing or when Admin explicitly disables live SMTP, write to outbox log
        if (ENVIRONMENT === 'testing' || ! $cfg['smtp_enabled']) {
            self::writeOutboxLog($toEmail, $toName, $subject, 'SIMULATED_OR_TESTING');
            return ['ok' => true, 'simulated' => true, 'error' => null];
        }

        if ($cfg['smtp_host'] === '' || $cfg['smtp_user'] === '' || $cfg['smtp_pass'] === '') {
            return [
                'ok'        => false,
                'simulated' => false,
                'error'     => 'Konfigurasi SMTP belum lengkap. Silakan periksa Host, Email SMTP, dan App Password di Pengaturan Admin.',
            ];
        }

        try {
            $email = \Config\Services::email(null, false);
            $email->initialize([
                'protocol'       => 'smtp',
                'SMTPHost'       => $cfg['smtp_host'],
                'SMTPUser'       => $cfg['smtp_user'],
                'SMTPPass'       => $cfg['smtp_pass'],
                'SMTPPort'       => (int) $cfg['smtp_port'],
                'SMTPCrypto'     => $cfg['smtp_crypto'],
                'SMTPAuthMethod' => 'login',
                'SMTPTimeout'    => 15,
                'mailType'       => 'html',
                'charset'        => 'UTF-8',
                'wordWrap'       => true,
                'newline'        => "\r\n",
                'CRLF'           => "\r\n",
            ]);

            $email->setFrom($cfg['smtp_from_email'], $cfg['smtp_from_name']);
            $email->setTo($toEmail);
            $email->setSubject($subject);
            $email->setMessage($htmlBody);

            $sent = $email->send(false);
            if (! $sent) {
                $dbg = strip_tags((string) $email->printDebugger(['headers']));
                log_message('error', 'SMTP send failed: ' . $dbg);
                return [
                    'ok'        => false,
                    'simulated' => false,
                    'error'     => 'Gagal mengirim email melalui SMTP (' . $cfg['smtp_host'] . ':' . $cfg['smtp_port'] . '). Periksa kredensial App Password Gmail.',
                ];
            }

            self::writeOutboxLog($toEmail, $toName, $subject, 'SENT_VIA_SMTP:' . $cfg['smtp_host']);
            return ['ok' => true, 'simulated' => false, 'error' => null];
        } catch (\Throwable $e) {
            log_message('error', 'OtpMailService exception: ' . $e->getMessage());
            return [
                'ok'        => false,
                'simulated' => false,
                'error'     => 'Kesalahan koneksi SMTP: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Generate a 6-digit OTP, store hashed record & pending registration payload, and send email.
     *
     * @param array<string, mixed> $payload
     * @return array{ok: bool, otp_id?: int, expires_at?: string, expiry_minutes?: int, simulated?: bool, debug_code?: string, error?: string}
     */
    public static function createAndSendOtp(
        string $email,
        string $recipientName,
        string $purpose,
        array $payload,
        ?string $ipAddress = null
    ): array {
        $db         = \Config\Database::connect();
        $cfg        = self::getDynamicConfig();
        $cleanEmail = strtolower(trim($email));
        $nowTs      = time();
        $now        = date('Y-m-d H:i:s', $nowTs);
        $expMinutes = (int) $cfg['otp_expiry_minutes'];
        $expiresAt  = date('Y-m-d H:i:s', $nowTs + ($expMinutes * 60));

        // Expire previous unverified OTPs for same email + purpose
        $db->table('email_otps')
            ->where('email', $cleanEmail)
            ->where('purpose', $purpose)
            ->where('verified_at IS NULL')
            ->update([
                'expires_at' => date('Y-m-d H:i:s', $nowTs - 1),
                'updated_at' => $now,
            ]);

        $otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $db->table('email_otps')->insert([
            'email'        => $cleanEmail,
            'purpose'      => $purpose,
            'otp_hash'     => password_hash($otpCode, PASSWORD_DEFAULT),
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'attempts'     => 0,
            'expires_at'   => $expiresAt,
            'verified_at'  => null,
            'ip_address'   => $ipAddress ? mb_substr($ipAddress, 0, 45) : null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);

        $otpId   = (int) $db->insertID();
        $site    = (string) marketplace_setting('site_name', 'NEXTMARKET');
        $subject = '[' . $site . '] ' . $otpCode . ' adalah Kode Verifikasi OTP Pendaftaran Anda';
        $html    = self::buildOtpEmailTemplate($recipientName, $otpCode, $expMinutes, $purpose, $site);

        $mailRes = self::sendHtmlEmail($cleanEmail, $recipientName, $subject, $html);
        if (! $mailRes['ok']) {
            $db->table('email_otps')->where('id', $otpId)->delete();
            return [
                'ok'    => false,
                'error' => $mailRes['error'] ?? 'Gagal mengirim kode OTP ke email.',
            ];
        }

        $result = [
            'ok'             => true,
            'otp_id'         => $otpId,
            'expires_at'     => $expiresAt,
            'expiry_minutes' => $expMinutes,
            'simulated'      => $mailRes['simulated'],
        ];

        if (ENVIRONMENT === 'testing' || $mailRes['simulated']) {
            $result['debug_code'] = $otpCode;
        }

        return $result;
    }

    /**
     * Validate a submitted 6-digit OTP code against `email_otps`.
     *
     * @return array{ok: bool, row?: array<string, mixed>, payload?: array<string, mixed>, error?: string}
     */
    public static function verifyOtp(int $otpId, string $email, string $submittedCode): array
    {
        $db         = \Config\Database::connect();
        $cleanEmail = strtolower(trim($email));
        $cleanCode  = preg_replace('/\D+/', '', $submittedCode) ?? '';

        if (strlen($cleanCode) !== 6) {
            return ['ok' => false, 'error' => 'Masukkan 6 digit angka kode OTP dengan lengkap.'];
        }

        $row = $db->table('email_otps')
            ->where('id', $otpId)
            ->where('email', $cleanEmail)
            ->get()
            ->getRowArray();

        if (! $row || ! empty($row['verified_at'])) {
            return ['ok' => false, 'error' => 'Sesi verifikasi OTP tidak ditemukan atau sudah digunakan. Silakan daftar ulang.'];
        }

        if (strtotime((string) $row['expires_at']) < time()) {
            return ['ok' => false, 'error' => 'Kode OTP telah kedaluwarsa. Silakan klik tombol Kirim Ulang OTP.'];
        }

        if ((int) $row['attempts'] >= 5) {
            return ['ok' => false, 'error' => 'Batas percobaan OTP terlampaui (maksimal 5x). Silakan klik Kirim Ulang OTP untuk mendapatkan kode baru.'];
        }

        if (! password_verify($cleanCode, (string) $row['otp_hash'])) {
            $newAttempts = (int) $row['attempts'] + 1;
            $db->table('email_otps')->where('id', $otpId)->update([
                'attempts'   => $newAttempts,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $rem = max(0, 5 - $newAttempts);
            return [
                'ok'    => false,
                'error' => 'Kode OTP tidak sesuai. Sisa kesempatan percobaan: ' . $rem . ' kali.',
            ];
        }

        $now = date('Y-m-d H:i:s');
        $db->table('email_otps')->where('id', $otpId)->update([
            'verified_at' => $now,
            'updated_at'  => $now,
        ]);

        $payload = json_decode((string) ($row['payload_json'] ?? '{}'), true);
        return [
            'ok'      => true,
            'row'     => $row,
            'payload' => is_array($payload) ? $payload : [],
        ];
    }

    public static function maskEmail(string $email): string
    {
        $parts = explode('@', trim($email));
        if (count($parts) !== 2) {
            return $email;
        }
        [$local, $domain] = $parts;
        $len = mb_strlen($local);
        if ($len <= 2) {
            $maskedLocal = mb_substr($local, 0, 1) . '***';
        } else {
            $maskedLocal = mb_substr($local, 0, 2) . str_repeat('*', min(5, $len - 2)) . mb_substr($local, -1);
        }
        return $maskedLocal . '@' . $domain;
    }

    private static function buildOtpEmailTemplate(string $name, string $otpCode, int $expMinutes, string $purpose, string $siteName): string
    {
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
        $safeSite = htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8');
        $roleText = $purpose === 'register_seller' ? 'Pembukaan Toko Mitra Seller' : 'Pendaftaran Akun Pembeli';
        $spaced   = implode(' ', str_split($otpCode));
        $year     = date('Y');

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Kode OTP {$safeSite}</title>
</head>
<body style="margin:0;padding:0;background-color:#F7F8FA;font-family:'Segoe UI',Inter,Arial,sans-serif;color:#1F2937;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#F7F8FA;padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:540px;background-color:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E5E7EB;box-shadow:0 6px 24px rgba(23,32,51,0.06);">
          <tr>
            <td style="background-color:#172033;padding:24px 32px;text-align:center;">
              <div style="font-size:22px;font-weight:800;letter-spacing:-0.5px;color:#FFFFFF;">
                NEXT<span style="color:#F4511E;">MARKET</span>
              </div>
              <div style="font-size:12px;color:#94A3B8;margin-top:4px;">Verifikasi Keamanan Akun Marketplace</div>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <p style="margin:0 0 12px;font-size:15px;font-weight:600;color:#1F2937;">Halo {$safeName},</p>
              <p style="margin:0 0 24px;font-size:14px;line-height:1.6;color:#4B5563;">
                Terima kasih telah melakukan <strong>{$roleText}</strong> di <strong>{$safeSite}</strong>. Masukkan 6 digit kode verifikasi (OTP) berikut pada halaman pendaftaran untuk mengaktifkan akun Anda:
              </p>
              <div style="background-color:#FFF3EE;border:1.5px dashed #F4511E;border-radius:12px;padding:20px;text-align:center;margin-bottom:24px;">
                <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:#F4511E;margin-bottom:6px;">KODE VERIFIKASI OTP</div>
                <div style="font-size:34px;font-weight:800;letter-spacing:6px;color:#172033;font-family:'Courier New',monospace;">{$spaced}</div>
              </div>
              <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#6B7280;">
                Kode ini hanya berlaku selama <strong>{$expMinutes} menit</strong>. Demi keamanan akun Anda, <strong>jangan pernah membagikan kode OTP ini kepada siapa pun</strong>, termasuk pihak yang mengatasnamakan {$safeSite}.
              </p>
              <p style="margin:0;font-size:12px;color:#9CA3AF;">
                Apabila Anda tidak merasa melakukan pendaftaran ini, abaikan email ini dengan aman.
              </p>
            </td>
          </tr>
          <tr>
            <td style="background-color:#F9FAFB;border-top:1px solid #E5E7EB;padding:16px 32px;text-align:center;font-size:12px;color:#6B7280;">
              &copy; {$year} {$safeSite} Indonesia • Sistem Transaksi Rekening Bersama (Escrow) Aman
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }

    private static function writeOutboxLog(string $toEmail, string $toName, string $subject, string $mode): void
    {
        $line = sprintf(
            "[%s] MODE: %s | TO: %s <%s> | SUBJECT: %s\n",
            date('Y-m-d H:i:s'),
            $mode,
            $toName,
            $toEmail,
            $subject
        );
        @file_put_contents(WRITEPATH . 'logs/email_outbox.log', $line, FILE_APPEND);
    }
}

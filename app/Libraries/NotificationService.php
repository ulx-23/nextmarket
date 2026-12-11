<?php

namespace App\Libraries;

class NotificationService
{
    public static function notify(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        bool $sendEmail = true
    ): void {
        try {
            $db  = \Config\Database::connect();
            $now = date('Y-m-d H:i:s');

            $emailSent = 0;
            if ($sendEmail) {
                $user = $db->table('users')->select('email, name')->where('id', $userId)->get()->getRowArray();
                if ($user && ! empty($user['email'])) {
                    $emailSent = self::dispatchEmail($user['email'], $user['name'], $title, $message, $actionUrl) ? 1 : 0;
                }
            }

            $db->table('notifications')->insert([
                'user_id'    => $userId,
                'type'       => $type,
                'title'      => mb_substr($title, 0, 180),
                'message'    => $message,
                'action_url' => $actionUrl,
                'is_read'    => 0,
                'email_sent' => $emailSent,
                'created_at' => $now,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'NotificationService failed: ' . $e->getMessage());
        }
    }

    protected static function dispatchEmail(string $toEmail, string $toName, string $subject, string $body, ?string $actionUrl): bool
    {
        try {
            $smtpHost = env('email.SMTPHost', '');
            if (! empty($smtpHost) && ENVIRONMENT === 'production') {
                $email = \Config\Services::email();
                $email->setTo($toEmail);
                $email->setSubject('[NEXTMARKET] ' . $subject);
                $html = '<h3>Halo ' . esc($toName) . ',</h3><p>' . esc($body) . '</p>';
                if ($actionUrl) {
                    $html .= '<p><a href="' . esc(base_url($actionUrl)) . '">Lihat Detail di NEXTMARKET</a></p>';
                }
                $email->setMessage($html);
                return (bool) $email->send(false);
            }

            // Local development email outbox log so email notifications are verifiable without external SMTP failure
            $logLine = sprintf(
                "[%s] TO: %s <%s> | SUBJECT: [NEXTMARKET] %s | BODY: %s | URL: %s\n",
                date('Y-m-d H:i:s'),
                $toName,
                $toEmail,
                $subject,
                $body,
                $actionUrl ? base_url($actionUrl) : '-'
            );
            @file_put_contents(WRITEPATH . 'logs/email_outbox.log', $logLine, FILE_APPEND);
            return true;
        } catch (\Throwable $e) {
            log_message('warning', 'Email dispatch skipped: ' . $e->getMessage());
            return false;
        }
    }
}

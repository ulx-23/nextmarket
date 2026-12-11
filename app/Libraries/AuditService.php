<?php

namespace App\Libraries;

class AuditService
{
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId,
        string $description,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null,
        ?string $userRole = null
    ): void {
        try {
            $db      = \Config\Database::connect();
            $session = session();
            $request = service('request');

            $uid  = $userId ?? ($session->get('user_id') ? (int) $session->get('user_id') : null);
            $role = $userRole ?? ($session->get('user_role') ? (string) $session->get('user_role') : 'guest');

            $ip = '127.0.0.1';
            $ua = 'CLI';
            if (method_exists($request, 'getIPAddress')) {
                $ip = (string) $request->getIPAddress();
            }
            if (method_exists($request, 'getUserAgent')) {
                $ua = mb_substr((string) $request->getUserAgent(), 0, 250);
            }

            $db->table('audit_logs')->insert([
                'user_id'     => $uid,
                'user_role'   => $role,
                'action'      => $action,
                'entity_type' => $entityType,
                'entity_id'   => $entityId,
                'description' => mb_substr($description, 0, 255),
                'old_values'  => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
                'new_values'  => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
                'ip_address'  => $ip,
                'user_agent'  => $ua,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'AuditService failed: ' . $e->getMessage());
        }
    }
}

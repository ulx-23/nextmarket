<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEmailOtpsAndSmtpSettings extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'email'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'purpose'      => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'register'],
            'otp_hash'     => ['type' => 'VARCHAR', 'constraint' => 255],
            'payload_json' => ['type' => 'LONGTEXT', 'null' => true],
            'attempts'     => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'expires_at'   => ['type' => 'DATETIME'],
            'verified_at'  => ['type' => 'DATETIME', 'null' => true],
            'ip_address'   => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['email', 'purpose', 'verified_at']);
        $this->forge->addKey(['expires_at']);
        $this->forge->createTable('email_otps', true);

        // Seed dynamic SMTP & OTP settings if settings table already exists and has base rows
        if ($this->db->tableExists('settings') && $this->db->table('settings')->countAllResults() > 0) {
            $now  = date('Y-m-d H:i:s');
            $rows = [
                ['setting_key' => 'otp_registration_enabled', 'setting_value' => '1', 'setting_group' => 'smtp_otp', 'label' => 'Wajib Verifikasi OTP Email Saat Pendaftaran', 'input_type' => 'boolean', 'updated_at' => $now],
                ['setting_key' => 'otp_expiry_minutes', 'setting_value' => '10', 'setting_group' => 'smtp_otp', 'label' => 'Masa Berlaku Kode OTP (Menit)', 'input_type' => 'number', 'updated_at' => $now],
                ['setting_key' => 'smtp_enabled', 'setting_value' => '1', 'setting_group' => 'smtp_otp', 'label' => 'Aktifkan Pengiriman Email SMTP', 'input_type' => 'boolean', 'updated_at' => $now],
                ['setting_key' => 'smtp_host', 'setting_value' => 'smtp.gmail.com', 'setting_group' => 'smtp_otp', 'label' => 'SMTP Server Host', 'input_type' => 'text', 'updated_at' => $now],
                ['setting_key' => 'smtp_port', 'setting_value' => '587', 'setting_group' => 'smtp_otp', 'label' => 'SMTP Port (587 TLS / 465 SSL)', 'input_type' => 'number', 'updated_at' => $now],
                ['setting_key' => 'smtp_crypto', 'setting_value' => 'tls', 'setting_group' => 'smtp_otp', 'label' => 'Enkripsi Koneksi SMTP', 'input_type' => 'crypto', 'updated_at' => $now],
                ['setting_key' => 'smtp_user', 'setting_value' => 'putriduyung231105@gmail.com', 'setting_group' => 'smtp_otp', 'label' => 'Email Akun SMTP Gmail', 'input_type' => 'email', 'updated_at' => $now],
                ['setting_key' => 'smtp_pass', 'setting_value' => 'jtom urjo hlyh lkgf', 'setting_group' => 'smtp_otp', 'label' => 'App Password SMTP Gmail', 'input_type' => 'password', 'updated_at' => $now],
                ['setting_key' => 'smtp_from_email', 'setting_value' => 'putriduyung231105@gmail.com', 'setting_group' => 'smtp_otp', 'label' => 'Alamat Email Pengirim (From)', 'input_type' => 'email', 'updated_at' => $now],
                ['setting_key' => 'smtp_from_name', 'setting_value' => 'NEXTMARKET Official', 'setting_group' => 'smtp_otp', 'label' => 'Nama Pengirim Email', 'input_type' => 'text', 'updated_at' => $now],
            ];

            foreach ($rows as $r) {
                $exists = $this->db->table('settings')->where('setting_key', $r['setting_key'])->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('settings')->insert($r);
                }
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('email_otps', true);
    }
}

<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateIdentityAndStoreTables extends Migration
{
    public function up(): void
    {
        // 1. roles
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->createTable('roles', true);

        // 2. users
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'role_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 120],
            'email'             => ['type' => 'VARCHAR', 'constraint' => 150],
            'phone'             => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'password_hash'     => ['type' => 'VARCHAR', 'constraint' => 255],
            'avatar'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'email_verified_at' => ['type' => 'DATETIME', 'null' => true],
            'last_login_at'     => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey(['role_id', 'status']);
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('users', true);

        // 3. user_addresses
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'label'          => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Rumah'],
            'recipient_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'province'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'city_code'      => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'CGK'],
            'district'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'postal_code'    => ['type' => 'VARCHAR', 'constraint' => 15],
            'full_address'   => ['type' => 'TEXT'],
            'is_default'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_default']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_addresses', true);

        // 4. seller_stores
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'store_name'          => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug'                => ['type' => 'VARCHAR', 'constraint' => 170],
            'tagline'             => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'description'         => ['type' => 'TEXT', 'null' => true],
            'logo'                => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'banner'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'phone'               => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'email'               => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'province'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'city'                => ['type' => 'VARCHAR', 'constraint' => 100],
            'city_code'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'CGK'],
            'postal_code'         => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'full_address'        => ['type' => 'TEXT', 'null' => true],
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'verification_note'   => ['type' => 'TEXT', 'null' => true],
            'verified_at'         => ['type' => 'DATETIME', 'null' => true],
            'is_open'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'rating_avg'          => ['type' => 'DECIMAL', 'constraint' => '3,2', 'default' => '0.00'],
            'total_sales'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['verification_status', 'city']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('seller_stores', true);

        // 5. store_documents
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'store_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'document_type'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'document_number'     => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'file_path'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'account_bank_name'   => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'account_number'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'account_holder_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'admin_note'          => ['type' => 'TEXT', 'null' => true],
            'verified_at'         => ['type' => 'DATETIME', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['store_id', 'status']);
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('store_documents', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('store_documents', true);
        $this->forge->dropTable('seller_stores', true);
        $this->forge->dropTable('user_addresses', true);
        $this->forge->dropTable('users', true);
        $this->forge->dropTable('roles', true);
    }
}

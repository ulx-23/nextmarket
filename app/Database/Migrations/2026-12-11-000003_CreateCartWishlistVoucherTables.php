<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCartWishlistVoucherTables extends Migration
{
    public function up(): void
    {
        // 11. carts
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'voucher_code' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('carts', true);

        // 12. cart_items
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'cart_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'quantity'    => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'is_selected' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['cart_id', 'product_id', 'variant_id']);
        $this->forge->addForeignKey('cart_id', 'carts', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('cart_items', true);

        // 13. wishlists
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wishlists', true);

        // 14. wishlist_items
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'wishlist_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['wishlist_id', 'product_id']);
        $this->forge->addForeignKey('wishlist_id', 'wishlists', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('wishlist_items', true);

        // 21. vouchers
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'store_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'description'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'scope'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'marketplace'],
            'discount_type'  => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'percentage'],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'min_purchase'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'max_discount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'quota'          => ['type' => 'INT', 'constraint' => 11, 'default' => 100],
            'used_count'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'per_user_limit' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'start_at'       => ['type' => 'DATETIME'],
            'end_at'         => ['type' => 'DATETIME'],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->addKey(['scope', 'is_active', 'start_at', 'end_at']);
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('vouchers', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('vouchers', true);
        $this->forge->dropTable('wishlist_items', true);
        $this->forge->dropTable('wishlists', true);
        $this->forge->dropTable('cart_items', true);
        $this->forge->dropTable('carts', true);
    }
}

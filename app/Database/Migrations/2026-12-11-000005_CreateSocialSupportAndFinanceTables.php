<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSocialSupportAndFinanceTables extends Migration
{
    public function up(): void
    {
        // 23. reviews
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sub_order_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_item_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rating'               => ['type' => 'TINYINT', 'constraint' => 1],
            'comment'              => ['type' => 'TEXT'],
            'is_verified_purchase' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'seller_reply'         => ['type' => 'TEXT', 'null' => true],
            'replied_at'           => ['type' => 'DATETIME', 'null' => true],
            'moderation_status'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'approved'],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_item_id');
        $this->forge->addKey(['product_id', 'moderation_status']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_item_id', 'order_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('reviews', true);

        // 24. review_images
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'review_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'image_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['review_id']);
        $this->forge->addForeignKey('review_id', 'reviews', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('review_images', true);

        // 25. conversations
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'buyer_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'store_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'last_message_preview' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'last_message_at'      => ['type' => 'DATETIME', 'null' => true],
            'buyer_unread_count'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'seller_unread_count'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['buyer_id', 'store_id']);
        $this->forge->addKey(['store_id', 'last_message_at']);
        $this->forge->addForeignKey('buyer_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('conversations', true);

        // 26. messages
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'conversation_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sender_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sender_role'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'message_text'     => ['type' => 'TEXT', 'null' => true],
            'attachment_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_read'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'read_at'          => ['type' => 'DATETIME', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['conversation_id', 'created_at']);
        $this->forge->addForeignKey('conversation_id', 'conversations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sender_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('messages', true);

        // 27. notifications
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'type'       => ['type' => 'VARCHAR', 'constraint' => 40],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 180],
            'message'    => ['type' => 'TEXT'],
            'action_url' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_read'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'email_sent' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'read_at'    => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['user_id', 'is_read', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notifications', true);

        // 31. refunds
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'refund_number'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'sub_order_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'store_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'         => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'reason'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'description'    => ['type' => 'TEXT'],
            'evidence_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'requested'],
            'seller_note'    => ['type' => 'TEXT', 'null' => true],
            'admin_note'     => ['type' => 'TEXT', 'null' => true],
            'processed_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('refund_number');
        $this->forge->addKey(['sub_order_id', 'status']);
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('refunds', true);

        // 32. complaints
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'ticket_number'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'sub_order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'store_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'category'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'subject'         => ['type' => 'VARCHAR', 'constraint' => 180],
            'description'     => ['type' => 'TEXT'],
            'evidence_image'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'open'],
            'resolution_note' => ['type' => 'TEXT', 'null' => true],
            'resolved_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'resolved_at'     => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ticket_number');
        $this->forge->addKey(['status', 'created_at']);
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('resolved_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('complaints', true);

        // 33. seller_balances
        $this->forge->addField([
            'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'store_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'held_balance'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'available_balance'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'pending_withdrawal'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'total_gross_earned'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'total_commission_paid' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'total_net_earned'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'total_withdrawn'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'bank_name'             => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'bank_account_number'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'bank_account_holder'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'bank_verified'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'updated_at'            => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('store_id');
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('seller_balances', true);

        // 34. seller_withdrawals
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'withdrawal_number'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'store_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'requested_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'admin_fee'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'net_payout'          => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'bank_name'           => ['type' => 'VARCHAR', 'constraint' => 80],
            'bank_account_number' => ['type' => 'VARCHAR', 'constraint' => 60],
            'bank_account_holder' => ['type' => 'VARCHAR', 'constraint' => 120],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'pending'],
            'reference_code'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'admin_note'          => ['type' => 'TEXT', 'null' => true],
            'processed_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'processed_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('withdrawal_number');
        $this->forge->addKey(['store_id', 'status']);
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('requested_by', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('processed_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('seller_withdrawals', true);

        // 35. marketplace_commissions
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sub_order_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'store_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'gross_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'commission_rate'   => ['type' => 'DECIMAL', 'constraint' => '5,2'],
            'commission_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'buyer_service_fee' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'net_seller_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'held'],
            'settled_at'        => ['type' => 'DATETIME', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sub_order_id');
        $this->forge->addKey(['store_id', 'status']);
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('marketplace_commissions', true);

        // 36. ledger_transactions
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'idempotency_key' => ['type' => 'VARCHAR', 'constraint' => 120],
            'store_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'order_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'sub_order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'withdrawal_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'entry_type'      => ['type' => 'VARCHAR', 'constraint' => 40],
            'direction'       => ['type' => 'VARCHAR', 'constraint' => 10],
            'bucket'          => ['type' => 'VARCHAR', 'constraint' => 30],
            'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'balance_after'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'description'     => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('idempotency_key');
        $this->forge->addKey(['store_id', 'created_at']);
        $this->forge->addKey(['entry_type', 'created_at']);
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('withdrawal_id', 'seller_withdrawals', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('ledger_transactions', true);

        // 37. settings
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'setting_group' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'general'],
            'label'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'input_type'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'text'],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('settings', true);

        // 38. audit_logs
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'user_role'   => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'action'      => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 60],
            'entity_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'old_values'  => ['type' => 'LONGTEXT', 'null' => true],
            'new_values'  => ['type' => 'LONGTEXT', 'null' => true],
            'ip_address'  => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['action', 'created_at']);
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('audit_logs', true);

        // 39. search_histories
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'session_id'    => ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true],
            'keyword'       => ['type' => 'VARCHAR', 'constraint' => 150],
            'results_count' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['keyword']);
        $this->forge->addKey(['user_id', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('search_histories', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('search_histories', true);
        $this->forge->dropTable('audit_logs', true);
        $this->forge->dropTable('settings', true);
        $this->forge->dropTable('ledger_transactions', true);
        $this->forge->dropTable('marketplace_commissions', true);
        $this->forge->dropTable('seller_withdrawals', true);
        $this->forge->dropTable('seller_balances', true);
        $this->forge->dropTable('complaints', true);
        $this->forge->dropTable('refunds', true);
        $this->forge->dropTable('notifications', true);
        $this->forge->dropTable('messages', true);
        $this->forge->dropTable('conversations', true);
        $this->forge->dropTable('review_images', true);
        $this->forge->dropTable('reviews', true);
    }
}

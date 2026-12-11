<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateOrderPaymentShipmentTables extends Migration
{
    public function up(): void
    {
        // 15. orders
        $this->forge->addField([
            'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_number'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'user_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'recipient_name'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'recipient_phone'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'shipping_province'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'shipping_city'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'shipping_city_code'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'CGK'],
            'shipping_district'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'shipping_postal_code'   => ['type' => 'VARCHAR', 'constraint' => 15],
            'shipping_address'       => ['type' => 'TEXT'],
            'subtotal_products'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'total_shipping'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'marketplace_discount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'store_discount_total'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'shipping_discount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'service_fee'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'grand_total'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'marketplace_voucher_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'payment_status'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unpaid'],
            'order_status'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'awaiting_payment'],
            'notes'                  => ['type' => 'TEXT', 'null' => true],
            'paid_at'                => ['type' => 'DATETIME', 'null' => true],
            'completed_at'           => ['type' => 'DATETIME', 'null' => true],
            'cancelled_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('order_number');
        $this->forge->addKey(['user_id', 'order_status']);
        $this->forge->addKey(['payment_status', 'created_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('marketplace_voucher_id', 'vouchers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('orders', true);

        // 17. sub_orders (per-seller split)
        $this->forge->addField([
            'id'                             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'                       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'store_id'                       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sub_order_number'               => ['type' => 'VARCHAR', 'constraint' => 60],
            'subtotal'                       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'shipping_cost'                  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'store_voucher_id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'store_discount'                 => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'allocated_marketplace_discount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'total_amount'                   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'commission_rate'                => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => '5.00'],
            'commission_amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'seller_net_amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'fulfillment_status'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'awaiting_payment'],
            'escrow_status'                  => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'none'],
            'buyer_note'                     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'confirmed_at'                   => ['type' => 'DATETIME', 'null' => true],
            'packed_at'                      => ['type' => 'DATETIME', 'null' => true],
            'shipped_at'                     => ['type' => 'DATETIME', 'null' => true],
            'delivered_at'                   => ['type' => 'DATETIME', 'null' => true],
            'completed_at'                   => ['type' => 'DATETIME', 'null' => true],
            'created_at'                     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'                     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sub_order_number');
        $this->forge->addKey(['store_id', 'fulfillment_status']);
        $this->forge->addKey(['order_id']);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('store_voucher_id', 'vouchers', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('sub_orders', true);

        // 16. order_items
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sub_order_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'product_name'  => ['type' => 'VARCHAR', 'constraint' => 220],
            'product_slug'  => ['type' => 'VARCHAR', 'constraint' => 250],
            'product_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'sku'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'variant_label' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'unit_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'quantity'      => ['type' => 'INT', 'constraint' => 11],
            'weight_gram'   => ['type' => 'INT', 'constraint' => 11, 'default' => 500],
            'subtotal'      => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'is_reviewed'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['sub_order_id']);
        $this->forge->addKey(['product_id']);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('order_items', true);

        // 22. voucher_usages
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'voucher_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sub_order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'used_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['voucher_id', 'user_id']);
        $this->forge->addForeignKey('voucher_id', 'vouchers', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('voucher_usages', true);

        // 18. payments
        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'transaction_code'        => ['type' => 'VARCHAR', 'constraint' => 80],
            'gateway'                 => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'midtrans'],
            'payment_method'          => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'midtrans_snap'],
            'payment_channel'         => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'snap_token'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'redirect_url'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'gross_amount'            => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'status'                  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'midtrans_transaction_id' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'va_number'               => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'expired_at'              => ['type' => 'DATETIME', 'null' => true],
            'paid_at'                 => ['type' => 'DATETIME', 'null' => true],
            'refunded_at'             => ['type' => 'DATETIME', 'null' => true],
            'created_at'              => ['type' => 'DATETIME', 'null' => true],
            'updated_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('transaction_code');
        $this->forge->addKey(['order_id', 'status']);
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('payments', true);

        // 19. payment_logs
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'payment_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'order_number'       => ['type' => 'VARCHAR', 'constraint' => 60],
            'event_type'         => ['type' => 'VARCHAR', 'constraint' => 50],
            'status_code'        => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'transaction_status' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'signature_valid'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'raw_payload'        => ['type' => 'LONGTEXT'],
            'ip_address'         => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['payment_id']);
        $this->forge->addForeignKey('payment_id', 'payments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('payment_logs', true);

        // 20. shipments
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sub_order_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'courier_code'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'courier_name'     => ['type' => 'VARCHAR', 'constraint' => 80],
            'service_code'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'service_name'     => ['type' => 'VARCHAR', 'constraint' => 80],
            'etd_days'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => '2-3 Hari'],
            'weight_gram'      => ['type' => 'INT', 'constraint' => 11, 'default' => 500],
            'shipping_cost'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'is_simulated'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'tracking_number'  => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'origin_city'      => ['type' => 'VARCHAR', 'constraint' => 100],
            'destination_city' => ['type' => 'VARCHAR', 'constraint' => 100],
            'status'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'waiting'],
            'tracking_history' => ['type' => 'LONGTEXT', 'null' => true],
            'shipped_at'       => ['type' => 'DATETIME', 'null' => true],
            'delivered_at'     => ['type' => 'DATETIME', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sub_order_id');
        $this->forge->addKey(['tracking_number']);
        $this->forge->addForeignKey('sub_order_id', 'sub_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('shipments', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('shipments', true);
        $this->forge->dropTable('payment_logs', true);
        $this->forge->dropTable('payments', true);
        $this->forge->dropTable('voucher_usages', true);
        $this->forge->dropTable('order_items', true);
        $this->forge->dropTable('sub_orders', true);
        $this->forge->dropTable('orders', true);
    }
}

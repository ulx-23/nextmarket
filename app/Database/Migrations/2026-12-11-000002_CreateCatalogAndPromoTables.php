<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCatalogAndPromoTables extends Migration
{
    public function up(): void
    {
        // 6. categories
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'parent_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug'        => ['type' => 'VARCHAR', 'constraint' => 120],
            'icon'        => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'bi-grid'],
            'image'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['is_active', 'sort_order']);
        $this->forge->addForeignKey('parent_id', 'categories', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('categories', true);

        // 7. products
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'store_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'category_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 220],
            'slug'              => ['type' => 'VARCHAR', 'constraint' => 250],
            'sku'               => ['type' => 'VARCHAR', 'constraint' => 80],
            'short_description' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'description'       => ['type' => 'LONGTEXT'],
            'specifications'    => ['type' => 'TEXT', 'null' => true],
            'base_price'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'discount_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'weight_gram'       => ['type' => 'INT', 'constraint' => 11, 'default' => 500],
            'min_order'         => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'has_variants'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'status'            => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'moderation_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'approved'],
            'moderation_note'   => ['type' => 'TEXT', 'null' => true],
            'is_featured'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'rating_avg'        => ['type' => 'DECIMAL', 'constraint' => '3,2', 'default' => '0.00'],
            'review_count'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'sold_count'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'view_count'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'meta_title'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'meta_description'  => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['store_id', 'status']);
        $this->forge->addKey(['category_id', 'status', 'moderation_status']);
        $this->forge->addKey(['base_price']);
        $this->forge->addKey(['sold_count']);
        $this->forge->addKey(['rating_avg']);
        $this->forge->addForeignKey('store_id', 'seller_stores', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('category_id', 'categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->createTable('products', true);

        // 8. product_images
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'image_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'is_primary']);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_images', true);

        // 9. product_variants
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sku'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'color'          => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'size'           => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'variant_name'   => ['type' => 'VARCHAR', 'constraint' => 120],
            'price'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'discount_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'weight_gram'    => ['type' => 'INT', 'constraint' => 11, 'default' => 500],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('sku');
        $this->forge->addKey(['product_id', 'is_active']);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_variants', true);

        // 10. product_stocks
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'product_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'variant_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'stock'               => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'reserved_stock'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'low_stock_threshold' => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['product_id', 'variant_id']);
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('variant_id', 'product_variants', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('product_stocks', true);

        // 28. banners
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title'      => ['type' => 'VARCHAR', 'constraint' => 180],
            'subtitle'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'badge_text' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'image_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'link_url'   => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => '/products'],
            'cta_text'   => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Belanja Sekarang'],
            'position'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'hero'],
            'bg_gradient'=> ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'start_date' => ['type' => 'DATETIME', 'null' => true],
            'end_date'   => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['position', 'is_active', 'sort_order']);
        $this->forge->createTable('banners', true);

        // 29. flash_sales
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title'        => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug'         => ['type' => 'VARCHAR', 'constraint' => 170],
            'banner_image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'start_time'   => ['type' => 'DATETIME'],
            'end_time'     => ['type' => 'DATETIME'],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('slug');
        $this->forge->addKey(['is_active', 'start_time', 'end_time']);
        $this->forge->createTable('flash_sales', true);

        // 30. flash_sale_products
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'flash_sale_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'product_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'flash_price'   => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'quota'         => ['type' => 'INT', 'constraint' => 11, 'default' => 20],
            'sold'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['flash_sale_id', 'product_id']);
        $this->forge->addForeignKey('flash_sale_id', 'flash_sales', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('flash_sale_products', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('flash_sale_products', true);
        $this->forge->dropTable('flash_sales', true);
        $this->forge->dropTable('banners', true);
        $this->forge->dropTable('product_stocks', true);
        $this->forge->dropTable('product_variants', true);
        $this->forge->dropTable('product_images', true);
        $this->forge->dropTable('products', true);
        $this->forge->dropTable('categories', true);
    }
}

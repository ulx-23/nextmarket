<?php

namespace App\Database\Seeds;

use App\Libraries\FinancialLedgerService;
use CodeIgniter\Database\Seeder;

class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        // Idempotent guard if already seeded
        if ($this->db->table('roles')->countAllResults() > 0) {
            return;
        }

        // 1. Roles
        $this->db->table('roles')->insertBatch([
            ['id' => 1, 'name' => 'Administrator', 'slug' => 'admin', 'description' => 'Pengelola penuh marketplace NEXTMARKET', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Seller', 'slug' => 'seller', 'description' => 'Mitra penjual / pemilik toko', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'Buyer', 'slug' => 'buyer', 'description' => 'Pembeli marketplace', 'created_at' => $now, 'updated_at' => $now],
        ]);

        // 2. Marketplace Settings
        $this->db->table('settings')->insertBatch([
            ['setting_key' => 'site_name', 'setting_value' => 'NEXTMARKET', 'setting_group' => 'general', 'label' => 'Nama Marketplace', 'input_type' => 'text', 'updated_at' => $now],
            ['setting_key' => 'site_tagline', 'setting_value' => 'Belanja Pasti Aman, Multi-Vendor Terpercaya Indonesia', 'setting_group' => 'general', 'label' => 'Tagline Marketplace', 'input_type' => 'text', 'updated_at' => $now],
            ['setting_key' => 'support_email', 'setting_value' => 'care@nextmarket.id', 'setting_group' => 'general', 'label' => 'Email Bantuan', 'input_type' => 'email', 'updated_at' => $now],
            ['setting_key' => 'support_phone', 'setting_value' => '021-5088-9900', 'setting_group' => 'general', 'label' => 'Telepon Bantuan', 'input_type' => 'text', 'updated_at' => $now],
            ['setting_key' => 'default_commission_rate', 'setting_value' => '5.00', 'setting_group' => 'finance', 'label' => 'Komisi Marketplace (%)', 'input_type' => 'number', 'updated_at' => $now],
            ['setting_key' => 'buyer_service_fee', 'setting_value' => '2000', 'setting_group' => 'finance', 'label' => 'Biaya Layanan Pembeli (Rp)', 'input_type' => 'number', 'updated_at' => $now],
            ['setting_key' => 'min_withdrawal_amount', 'setting_value' => '50000', 'setting_group' => 'finance', 'label' => 'Minimum Pencairan Dana Seller (Rp)', 'input_type' => 'number', 'updated_at' => $now],
            ['setting_key' => 'withdrawal_admin_fee', 'setting_value' => '2500', 'setting_group' => 'finance', 'label' => 'Biaya Admin Pencairan Dana (Rp)', 'input_type' => 'number', 'updated_at' => $now],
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
        ]);

        // 3. Users
        $this->db->table('users')->insertBatch([
            [
                'id' => 1, 'role_id' => 1, 'name' => 'Super Admin NEXTMARKET',
                'email' => 'admin@nextmarket.id', 'phone' => '08111000111',
                'password_hash' => password_hash('Admin@123', PASSWORD_DEFAULT),
                'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 2, 'role_id' => 2, 'name' => 'Raka Pratama',
                'email' => 'seller1@nextmarket.id', 'phone' => '08122000111',
                'password_hash' => password_hash('Seller@123', PASSWORD_DEFAULT),
                'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 3, 'role_id' => 2, 'name' => 'Nadia Larasati',
                'email' => 'seller2@nextmarket.id', 'phone' => '08122000222',
                'password_hash' => password_hash('Seller@123', PASSWORD_DEFAULT),
                'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 4, 'role_id' => 2, 'name' => 'Hendra Wijaya',
                'email' => 'seller3@nextmarket.id', 'phone' => '08122000333',
                'password_hash' => password_hash('Seller@123', PASSWORD_DEFAULT),
                'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 5, 'role_id' => 2, 'name' => 'Dimas Saputra',
                'email' => 'seller4@nextmarket.id', 'phone' => '08122000444',
                'password_hash' => password_hash('Seller@123', PASSWORD_DEFAULT),
                'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 6, 'role_id' => 3, 'name' => 'Budi Santoso',
                'email' => 'buyer@nextmarket.id', 'phone' => '08133000111',
                'password_hash' => password_hash('Buyer@123', PASSWORD_DEFAULT),
                'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 7, 'role_id' => 3, 'name' => 'Siti Aminah',
                'email' => 'siti@nextmarket.id', 'phone' => '08133000222',
                'password_hash' => password_hash('Buyer@123', PASSWORD_DEFAULT),
                'status' => 'active', 'email_verified_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        // 4. Buyer Addresses
        $this->db->table('user_addresses')->insertBatch([
            [
                'user_id' => 6, 'label' => 'Rumah Utama', 'recipient_name' => 'Budi Santoso', 'phone' => '08133000111',
                'province' => 'DKI Jakarta', 'city' => 'Jakarta Selatan', 'city_code' => 'CGK', 'district' => 'Kebayoran Baru',
                'postal_code' => '12180', 'full_address' => 'Jl. Senopati Raya No. 45, Kebayoran Baru, Jakarta Selatan',
                'is_default' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'user_id' => 6, 'label' => 'Kantor', 'recipient_name' => 'Budi Santoso (Divisi IT)', 'phone' => '08133000111',
                'province' => 'Jawa Barat', 'city' => 'Bandung', 'city_code' => 'BDO', 'district' => 'Coblong',
                'postal_code' => '40132', 'full_address' => 'Jl. Ir. H. Juanda Dago No. 108, Bandung',
                'is_default' => 0, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'user_id' => 7, 'label' => 'Rumah', 'recipient_name' => 'Siti Aminah', 'phone' => '08133000222',
                'province' => 'DI Yogyakarta', 'city' => 'Yogyakarta', 'city_code' => 'JOG', 'district' => 'Gondokusuman',
                'postal_code' => '55223', 'full_address' => 'Jl. Kaliurang KM 4.5 No. 12, Yogyakarta',
                'is_default' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        // 5. Seller Stores & Balances & Documents
        $this->db->table('seller_stores')->insertBatch([
            [
                'id' => 1, 'user_id' => 2, 'store_name' => 'Nusantara Tech Official', 'slug' => 'nusantara-tech-official',
                'tagline' => 'Pusat Gadget, Komputer & Elektronik Bergaransi Resmi',
                'description' => 'Official store perlengkapan gadget, smartphone, laptop, audio, dan aksesoris teknologi bergaransi resmi Indonesia.',
                'phone' => '08122000111', 'email' => 'cs@nusantaratech.id',
                'province' => 'DKI Jakarta', 'city' => 'Jakarta Selatan', 'city_code' => 'CGK', 'postal_code' => '12190',
                'full_address' => 'SCBD Tech Hub Tower Lt. 3, Jakarta Selatan',
                'verification_status' => 'approved', 'verified_at' => $now, 'is_open' => 1, 'rating_avg' => '4.90', 'total_sales' => 128,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 2, 'user_id' => 3, 'store_name' => 'Arunika Fashion & Beauty', 'slug' => 'arunika-fashion-beauty',
                'tagline' => 'Koleksi Fashion Modern, Skincare & Gaya Hidup',
                'description' => 'Brand lokal kurasi pakaian pria, wanita, skincare BPOM, dan perlengkapan gaya hidup harian berkualitas premium.',
                'phone' => '08122000222', 'email' => 'hello@arunikastyle.id',
                'province' => 'Jawa Barat', 'city' => 'Bandung', 'city_code' => 'BDO', 'postal_code' => '40115',
                'full_address' => 'Jl. Riau Martadinata No. 88, Kota Bandung',
                'verification_status' => 'approved', 'verified_at' => $now, 'is_open' => 1, 'rating_avg' => '4.85', 'total_sales' => 94,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 3, 'user_id' => 4, 'store_name' => 'Boga & Griya Nusantara', 'slug' => 'boga-griya-nusantara',
                'tagline' => 'Kopi Spesialti, Kuliner, Buku & Kebutuhan Rumah Tangga',
                'description' => 'Menyediakan makanan kemasan premium, kopi nusantara, peralatan rumah tangga, olahraga, dan buku pilihan.',
                'phone' => '08122000333', 'email' => 'order@bogagriya.id',
                'province' => 'Jawa Timur', 'city' => 'Surabaya', 'city_code' => 'SUB', 'postal_code' => '60241',
                'full_address' => 'Jl. Raya Darmo No. 52, Surabaya',
                'verification_status' => 'approved', 'verified_at' => $now, 'is_open' => 1, 'rating_avg' => '4.80', 'total_sales' => 67,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'id' => 4, 'user_id' => 5, 'store_name' => 'Karya Otomotif Prima', 'slug' => 'karya-otomotif-prima',
                'tagline' => 'Suku Cadang & Aksesoris Motor Mobil Lengkap',
                'description' => 'Toko baru menunggu verifikasi dokumen oleh tim Admin NEXTMARKET.',
                'phone' => '08122000444', 'email' => 'info@karyaotomotif.id',
                'province' => 'Jawa Tengah', 'city' => 'Semarang', 'city_code' => 'SRG', 'postal_code' => '50132',
                'full_address' => 'Jl. Pemuda No. 140, Semarang',
                'verification_status' => 'pending', 'verified_at' => null, 'is_open' => 1, 'rating_avg' => '0.00', 'total_sales' => 0,
                'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        foreach ([1, 2, 3, 4] as $stId) {
            $verified = $stId <= 3 ? 1 : 0;
            $this->db->table('seller_balances')->insert([
                'store_id' => $stId,
                'held_balance' => '0.00',
                'available_balance' => '0.00',
                'pending_withdrawal' => '0.00',
                'bank_name' => 'BCA',
                'bank_account_number' => '741009900' . $stId,
                'bank_account_holder' => 'Merchant Store #' . $stId,
                'bank_verified' => $verified,
                'updated_at' => $now,
            ]);

            $this->db->table('store_documents')->insert([
                'store_id' => $stId,
                'document_type' => 'ktp_npwp',
                'document_number' => '317409100290000' . $stId,
                'account_bank_name' => 'BCA',
                'account_number' => '741009900' . $stId,
                'account_holder_name' => 'Merchant Store #' . $stId,
                'status' => $verified ? 'verified' : 'pending',
                'verified_at' => $verified ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // 6. All 14 Mandatory Categories
        $categories = [
            ['id' => 1,  'name' => 'Elektronik',     'slug' => 'elektronik',     'icon' => 'bi-tv',              'sort_order' => 1],
            ['id' => 2,  'name' => 'Fashion Pria',   'slug' => 'fashion-pria',   'icon' => 'bi-person-standing', 'sort_order' => 2],
            ['id' => 3,  'name' => 'Fashion Wanita', 'slug' => 'fashion-wanita', 'icon' => 'bi-handbag',         'sort_order' => 3],
            ['id' => 4,  'name' => 'Kecantikan',     'slug' => 'kecantikan',     'icon' => 'bi-stars',           'sort_order' => 4],
            ['id' => 5,  'name' => 'Kesehatan',      'slug' => 'kesehatan',      'icon' => 'bi-heart-pulse',     'sort_order' => 5],
            ['id' => 6,  'name' => 'Rumah Tangga',   'slug' => 'rumah-tangga',   'icon' => 'bi-house-heart',     'sort_order' => 6],
            ['id' => 7,  'name' => 'Makanan',        'slug' => 'makanan',        'icon' => 'bi-egg-fried',       'sort_order' => 7],
            ['id' => 8,  'name' => 'Minuman',        'slug' => 'minuman',        'icon' => 'bi-cup-straw',       'sort_order' => 8],
            ['id' => 9,  'name' => 'Olahraga',       'slug' => 'olahraga',       'icon' => 'bi-bicycle',         'sort_order' => 9],
            ['id' => 10, 'name' => 'Otomotif',       'slug' => 'otomotif',       'icon' => 'bi-car-front',       'sort_order' => 10],
            ['id' => 11, 'name' => 'Komputer',       'slug' => 'komputer',       'icon' => 'bi-laptop',          'sort_order' => 11],
            ['id' => 12, 'name' => 'Smartphone',     'slug' => 'smartphone',     'icon' => 'bi-phone',           'sort_order' => 12],
            ['id' => 13, 'name' => 'Buku',           'slug' => 'buku',           'icon' => 'bi-book',            'sort_order' => 13],
            ['id' => 14, 'name' => 'Aksesoris',      'slug' => 'aksesoris',      'icon' => 'bi-smartwatch',      'sort_order' => 14],
        ];
        foreach ($categories as &$cat) {
            $cat['description'] = 'Koleksi produk ' . $cat['name'] . ' terbaik dan original di NEXTMARKET.';
            $cat['is_active']   = 1;
            $cat['created_at']  = $now;
            $cat['updated_at']  = $now;
        }
        unset($cat);
        $this->db->table('categories')->insertBatch($categories);

        // 7. Products + Generated Crisp Local SVG Artwork + Variants + Stocks
        $prodDir = FCPATH . 'assets/uploads/products';
        if (! is_dir($prodDir)) {
            mkdir($prodDir, 0755, true);
        }

        $productsData = [
            [
                'id' => 1, 'store_id' => 1, 'category_id' => 12,
                'name' => 'NovaPhone X15 Pro 5G NFC 256GB Garansi Resmi',
                'slug' => 'novaphone-x15-pro-5g-nfc-256gb',
                'sku' => 'NT-SM-001', 'base_price' => 8999000, 'discount_price' => 7899000,
                'weight_gram' => 450, 'has_variants' => 1, 'is_featured' => 1, 'sold_count' => 142, 'rating_avg' => 4.90, 'review_count' => 2,
                'short_description' => 'Smartphone flagship AMOLED 120Hz, Kamera OIS 108MP, Fast Charge 67W.',
                'specs' => ['Layar' => '6.7" Super AMOLED 120Hz', 'RAM / ROM' => '12GB / 256GB', 'Baterai' => '5000 mAh 67W', 'Garansi' => 'Resmi 12 Bulan'],
                'color_bg' => '#1E293B', 'color_accent' => '#F4511E', 'badge' => '5G PRO',
                'variants' => [
                    ['sku' => 'NT-SM-001-BLK-256', 'color' => 'Titanium Black', 'size' => '12/256GB', 'price' => 8999000, 'discount_price' => 7899000, 'stock' => 25],
                    ['sku' => 'NT-SM-001-SLV-512', 'color' => ' Frost Silver', 'size' => '12/512GB', 'price' => 9999000, 'discount_price' => 8799000, 'stock' => 14],
                ],
            ],
            [
                'id' => 2, 'store_id' => 1, 'category_id' => 11,
                'name' => 'AeroBook Ultra 14 OLED Core i7 Gen-13 16GB SSD 1TB',
                'slug' => 'aerobook-ultra-14-oled-core-i7-16gb-1tb',
                'sku' => 'NT-LP-002', 'base_price' => 14999000, 'discount_price' => 13450000,
                'weight_gram' => 1800, 'has_variants' => 1, 'is_featured' => 1, 'sold_count' => 64, 'rating_avg' => 4.95, 'review_count' => 1,
                'short_description' => 'Laptop tipis 1.2kg layar 2.8K OLED, baterai tahan 14 jam untuk kerja & kreator.',
                'specs' => ['Prosesor' => 'Intel Core i7-1360P', 'Layar' => '14" 2.8K OLED 90Hz', 'Memori' => '16GB LPDDR5 + 1TB NVMe', 'Bobot' => '1.25 Kg'],
                'color_bg' => '#0F172A', 'color_accent' => '#38BDF8', 'badge' => 'OLED 14"',
                'variants' => [
                    ['sku' => 'NT-LP-002-GRY-16', 'color' => 'Space Grey', 'size' => '16GB / 1TB', 'price' => 14999000, 'discount_price' => 13450000, 'stock' => 12],
                    ['sku' => 'NT-LP-002-SLV-32', 'color' => 'Moon Silver', 'size' => '32GB / 1TB', 'price' => 16750000, 'discount_price' => 15250000, 'stock' => 8],
                ],
            ],
            [
                'id' => 3, 'store_id' => 1, 'category_id' => 1,
                'name' => 'SonicWave ANC Wireless Headphones Bluetooth 5.3 Hi-Res',
                'slug' => 'sonicwave-anc-wireless-headphones-bluetooth-53',
                'sku' => 'NT-EL-003', 'base_price' => 1499000, 'discount_price' => 999000,
                'weight_gram' => 600, 'has_variants' => 1, 'is_featured' => 1, 'sold_count' => 218, 'rating_avg' => 4.85, 'review_count' => 1,
                'short_description' => 'Active Noise Cancelling -45dB dengan daya tahan baterai 50 jam non-stop.',
                'specs' => ['Konektivitas' => 'Bluetooth 5.3 + AUX', 'ANC' => 'Hybrid -45dB', 'Playtime' => '50 Jam', 'Codec' => 'LDAC / AAC'],
                'color_bg' => '#172033', 'color_accent' => '#F59E0B', 'badge' => 'HI-RES ANC',
                'variants' => [
                    ['sku' => 'NT-EL-003-BLK', 'color' => 'Midnight Black', 'size' => 'All Size', 'price' => 1499000, 'discount_price' => 999000, 'stock' => 40],
                    ['sku' => 'NT-EL-003-CRM', 'color' => 'Sand Cream', 'size' => 'All Size', 'price' => 1499000, 'discount_price' => 999000, 'stock' => 22],
                ],
            ],
            [
                'id' => 4, 'store_id' => 1, 'category_id' => 14,
                'name' => 'PulseFit Pro Smartwatch AMOLED GPS SpO2 Waterproof 5ATM',
                'slug' => 'pulsefit-pro-smartwatch-amoled-gps-5atm',
                'sku' => 'NT-AK-004', 'base_price' => 1199000, 'discount_price' => 849000,
                'weight_gram' => 300, 'has_variants' => 0, 'is_featured' => 1, 'sold_count' => 185, 'rating_avg' => 4.80, 'review_count' => 0,
                'short_description' => 'Smartwatch olahraga dengan built-in dual-band GPS dan 120+ mode kebugaran.',
                'specs' => ['Layar' => '1.43" AMOLED Always-On', 'Ketahanan Air' => '5 ATM', 'Sensor' => 'Detak Jantung, SpO2, GPS', 'Baterai' => '12 Hari'],
                'color_bg' => '#1E1B4B', 'color_accent' => '#FB7185', 'badge' => 'GPS 5ATM',
                'stock' => 35,
            ],
            [
                'id' => 5, 'store_id' => 1, 'category_id' => 10,
                'name' => 'DashCam Vision 4K Dual Lens WiFi Parking Monitor',
                'slug' => 'dashcam-vision-4k-dual-lens-wifi',
                'sku' => 'NT-OT-005', 'base_price' => 1590000, 'discount_price' => 1290000,
                'weight_gram' => 700, 'has_variants' => 0, 'is_featured' => 0, 'sold_count' => 51, 'rating_avg' => 4.75, 'review_count' => 0,
                'short_description' => 'Kamera mobil depan 4K + belakang 1080p Night Vision Sony Starvis sensor.',
                'specs' => ['Resolusi' => '4K UHD Depan + 1080P Belakang', 'Fitur' => 'WiFi App, G-Sensor, GPS Logger', 'Penyimpanan' => 'MicroSD s/d 256GB'],
                'color_bg' => '#1F2937', 'color_accent' => '#10B981', 'badge' => '4K DASHCAM',
                'stock' => 19,
            ],
            [
                'id' => 6, 'store_id' => 2, 'category_id' => 2,
                'name' => 'Arunika Overshirt Linen Premium Kemeja Kasual Pria',
                'slug' => 'arunika-overshirt-linen-premium-pria',
                'sku' => 'AR-FP-001', 'base_price' => 329000, 'discount_price' => 249000,
                'weight_gram' => 350, 'has_variants' => 1, 'is_featured' => 1, 'sold_count' => 310, 'rating_avg' => 4.90, 'review_count' => 1,
                'short_description' => 'Kemeja overshirt bahan pure cotton-linen adem, jahitan rapi, cocok formal & santai.',
                'specs' => ['Material' => '70% Cotton 30% Pure Linen', 'Cutting' => 'Regular Relaxed Fit', 'Perawatan' => 'Machine Wash Cold'],
                'color_bg' => '#FFF7ED', 'color_accent' => '#C2410C', 'badge' => 'PURE LINEN',
                'variants' => [
                    ['sku' => 'AR-FP-001-OLV-M', 'color' => 'Olive Green', 'size' => 'M', 'price' => 329000, 'discount_price' => 249000, 'stock' => 30],
                    ['sku' => 'AR-FP-001-OLV-L', 'color' => 'Olive Green', 'size' => 'L', 'price' => 329000, 'discount_price' => 249000, 'stock' => 42],
                    ['sku' => 'AR-FP-001-NVY-XL', 'color' => 'Navy Blue', 'size' => 'XL', 'price' => 339000, 'discount_price' => 259000, 'stock' => 25],
                ],
            ],
            [
                'id' => 7, 'store_id' => 2, 'category_id' => 3,
                'name' => 'Seruni Pleated Midi Dress Satin Silk Elegan Wanita',
                'slug' => 'seruni-pleated-midi-dress-satin-silk',
                'sku' => 'AR-FW-002', 'base_price' => 459000, 'discount_price' => 349000,
                'weight_gram' => 400, 'has_variants' => 1, 'is_featured' => 1, 'sold_count' => 176, 'rating_avg' => 4.88, 'review_count' => 0,
                'short_description' => 'Midi dress plisket elegan bahan Armani Silk lembut tidak menerawang & busui friendly.',
                'specs' => ['Material' => 'Premium Armani Satin Silk', 'Fitur' => 'Front Zipper Busui & Wudhu Friendly', 'Panjang' => '125 cm'],
                'color_bg' => '#FDF2F8', 'color_accent' => '#DB2777', 'badge' => 'SILK SERIES',
                'variants' => [
                    ['sku' => 'AR-FW-002-RSG-S', 'color' => 'Rose Gold', 'size' => 'S-M', 'price' => 459000, 'discount_price' => 349000, 'stock' => 20],
                    ['sku' => 'AR-FW-002-SGE-L', 'color' => 'Sage Green', 'size' => 'L-XL', 'price' => 459000, 'discount_price' => 349000, 'stock' => 28],
                ],
            ],
            [
                'id' => 8, 'store_id' => 2, 'category_id' => 4,
                'name' => 'LumiGlow Niacinamide 10% + Ceramide Barrier Serum BPOM',
                'slug' => 'lumiglow-niacinamide-10-ceramide-barrier-serum',
                'sku' => 'AR-KC-003', 'base_price' => 189000, 'discount_price' => 139000,
                'weight_gram' => 200, 'has_variants' => 0, 'is_featured' => 1, 'sold_count' => 420, 'rating_avg' => 4.92, 'review_count' => 0,
                'short_description' => 'Serum pencerah wajah dan penguat skin barrier dengan 5X Ceramide & Centella.',
                'specs' => ['Isi Bersih' => '30 ml', 'Nomor BPOM' => 'NA18260109988', 'Jenis Kulit' => 'Semua Jenis Kulit'],
                'color_bg' => '#FFF1F2', 'color_accent' => '#E11D48', 'badge' => 'BPOM 30ML',
                'stock' => 85,
            ],
            [
                'id' => 9, 'store_id' => 2, 'category_id' => 5,
                'name' => 'VitaShield Multivitamin C 1000mg + Zinc + D3 (Isi 60 Kapsul)',
                'slug' => 'vitashield-multivitamin-c-1000mg-zinc-d3',
                'sku' => 'AR-KS-004', 'base_price' => 210000, 'discount_price' => 165000,
                'weight_gram' => 250, 'has_variants' => 0, 'is_featured' => 0, 'sold_count' => 134, 'rating_avg' => 4.85, 'review_count' => 0,
                'short_description' => 'Suplemen daya tahan tubuh harian non-acidic aman di lambung bersertifikat Halal.',
                'specs' => ['Isi' => '60 Kapsul Lunak', 'Komposisi' => 'Vit C 1000mg, D3 1000IU, Zinc 15mg', 'Sertifikasi' => 'BPOM & Halal'],
                'color_bg' => '#ECFDF5', 'color_accent' => '#059669', 'badge' => 'IMMUNE+',
                'stock' => 60,
            ],
            [
                'id' => 10, 'store_id' => 3, 'category_id' => 6,
                'name' => 'ChefAero Digital Air Fryer Low Watt 4.5 Liter Touch Screen',
                'slug' => 'chefaero-digital-air-fryer-low-watt-45l',
                'sku' => 'BG-RT-001', 'base_price' => 999000, 'discount_price' => 699000,
                'weight_gram' => 3200, 'has_variants' => 0, 'is_featured' => 1, 'sold_count' => 159, 'rating_avg' => 4.87, 'review_count' => 0,
                'short_description' => 'Air fryer hemat listrik 650W keranjang anti lengket PFOA-Free dengan 8 menu otomatis.',
                'specs' => ['Kapasitas' => '4.5 Liter', 'Daya Listrik' => '650 Watt Low Watt', 'Lapisan' => 'Ceramic Non-Stick'],
                'color_bg' => '#FEF3C7', 'color_accent' => '#D97706', 'badge' => 'LOW WATT',
                'stock' => 24,
            ],
            [
                'id' => 11, 'store_id' => 3, 'category_id' => 8,
                'name' => 'Kopi Arabika Gayo Specialty Single Origin 500gr (Biji / Bubuk)',
                'slug' => 'kopi-arabika-gayo-specialty-single-origin-500gr',
                'sku' => 'BG-MN-002', 'base_price' => 165000, 'discount_price' => 135000,
                'weight_gram' => 550, 'has_variants' => 1, 'is_featured' => 1, 'sold_count' => 295, 'rating_avg' => 4.94, 'review_count' => 0,
                'short_description' => '100% Arabika Aceh Gayo Grade-1 fresh roast dengan notes caramel, dark choco & citrus.',
                'specs' => ['Origin' => 'Takengon, Aceh Tengah (1500 mdpl)', 'Roast Profile' => 'Medium Roast', 'Berat Bersih' => '500 Gram'],
                'color_bg' => '#292524', 'color_accent' => '#F59E0B', 'badge' => 'ARABIKA GAYO',
                'variants' => [
                    ['sku' => 'BG-MN-002-BEAN', 'color' => 'Whole Bean (Biji)', 'size' => '500gr', 'price' => 165000, 'discount_price' => 135000, 'stock' => 50],
                    ['sku' => 'BG-MN-002-MED', 'color' => 'Giling Medium (V60/Drip)', 'size' => '500gr', 'price' => 165000, 'discount_price' => 135000, 'stock' => 45],
                    ['sku' => 'BG-MN-002-FINE', 'color' => 'Giling Halus (Tubruk/Espresso)', 'size' => '500gr', 'price' => 165000, 'discount_price' => 135000, 'stock' => 40],
                ],
            ],
            [
                'id' => 12, 'store_id' => 3, 'category_id' => 7,
                'name' => 'Granola Honey Almond & Cranberry Healthy Breakfast 1Kg',
                'slug' => 'granola-honey-almond-cranberry-1kg',
                'sku' => 'BG-MK-003', 'base_price' => 145000, 'discount_price' => 112000,
                'weight_gram' => 1050, 'has_variants' => 0, 'is_featured' => 0, 'sold_count' => 188, 'rating_avg' => 4.86, 'review_count' => 0,
                'short_description' => 'Sereal sarapan sehat panggang madu murni dengan kacang almond panggang dan cranberry.',
                'specs' => ['Berat' => '1000 Gram (Ziplock Pouch)', 'Pemanis' => '100% Madu Hutan Asli', 'Tanpa Pengawet' => 'Ya'],
                'color_bg' => '#FEF9C3', 'color_accent' => '#CA8A04', 'badge' => 'HEALTHY 1KG',
                'stock' => 48,
            ],
            [
                'id' => 13, 'store_id' => 3, 'category_id' => 9,
                'name' => 'FlexGrip TPE Yoga Mat Anti-Slip 8mm + Tas Olahraga',
                'slug' => 'flexgrip-tpe-yoga-mat-anti-slip-8mm',
                'sku' => 'BG-OR-004', 'base_price' => 275000, 'discount_price' => 199000,
                'weight_gram' => 1100, 'has_variants' => 1, 'is_featured' => 0, 'sold_count' => 112, 'rating_avg' => 4.81, 'review_count' => 0,
                'short_description' => 'Matras yoga dual-layer TPE ramah lingkungan tidak licin saat berkeringat.',
                'specs' => ['Ketebalan' => '8 mm High Density TPE', 'Dimensi' => '183 cm x 61 cm', 'Bonus' => 'Strap & Carrying Bag'],
                'color_bg' => '#EFF6FF', 'color_accent' => '#2563EB', 'badge' => 'TPE 8MM',
                'variants' => [
                    ['sku' => 'BG-OR-004-BLU', 'color' => 'Ocean Blue', 'size' => '8mm', 'price' => 275000, 'discount_price' => 199000, 'stock' => 18],
                    ['sku' => 'BG-OR-004-PRP', 'color' => 'Lavender Purple', 'size' => '8mm', 'price' => 275000, 'discount_price' => 199000, 'stock' => 15],
                ],
            ],
            [
                'id' => 14, 'store_id' => 3, 'category_id' => 13,
                'name' => 'Buku Sistem Arsitektur Modern & Scalable Web Engineering',
                'slug' => 'buku-sistem-arsitektur-modern-scalable-web',
                'sku' => 'BG-BK-005', 'base_price' => 175000, 'discount_price' => 142000,
                'weight_gram' => 600, 'has_variants' => 0, 'is_featured' => 0, 'sold_count' => 203, 'rating_avg' => 4.96, 'review_count' => 0,
                'short_description' => 'Panduan praktis merancang sistem terdistribusi, database relasional, dan keamanan web.',
                'specs' => ['Halaman' => '468 Halaman HVS', 'Sampul' => 'Softcover Emboss', 'Bahasa' => 'Bahasa Indonesia'],
                'color_bg' => '#F1F5F9', 'color_accent' => '#F4511E', 'badge' => 'BEST BOOK',
                'stock' => 4, // Low stock sample so Seller Dashboard displays Low Stock Alert!
            ],
        ];

        foreach ($productsData as $p) {
            $svgFile1 = 'prod_' . $p['id'] . '_main.svg';
            $svgFile2 = 'prod_' . $p['id'] . '_alt.svg';

            file_put_contents($prodDir . '/' . $svgFile1, $this->buildProductSvg($p['name'], $p['badge'], $p['color_bg'], $p['color_accent']));
            file_put_contents($prodDir . '/' . $svgFile2, $this->buildProductSvg($p['name'], 'DETAIL VIEW', $p['color_accent'], '#FFFFFF'));

            $this->db->table('products')->insert([
                'id'                => $p['id'],
                'store_id'          => $p['store_id'],
                'category_id'       => $p['category_id'],
                'name'              => $p['name'],
                'slug'              => $p['slug'],
                'sku'               => $p['sku'],
                'short_description' => $p['short_description'],
                'description'       => "<p><strong>" . $p['name'] . "</strong> merupakan produk unggulan di NEXTMARKET yang telah melewati kurasi kualitas ketat.</p><p>" . $p['short_description'] . " Dikemas aman menggunakan pelindung ekstra dan siap dikirim ke seluruh wilayah Indonesia.</p>",
                'specifications'    => json_encode($p['specs'], JSON_UNESCAPED_UNICODE),
                'base_price'        => $p['base_price'],
                'discount_price'    => $p['discount_price'],
                'weight_gram'       => $p['weight_gram'],
                'min_order'         => 1,
                'has_variants'      => $p['has_variants'],
                'status'            => 'active',
                'moderation_status' => 'approved',
                'is_featured'       => $p['is_featured'],
                'rating_avg'        => $p['rating_avg'],
                'review_count'      => $p['review_count'],
                'sold_count'        => $p['sold_count'],
                'view_count'        => $p['sold_count'] * 9,
                'meta_title'        => $p['name'] . ' | NEXTMARKET',
                'meta_description'  => $p['short_description'],
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            $this->db->table('product_images')->insertBatch([
                ['product_id' => $p['id'], 'image_path' => 'assets/uploads/products/' . $svgFile1, 'is_primary' => 1, 'sort_order' => 1, 'created_at' => $now],
                ['product_id' => $p['id'], 'image_path' => 'assets/uploads/products/' . $svgFile2, 'is_primary' => 0, 'sort_order' => 2, 'created_at' => $now],
            ]);

            if (! empty($p['variants'])) {
                foreach ($p['variants'] as $v) {
                    $this->db->table('product_variants')->insert([
                        'product_id'     => $p['id'],
                        'sku'            => $v['sku'],
                        'color'          => trim($v['color']),
                        'size'           => $v['size'],
                        'variant_name'   => trim($v['color']) . ' - ' . $v['size'],
                        'price'          => $v['price'],
                        'discount_price' => $v['discount_price'],
                        'weight_gram'    => $p['weight_gram'],
                        'is_active'      => 1,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ]);
                    $varId = (int) $this->db->insertID();
                    $this->db->table('product_stocks')->insert([
                        'product_id'          => $p['id'],
                        'variant_id'          => $varId,
                        'stock'               => $v['stock'],
                        'reserved_stock'      => 0,
                        'low_stock_threshold' => 5,
                        'updated_at'          => $now,
                    ]);
                }
            } else {
                $this->db->table('product_stocks')->insert([
                    'product_id'          => $p['id'],
                    'variant_id'          => null,
                    'stock'               => $p['stock'],
                    'reserved_stock'      => 0,
                    'low_stock_threshold' => 5,
                    'updated_at'          => $now,
                ]);
            }
        }

        // 8. Banners (Hero Carousel + Promo Cards)
        $this->db->table('banners')->insertBatch([
            [
                'title' => 'Pesta Belanja Akhir Tahun NEXTMARKET 12.12',
                'subtitle' => 'Diskon hingga 50% + Voucher Gratis Ongkir ke Seluruh Indonesia dari ratusan Official Store pilihan.',
                'badge_text' => 'MEGA CAMPAIGN 12.12',
                'link_url' => '/products?discount_only=1',
                'cta_text' => 'Serbu Promo Sekarang',
                'position' => 'hero',
                'bg_gradient' => 'linear-gradient(135deg, #172033 0%, #2b1d28 55%, #F4511E 100%)',
                'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'title' => 'Upgrade Gadget & Laptop Kerja Garansi Resmi',
                'subtitle' => 'Gunakan kode NEXT50RB untuk potongan langsung Rp 50.000 khusus kategori Komputer & Smartphone.',
                'badge_text' => 'TECH FEST',
                'link_url' => '/category/smartphone',
                'cta_text' => 'Lihat Koleksi Tech',
                'position' => 'hero',
                'bg_gradient' => 'linear-gradient(135deg, #0F172A 0%, #1E3A8A 65%, #F4511E 100%)',
                'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'title' => 'Gaya Baru Lokal Berkualitas: Fashion & Skincare BPOM',
                'subtitle' => 'Kurasi brand lokal terbaik dari Bandung & Jakarta dengan sistem pembayaran Escrow 100% Aman.',
                'badge_text' => 'BANGGA LOKAL',
                'link_url' => '/category/fashion-wanita',
                'cta_text' => 'Eksplor Fashion',
                'position' => 'hero',
                'bg_gradient' => 'linear-gradient(135deg, #172033 0%, #831843 65%, #F4511E 100%)',
                'sort_order' => 3, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'title' => 'Voucher Gratis Ongkir Tiap Hari',
                'subtitle' => 'Pakai kode NEXTONGKIR saat checkout',
                'badge_text' => 'VOUCHER SPESIAL',
                'link_url' => '/buyer/vouchers',
                'cta_text' => 'Klaim Kode',
                'position' => 'promo',
                'bg_gradient' => 'linear-gradient(135deg, #F4511E 0%, #C2410C 100%)',
                'sort_order' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'title' => 'Buka Toko Gratis di NEXTMARKET',
                'subtitle' => 'Jangkau jutaan pembeli seluruh Nusantara',
                'badge_text' => 'MITRA SELLER',
                'link_url' => '/register/seller',
                'cta_text' => 'Daftar Seller',
                'position' => 'promo',
                'bg_gradient' => 'linear-gradient(135deg, #172033 0%, #334155 100%)',
                'sort_order' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        // 9. Active Flash Sale
        $this->db->table('flash_sales')->insert([
            'id' => 1,
            'title' => 'FLASH SALE KILAT HARI INI',
            'slug' => 'flash-sale-kilat-hari-ini',
            'start_time' => date('Y-m-d H:i:s', time() - 3600),
            'end_time' => date('Y-m-d H:i:s', time() + (72 * 3600)),
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->db->table('flash_sale_products')->insertBatch([
            ['flash_sale_id' => 1, 'product_id' => 3,  'flash_price' => 879000, 'quota' => 30, 'sold' => 18, 'is_active' => 1, 'created_at' => $now],
            ['flash_sale_id' => 1, 'product_id' => 4,  'flash_price' => 749000, 'quota' => 25, 'sold' => 14, 'is_active' => 1, 'created_at' => $now],
            ['flash_sale_id' => 1, 'product_id' => 6,  'flash_price' => 215000, 'quota' => 40, 'sold' => 29, 'is_active' => 1, 'created_at' => $now],
            ['flash_sale_id' => 1, 'product_id' => 8,  'flash_price' => 119000, 'quota' => 50, 'sold' => 37, 'is_active' => 1, 'created_at' => $now],
            ['flash_sale_id' => 1, 'product_id' => 10, 'flash_price' => 625000, 'quota' => 20, 'sold' => 11, 'is_active' => 1, 'created_at' => $now],
            ['flash_sale_id' => 1, 'product_id' => 11, 'flash_price' => 119000, 'quota' => 35, 'sold' => 22, 'is_active' => 1, 'created_at' => $now],
        ]);

        // 10. Vouchers (Marketplace & Store Vouchers)
        $startV = date('Y-m-d H:i:s', time() - 86400);
        $endV   = date('Y-m-d H:i:s', time() + (90 * 86400));
        $this->db->table('vouchers')->insertBatch([
            [
                'store_id' => null, 'code' => 'NEXTHEMAT10', 'name' => 'Diskon Belanja 10% s/d Rp 75.000',
                'description' => 'Berlaku untuk seluruh produk di NEXTMARKET min. belanja Rp 150.000',
                'scope' => 'marketplace', 'discount_type' => 'percentage', 'discount_value' => 10,
                'min_purchase' => 150000, 'max_discount' => 75000, 'quota' => 500, 'used_count' => 12,
                'per_user_limit' => 3, 'start_at' => $startV, 'end_at' => $endV, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'store_id' => null, 'code' => 'NEXTONGKIR', 'name' => 'Gratis Ongkir s/d Rp 25.000',
                'description' => 'Potongan ongkos kirim hingga Rp 25.000 min. belanja Rp 100.000',
                'scope' => 'marketplace', 'discount_type' => 'free_shipping', 'discount_value' => 25000,
                'min_purchase' => 100000, 'max_discount' => 25000, 'quota' => 500, 'used_count' => 25,
                'per_user_limit' => 5, 'start_at' => $startV, 'end_at' => $endV, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'store_id' => null, 'code' => 'NEXT50RB', 'name' => 'Potongan Langsung Rp 50.000',
                'description' => 'Potongan Rp 50.000 khusus transaksi minimal Rp 500.000',
                'scope' => 'marketplace', 'discount_type' => 'fixed', 'discount_value' => 50000,
                'min_purchase' => 500000, 'max_discount' => 50000, 'quota' => 200, 'used_count' => 8,
                'per_user_limit' => 2, 'start_at' => $startV, 'end_at' => $endV, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'store_id' => 1, 'code' => 'TECH25K', 'name' => 'Voucher Nusantara Tech Rp 25.000',
                'description' => 'Khusus produk Nusantara Tech Official min. belanja Rp 300.000',
                'scope' => 'store', 'discount_type' => 'fixed', 'discount_value' => 25000,
                'min_purchase' => 300000, 'max_discount' => 25000, 'quota' => 100, 'used_count' => 4,
                'per_user_limit' => 2, 'start_at' => $startV, 'end_at' => $endV, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'store_id' => 2, 'code' => 'ARUNIKA15', 'name' => 'Diskon Toko Arunika 15%',
                'description' => 'Diskon 15% s/d Rp 40.000 di toko Arunika Fashion & Beauty',
                'scope' => 'store', 'discount_type' => 'percentage', 'discount_value' => 15,
                'min_purchase' => 200000, 'max_discount' => 40000, 'quota' => 150, 'used_count' => 6,
                'per_user_limit' => 2, 'start_at' => $startV, 'end_at' => $endV, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        // 11. Seed a Completed Historical Multi-Seller Order + Escrow Release + Verified Reviews + Chat
        $orderTime = date('Y-m-d H:i:s', time() - (3 * 86400));
        $this->db->table('orders')->insert([
            'id' => 1,
            'order_number' => 'NM-20261208-DEMO01',
            'user_id' => 6,
            'recipient_name' => 'Budi Santoso',
            'recipient_phone' => '08133000111',
            'shipping_province' => 'DKI Jakarta',
            'shipping_city' => 'Jakarta Selatan',
            'shipping_city_code' => 'CGK',
            'shipping_district' => 'Kebayoran Baru',
            'shipping_postal_code' => '12180',
            'shipping_address' => 'Jl. Senopati Raya No. 45, Kebayoran Baru, Jakarta Selatan',
            'subtotal_products' => 1248000,
            'total_shipping' => 24000,
            'marketplace_discount' => 0,
            'store_discount_total' => 0,
            'shipping_discount' => 0,
            'service_fee' => 2000,
            'grand_total' => 1274000,
            'payment_status' => 'paid',
            'order_status' => 'completed',
            'paid_at' => $orderTime,
            'completed_at' => $now,
            'created_at' => $orderTime,
            'updated_at' => $now,
        ]);

        // Sub-Order 1 (Nusantara Tech)
        $this->db->table('sub_orders')->insert([
            'id' => 1,
            'order_id' => 1,
            'store_id' => 1,
            'sub_order_number' => 'NM-20261208-DEMO01-S1',
            'subtotal' => 999000,
            'shipping_cost' => 10000,
            'total_amount' => 1009000,
            'commission_rate' => 5.00,
            'commission_amount' => 49950,
            'seller_net_amount' => 959050,
            'fulfillment_status' => 'pending_confirmation',
            'escrow_status' => 'none',
            'confirmed_at' => $orderTime,
            'packed_at' => $orderTime,
            'shipped_at' => $orderTime,
            'delivered_at' => $now,
            'created_at' => $orderTime,
            'updated_at' => $now,
        ]);

        // Sub-Order 2 (Arunika Fashion)
        $this->db->table('sub_orders')->insert([
            'id' => 2,
            'order_id' => 1,
            'store_id' => 2,
            'sub_order_number' => 'NM-20261208-DEMO01-S2',
            'subtotal' => 249000,
            'shipping_cost' => 14000,
            'total_amount' => 263000,
            'commission_rate' => 5.00,
            'commission_amount' => 12450,
            'seller_net_amount' => 250550,
            'fulfillment_status' => 'pending_confirmation',
            'escrow_status' => 'none',
            'confirmed_at' => $orderTime,
            'packed_at' => $orderTime,
            'shipped_at' => $orderTime,
            'delivered_at' => $now,
            'created_at' => $orderTime,
            'updated_at' => $now,
        ]);

        $this->db->table('order_items')->insertBatch([
            [
                'id' => 1, 'order_id' => 1, 'sub_order_id' => 1, 'product_id' => 3, 'variant_id' => 5,
                'product_name' => 'SonicWave ANC Wireless Headphones Bluetooth 5.3 Hi-Res',
                'product_slug' => 'sonicwave-anc-wireless-headphones-bluetooth-53',
                'product_image' => 'assets/uploads/products/prod_3_main.svg',
                'sku' => 'NT-EL-003-BLK', 'variant_label' => 'Warna: Midnight Black | Ukuran: All Size',
                'unit_price' => 999000, 'quantity' => 1, 'weight_gram' => 600, 'subtotal' => 999000,
                'is_reviewed' => 1, 'created_at' => $orderTime,
            ],
            [
                'id' => 2, 'order_id' => 1, 'sub_order_id' => 2, 'product_id' => 6, 'variant_id' => 8,
                'product_name' => 'Arunika Overshirt Linen Premium Kemeja Kasual Pria',
                'product_slug' => 'arunika-overshirt-linen-premium-pria',
                'product_image' => 'assets/uploads/products/prod_6_main.svg',
                'sku' => 'AR-FP-001-OLV-L', 'variant_label' => 'Warna: Olive Green | Ukuran: L',
                'unit_price' => 249000, 'quantity' => 1, 'weight_gram' => 350, 'subtotal' => 249000,
                'is_reviewed' => 1, 'created_at' => $orderTime,
            ],
        ]);

        $this->db->table('payments')->insert([
            'order_id' => 1, 'transaction_code' => 'NM-20261208-DEMO01', 'gateway' => 'simulator',
            'payment_method' => 'bank_transfer', 'payment_channel' => 'bca_va',
            'snap_token' => 'SIM-SNAP-DEMO01', 'gross_amount' => 1274000,
            'status' => 'settlement', 'midtrans_transaction_id' => 'MID-DEMO-0001',
            'paid_at' => $orderTime, 'created_at' => $orderTime, 'updated_at' => $orderTime,
        ]);

        $this->db->table('shipments')->insertBatch([
            [
                'sub_order_id' => 1, 'courier_code' => 'jne', 'courier_name' => 'JNE Express',
                'service_code' => 'REG', 'service_name' => 'Layanan Reguler (Simulasi Dev)',
                'etd_days' => '1-2 Hari', 'weight_gram' => 600, 'shipping_cost' => 10000, 'is_simulated' => 1,
                'tracking_number' => 'JNE8829100011', 'origin_city' => 'Jakarta Selatan', 'destination_city' => 'Jakarta Selatan',
                'status' => 'delivered', 'tracking_history' => json_encode([
                    ['timestamp' => $now, 'status' => 'delivered', 'title' => 'Paket telah diterima oleh Budi Santoso.', 'location' => 'Jakarta Selatan'],
                    ['timestamp' => $orderTime, 'status' => 'in_transit', 'title' => 'Paket dikirim oleh penjual (Resi: JNE8829100011).', 'location' => 'Jakarta Selatan'],
                ]),
                'shipped_at' => $orderTime, 'delivered_at' => $now, 'created_at' => $orderTime, 'updated_at' => $now,
            ],
            [
                'sub_order_id' => 2, 'courier_code' => 'jnt', 'courier_name' => 'J&T Express',
                'service_code' => 'EZ', 'service_name' => 'Regular EZ (Simulasi Dev)',
                'etd_days' => '1-2 Hari', 'weight_gram' => 350, 'shipping_cost' => 14000, 'is_simulated' => 1,
                'tracking_number' => 'JP9912003488', 'origin_city' => 'Bandung', 'destination_city' => 'Jakarta Selatan',
                'status' => 'delivered', 'tracking_history' => json_encode([
                    ['timestamp' => $now, 'status' => 'delivered', 'title' => 'Paket telah diterima oleh Budi Santoso.', 'location' => 'Jakarta Selatan'],
                    ['timestamp' => $orderTime, 'status' => 'in_transit', 'title' => 'Paket dikirim dari Hub Bandung (Resi: JP9912003488).', 'location' => 'Bandung'],
                ]),
                'shipped_at' => $orderTime, 'delivered_at' => $now, 'created_at' => $orderTime, 'updated_at' => $now,
            ],
        ]);

        // Run real financial ledger engine for seeded order: Hold Escrow -> Release Escrow!
        FinancialLedgerService::holdEscrowOnPayment(1);
        FinancialLedgerService::releaseEscrowOnCompletion(1);
        FinancialLedgerService::releaseEscrowOnCompletion(2);

        // Verified Reviews
        $this->db->table('reviews')->insertBatch([
            [
                'user_id' => 6, 'product_id' => 3, 'sub_order_id' => 1, 'order_item_id' => 1,
                'rating' => 5, 'comment' => 'Kualitas suara sangat jernih, ANC meredam suara bising kantor dengan sempurna. Pengiriman cepat dan packing aman!',
                'is_verified_purchase' => 1, 'seller_reply' => 'Terima kasih banyak Kak Budi atas ulasan bintang 5-nya! Selamat menikmati SonicWave ANC-nya.',
                'replied_at' => $now, 'moderation_status' => 'approved', 'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'user_id' => 6, 'product_id' => 6, 'sub_order_id' => 2, 'order_item_id' => 2,
                'rating' => 5, 'comment' => 'Bahan linennya adem banget dipakai seharian di Jakarta, ukuran L pas di badan. Recommended lokal brand!',
                'is_verified_purchase' => 1, 'seller_reply' => 'Halo Kak Budi, senang sekali kemejanya cocok! Ditunggu order koleksi warna lainnya ya.',
                'replied_at' => $now, 'moderation_status' => 'approved', 'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        // Sample Conversation & Chat Messages
        $this->db->table('conversations')->insert([
            'id' => 1, 'buyer_id' => 6, 'store_id' => 1, 'product_id' => 1,
            'last_message_preview' => 'Ready stok Kak! Garansi resmi 12 bulan siap kirim hari ini.',
            'last_message_at' => $now, 'buyer_unread_count' => 0, 'seller_unread_count' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        $this->db->table('messages')->insertBatch([
            [
                'conversation_id' => 1, 'sender_id' => 6, 'sender_role' => 'buyer',
                'message_text' => 'Halo Admin Nusantara Tech, NovaPhone X15 Pro warna Titanium Black apakah ready stok?',
                'is_read' => 1, 'read_at' => $now, 'created_at' => $orderTime,
            ],
            [
                'conversation_id' => 1, 'sender_id' => 2, 'sender_role' => 'seller',
                'message_text' => 'Ready stok Kak! Garansi resmi 12 bulan siap kirim hari ini.',
                'is_read' => 1, 'read_at' => $now, 'created_at' => $now,
            ],
        ]);

        // Popular Search Keywords for Search Recommendations
        $this->db->table('search_histories')->insertBatch([
            ['user_id' => 6, 'keyword' => 'Smartphone 5G', 'results_count' => 2, 'created_at' => $now],
            ['user_id' => 6, 'keyword' => 'Laptop OLED', 'results_count' => 1, 'created_at' => $now],
            ['user_id' => 7, 'keyword' => 'Serum Niacinamide', 'results_count' => 1, 'created_at' => $now],
            ['user_id' => 7, 'keyword' => 'Kopi Arabika Gayo', 'results_count' => 1, 'created_at' => $now],
            ['user_id' => null, 'keyword' => 'Headphone ANC', 'results_count' => 1, 'created_at' => $now],
            ['user_id' => null, 'keyword' => 'Kemeja Linen', 'results_count' => 1, 'created_at' => $now],
        ]);
    }

    private function buildProductSvg(string $name, string $badge, string $bg, string $accent): string
    {
        $isAlt     = ($badge === 'DETAIL VIEW');
        $safeBadge = htmlspecialchars($badge, ENT_QUOTES, 'UTF-8');
        $lower     = mb_strtolower($name);
        $mainAcc   = ($accent === '#FFFFFF') ? $bg : $accent;

        // Soft studio backdrop tints tailored per product line
        $studioTop = $isAlt ? '#F1F5F9' : '#FFFFFF';
        $studioBot = $isAlt ? '#E2E8F0' : '#F3F5F8';

        // Bespoke vector illustration per product category/item
        if (str_contains($lower, 'novaphone') || str_contains($lower, 'smartphone')) {
            $art = $isAlt
                ? '<g transform="translate(150,85)">
                    <rect x="35" y="10" width="230" height="410" rx="34" fill="#1E293B" stroke="#475569" stroke-width="4"/>
                    <rect x="52" y="30" width="96" height="118" rx="22" fill="#0F172A" stroke="#334155" stroke-width="2"/>
                    <circle cx="82" cy="60" r="17" fill="#020617" stroke="' . $mainAcc . '" stroke-width="3"/><circle cx="82" cy="60" r="6" fill="#38BDF8"/>
                    <circle cx="82" cy="112" r="17" fill="#020617" stroke="#64748B" stroke-width="3"/><circle cx="82" cy="112" r="6" fill="#38BDF8"/>
                    <circle cx="124" cy="86" r="14" fill="#020617" stroke="#64748B" stroke-width="2.5"/>
                    <circle cx="124" cy="52" r="6" fill="#FDE68A"/>
                    <circle cx="150" cy="270" r="24" fill="' . $mainAcc . '" opacity="0.22"/>
                  </g>'
                : '<g transform="translate(150,75)">
                    <rect x="18" y="22" width="215" height="405" rx="32" fill="#0F172A" opacity="0.18"/>
                    <rect x="55" y="8" width="215" height="405" rx="32" fill="#1E293B" stroke="#334155" stroke-width="4"/>
                    <rect x="65" y="20" width="195" height="381" rx="24" fill="url(#scrGrad)"/>
                    <rect x="136" y="30" width="52" height="12" rx="6" fill="#0F172A"/>
                    <circle cx="162" cy="185" r="68" fill="#FFFFFF" opacity="0.16"/>
                    <circle cx="162" cy="185" r="44" fill="#FFFFFF" opacity="0.24"/>
                    <rect x="92" y="320" width="140" height="8" rx="4" fill="#FFFFFF" opacity="0.45"/>
                  </g>';
        } elseif (str_contains($lower, 'aerobook') || str_contains($lower, 'laptop')) {
            $art = '<g transform="translate(80,125)">
                <rect x="52" y="20" width="336" height="222" rx="16" fill="#0F172A" stroke="#334155" stroke-width="4"/>
                <rect x="64" y="32" width="312" height="194" rx="8" fill="url(#oledGrad)"/>
                <circle cx="220" cy="39" r="3" fill="#475569"/>
                <path d="M18 242 H422 L440 264 C440 272 430 276 418 276 H22 C10 276 0 272 0 264 Z" fill="#CBD5E1" stroke="#94A3B8" stroke-width="2"/>
                <rect x="180" y="242" width="80" height="7" rx="3.5" fill="#64748B"/>
                <circle cx="165" cy="128" r="56" fill="#38BDF8" opacity="0.28"/>
                <circle cx="255" cy="120" r="64" fill="#F4511E" opacity="0.28"/>
            </g>';
        } elseif (str_contains($lower, 'sonicwave') || str_contains($lower, 'headphone')) {
            $art = '<g transform="translate(120,95)">
                <path d="M55 215 V170 C55 78 110 25 180 25 C250 25 305 78 305 170 V215" fill="none" stroke="#1E293B" stroke-width="24" stroke-linecap="round"/>
                <path d="M72 150 C72 82 118 38 180 38 C242 38 288 82 288 150" fill="none" stroke="' . $mainAcc . '" stroke-width="6" stroke-linecap="round"/>
                <rect x="26" y="195" width="64" height="132" rx="32" fill="#172033" stroke="#334155" stroke-width="4"/>
                <rect x="70" y="208" width="24" height="106" rx="12" fill="#334155"/>
                <rect x="270" y="195" width="64" height="132" rx="32" fill="#172033" stroke="#334155" stroke-width="4"/>
                <rect x="266" y="208" width="24" height="106" rx="12" fill="#334155"/>
                <circle cx="58" cy="261" r="14" fill="none" stroke="' . $mainAcc . '" stroke-width="3"/>
                <circle cx="302" cy="261" r="14" fill="none" stroke="' . $mainAcc . '" stroke-width="3"/>
            </g>';
        } elseif (str_contains($lower, 'pulsefit') || str_contains($lower, 'smartwatch')) {
            $art = '<g transform="translate(150,80)">
                <path d="M102 15 H198 L210 120 H90 Z" fill="#334155"/>
                <path d="M90 310 H210 L198 415 H102 Z" fill="#334155"/>
                <rect x="236" y="182" width="14" height="44" rx="6" fill="' . $mainAcc . '"/>
                <circle cx="150" cy="215" r="112" fill="#0F172A" stroke="#475569" stroke-width="8"/>
                <circle cx="150" cy="215" r="94" fill="#020617"/>
                <circle cx="150" cy="215" r="72" fill="none" stroke="#1E293B" stroke-width="12"/>
                <path d="M150 143 A72 72 0 1 1 84 244" fill="none" stroke="' . $mainAcc . '" stroke-width="12" stroke-linecap="round"/>
                <circle cx="150" cy="215" r="52" fill="none" stroke="#10B981" stroke-width="9" stroke-dasharray="230 120" stroke-linecap="round"/>
                <text x="150" y="220" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,sans-serif" font-weight="800" font-size="34" fill="#FFFFFF">09:41</text>
                <text x="150" y="246" text-anchor="middle" font-family="Inter,sans-serif" font-weight="600" font-size="13" fill="#94A3B8">98 BPM</text>
            </g>';
        } elseif (str_contains($lower, 'dashcam')) {
            $art = '<g transform="translate(105,145)">
                <rect x="160" y="0" width="70" height="48" rx="10" fill="#334155"/>
                <rect x="25" y="45" width="340" height="175" rx="34" fill="#1E293B" stroke="#475569" stroke-width="4"/>
                <circle cx="135" cy="132" r="66" fill="#0F172A" stroke="#64748B" stroke-width="6"/>
                <circle cx="135" cy="132" r="46" fill="#020617" stroke="' . $mainAcc . '" stroke-width="3"/>
                <circle cx="135" cy="132" r="22" fill="#0EA5E9" opacity="0.55"/>
                <circle cx="126" cy="122" r="7" fill="#FFFFFF" opacity="0.8"/>
                <rect x="235" y="82" width="100" height="68" rx="10" fill="#0F172A" stroke="#334155" stroke-width="2"/>
                <circle cx="318" cy="175" r="7" fill="#10B981"/>
                <rect x="235" y="168" width="60" height="12" rx="6" fill="#475569"/>
            </g>';
        } elseif (str_contains($lower, 'overshirt') || str_contains($lower, 'kemeja')) {
            $shirtCol = $isAlt ? '#1E3A5F' : '#5F6F52';
            $art = '<g transform="translate(105,85)">
                <path d="M135 28 L195 16 L255 28 L345 86 L385 215 L322 236 L295 142 V395 H95 V142 L68 236 L5 215 L45 86 Z" fill="' . $shirtCol . '" stroke="#3F4B36" stroke-width="3" stroke-linejoin="round"/>
                <path d="M135 28 L195 92 L255 28 L225 12 L195 24 L165 12 Z" fill="#4A5840" stroke="#333F2B" stroke-width="2.5"/>
                <line x1="195" y1="92" x2="195" y2="395" stroke="#3F4B36" stroke-width="4"/>
                <rect x="222" y="148" width="52" height="58" rx="8" fill="none" stroke="#E2E8F0" stroke-opacity="0.45" stroke-width="2.5"/>
                <circle cx="195" cy="135" r="5" fill="#F8FAFC"/><circle cx="195" cy="195" r="5" fill="#F8FAFC"/>
                <circle cx="195" cy="255" r="5" fill="#F8FAFC"/><circle cx="195" cy="315" r="5" fill="#F8FAFC"/>
            </g>';
        } elseif (str_contains($lower, 'dress')) {
            $dressCol = $isAlt ? '#8BA888' : '#E5989B';
            $dressDark = $isAlt ? '#6B8A68' : '#B56576';
            $art = '<g transform="translate(135,70)">
                <path d="M115 24 L165 56 L215 24 L245 95 L220 175 L285 425 H45 L110 175 L85 95 Z" fill="' . $dressCol . '" stroke="' . $dressDark . '" stroke-width="3" stroke-linejoin="round"/>
                <rect x="108" y="166" width="114" height="16" rx="8" fill="' . $dressDark . '"/>
                <line x1="130" y1="182" x2="92" y2="425" stroke="' . $dressDark . '" stroke-width="2" opacity="0.55"/>
                <line x1="165" y1="182" x2="165" y2="425" stroke="' . $dressDark . '" stroke-width="2" opacity="0.55"/>
                <line x1="200" y1="182" x2="238" y2="425" stroke="' . $dressDark . '" stroke-width="2" opacity="0.55"/>
            </g>';
        } elseif (str_contains($lower, 'serum') || str_contains($lower, 'lumiglow')) {
            $art = '<g transform="translate(190,75)">
                <rect x="88" y="10" width="44" height="56" rx="20" fill="#F43F5E"/>
                <rect x="74" y="64" width="72" height="32" rx="8" fill="#E2E8F0" stroke="#CBD5A1" stroke-width="2"/>
                <path d="M82 96 H138 L166 138 V395 C166 412 152 424 135 424 H85 C68 424 54 412 54 395 V138 Z" fill="#FFE4E6" stroke="#FDA4AF" stroke-width="3"/>
                <rect x="66" y="185" width="88" height="165" rx="12" fill="#FFFFFF" stroke="#FECDD3" stroke-width="2"/>
                <circle cx="110" cy="232" r="20" fill="#FFF1F2" stroke="#E11D48" stroke-width="2"/>
                <rect x="82" y="272" width="56" height="8" rx="4" fill="#E11D48"/>
                <rect x="88" y="290" width="44" height="6" rx="3" fill="#94A3B8"/>
                <rect x="92" y="306" width="36" height="6" rx="3" fill="#CBD5E1"/>
            </g>';
        } elseif (str_contains($lower, 'vitashield') || str_contains($lower, 'multivitamin')) {
            $art = '<g transform="translate(175,90)">
                <rect x="58" y="18" width="134" height="46" rx="12" fill="#047857"/>
                <rect x="68" y="64" width="114" height="22" fill="#065F46"/>
                <rect x="38" y="86" width="174" height="310" rx="32" fill="#10B981" stroke="#047857" stroke-width="3"/>
                <rect x="48" y="152" width="154" height="184" rx="14" fill="#FFFFFF"/>
                <circle cx="125" cy="212" r="28" fill="#ECFDF5" stroke="#059669" stroke-width="3"/>
                <path d="M125 196 V228 M109 212 H141" stroke="#059669" stroke-width="6" stroke-linecap="round"/>
                <rect x="78" y="258" width="94" height="10" rx="5" fill="#065F46"/>
                <rect x="90" y="278" width="70" height="7" rx="3.5" fill="#94A3B8"/>
            </g>';
        } elseif (str_contains($lower, 'air fryer') || str_contains($lower, 'chefaero')) {
            $art = '<g transform="translate(145,80)">
                <path d="M55 45 C55 20 82 10 155 10 C228 10 255 20 255 45 L272 390 C272 412 252 426 225 426 H85 C58 426 38 412 38 390 Z" fill="#1E293B" stroke="#334155" stroke-width="4"/>
                <rect x="85" y="55" width="140" height="92" rx="18" fill="#0F172A" stroke="#475569" stroke-width="2"/>
                <text x="155" y="108" text-anchor="middle" font-family="Plus Jakarta Sans,sans-serif" font-weight="800" font-size="30" fill="#F59E0B">180°C</text>
                <line x1="44" y1="215" x2="266" y2="215" stroke="#D97706" stroke-width="4"/>
                <rect x="64" y="232" width="182" height="162" rx="24" fill="#0F172A" stroke="#334155" stroke-width="2"/>
                <rect x="138" y="255" width="34" height="108" rx="14" fill="#D97706"/>
            </g>';
        } elseif (str_contains($lower, 'kopi') || str_contains($lower, 'arabika')) {
            $art = '<g transform="translate(155,80)">
                <path d="M40 28 H250 L238 68 H52 Z" fill="#1C1917"/>
                <path d="M52 68 H238 L256 412 C256 422 246 428 234 428 H56 C44 428 34 422 34 412 Z" fill="#292524" stroke="#44403C" stroke-width="3"/>
                <circle cx="145" cy="112" r="10" fill="#44403C" stroke="#78716C" stroke-width="2"/>
                <rect x="68" y="155" width="154" height="188" rx="16" fill="#FEF3C7" stroke="#F59E0B" stroke-width="3"/>
                <ellipse cx="145" cy="218" rx="22" ry="30" transform="rotate(-18 145 218)" fill="#451A03"/>
                <path d="M139 192 C148 210 142 226 151 244" fill="none" stroke="#FEF3C7" stroke-width="2.5"/>
                <rect x="92" y="270" width="106" height="10" rx="5" fill="#78350F"/>
                <rect x="108" y="292" width="74" height="7" rx="3.5" fill="#B45309"/>
            </g>';
        } elseif (str_contains($lower, 'granola')) {
            $art = '<g transform="translate(150,82)">
                <path d="M42 24 H258 L248 64 H52 Z" fill="#92400E"/>
                <path d="M52 64 H248 L264 410 C264 422 252 428 238 428 H62 C48 428 36 422 36 410 Z" fill="#F59E0B" stroke="#B45309" stroke-width="4"/>
                <rect x="68" y="128" width="164" height="215" rx="20" fill="#FFFFFF" stroke="#FDE68A" stroke-width="2"/>
                <circle cx="150" cy="212" r="46" fill="#FEF3C7"/>
                <circle cx="136" cy="206" r="12" fill="#B45309"/><circle cx="164" cy="202" r="10" fill="#DC2626"/>
                <circle cx="152" cy="226" r="13" fill="#D97706"/><circle cx="132" cy="226" r="8" fill="#78350F"/>
                <rect x="94" y="278" width="112" height="10" rx="5" fill="#78350F"/>
                <rect x="112" y="298" width="76" height="7" rx="3.5" fill="#D97706"/>
            </g>';
        } elseif (str_contains($lower, 'yoga')) {
            $matCol = $isAlt ? '#7C3AED' : '#2563EB';
            $matLight = $isAlt ? '#DDD6FE' : '#BFDBFE';
            $art = '<g transform="translate(115,115)">
                <rect x="35" y="65" width="300" height="215" rx="28" fill="' . $matCol . '" opacity="0.88"/>
                <ellipse cx="62" cy="172" rx="38" ry="108" fill="' . $matLight . '" stroke="' . $matCol . '" stroke-width="4"/>
                <ellipse cx="62" cy="172" rx="20" ry="62" fill="none" stroke="' . $matCol . '" stroke-width="3"/>
                <ellipse cx="62" cy="172" rx="8" ry="26" fill="' . $matCol . '"/>
                <rect x="148" y="58" width="22" height="229" rx="6" fill="#1E293B"/>
                <rect x="262" y="58" width="22" height="229" rx="6" fill="#1E293B"/>
                <path d="M159 58 C159 5 273 5 273 58" fill="none" stroke="#1E293B" stroke-width="10"/>
            </g>';
        } else {
            // Book / General Premium Item
            $art = '<g transform="translate(155,82)">
                <path d="M48 32 H236 C248 32 256 40 256 52 V396 C256 408 248 416 236 416 H48 C36 416 28 408 28 396 V52 C28 40 36 32 48 32 Z" fill="#172033"/>
                <rect x="28" y="32" width="28" height="384" rx="8" fill="' . $mainAcc . '"/>
                <rect x="82" y="88" width="140" height="12" rx="6" fill="#FFFFFF"/>
                <rect x="82" y="112" width="104" height="10" rx="5" fill="#94A3B8"/>
                <circle cx="152" cy="242" r="56" fill="none" stroke="' . $mainAcc . '" stroke-width="4"/>
                <circle cx="152" cy="242" r="26" fill="' . $mainAcc . '" opacity="0.35"/>
                <line x1="96" y1="242" x2="208" y2="242" stroke="#38BDF8" stroke-width="2.5"/>
                <rect x="82" y="346" width="88" height="8" rx="4" fill="' . $mainAcc . '"/>
            </g>';
        }

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="600" height="600" viewBox="0 0 600 600">
  <defs>
    <linearGradient id="studioBg" x1="0" y1="0" x2="0" y2="1">
      <stop offset="0%" stop-color="{$studioTop}"/>
      <stop offset="100%" stop-color="{$studioBot}"/>
    </linearGradient>
    <linearGradient id="scrGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#1E293B"/>
      <stop offset="50%" stop-color="{$mainAcc}"/>
      <stop offset="100%" stop-color="#0F172A"/>
    </linearGradient>
    <linearGradient id="oledGrad" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0%" stop-color="#0F172A"/>
      <stop offset="55%" stop-color="#1E3A8A"/>
      <stop offset="100%" stop-color="#0284C7"/>
    </linearGradient>
  </defs>
  <rect width="600" height="600" fill="url(#studioBg)"/>
  <circle cx="490" cy="95" r="150" fill="{$mainAcc}" opacity="0.06"/>
  <ellipse cx="300" cy="524" rx="175" ry="20" fill="#0F172A" opacity="0.08"/>
  {$art}
  <rect x="34" y="34" rx="10" ry="10" width="136" height="32" fill="#FFFFFF" stroke="#E5E7EB" stroke-width="1.5"/>
  <circle cx="52" cy="50" r="4.5" fill="{$mainAcc}"/>
  <text x="108" y="55" text-anchor="middle" font-family="Plus Jakarta Sans,Inter,Arial,sans-serif" font-weight="700" font-size="12" fill="#172033">{$safeBadge}</text>
</svg>
SVG;
    }
}

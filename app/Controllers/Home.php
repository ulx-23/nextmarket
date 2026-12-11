<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

class Home extends BaseController
{
    public function index(): string
    {
        $db            = \Config\Database::connect();
        $now           = date('Y-m-d H:i:s');
        $categoryModel = new CategoryModel();
        $productModel  = new ProductModel();

        $heroBanners = $db->table('banners')
            ->where('position', 'hero')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();

        $promoBanners = $db->table('banners')
            ->where('position', 'promo')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->limit(2)
            ->get()->getResultArray();

        $categories = $categoryModel->getActiveWithProductCount();

        // Active Flash Sale
        $flashSale = $db->table('flash_sales')
            ->where('is_active', 1)
            ->where('start_time <=', $now)
            ->where('end_time >=', $now)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        $flashProducts = [];
        if ($flashSale) {
            $flashProducts = $db->table('flash_sale_products fsp')
                ->select('p.*, fsp.flash_price, fsp.quota AS flash_quota, fsp.sold AS flash_sold,
                    c.name AS category_name, c.slug AS category_slug,
                    ss.store_name, ss.slug AS store_slug, ss.city AS store_city, ss.verification_status AS store_verified,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS primary_image,
                    (SELECT COALESCE(SUM(ps.stock), 0) FROM product_stocks ps WHERE ps.product_id = p.id) AS total_stock')
                ->join('products p', 'p.id = fsp.product_id')
                ->join('categories c', 'c.id = p.category_id')
                ->join('seller_stores ss', 'ss.id = p.store_id')
                ->where('fsp.flash_sale_id', (int) $flashSale['id'])
                ->where('fsp.is_active', 1)
                ->where('p.status', 'active')
                ->where('p.moderation_status', 'approved')
                ->where('p.deleted_at IS NULL')
                ->limit(6)
                ->get()->getResultArray();
        }

        $featuredProducts = $productModel->baseStorefrontBuilder()
            ->where('p.is_featured', 1)
            ->orderBy('p.sold_count', 'DESC')
            ->limit(6)
            ->get()->getResultArray();

        $bestSellers = $productModel->baseStorefrontBuilder()
            ->orderBy('p.sold_count', 'DESC')
            ->limit(6)
            ->get()->getResultArray();

        $discountProducts = $productModel->baseStorefrontBuilder()
            ->where('p.discount_price IS NOT NULL')
            ->where('p.discount_price >', 0)
            ->where('p.discount_price < p.base_price')
            ->orderBy('(p.base_price - p.discount_price) / p.base_price', 'DESC', false)
            ->limit(6)
            ->get()->getResultArray();

        $newestProducts = $productModel->baseStorefrontBuilder()
            ->orderBy('p.created_at', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->limit(12)
            ->get()->getResultArray();

        $activeVouchers = $db->table('vouchers v')
            ->select('v.*, ss.store_name, ss.slug AS store_slug')
            ->join('seller_stores ss', 'ss.id = v.store_id', 'left')
            ->where('v.is_active', 1)
            ->where('v.start_at <=', $now)
            ->where('v.end_at >=', $now)
            ->where('v.used_count < v.quota')
            ->orderBy('v.scope', 'ASC')
            ->limit(4)
            ->get()->getResultArray();

        // Verified Official Stores with real product previews
        $officialStores = $db->table('seller_stores ss')
            ->select('ss.*, (SELECT COUNT(*) FROM products p2 WHERE p2.store_id = ss.id AND p2.status = "active" AND p2.moderation_status = "approved" AND p2.deleted_at IS NULL) AS product_count')
            ->where('ss.verification_status', 'approved')
            ->where('ss.deleted_at IS NULL')
            ->orderBy('ss.total_sales', 'DESC')
            ->limit(4)
            ->get()->getResultArray();

        foreach ($officialStores as &$os) {
            $os['preview_products'] = $productModel->baseStorefrontBuilder()
                ->where('p.store_id', (int) $os['id'])
                ->orderBy('p.sold_count', 'DESC')
                ->limit(3)
                ->get()->getResultArray();
        }
        unset($os);

        return view('storefront/home', [
            'title'            => 'Belanja Online Multi-Vendor Aman & Terpercaya',
            'metaTitle'        => 'NEXTMARKET — Marketplace Multi-Vendor Modern Indonesia',
            'metaDescription'  => 'Temukan ribuan produk elektronik, fashion, kecantikan, dan kebutuhan harian original dengan garansi Escrow NEXTMARKET.',
            'heroBanners'      => $heroBanners,
            'promoBanners'     => $promoBanners,
            'categories'       => $categories,
            'flashSale'        => $flashSale,
            'flashProducts'    => $flashProducts,
            'featuredProducts' => $featuredProducts,
            'bestSellers'      => $bestSellers,
            'discountProducts' => $discountProducts,
            'newestProducts'   => $newestProducts,
            'activeVouchers'   => $activeVouchers,
            'officialStores'   => $officialStores,
        ]);
    }

    public function vouchers(): string
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $vouchers = $db->table('vouchers v')
            ->select('v.*, ss.store_name, ss.slug AS store_slug')
            ->join('seller_stores ss', 'ss.id = v.store_id', 'left')
            ->where('v.is_active', 1)
            ->where('v.start_at <=', $now)
            ->where('v.end_at >=', $now)
            ->where('v.used_count < v.quota')
            ->orderBy('v.scope', 'ASC')
            ->orderBy('v.id', 'ASC')
            ->get()
            ->getResultArray();

        $marketplaceVouchers = array_values(array_filter($vouchers, static fn ($v) => $v['scope'] === 'marketplace'));
        $storeVouchers       = array_values(array_filter($vouchers, static fn ($v) => $v['scope'] !== 'marketplace'));

        return view('storefront/vouchers', [
            'title'               => 'Pusat Promo & Voucher Belanja',
            'metaTitle'           => 'Klaim Kode Voucher Gratis Ongkir & Diskon NEXTMARKET',
            'metaDescription'     => 'Kumpulan kode voucher diskon marketplace dan official store aktif hari ini di NEXTMARKET.',
            'marketplaceVouchers' => $marketplaceVouchers,
            'storeVouchers'       => $storeVouchers,
        ]);
    }

    public function page(string $slug): string
    {
        $supportEmail = esc((string) marketplace_setting('support_email', 'care@nextmarket.id'));
        $supportPhone = esc((string) marketplace_setting('support_phone', '021-5088-9900'));

        $pages = [
            'tentang-kami' => [
                'title'    => 'Tentang NEXTMARKET',
                'subtitle' => 'Ekosistem E-Commerce Multi-Vendor Modern dengan Standar Keamanan Escrow Terpercaya',
                'icon'     => 'bi-building-check',
                'content'  => '<p><strong>NEXTMARKET</strong> adalah platform E-Commerce Marketplace Multi-Vendor modern yang menghubungkan ribuan pelaku usaha lokal, UMKM unggulan, dan Official Store dengan pembeli di seluruh wilayah Indonesia.</p><p>Seluruh transaksi di NEXTMARKET dilindungi oleh sistem <strong>Rekening Bersama (Escrow) otomatis</strong>, di mana dana pembayaran pembeli ditahan dengan aman dan baru diteruskan ke saldo penjual setelah pesanan diterima dalam kondisi baik.</p>',
            ],
            'pusat-bantuan' => [
                'title'    => 'Pusat Bantuan Pelanggan',
                'subtitle' => 'Panduan lengkap transaksi, pengiriman, pengembalian dana, dan perlindungan akun',
                'icon'     => 'bi-headset',
                'content'  => '<p>Tim Customer Care NEXTMARKET siap membantu Anda setiap hari pukul <strong>08.00 – 22.00 WIB</strong> melalui email maupun pusat tiket bantuan.</p>',
                'faqs'     => [
                    [
                        'q' => 'Bagaimana cara melacak status pesanan dan nomor resi pengiriman?',
                        'a' => 'Masuk ke akun Anda, buka menu <strong>Akun Saya &rarr; Pesanan & Pembayaran</strong>, lalu klik tombol <strong>Detail & Lacak</strong> pada nomor pesanan Anda untuk melihat nomor resi serta riwayat pergerakan kurir secara real-time.',
                    ],
                    [
                        'q' => 'Apakah pembayaran saya aman jika berbelanja dari beberapa toko sekaligus?',
                        'a' => 'Sangat aman. Sistem Checkout Multi-Seller NEXTMARKET memecah pesanan per toko secara otomatis dan menahan dana di <strong>Rekening Bersama (Escrow)</strong>. Dana baru dilepas ke masing-masing penjual ketika Anda menekan tombol <strong>Pesanan Diterima</strong>.',
                    ],
                    [
                        'q' => 'Bagaimana jika produk yang diterima rusak, kurang, atau tidak sesuai deskripsi?',
                        'a' => 'Jangan menekan tombol Pesanan Selesai terlebih dahulu. Buka halaman Detail Pesanan, klik tombol <strong>Komplain / Refund</strong>, pilih alasan kendala dan unggah foto bukti unboxing. Tim Admin kami akan memediasi dan mengembalikan dana Escrow Anda apabila pengajuan disetujui.',
                    ],
                    [
                        'q' => 'Bagaimana cara menggunakan kode voucher Marketplace dan Voucher Toko?',
                        'a' => 'Salin kode voucher dari halaman <strong>Promo & Voucher</strong>. Saat berada di halaman Checkout, Anda dapat memakai <strong>Voucher Toko</strong> pada masing-masing toko sekaligus menggabungkannya dengan <strong>Voucher NEXTMARKET</strong> (seperti Gratis Ongkir atau Diskon Persentase).',
                    ],
                ],
            ],
            'cara-berbelanja' => [
                'title'    => 'Cara Berbelanja di NEXTMARKET',
                'subtitle' => '5 langkah mudah belanja produk original dengan perlindungan Escrow 100%',
                'icon'     => 'bi-bag-check',
                'content'  => '<ol class="d-grid gap-2"><li><strong>Cari & Temukan Produk:</strong> Gunakan kolom pencarian pintar (live autocomplete) atau jelajahi menu Kategori & Official Store.</li><li><strong>Pilih Variasi & Jumlah:</strong> Tentukan variasi warna/ukuran yang diinginkan, cek estimasi ongkos kirim, lalu klik <strong>Tambah ke Keranjang</strong> atau <strong>Beli Sekarang</strong>.</li><li><strong>Atur Pengiriman & Voucher:</strong> Pilih alamat tujuan, layanan kurir untuk tiap toko, serta masukkan kode Voucher Toko dan Voucher NEXTMARKET.</li><li><strong>Bayar dengan Aman:</strong> Selesaikan pembayaran melalui gerbang pembayaran terverifikasi (Virtual Account BCA/Mandiri/BNI/BRI, QRIS, GoPay, Kartu Kredit).</li><li><strong>Terima & Konfirmasi:</strong> Pantau resi pengiriman hingga paket tiba, periksa kelengkapan barang, lalu konfirmasi pesanan diterima dan berikan ulasan terverifikasi.</li></ol>',
            ],
            'cara-menjadi-seller' => [
                'title'    => 'Cara Menjadi Mitra Seller',
                'subtitle' => 'Kembangkan bisnis online Anda di NEXTMARKET tanpa biaya pendaftaran',
                'icon'     => 'bi-shop-window',
                'content'  => '<p>Mulai berjualan di NEXTMARKET dan jangkau pelanggan di seluruh Nusantara:</p><ol class="d-grid gap-2"><li><strong>Ajukan Pembukaan Toko:</strong> Klik menu <strong>Jualan di NEXTMARKET</strong> lalu lengkapi profil toko, kota pengiriman asal, dokumen identitas (KTP/NPWP), dan rekening bank pencairan.</li><li><strong>Verifikasi KYC Cepat:</strong> Tim Admin NEXTMARKET meninjau dokumen Anda untuk memberikan lencana kepercayaan toko terverifikasi.</li><li><strong>Kelola Katalog & Pesanan:</strong> Unggah produk beserta foto & multi-variasi, buat voucher promosi toko sendiri, balas chat pelanggan, dan tarik dana penjualan bersih kapan saja melalui <strong>Seller Center</strong>.</li></ol>',
            ],
            'kebijakan-privasi' => [
                'title'    => 'Kebijakan Privasi',
                'subtitle' => 'Komitmen NEXTMARKET dalam menjaga kerahasiaan dan keamanan data pengguna',
                'icon'     => 'bi-shield-lock',
                'content'  => '<p>NEXTMARKET melindungi seluruh informasi pribadi pengguna dengan standar keamanan aplikasi modern, mencakup enkripsi kata sandi satu arah (bcrypt/Argon2), proteksi token CSRF berbasis sesi, tanda tangan webhook kriptografi SHA-512, kontrol akses berbasis peran (RBAC), serta pencatatan <em>Security Audit Log</em>.</p><p>Data alamat dan nomor telepon Anda hanya digunakan untuk keperluan pemenuhan pengiriman pesanan oleh mitra penjual dan ekspedisi terkait.</p>',
            ],
            'syarat-ketentuan' => [
                'title'    => 'Syarat dan Ketentuan Layanan',
                'subtitle' => 'Ketentuan penggunaan platform bagi Pembeli dan Mitra Penjual NEXTMARKET',
                'icon'     => 'bi-file-earmark-check',
                'content'  => '<p>Dengan mengakses dan bertransaksi di NEXTMARKET, Pembeli serta Penjual menyetujui standar keaslian produk, larangan memperdagangkan barang terlarang, struktur biaya layanan & komisi transparan marketplace, serta mekanisme penyelesaian sengketa resmi melalui sistem Rekening Bersama (Escrow) NEXTMARKET.</p>',
            ],
            'kontak' => [
                'title'    => 'Hubungi Kami',
                'subtitle' => 'Saluran komunikasi resmi Customer Care & Kemitraan NEXTMARKET Indonesia',
                'icon'     => 'bi-envelope-paper',
                'content'  => '<p><strong>Kantor Pusat NEXTMARKET Indonesia</strong><br>Sudirman Central Business District (SCBD), Jakarta Selatan, DKI Jakarta.</p><ul><li><strong>Email Layanan Pelanggan:</strong> ' . $supportEmail . '</li><li><strong>Hotline Telepon:</strong> ' . $supportPhone . ' (Senin – Minggu, 08.00 – 22.00 WIB)</li></ul>',
            ],
        ];

        $page = $pages[$slug] ?? [
            'title'    => 'Informasi NEXTMARKET',
            'subtitle' => 'Pusat informasi resmi NEXTMARKET Indonesia',
            'icon'     => 'bi-info-circle',
            'content'  => '<p>Halaman informasi NEXTMARKET Indonesia.</p>',
        ];

        return view('storefront/static_page', [
            'title'      => $page['title'],
            'heading'    => $page['title'],
            'subtitle'   => $page['subtitle'] ?? '',
            'icon'       => $page['icon'] ?? 'bi-info-circle',
            'content'    => $page['content'],
            'faqs'       => $page['faqs'] ?? [],
            'activeSlug' => $slug,
            'allPages'   => $pages,
        ]);
    }

    public function sitemap()
    {
        $db         = \Config\Database::connect();
        $categories = $db->table('categories')->select('slug, updated_at')->where('is_active', 1)->get()->getResultArray();
        $products   = $db->table('products')->select('slug, updated_at')->where('status', 'active')->where('moderation_status', 'approved')->where('deleted_at IS NULL')->limit(500)->get()->getResultArray();
        $stores     = $db->table('seller_stores')->select('slug, updated_at')->where('verification_status', 'approved')->where('deleted_at IS NULL')->get()->getResultArray();

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $xml .= '  <url><loc>' . esc(base_url('/')) . '</loc><priority>1.0</priority></url>' . "\n";
        $xml .= '  <url><loc>' . esc(base_url('products')) . '</loc><priority>0.9</priority></url>' . "\n";
        $xml .= '  <url><loc>' . esc(base_url('stores')) . '</loc><priority>0.8</priority></url>' . "\n";
        $xml .= '  <url><loc>' . esc(base_url('vouchers')) . '</loc><priority>0.8</priority></url>' . "\n";

        foreach ($categories as $c) {
            $xml .= '  <url><loc>' . esc(base_url('category/' . $c['slug'])) . '</loc><priority>0.8</priority></url>' . "\n";
        }
        foreach ($stores as $s) {
            $xml .= '  <url><loc>' . esc(base_url('store/' . $s['slug'])) . '</loc><priority>0.7</priority></url>' . "\n";
        }
        foreach ($products as $p) {
            $xml .= '  <url><loc>' . esc(base_url('product/' . $p['slug'])) . '</loc><priority>0.8</priority></url>' . "\n";
        }
        $xml .= '</urlset>';

        return $this->response->setHeader('Content-Type', 'application/xml; charset=UTF-8')->setBody($xml);
    }

    public function robots()
    {
        $txt  = "User-agent: *\n";
        $txt .= "Allow: /\n";
        $txt .= "Disallow: /admin/\n";
        $txt .= "Disallow: /seller/\n";
        $txt .= "Disallow: /buyer/\n";
        $txt .= "Disallow: /checkout/\n";
        $txt .= 'Sitemap: ' . base_url('sitemap.xml') . "\n";

        return $this->response->setHeader('Content-Type', 'text/plain; charset=UTF-8')->setBody($txt);
    }
}

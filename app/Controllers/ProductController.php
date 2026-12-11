<?php

namespace App\Controllers;

use App\Libraries\CheckoutService;
use App\Libraries\ShippingService;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\StoreModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class ProductController extends BaseController
{
    public function catalog(): string
    {
        $filters = [
            'q'             => trim((string) $this->request->getGet('q')),
            'category'      => trim((string) $this->request->getGet('category')),
            'min_price'     => $this->request->getGet('min_price'),
            'max_price'     => $this->request->getGet('max_price'),
            'rating'        => $this->request->getGet('rating'),
            'city'          => trim((string) $this->request->getGet('city')),
            'discount_only' => $this->request->getGet('discount_only'),
            'in_stock'      => $this->request->getGet('in_stock'),
            'sort'          => $this->request->getGet('sort') ?: 'relevance',
        ];
        $page = max(1, (int) ($this->request->getGet('page') ?: 1));

        $productModel = new ProductModel();
        $result       = $productModel->searchCatalog($filters, $page, 12);
        $db           = \Config\Database::connect();

        // Record search history when user searches a keyword
        if ($filters['q'] !== '' && $page === 1) {
            $db->table('search_histories')->insert([
                'user_id'       => session()->get('user_id') ? (int) session()->get('user_id') : null,
                'session_id'    => session_id() ?: null,
                'keyword'       => mb_substr($filters['q'], 0, 150),
                'results_count' => $result['total'],
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        }

        // Also match stores if keyword searched
        $matchedStores = [];
        if ($filters['q'] !== '') {
            $matchedStores = $db->table('seller_stores')
                ->where('verification_status', 'approved')
                ->where('deleted_at IS NULL')
                ->like('store_name', $filters['q'])
                ->limit(3)
                ->get()
                ->getResultArray();
        }

        $storeCities = $db->table('seller_stores')
            ->select('DISTINCT(city) AS city')
            ->where('verification_status', 'approved')
            ->orderBy('city', 'ASC')
            ->get()
            ->getResultArray();

        $categories = (new CategoryModel())->getActiveWithProductCount();

        return view('product/catalog', [
            'title'         => $filters['q'] !== '' ? 'Hasil Pencarian "' . $filters['q'] . '"' : 'Katalog Produk Lengkap',
            'metaTitle'     => $filters['q'] !== '' ? 'Jual ' . $filters['q'] . ' Harga Terbaik' : 'Katalog Produk NEXTMARKET',
            'searchQuery'   => $filters['q'],
            'filters'       => $filters,
            'result'        => $result,
            'categories'    => $categories,
            'storeCities'   => array_column($storeCities, 'city'),
            'matchedStores' => $matchedStores,
            'activeCat'     => null,
        ]);
    }

    public function category(string $slug): string
    {
        $catModel = new CategoryModel();
        $category = $catModel->where('slug', $slug)->where('is_active', 1)->first();
        if (! $category) {
            throw PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }

        $filters = [
            'q'             => trim((string) $this->request->getGet('q')),
            'category'      => $slug,
            'min_price'     => $this->request->getGet('min_price'),
            'max_price'     => $this->request->getGet('max_price'),
            'rating'        => $this->request->getGet('rating'),
            'city'          => trim((string) $this->request->getGet('city')),
            'discount_only' => $this->request->getGet('discount_only'),
            'in_stock'      => $this->request->getGet('in_stock'),
            'sort'          => $this->request->getGet('sort') ?: 'relevance',
        ];
        $page = max(1, (int) ($this->request->getGet('page') ?: 1));

        $result     = (new ProductModel())->searchCatalog($filters, $page, 12);
        $db         = \Config\Database::connect();
        $storeCities = $db->table('seller_stores')->select('DISTINCT(city) AS city')->where('verification_status', 'approved')->get()->getResultArray();

        return view('product/catalog', [
            'title'           => 'Kategori ' . $category['name'],
            'metaTitle'       => 'Jual Produk ' . $category['name'] . ' Original',
            'metaDescription' => $category['description'] ?: ('Belanja produk ' . $category['name'] . ' terbaik di NEXTMARKET.'),
            'filters'         => $filters,
            'result'          => $result,
            'categories'      => $catModel->getActiveWithProductCount(),
            'storeCities'     => array_column($storeCities, 'city'),
            'matchedStores'   => [],
            'activeCat'       => $category,
        ]);
    }

    public function stores(): string
    {
        $db   = \Config\Database::connect();
        $q    = trim((string) $this->request->getGet('q'));
        $city = trim((string) $this->request->getGet('city'));

        $builder = $db->table('seller_stores ss')
            ->select('ss.*, (SELECT COUNT(*) FROM products p2 WHERE p2.store_id = ss.id AND p2.status = "active" AND p2.moderation_status = "approved" AND p2.deleted_at IS NULL) AS product_count')
            ->where('ss.verification_status', 'approved')
            ->where('ss.deleted_at IS NULL');

        if ($q !== '') {
            $builder->groupStart()
                ->like('ss.store_name', $q)
                ->orLike('ss.tagline', $q)
                ->orLike('ss.city', $q)
                ->groupEnd();
        }
        if ($city !== '') {
            $builder->where('ss.city', $city);
        }

        $stores = $builder->orderBy('ss.total_sales', 'DESC')->get()->getResultArray();
        $productModel = new ProductModel();
        foreach ($stores as &$st) {
            $st['preview_products'] = $productModel->baseStorefrontBuilder()
                ->where('p.store_id', (int) $st['id'])
                ->orderBy('p.sold_count', 'DESC')
                ->limit(3)
                ->get()->getResultArray();
        }
        unset($st);

        $citiesRows = $db->table('seller_stores')
            ->select('DISTINCT(city) AS city')
            ->where('verification_status', 'approved')
            ->where('deleted_at IS NULL')
            ->orderBy('city', 'ASC')
            ->get()->getResultArray();

        return view('storefront/stores', [
            'title'       => 'Daftar Official Store & Toko Terverifikasi',
            'metaTitle'   => 'Official Store Terverifikasi NEXTMARKET',
            'stores'      => $stores,
            'storeCities' => array_column($citiesRows, 'city'),
            'q'           => $q,
            'activeCity'  => $city,
        ]);
    }

    public function store(string $slug): string
    {
        $store = (new StoreModel())->findBySlug($slug);
        if (! $store || $store['verification_status'] !== 'approved') {
            throw PageNotFoundException::forPageNotFound('Toko tidak ditemukan.');
        }

        $page   = max(1, (int) ($this->request->getGet('page') ?: 1));
        $sort   = (string) ($this->request->getGet('sort') ?: 'newest');
        $q      = trim((string) $this->request->getGet('q'));
        $result = (new ProductModel())->searchCatalog([
            'store_id' => (int) $store['id'],
            'q'        => $q,
            'sort'     => $sort,
        ], $page, 12);

        $now      = date('Y-m-d H:i:s');
        $vouchers = \Config\Database::connect()->table('vouchers')
            ->where('store_id', (int) $store['id'])
            ->where('is_active', 1)
            ->where('start_at <=', $now)
            ->where('end_at >=', $now)
            ->where('used_count < quota')
            ->get()
            ->getResultArray();

        return view('storefront/store_detail', [
            'title'           => $store['store_name'],
            'metaTitle'       => $store['store_name'] . ' Official Store',
            'metaDescription' => $store['tagline'] ?: $store['description'],
            'store'           => $store,
            'result'          => $result,
            'vouchers'        => $vouchers,
            'sort'            => $sort,
            'q'               => $q,
        ]);
    }

    public function detail(string $slug): string
    {
        $productModel = new ProductModel();
        $product      = $productModel->getFullDetailBySlug($slug);

        if (! $product) {
            throw PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        $pid = (int) $product['id'];
        $db  = \Config\Database::connect();
        $db->query('UPDATE products SET view_count = view_count + 1 WHERE id = ?', [$pid]);

        $flashSale = CheckoutService::getActiveFlashSalePrice($pid);

        // Verified reviews with buyer info & review images
        $reviews = $db->table('reviews r')
            ->select('r.*, u.name AS buyer_name, u.avatar AS buyer_avatar')
            ->join('users u', 'u.id = r.user_id')
            ->where('r.product_id', $pid)
            ->where('r.moderation_status', 'approved')
            ->orderBy('r.created_at', 'DESC')
            ->limit(20)
            ->get()
            ->getResultArray();

        foreach ($reviews as &$rev) {
            $rev['images'] = $db->table('review_images')
                ->where('review_id', (int) $rev['id'])
                ->get()
                ->getResultArray();
        }
        unset($rev);

        // Check wishlist status
        $inWishlist = false;
        if (is_logged_in()) {
            $inWishlist = $db->table('wishlist_items wi')
                ->join('wishlists w', 'w.id = wi.wishlist_id')
                ->where('w.user_id', (int) session()->get('user_id'))
                ->where('wi.product_id', $pid)
                ->countAllResults() > 0;
        }

        // Shipping estimate preview to Jakarta (or buyer's default city)
        $destCode = 'CGK';
        $destCity = 'Jakarta Selatan';
        if (is_logged_in()) {
            $defAddr = $db->table('user_addresses')
                ->where('user_id', (int) session()->get('user_id'))
                ->orderBy('is_default', 'DESC')
                ->get()->getRowArray();
            if ($defAddr) {
                $destCode = $defAddr['city_code'] ?: 'CGK';
                $destCity = $defAddr['city'];
            }
        }
        $shipPreview = ShippingService::calculateRates($product['store_city_code'] ?: 'CGK', $destCode, (int) $product['weight_gram']);

        // Store vouchers
        $now = date('Y-m-d H:i:s');
        $storeVouchers = $db->table('vouchers')
            ->where('store_id', (int) $product['store_id'])
            ->where('is_active', 1)
            ->where('start_at <=', $now)
            ->where('end_at >=', $now)
            ->where('used_count < quota')
            ->get()->getResultArray();

        // Related products
        $relatedProducts = $productModel->baseStorefrontBuilder()
            ->where('p.category_id', (int) $product['category_id'])
            ->where('p.id !=', $pid)
            ->limit(6)
            ->get()
            ->getResultArray();

        $specs = [];
        if (! empty($product['specifications'])) {
            $decoded = json_decode($product['specifications'], true);
            if (is_array($decoded)) {
                $specs = $decoded;
            }
        }

        return view('product/detail', [
            'title'           => $product['name'],
            'metaTitle'       => $product['meta_title'] ?: $product['name'],
            'metaDescription' => $product['meta_description'] ?: $product['short_description'],
            'ogImage'         => media_url($product['primary_image'] ?? null, 'product', $product['name']),
            'product'         => $product,
            'specs'           => $specs,
            'flashSale'       => $flashSale,
            'reviews'         => $reviews,
            'inWishlist'      => $inWishlist,
            'shipPreview'     => $shipPreview,
            'destCity'        => $destCity,
            'cities'          => ShippingService::getSupportedCities(),
            'storeVouchers'   => $storeVouchers,
            'relatedProducts' => $relatedProducts,
        ]);
    }
}

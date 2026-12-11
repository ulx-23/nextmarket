<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table          = 'products';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'store_id', 'category_id', 'name', 'slug', 'sku', 'short_description',
        'description', 'specifications', 'base_price', 'discount_price',
        'weight_gram', 'min_order', 'has_variants', 'status',
        'moderation_status', 'moderation_note', 'is_featured',
        'rating_avg', 'review_count', 'sold_count', 'view_count',
        'meta_title', 'meta_description',
    ];

    /**
     * Base enriched query joining primary image, category, store, total stock, and active flash sale price.
     */
    public function baseStorefrontBuilder()
    {
        $now = date('Y-m-d H:i:s');
        return $this->db->table('products p')
            ->select('p.*, c.name AS category_name, c.slug AS category_slug, ss.store_name, ss.slug AS store_slug, ss.city AS store_city, ss.verification_status AS store_verified,
                (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC LIMIT 1) AS primary_image,
                (SELECT COALESCE(SUM(ps.stock), 0) FROM product_stocks ps WHERE ps.product_id = p.id) AS total_stock,
                (SELECT fsp.flash_price FROM flash_sale_products fsp JOIN flash_sales fs ON fs.id = fsp.flash_sale_id WHERE fsp.product_id = p.id AND fsp.is_active = 1 AND fs.is_active = 1 AND fs.start_time <= ' . $this->db->escape($now) . ' AND fs.end_time >= ' . $this->db->escape($now) . ' AND fsp.sold < fsp.quota LIMIT 1) AS flash_price')
            ->join('categories c', 'c.id = p.category_id')
            ->join('seller_stores ss', 'ss.id = p.store_id')
            ->where('p.deleted_at IS NULL')
            ->where('p.status', 'active')
            ->where('p.moderation_status', 'approved')
            ->where('ss.verification_status', 'approved');
    }

    /**
     * Full search, multi-filter, sorting, and pagination engine for Section 7.
     *
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function searchCatalog(array $filters = [], int $page = 1, int $perPage = 16): array
    {
        $builder = $this->baseStorefrontBuilder();

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('p.name', $q)
                ->orLike('p.short_description', $q)
                ->orLike('c.name', $q)
                ->orLike('ss.store_name', $q)
                ->groupEnd();
        }

        if (! empty($filters['category'])) {
            if (is_numeric($filters['category'])) {
                $builder->where('p.category_id', (int) $filters['category']);
            } else {
                $builder->where('c.slug', (string) $filters['category']);
            }
        }

        if (! empty($filters['store_id'])) {
            $builder->where('p.store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['min_price']) && (float) $filters['min_price'] > 0) {
            $minP = (float) $filters['min_price'];
            $builder->where('COALESCE(NULLIF(p.discount_price, 0), p.base_price) >=', $minP);
        }

        if (! empty($filters['max_price']) && (float) $filters['max_price'] > 0) {
            $maxP = (float) $filters['max_price'];
            $builder->where('COALESCE(NULLIF(p.discount_price, 0), p.base_price) <=', $maxP);
        }

        if (! empty($filters['rating']) && (float) $filters['rating'] > 0) {
            $builder->where('p.rating_avg >=', (float) $filters['rating']);
        }

        if (! empty($filters['city'])) {
            $builder->where('ss.city', (string) $filters['city']);
        }

        if (! empty($filters['discount_only'])) {
            $builder->where('p.discount_price IS NOT NULL')
                ->where('p.discount_price >', 0)
                ->where('p.discount_price < p.base_price');
        }

        if (! empty($filters['in_stock'])) {
            $builder->where('(SELECT COALESCE(SUM(ps2.stock), 0) FROM product_stocks ps2 WHERE ps2.product_id = p.id) >', 0);
        }

        $countBuilder = clone $builder;
        $total        = (int) $countBuilder->countAllResults(false);

        $sort = (string) ($filters['sort'] ?? 'relevance');
        switch ($sort) {
            case 'newest':
                $builder->orderBy('p.created_at', 'DESC');
                break;
            case 'bestseller':
                $builder->orderBy('p.sold_count', 'DESC');
                break;
            case 'price_asc':
                $builder->orderBy('COALESCE(NULLIF(p.discount_price, 0), p.base_price)', 'ASC', false);
                break;
            case 'price_desc':
                $builder->orderBy('COALESCE(NULLIF(p.discount_price, 0), p.base_price)', 'DESC', false);
                break;
            case 'rating':
                $builder->orderBy('p.rating_avg', 'DESC')->orderBy('p.review_count', 'DESC');
                break;
            default:
                $builder->orderBy('p.is_featured', 'DESC')->orderBy('p.sold_count', 'DESC')->orderBy('p.id', 'DESC');
                break;
        }

        $page       = max(1, $page);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $offset     = ($page - 1) * $perPage;
        $items      = $builder->limit($perPage, $offset)->get()->getResultArray();

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    public function getFullDetailBySlug(string $slug): ?array
    {
        $product = $this->baseStorefrontBuilder()
            ->select('ss.logo AS store_logo, ss.tagline AS store_tagline, ss.rating_avg AS store_rating, ss.total_sales AS store_sales, ss.city_code AS store_city_code, ss.province AS store_province')
            ->where('p.slug', $slug)
            ->get()
            ->getRowArray();

        if (! $product) {
            return null;
        }

        $pid = (int) $product['id'];

        $product['images'] = $this->db->table('product_images')
            ->where('product_id', $pid)
            ->orderBy('is_primary', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $product['variants'] = $this->db->table('product_variants pv')
            ->select('pv.*, COALESCE(ps.stock, 0) AS stock')
            ->join('product_stocks ps', 'ps.variant_id = pv.id AND ps.product_id = pv.product_id', 'left')
            ->where('pv.product_id', $pid)
            ->where('pv.is_active', 1)
            ->orderBy('pv.id', 'ASC')
            ->get()
            ->getResultArray();

        return $product;
    }
}

<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\ProductModel;

class SearchApiController extends BaseController
{
    public function live()
    {
        $q  = trim((string) $this->request->getGet('q'));
        $db = \Config\Database::connect();

        if ($q === '') {
            $uid     = session()->get('user_id') ? (int) session()->get('user_id') : null;
            $recRows = $db->table('search_histories')
                ->select('keyword')
                ->orderBy('id', 'DESC')
                ->limit(15)
                ->get()
                ->getResultArray();

            $keywords = [];
            if ($uid) {
                $userRows = $db->table('search_histories')
                    ->select('keyword')
                    ->where('user_id', $uid)
                    ->orderBy('id', 'DESC')
                    ->limit(5)
                    ->get()->getResultArray();
                foreach ($userRows as $r) {
                    $keywords[] = $r['keyword'];
                }
            }
            foreach ($recRows as $r) {
                $keywords[] = $r['keyword'];
            }
            $keywords = array_values(array_unique($keywords));

            return $this->response->setJSON([
                'status'          => 'ok',
                'products'        => [],
                'stores'          => [],
                'categories'      => [],
                'recommendations' => array_slice($keywords, 0, 8),
            ]);
        }

        $productModel = new ProductModel();
        $prods = $productModel->baseStorefrontBuilder()
            ->groupStart()
                ->like('p.name', $q)
                ->orLike('p.short_description', $q)
            ->groupEnd()
            ->orderBy('p.sold_count', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $formattedProducts = [];
        foreach ($prods as $p) {
            $formattedProducts[] = [
                'name'            => $p['name'],
                'slug'            => $p['slug'],
                'price_formatted' => rupiah(effective_price($p)),
                'image_url'       => media_url($p['primary_image'] ?? null, 'product', $p['name']),
            ];
        }

        $stores = $db->table('seller_stores')
            ->select('store_name, slug, city')
            ->where('verification_status', 'approved')
            ->where('deleted_at IS NULL')
            ->like('store_name', $q)
            ->limit(3)
            ->get()
            ->getResultArray();

        $categories = $db->table('categories')
            ->select('name, slug, icon')
            ->where('is_active', 1)
            ->like('name', $q)
            ->limit(3)
            ->get()
            ->getResultArray();

        return $this->response->setJSON([
            'status'          => 'ok',
            'products'        => $formattedProducts,
            'stores'          => $stores,
            'categories'      => $categories,
            'recommendations' => [],
        ]);
    }
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class ReviewModel extends Model
{
    protected $table         = 'reviews';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id', 'product_id', 'sub_order_id', 'order_item_id',
        'rating', 'comment', 'is_verified_purchase',
        'seller_reply', 'replied_at', 'moderation_status',
    ];

    public function recalculateRatings(int $productId): void
    {
        $stats = $this->db->table('reviews')
            ->select('AVG(rating) AS avg_rating, COUNT(id) AS cnt')
            ->where('product_id', $productId)
            ->where('moderation_status', 'approved')
            ->get()
            ->getRowArray();

        $avg = round((float) ($stats['avg_rating'] ?? 0), 2);
        $cnt = (int) ($stats['cnt'] ?? 0);

        $this->db->table('products')->where('id', $productId)->update([
            'rating_avg'   => $avg,
            'review_count' => $cnt,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $prod = $this->db->table('products')->select('store_id')->where('id', $productId)->get()->getRowArray();
        if ($prod) {
            $storeStats = $this->db->table('reviews r')
                ->select('AVG(r.rating) AS store_avg')
                ->join('products p', 'p.id = r.product_id')
                ->where('p.store_id', (int) $prod['store_id'])
                ->where('r.moderation_status', 'approved')
                ->get()
                ->getRowArray();

            $this->db->table('seller_stores')->where('id', (int) $prod['store_id'])->update([
                'rating_avg' => round((float) ($storeStats['store_avg'] ?? 0), 2),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class StoreModel extends Model
{
    protected $table          = 'seller_stores';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'user_id', 'store_name', 'slug', 'tagline', 'description',
        'logo', 'banner', 'phone', 'email', 'province', 'city',
        'city_code', 'postal_code', 'full_address', 'verification_status',
        'verification_note', 'verified_at', 'is_open', 'rating_avg', 'total_sales',
    ];

    public function findByUserId(int $userId): ?array
    {
        return $this->where('user_id', $userId)->first();
    }

    public function findBySlug(string $slug): ?array
    {
        return $this->select('seller_stores.*, u.name AS owner_name')
            ->join('users u', 'u.id = seller_stores.user_id')
            ->where('seller_stores.slug', $slug)
            ->where('seller_stores.deleted_at IS NULL')
            ->first();
    }
}

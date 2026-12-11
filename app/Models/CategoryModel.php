<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table         = 'categories';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'parent_id', 'name', 'slug', 'icon', 'image', 'description', 'sort_order', 'is_active',
    ];

    public function getActiveWithProductCount(): array
    {
        return $this->db->table('categories c')
            ->select('c.*, COUNT(p.id) AS product_count')
            ->join('products p', 'p.category_id = c.id AND p.status = "active" AND p.moderation_status = "approved" AND p.deleted_at IS NULL', 'left')
            ->where('c.is_active', 1)
            ->groupBy('c.id')
            ->orderBy('c.sort_order', 'ASC')
            ->get()
            ->getResultArray();
    }
}

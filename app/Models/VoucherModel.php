<?php

namespace App\Models;

use CodeIgniter\Model;

class VoucherModel extends Model
{
    protected $table         = 'vouchers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'store_id', 'code', 'name', 'description', 'scope',
        'discount_type', 'discount_value', 'min_purchase',
        'max_discount', 'quota', 'used_count', 'per_user_limit',
        'start_at', 'end_at', 'is_active',
    ];
}

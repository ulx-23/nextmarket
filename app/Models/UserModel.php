<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table          = 'users';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'role_id', 'name', 'email', 'phone', 'password_hash',
        'avatar', 'status', 'email_verified_at', 'last_login_at',
    ];

    public function findWithRoleByEmail(string $email): ?array
    {
        return $this->select('users.*, roles.slug AS role_slug, roles.name AS role_name, ss.id AS store_id, ss.store_name, ss.verification_status AS store_verification')
            ->join('roles', 'roles.id = users.role_id')
            ->join('seller_stores ss', 'ss.user_id = users.id', 'left')
            ->where('users.email', strtolower(trim($email)))
            ->where('users.deleted_at IS NULL')
            ->first();
    }

    public function findWithRoleById(int $id): ?array
    {
        return $this->select('users.*, roles.slug AS role_slug, roles.name AS role_name, ss.id AS store_id, ss.store_name, ss.verification_status AS store_verification')
            ->join('roles', 'roles.id = users.role_id')
            ->join('seller_stores ss', 'ss.user_id = users.id', 'left')
            ->where('users.id', $id)
            ->where('users.deleted_at IS NULL')
            ->first();
    }
}

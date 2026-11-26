<?php

namespace App\Models;

use CodeIgniter\Model;

class UsersModel extends Model
{
    protected string $table          = 'users';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['name', 'email', 'phone', 'password_hash', 'role', 'avatar', 'is_active', 'last_login_at', 'reset_token', 'reset_expires', 'must_change_password'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

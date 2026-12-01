<?php

namespace App\Models;

use CodeIgniter\Model;

class LicensesModel extends Model
{
    protected string $table          = 'licenses';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = [
        'license_key', 'customer_name', 'customer_email', 'status',
        'expires_at', 'activated_at', 'revoked_at', 'notes', 'issued_by',
    ];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class PropertiesModel extends Model
{
    protected string $table          = 'properties';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['code', 'name', 'address', 'city', 'province', 'phone', 'total_floors', 'invoice_due_day', 'late_fee_type', 'late_fee_value', 'bank_info', 'rules', 'is_active'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

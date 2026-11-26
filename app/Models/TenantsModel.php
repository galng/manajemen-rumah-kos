<?php

namespace App\Models;

use CodeIgniter\Model;

class TenantsModel extends Model
{
    protected string $table          = 'tenants';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['user_id', 'property_id', 'full_name', 'nik', 'gender', 'birth_date', 'phone', 'email', 'occupation', 'institution', 'origin_address', 'emergency_name', 'emergency_phone', 'emergency_relation', 'id_card_photo', 'status'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = true;
    protected string $deletedField   = 'deleted_at';
}

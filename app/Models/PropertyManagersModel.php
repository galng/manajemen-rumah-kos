<?php

namespace App\Models;

use CodeIgniter\Model;

class PropertyManagersModel extends Model
{
    protected string $table          = 'property_managers';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['property_id', 'user_id'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

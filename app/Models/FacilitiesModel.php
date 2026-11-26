<?php

namespace App\Models;

use CodeIgniter\Model;

class FacilitiesModel extends Model
{
    protected string $table          = 'facilities';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['name', 'category', 'icon'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

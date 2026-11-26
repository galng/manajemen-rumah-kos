<?php

namespace App\Models;

use CodeIgniter\Model;

class SettingsModel extends Model
{
    protected string $table          = 'settings';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['property_id', 'key', 'value'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

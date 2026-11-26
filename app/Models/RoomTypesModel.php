<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomTypesModel extends Model
{
    protected string $table          = 'room_types';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['property_id', 'name', 'price_monthly', 'price_yearly', 'size_m2', 'capacity', 'deposit_default', 'description'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

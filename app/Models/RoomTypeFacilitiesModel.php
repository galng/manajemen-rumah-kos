<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomTypeFacilitiesModel extends Model
{
    protected string $table          = 'room_type_facilities';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['room_type_id', 'facility_id'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

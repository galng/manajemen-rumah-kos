<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomsModel extends Model
{
    protected string $table          = 'rooms';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['property_id', 'room_type_id', 'room_number', 'floor', 'price_override', 'status', 'photo', 'notes'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class InventoryMovementsModel extends Model
{
    protected string $table          = 'inventory_movements';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['item_id', 'type', 'qty', 'from_room_id', 'to_room_id', 'notes', 'user_id'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

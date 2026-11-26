<?php

namespace App\Models;

use CodeIgniter\Model;

class InventoryItemsModel extends Model
{
    protected string $table          = 'inventory_items';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['property_id', 'room_id', 'code', 'name', 'category', 'quantity', 'unit', 'condition', 'purchase_date', 'purchase_price', 'min_stock'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

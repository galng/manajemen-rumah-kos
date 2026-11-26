<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceItemsModel extends Model
{
    protected string $table          = 'invoice_items';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['invoice_id', 'item_type', 'description', 'qty', 'unit_price', 'amount'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

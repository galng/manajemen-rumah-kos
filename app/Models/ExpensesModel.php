<?php

namespace App\Models;

use CodeIgniter\Model;

class ExpensesModel extends Model
{
    protected string $table          = 'expenses';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['property_id', 'category_id', 'expense_date', 'description', 'vendor', 'amount', 'receipt_file', 'recorded_by'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

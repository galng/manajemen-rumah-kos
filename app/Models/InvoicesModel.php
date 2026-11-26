<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoicesModel extends Model
{
    protected string $table          = 'invoices';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['invoice_number', 'property_id', 'contract_id', 'tenant_id', 'period_month', 'period_year', 'issue_date', 'due_date', 'subtotal', 'discount', 'late_fee', 'total', 'paid_amount', 'status', 'source', 'dedupe_key'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

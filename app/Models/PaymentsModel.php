<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentsModel extends Model
{
    protected string $table          = 'payments';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['payment_number', 'invoice_id', 'tenant_id', 'amount', 'method', 'paid_at', 'proof_file', 'status', 'verified_by', 'verified_at', 'notes'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

<?php

namespace App\Models;

use CodeIgniter\Model;

class DepositsModel extends Model
{
    protected string $table          = 'deposits';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['contract_id', 'amount', 'status', 'received_at', 'deduction_amount', 'deduction_reason', 'refund_amount', 'refunded_at'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

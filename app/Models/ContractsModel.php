<?php

namespace App\Models;

use CodeIgniter\Model;

class ContractsModel extends Model
{
    protected string $table          = 'contracts';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['contract_number', 'property_id', 'room_id', 'tenant_id', 'previous_contract_id', 'type', 'start_date', 'end_date', 'rent_amount', 'billing_cycle', 'billing_day', 'deposit_amount', 'auto_renew', 'status', 'terminated_at', 'termination_reason', 'document_file'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = true;
    protected string $deletedField   = 'deleted_at';
}

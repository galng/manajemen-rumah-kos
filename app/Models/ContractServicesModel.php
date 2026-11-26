<?php

namespace App\Models;

use CodeIgniter\Model;

class ContractServicesModel extends Model
{
    protected string $table          = 'contract_services';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['contract_id', 'name', 'amount', 'is_recurring'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

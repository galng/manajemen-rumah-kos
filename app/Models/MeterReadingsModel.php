<?php

namespace App\Models;

use CodeIgniter\Model;

class MeterReadingsModel extends Model
{
    protected string $table          = 'meter_readings';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['room_id', 'type', 'period_month', 'period_year', 'previous_value', 'current_value', 'rate', 'amount', 'invoice_id'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

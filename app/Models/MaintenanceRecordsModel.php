<?php

namespace App\Models;

use CodeIgniter\Model;

class MaintenanceRecordsModel extends Model
{
    protected string $table          = 'maintenance_records';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['property_id', 'room_id', 'complaint_id', 'type', 'title', 'scheduled_date', 'completed_date', 'technician', 'cost', 'expense_id', 'status', 'notes'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

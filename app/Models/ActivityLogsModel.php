<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogsModel extends Model
{
    protected string $table          = 'activity_logs';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['user_id', 'property_id', 'module', 'action', 'record_id', 'old_values', 'new_values', 'ip_address'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

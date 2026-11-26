<?php

namespace App\Models;

use CodeIgniter\Model;

class ComplaintUpdatesModel extends Model
{
    protected string $table          = 'complaint_updates';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['complaint_id', 'user_id', 'message', 'status_after'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

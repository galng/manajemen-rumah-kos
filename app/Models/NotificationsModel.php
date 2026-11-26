<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationsModel extends Model
{
    protected string $table          = 'notifications';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['user_id', 'title', 'message', 'link', 'is_read', 'read_at'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

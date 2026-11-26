<?php

namespace App\Models;

use CodeIgniter\Model;

class ComplaintsModel extends Model
{
    protected string $table          = 'complaints';
    protected string $primaryKey     = 'id';
    protected array  $allowedFields  = ['ticket_number', 'property_id', 'room_id', 'tenant_id', 'category', 'title', 'description', 'photo', 'priority', 'status', 'assigned_to', 'rating'];
    protected bool   $useTimestamps  = true;
    protected string $createdField   = 'created_at';
    protected string $updatedField   = 'updated_at';
    protected string $returnType     = 'array';
    protected bool   $useSoftDeletes = false;
    protected string $deletedField   = 'deleted_at';
}

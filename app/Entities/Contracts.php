<?php

namespace App\Entities;

use CodeIgniter\Entity;

class Contracts extends Entity
{
    protected $casts   = [];
    protected $dates   = ['created_at', 'updated_at', 'deleted_at'];
    protected $datamap = [];
}

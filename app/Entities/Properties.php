<?php

namespace App\Entities;

use CodeIgniter\Entity;

class Properties extends Entity
{
    protected $casts   = [];
    protected $dates   = ['created_at', 'updated_at'];
    protected $datamap = [];
}

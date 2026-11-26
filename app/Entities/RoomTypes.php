<?php

namespace App\Entities;

use CodeIgniter\Entity;

class RoomTypes extends Entity
{
    protected $casts   = [];
    protected $dates   = ['created_at', 'updated_at'];
    protected $datamap = [];
}

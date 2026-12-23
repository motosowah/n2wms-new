<?php

namespace App\Models;

use CodeIgniter\Model;

class Delivery extends Model
{
    protected $table = 'tb_user';        // <-- your table name
    // protected $primaryKey = 'id';           // <-- primary key (optional but recommended)

    protected $allowedFields = [
        'username',
        'email',
        'password'
    ];

    // Optional
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    
}
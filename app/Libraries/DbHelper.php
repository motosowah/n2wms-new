<?php

namespace App\Libraries;

use Config\Database;

class DbHelper
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function getUserById($id)
    {
        return $this->db->table('users')
                        ->where('id', $id)
                        ->get()
                        ->getRow();
    }
}

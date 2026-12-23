<?php

namespace App\Models;
use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table = 'tb_user';
    // protected $primaryKey = 'id';
    // protected $allowedFields = ['username', 'password', 'email'];

    public function __construct()
    {
        $this->db = \Config\Database::connect();

        // - create views for data display - //
        $sql = "
CREATE OR REPLACE VIEW public._rack_master_view
AS SELECT str_location AS rack_code
   FROM cmitm003t;
";
        // $this->db->query($sql);

    }


    // GET USER CREDENTIALS //
    public function get_user_cred($username){
        $builder = $this->db->table('tb_user');
        $builder->where('username', $username);
        $data = $builder->get()->getRowArray();
        // if username exists //
        if(isset($data)){
            log_message('info', print_r($data, true));
            return $data;
        }else{
            log_message('info', ' >> username not found');
            return false;
        }


    }
}

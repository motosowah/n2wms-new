<?php

namespace App\Models;

use CodeIgniter\Model;

class PalletModel extends Model
{
    
    public function __construct()
    {
        $this->db = \Config\Database::connect();

        // - create views for data display - //
        $sql = "
CREATE OR REPLACE VIEW public._pallet_master_view
AS SELECT pallet_code,
    'ID1'::text || SUBSTRING(pallet_code FROM 1 FOR 1) AS plant
   FROM cmitm002t;
";
        $this->db->query($sql);

    }


    // - search pallet code - //
    public function search_pallet($pallet)
    {
        $builder = $this->db->table('_pallet_master_view')
            ->like('pallet_code', $search, 'both', null, true)
            ->orderBy('pallet_code', 'ASC')
            ->limit(10)
            ->get()
            ->getResultArray();
        
        return $builder;        
    }
}

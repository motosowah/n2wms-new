<?php

namespace App\Models;

use CodeIgniter\Model;

class PalletModel extends Model
{
    protected $table            = 'cmitm002t';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected array $casts = [];
    protected array $castHandlers = [];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $deletedField  = 'deleted_at';

    // Validation
    protected $validationRules      = [];
    protected $validationMessages   = [];
    protected $skipValidation       = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = [];
    protected $afterInsert    = [];
    protected $beforeUpdate   = [];
    protected $afterUpdate    = [];
    protected $beforeFind     = [];
    protected $afterFind      = [];
    protected $beforeDelete   = [];
    protected $afterDelete    = [];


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
    public function search_pallet($plant, $pallet)
    {
        $builder = $this->db->table('_pallet_master_view')
            ->like('plant', $plant, 'both', null, true)
            ->like('pallet_code', $pallet, 'both', null, true)
            ->orderBy('pallet_code', 'ASC')
            ->limit(10)
            ->get()
            ->getResultArray();
        
        return $builder;        
    }


    // - validate pallet code - //
    public function validate_pallet($pallet){
        log_message('info', " > validating pallet code");
        $builder = $this->db->table('cmitm002t');
        $exists = $builder->where('pallet_code', $pallet)->countAllResults() > 0;
        if ($exists) {
            log_message('info', " - pallet code valid - ");
            $pallet_valid = TRUE;
        }else{
            log_message('error', " - invalid pallet code - ");
            $pallet_valid = FALSE;
        }

        return $pallet_valid;
    }
}

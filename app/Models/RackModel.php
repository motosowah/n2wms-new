<?php

namespace App\Models;

use CodeIgniter\Model;

class RackModel extends Model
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
CREATE OR REPLACE VIEW public._rack_master_view
AS SELECT str_location AS rack_code
   FROM cmitm003t;
";
        $this->db->query($sql);

    }


    // - search rack code - //
    public function search_rack($plant, $rack)
    {
        $builder = $this->db->table('_rack_master_view')
            // ->like('plant', $plant, 'both', null, true)
            ->like('rack_code', $rack, 'both', null, true)
            ->orderBy('rack_code', 'ASC')
            ->limit(10)
            ->get()
            ->getResultArray();
        
        return $builder;        
    }


    // - validate rack code - //
    public function validate_rack($rack){
        log_message('info', " > validating rack code");
        $builder = $this->db->table('cmitm003t');
        $exists = $builder->where('str_location', $rack)->countAllResults() > 0;
        if ($exists) {
            log_message('info', " - rack code valid - ");
            $rack_valid = TRUE;
        }else{
            log_message('error', " - invalid rack code - ");
            $rack_valid = FALSE;
        }

        return $rack_valid;
    }
}

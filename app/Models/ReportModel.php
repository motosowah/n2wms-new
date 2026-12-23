<?php

namespace App\Models;

use CodeIgniter\Model;

class ReportModel extends Model
{
    protected $table            = 'reports';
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
CREATE OR REPLACE VIEW public._palletizing_view
AS SELECT pltz.id_t AS id,
    pltz.trans_type,
    pltz.doc_number,
    pltz.pallet_no AS pallet,
    pltz.storage_location AS rack,
    pltz.item_code,
    item_master.item_desc,
    pltz.lot_no,
    pltz.quantity AS qty,
    pltz.created_by AS username,
    pltz.created_date
   FROM mobt100t pltz
     LEFT JOIN cmitm001t item_master ON pltz.item_code::text = item_master.item_code::text;
";
        $this->db->query($sql);


        $sql = "
CREATE OR REPLACE VIEW public._outbound_delivery_view
AS SELECT dlv.id_t AS id,
    'delivery'::text AS trans_type,
    dlv.doc_number,
    dlv.item_code,
    item_master.item_desc,
    dlv.lot_no,
    dlv.inv_qty AS qty,
    dlv.storage_location AS rack,
    dlv.pallet_no AS pallet,
    dlv.created_by AS username,
    dlv.created_date
   FROM mobt400t dlv
     LEFT JOIN cmitm001t item_master ON dlv.item_code::text = item_master.item_code::text;
";
        $this->db->query($sql);


        $sql = "
CREATE OR REPLACE VIEW public._outbound_prod_view
AS SELECT prod.id_t AS id,
    'production'::text AS trans_type,
    prod.doc_number,
    prod.item_code,
    item_master.item_desc,
    prod.lot_no,
    prod.quantity AS qty,
    prod.storage_location AS rack,
    prod.pallet_no AS pallet,
    prod.created_by AS username,
    prod.created_date
   FROM mobt300t prod
     LEFT JOIN cmitm001t item_master ON prod.item_code::text = item_master.item_code::text;
";
        $this->db->query($sql);


        $sql = "
CREATE OR REPLACE VIEW public._outbound_total_view
AS SELECT _outbound_prod_view.id,
    _outbound_prod_view.trans_type,
    _outbound_prod_view.doc_number,
    _outbound_prod_view.item_code,
    _outbound_prod_view.item_desc,
    _outbound_prod_view.lot_no,
    _outbound_prod_view.qty,
    _outbound_prod_view.rack,
    _outbound_prod_view.pallet,
    _outbound_prod_view.username,
    _outbound_prod_view.created_date
   FROM _outbound_prod_view
UNION ALL
 SELECT _outbound_delivery_view.id,
    _outbound_delivery_view.trans_type,
    _outbound_delivery_view.doc_number,
    _outbound_delivery_view.item_code,
    _outbound_delivery_view.item_desc,
    _outbound_delivery_view.lot_no,
    _outbound_delivery_view.qty,
    _outbound_delivery_view.rack,
    _outbound_delivery_view.pallet,
    _outbound_delivery_view.username,
    _outbound_delivery_view.created_date
   FROM _outbound_delivery_view;
";
        $this->db->query($sql);


        $sql = "
CREATE OR REPLACE VIEW public._movement_view
AS SELECT movement.id_t AS id,
    movement.trans_type,
    movement.pallet_source,
    movement.pallet_desti AS pallet_dest,
    movement.location_source AS rack_source,
    movement.location_desti AS rack_dest,
    movement.item_code,
    item_master.item_desc,
    movement.lot_no,
    movement.quantity AS qty,
    movement.created_by AS username,
    movement.created_date
   FROM mobt200t movement
     LEFT JOIN cmitm001t item_master ON movement.item_code::text = item_master.item_code::text;
";
        $this->db->query($sql);

    }

    // GET PALLETIZING DATA //
    public function get_palletizing_data($date_from, $date_to, $item_code, $item_desc, $lot_no, $rack, $pallet, $username)
    {
        // echo $item_code;
        $builder = $this->db->table('_palletizing_view');
        $builder->where('created_date >=', "$date_from");
        $builder->where('created_date <=', "$date_to");
        $builder->like('item_code', $item_code, 'both', null, true);
        $builder->like('item_desc', $item_desc, 'both', null, true);
        $builder->like('lot_no', $lot_no, 'both', null, true);
        $builder->like('rack', $rack, 'both', null, true);
        $builder->like('pallet', $pallet, 'both', null, true);
        $builder->like('username', $username, 'both', null, true);
        
        return $builder->orderBy('id', 'DESC')
                    ->limit(3000)
                    ->get()
                    ->getResultArray();
        
    }


    // GET MOVEMENT DATA //
    public function get_movement_data($date_from, $date_to, $item_code, $item_desc, $lot_no, $rack_source, $rack_dest, $pallet_source, $pallet_dest, $username)
    {
        // echo $item_code;
        $builder = $this->db->table('_movement_view');
        $builder->where('created_date >=', "$date_from");
        $builder->where('created_date <=', "$date_to");
        $builder->like('item_code', $item_code, 'both', null, true);
        $builder->like('item_desc', $item_desc, 'both', null, true);
        $builder->like('lot_no', $lot_no, 'both', null, true);
        $builder->like('rack_source', $rack_source, 'both', null, true);
        $builder->like('rack_dest', $rack_dest, 'both', null, true);
        $builder->like('pallet_source', $pallet_source, 'both', null, true);
        $builder->like('pallet_dest', $pallet_dest, 'both', null, true);
        $builder->like('username', $username, 'both', null, true);
        
        return $builder->orderBy('id', 'DESC')
                    ->limit(3000)
                    ->get()
                    ->getResultArray();
        
    }


    // GET OUTBOUND DATA //
    public function get_outbound_report($date_from, $date_to, $item_code, $item_desc, $lot_no)
    {
        // echo $item_code;
        $builder = $this->db->table('_outbound_total_view');
        $builder->where('created_date >=', "$date_from");
        $builder->where('created_date <=', "$date_to");
        $builder->like('item_code', $item_code, 'both', null, true);
        $builder->like('item_desc', $item_desc, 'both', null, true);
        $builder->like('lot_no', $lot_no, 'both', null, true);
        
        return $builder->orderBy('id', 'DESC')
                    ->limit(3000)
                    ->get()
                    ->getResultArray();
        
    }
}

<?php

// app/Models/ProductModel.php
namespace App\Models;

use CodeIgniter\Model;

class DeliveryModel extends Model
{
    // Not tied to a single table for complex queries
    protected $db;
    
    public function __construct()
    {
        $this->db = \Config\Database::connect();

        // - create views for data display - //
        $sql = "
CREATE OR REPLACE VIEW public._delivery_generate_balance_view
AS WITH sap AS (
         SELECT dssls100t.shipping_point_receiving_pt AS plant,
            dssls100t.deliv_date_from_to AS do_date,
            dssls100t.delivery AS do_no,
            COALESCE(sum(dssls100t.actual_delivery_qty), 0::double precision) AS delivery_qty
           FROM dssls100t
          GROUP BY dssls100t.shipping_point_receiving_pt, dssls100t.deliv_date_from_to, dssls100t.delivery
        ), on_process AS (
         SELECT mobt400t_temp.doc_number::text AS do_no,
            COALESCE(sum(mobt400t_temp.inv_qty), 0::double precision) AS on_process_picking_qty
           FROM mobt400t_temp
          GROUP BY mobt400t_temp.doc_number
        ), finished AS (
         SELECT mobt400t.doc_number::text AS do_no,
            COALESCE(sum(mobt400t.inv_qty), 0::numeric) AS finished_picking_qty
           FROM mobt400t
          GROUP BY mobt400t.doc_number
        )
 SELECT s.plant,
    s.do_date,
    s.do_no,
    ( SELECT dssls100t.name_of_the_ship_to_party
           FROM dssls100t
          WHERE dssls100t.delivery::text = s.do_no::text
         LIMIT 1) AS customer,
    s.delivery_qty,
    COALESCE(op.on_process_picking_qty, 0::double precision) AS on_process_picking_qty,
    COALESCE(f.finished_picking_qty, 0::numeric) AS finished_picking_qty,
    s.delivery_qty - COALESCE(op.on_process_picking_qty, 0::double precision) - COALESCE(f.finished_picking_qty, 0::numeric)::double precision AS outstanding_stock
   FROM sap s
     LEFT JOIN on_process op ON op.do_no = s.do_no::text
     LEFT JOIN finished f ON f.do_no = s.do_no::text;
";
        $this->db->query($sql);


        $sql = "
CREATE OR REPLACE VIEW public._delivery_on_process_view
AS SELECT DISTINCT on_process.id_t,
    on_process.trans_type,
    sap_data.shipping_point_receiving_pt AS plant,
    on_process.doc_number,
    sap_data.name_of_the_ship_to_party AS customer,
    sap_data.deliv_date_from_to AS do_date,
    on_process.pallet_no,
    on_process.storage_location,
    on_process.item_code,
    on_process.lot_no,
    on_process.inv_qty AS quantity,
    on_process.created_by,
    on_process.created_date,
    item_master.item_desc,
    item_master.inv_unit,
    item_master.str_unit
   FROM mobt400t_temp on_process
     LEFT JOIN cmitm001t item_master ON on_process.item_code::text = item_master.item_code::text
     LEFT JOIN dssls100t sap_data ON on_process.doc_number::text = sap_data.delivery::text;
";
        $this->db->query($sql);


        $sql = "
CREATE OR REPLACE VIEW public._delivery_finished_view
AS SELECT finished.id_t,
    sap_data.shipping_point_receiving_pt AS plant,
    finished.doc_number,
    sap_data.deliv_date_from_to AS do_date,
    sap_data.name_of_the_ship_to_party AS customer,
    finished.item_code,
    finished.item_desc,
    finished.lot_no,
    finished.storage_location AS rack,
    finished.pallet_no AS pallet,
    finished.inv_qty AS qty,
    'KG'::text AS unit,
    finished.created_by,
    finished.created_date
   FROM mobt400t finished
     LEFT JOIN ( SELECT DISTINCT ON (dssls100t.delivery) dssls100t.delivery,
            dssls100t.shipping_point_receiving_pt,
            dssls100t.deliv_date_from_to,
            dssls100t.name_of_the_ship_to_party
           FROM dssls100t) sap_data ON sap_data.delivery::text = finished.doc_number::text;
";
        $this->db->query($sql);


        $sql = "
CREATE OR REPLACE VIEW public._stock_balance_view
AS SELECT stock_table.whs_code AS plant,
    stock_table.item_code,
    item_master.item_desc,
    stock_table.lot_no,
    stock_table.pallet_code,
    stock_table.str_location,
    stock_table.inv_on_hand,
    stock_table.inv_allocated,
    COALESCE(stock_table.inv_on_hand, 0::numeric) - COALESCE(stock_table.inv_allocated, 0::numeric) AS available_stock
   FROM dsinv002t stock_table
     LEFT JOIN cmitm001t item_master ON stock_table.item_code::text = item_master.item_code::text
  WHERE stock_table.inv_on_hand > 0::numeric
";
        $this->db->query($sql);




    }
    

    // GET DELIVERY SAP DATA //
    public function get_sap_data($date_from, $date_to, $plant, $do_no)
    {
        $sql = "SELECT id_t, delivery, deliv_date_from_to, name_of_the_ship_to_party, material, description, batch, delivery_quantity,sales_unit,total_weight,weight_unit,shipping_point_receiving_pt, created_by_sys, 
        TO_CHAR(created_date, 'YYYY-MM-DD HH24:MI:SS') AS f_created_date
        FROM dssls100t 
        WHERE DATE(deliv_date_from_to) BETWEEN '$date_from' AND '$date_to' 
        AND shipping_point_receiving_pt = '$plant'
        AND delivery LIKE '%$do_no%'
        ORDER BY id_t DESC";

        $query = $this->db->query($sql, []);
        // log_message('debug', $this->db->getLastQuery());
        return $query->getResultArray();
        
    }


    // GET PLANT FROM DO NUMBER //
    public function get_plant($do_no){
        $sql = "SELECT shipping_point_receiving_pt
        FROM dssls100t 
        WHERE delivery = '$do_no'";

        $query = $this->db->query($sql, []);
        // log_message('debug', $this->db->getLastQuery());
        $result = $query->getRowArray();
        return $result['shipping_point_receiving_pt'];
    }


    // GET DO DATE FROM DO NUMBER //
    public function get_do_date($do_no){
        $sql = "SELECT deliv_date_from_to
        FROM dssls100t 
        WHERE delivery = '$do_no'";

        $query = $this->db->query($sql, []);
        // log_message('debug', $this->db->getLastQuery());
        $result = $query->getRowArray();
        return $result['deliv_date_from_to'];
    }


    // GET CUSTOMER NAME FROM DO NUMBER //
    public function get_customer($do_no){
        $sql = "SELECT name_of_the_ship_to_party
        FROM dssls100t 
        WHERE delivery = '$do_no'";

        $query = $this->db->query($sql, []);
        // log_message('debug', $this->db->getLastQuery());
        $result = $query->getRowArray();
        return $result['name_of_the_ship_to_party'];
    }



    // get latest sap stock data //
    public function get_sap_data_latest()
    {
        $sql = "SELECT id_t, delivery, deliv_date_from_to, name_of_the_ship_to_party, material, description, batch, delivery_quantity,sales_unit,total_weight,weight_unit,shipping_point_receiving_pt, created_by_sys, 
        TO_CHAR(created_date, 'YYYY-MM-DD HH24:MI:SS') AS f_created_date
        FROM dssls100t 
        ORDER BY id_t DESC LIMIT 1000";
                        
        return $this->db->query($sql)->getResultArray();
    }


    // get generate DO list //
    public function get_generate()
    {
        // $sql = "SELECT plant, delivery, deliv_date_from_to, name_of_the_ship_to_party, schdelivery_quantity, total_pick, balance_pick, del_status FROM public.dssls100t_balance_pick ORDER BY deliv_date_from_to, delivery DESC";

        $sql = "SELECT * FROM _delivery_generate_balance_view WHERE NOT outstanding_stock = 0 ORDER BY do_date DESC LIMIT 100";
                        
        return $this->db->query($sql)->getResultArray();
    }


    // get on process picking //
    public function get_on_process()
    {
        // $sql = "SELECT id_t, trans_type, doc_number, pallet_no, storage_location, item_code, item_desc, lot_no, quantity, created_by, 
        // TO_CHAR(created_date, 'YYYY-MM-DD HH24:MI:SS') AS f_created_date 
        // FROM mobt400t_temp_cmitm001t WHERE TRUE ORDER BY doc_number DESC";

        $sql = "SELECT id_t, plant, doc_number, do_date, customer, item_code, item_desc, lot_no, storage_location, pallet_no, quantity, created_by, TO_CHAR(created_date, 'YYYY-MM-DD HH24:MI:SS') AS f_created_date FROM _delivery_on_process_view;";
                        
        return $this->db->query($sql)->getResultArray();
    }


    // GET FINISHED PICKING DATA //
    public function get_finished($date_from, $date_to, $plant)
    {
        $sql = "SELECT id_t, plant, doc_number, do_date, customer, item_code, item_desc, 
        lot_no, rack, pallet, qty, created_by, 
        TO_CHAR(created_date, 'YYYY-MM-DD HH24:MI:SS') AS f_created_date 
        FROM _delivery_finished_view 
        WHERE DATE(do_date) BETWEEN '$date_from' AND '$date_to' 
        AND plant = '$plant'
        ORDER BY id_t DESC";

        $query = $this->db->query($sql, []);
        // log_message('debug', $this->db->getLastQuery());
        return $query->getResultArray();

    }


    // GET LATEST FINISHED PICKING DATA //
    public function get_finished_latest()
    {
        $sql = "SELECT id_t, trans_type, doc_number, pallet_no, storage_location, item_code, item_desc, 
        lot_no,  inv_qty as quantity, created_by, 
        TO_CHAR(created_date, 'YYYY-MM-DD HH24:MI:SS') AS f_created_date 
        , hid
        FROM mobt400t ORDER BY id_t DESC LIMIT 1000";
                        
        return $this->db->query($sql)->getResultArray();
    }


    // GET BALANCE DO DATA //
    public function get_balance($date_from, $date_to, $plant, $do_no)
    {
        // $timer = \Config\Services::timer();
        // $timer->start('queryTimer');   // start timer

        $sql = "SELECT * FROM _delivery_balance_view3 
        WHERE DATE(do_date) BETWEEN '$date_from' AND '$date_to' 
        AND plant = '$plant' AND do_no LIKE '%$do_no%'
        ORDER BY do_date DESC";

        // log_message('info', $sql);
        // $timer->stop('queryTimer');    // stop timer
        // log_message('info', $timer->getElapsedTime('queryTimer')." seconds");

        $return = $this->db->query($sql)->getResultArray();
        // $performance = $this->db->getPerformanceData();
        // log_message('info', print_r($performance, TRUE));
           
        return $return;
    }


    // GET LATEST BALANCE DO DATA //
    public function get_balance_latest()
    {
        $sql = "SELECT id_t, deliv_date_from_to, delivery, item, name_of_the_ship_to_party, material, material_description, 
        batch, delivery_quantity, sales_unit, total_weight, weight_unit, actual_delivery_qty, base_unit_of_measure, net_weight, volume, volume_unit, inv_qty, balance, images, plant
        --FROM public.dssls100t_mobt400t_union ORDER BY id_t DESC 
        FROM delivery_balance ORDER BY id_t DESC 
        LIMIT 1000";
                        
        return $this->db->query($sql)->getResultArray();
    }


    // generate DO //
    public function generate()
    {
        $sql = "SELECT * FROM delivery_allocate";
                        
        return $this->db->query($sql)->getResultArray();
    }


    // CREATE NEW DO DELIVERY //
    public function create_delivery($data){
        $builder = $this->db->table('dssls100t');
        return $builder->insert($data);
        /*
        $sql = "SELECT deliv_date_from_to
        FROM dssls100t 
        WHERE delivery = '$do_no'";

        $query = $this->db->query($sql, []);
        // log_message('debug', $this->db->getLastQuery());
        $result = $query->getRowArray();
        return $result['deliv_date_from_to'];
        */
    }


}


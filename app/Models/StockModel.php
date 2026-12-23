<?php

// app/Models/ProductModel.php
namespace App\Models;

use CodeIgniter\Model;

class StockModel extends Model
{
    // Not tied to a single table for complex queries
    protected $db;
    
    public function __construct()
    {
        $this->db = \Config\Database::connect();

        // - create views for data display - //
        $sql = "
        CREATE OR REPLACE VIEW _stock_detail_view
 AS
 SELECT stock_table.id_h,
    stock_table.item_code,
    stock_table.lot_no,
    stock_table.pallet_code,
    stock_table.str_location,
    stock_table.inv_on_hand,
    stock_table.inv_on_hold,
    stock_table.inv_on_order,
    stock_table.inv_allocated,
    COALESCE(stock_table.inv_on_hand, 0::numeric) - COALESCE(stock_table.inv_allocated, 0::numeric) AS available_stock,
    stock_table.capacity_unit,
    stock_table.inv_unit,
    stock_table.mfg_date,
    stock_table.move_in_date,
    stock_table.shelf_life_day,
    stock_table.expire_date,
    stock_table.inv_status,
    stock_table.inv_locked,
    stock_table.notes,
    stock_table.created_date,
    stock_table.created_by,
    stock_table.last_updated,
    stock_table.last_updated_by,
    item_master.item_desc,
    stock_table.whs_code
   FROM dsinv002t stock_table
     LEFT JOIN cmitm001t item_master ON stock_table.item_code::text = item_master.item_code::text
  WHERE stock_table.inv_on_hand <> 0::numeric;
";
        $this->db->query($sql);

    }
    

    // get stock detail //
    public function get_stock_detail($plant, $item_code, $item_desc, $lot_no, $rack, $pallet)
    {
        

        // $sql = "SELECT * FROM dsinv002t_detail WHERE whs_code = ? AND item_desc ILIKE ?";
        $sql = "SELECT * FROM _stock_detail_view WHERE whs_code ILIKE ? AND item_code ILIKE ? AND item_desc ILIKE ? AND lot_no ILIKE ? AND str_location ILIKE ? AND pallet_code ILIKE ? ORDER BY item_desc";
                        
        $result = $this->db->query($sql, [$plant, $item_code, $item_desc, $lot_no, $rack, $pallet])->getResultArray();

        log_message('debug', $this->db->getLastQuery());
        return $result;
    }


    // get available stock detail //
    public function get_available_stock_detail($plant, $item_code, $item_desc, $lot_no, $rack, $pallet)
    {
        
        $builder = $this->db->table('_stock_detail_view');
        $result = $builder
                ->like('whs_code', $plant, 'both', null, true)
                ->like('pallet_code', $pallet, 'both', null, true)
                ->where('available_stock > 0')
                ->get()
                ->getResultArray();

        log_message('debug', $this->db->getLastQuery());
        return $result;
/*
        // $sql = "SELECT * FROM dsinv002t_detail WHERE whs_code = ? AND item_desc ILIKE ?";
        $sql = "SELECT * FROM _stock_detail_view WHERE whs_code ILIKE ? AND item_code ILIKE ? AND item_desc ILIKE ? AND lot_no ILIKE ? AND str_location ILIKE ? AND pallet_code ILIKE ? ORDER BY item_desc";
                        
        $result = $this->db->query($sql, [$plant, $item_code, $item_desc, $lot_no, $rack, $pallet])->getResultArray();

        log_message('debug', $this->db->getLastQuery());
        return $result;
*/        
    }


    // - get current stock qty - //
    public function get_current_stock($plant, $item_code, $lot_no, $rack, $pallet)
    {

        // $sql = "SELECT * FROM dsinv002t_detail WHERE whs_code = ? AND item_desc ILIKE ?";
        $sql = "SELECT available_stock FROM _stock_detail_view WHERE whs_code ILIKE ? AND item_code ILIKE ? AND lot_no ILIKE ? AND str_location ILIKE ? AND pallet_code ILIKE ? ORDER BY item_desc";
                        
        $result = $this->db->query($sql, [$plant, $item_code, $lot_no, $rack, $pallet])->getResultArray();

        log_message('debug', $this->db->getLastQuery());

        
        $current_stock = $result[0]['available_stock'];
        
        return $current_stock;
    }

    public function _get_current_stock($plant, $item_code, $lot_no, $rack, $pallet)
    {

        // $sql = "SELECT * FROM dsinv002t_detail WHERE whs_code = ? AND item_desc ILIKE ?";
        $sql = "SELECT * FROM _stock_detail_view WHERE whs_code ILIKE ? AND item_code ILIKE ? AND lot_no ILIKE ? AND str_location ILIKE ? AND pallet_code ILIKE ? ORDER BY item_desc";
                        
        $result = $this->db->query($sql, [$plant, $item_code, $lot_no, $rack, $pallet])->getResultArray();

        log_message('debug', $this->db->getLastQuery());

        
        $current_stock = $result[0]['available_stock'];
        
        return $current_stock;
    }


    // - get stock inside pallet - //
    public function get_pallet_stock($pallet)
    {

        $sql = "SELECT 
            item_code, 
            item_desc, 
            lot_no, 
            str_location AS rack,
            ROUND(available_stock::numeric, 3)::numeric AS available_stock 
        FROM _stock_detail_view WHERE 
            pallet_code ILIKE ? AND 
            available_stock > 0 
        ORDER BY item_desc";                  
        $result = $this->db->query($sql, [$pallet])->getResultArray();
        // log_message('debug', $this->db->getLastQuery());
       
        return $result;
    }


    // -- INSERT NEW STOCK DATA -- //
    function insert_stock($trans_type, $doc_number, $item_code, $lot_no, $rack, $pallet, $inv_onhand, $inv_alloc, $username = "unknown"){

        // validating pallet code //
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

        // validating rack code //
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

        // if rack and pallet valid //
        if($pallet_valid && $rack_valid){
            log_message('info', " > inserting stock data");

            // update stock table index //
            $sql = "INSERT INTO dsinv002t (item_code, lot_no, pallet_code, str_location, inv_on_hand, inv_allocated, created_by) VALUES ('$item_code', '$lot_no', '$pallet', '$rack', 0, 0, '$username') ON CONFLICT (item_code, lot_no, pallet_code, str_location) DO NOTHING";
            
            log_message('debug', "$sql");
            
            if($query = $this->db->query($sql)){
                log_message('info', " > stock index updated \n".__FILE__." [".__LINE__."]");
            }else{
                $error = $this->db->error();
            }

            // calculate stock from previous qty //
            log_message('info', " > calculating stock data qty");
            /*
            $sql = "UPDATE dsinv002t 
                SET inv_on_hand = (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet' AND str_location = '$rack') + $inv_onhand, 
                inv_allocated = (SELECT inv_allocated FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet' AND str_location = '$rack') + $inv_alloc,
                last_updated_by = '$username' 
                WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet' AND str_location = '$rack'";
            log_message('debug', "$sql");
            
            if($query = $this->db->query($sql)){
                log_message('info', " > stock data updated");
            }else{
                $error = $this->db->error();
            }
                */

            // turn every value into float number //
            $inv_onhand = (float)$inv_onhand;
            $inv_alloc  = (float)$inv_alloc;

            // update stock table qty //
            $this->db->table('dsinv002t')
                ->where([
                    'item_code'    => $item_code,
                    'lot_no'       => $lot_no,
                    'pallet_code'  => $pallet,
                    'str_location' => $rack
                ])
                ->set('inv_on_hand', "inv_on_hand + ($inv_onhand)", false)
                ->set('inv_allocated', "inv_allocated + ($inv_alloc)", false)
                ->set('last_updated_by', $username)
                ->update();

            if ($this->db->affectedRows() > 0) {
                log_message('info', " > stock data updated");
            } else {
                $error = $this->db->error();
                log_message('error', " > Update failed: " . $error['message']);
            }


            // insert palletizing data history //
            log_message('info', " > insert palletizing data history");
            $sql = "INSERT INTO mobt100t(trans_type, doc_number, pallet_no, storage_location, item_code, lot_no, quantity, created_by) VALUES('$trans_type', '$doc_number', '$pallet', '$rack', '$item_code', '$lot_no', $inv_onhand, '$username')";
            log_message('debug', "$sql");

            if($query = $this->db->query($sql)){
                log_message('info', " > palletizing history saved");
            }else{
                $error = $this->db->error();
            }
        }
    }


    // -- MOVE STOCK DATA -- //
    function move_stock($trx, $pallet_source, $pallet_dest, $rack_source, $rack_dest, $item_code, $lot_no, $qty, $username="unknown"){
        log_message('info', " --------------------------------------------");
        log_message('info', " >> MOVING STOCK ITEM $item_code, LOT $lot_no, QTY $qty FROM PALLET $pallet_source RACK $rack_source INTO PALLET $pallet_dest RACK $rack_dest");
        log_message('info', " --------------------------------------------");
        
        // disable trigger //
        // $sql = "ALTER TABLE dsinv002t DISABLE TRIGGER ALL";
        // $this->db->query($sql);

        // update stock table index //
        log_message('info', " > updating stock index");
        // $sql = "INSERT INTO dsinv002t (item_code, lot_no, pallet_code, str_location, inv_on_hand, inv_allocated, created_by) VALUES ('$item_code', '$lot_no', '$pallet_dest', '$rack_dest', 0, 0, '$username') ON CONFLICT (item_code, lot_no, pallet_code, str_location) DO NOTHING";
        // log_message('debug', $sql);
        $sql = "INSERT INTO dsinv002t (
                item_code, lot_no, pallet_code, str_location, 
                inv_on_hand, inv_allocated, created_by
            ) VALUES (?, ?, ?, ?, 0, 0, ?) 
            ON CONFLICT (item_code, lot_no, pallet_code, str_location) DO NOTHING";
        
        $query = $this->db->query($sql, [
            $item_code,
            $lot_no,
            $pallet_dest,
            $rack_dest,
            $username,
        ]);
        
        if($query){
            log_message('info', " - stock index updated");
        }else{
            $error = $this->db->error();
        }

        // calculate / increase destination stock data //
        log_message('info', " > calculating destination stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest') + $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - destination stock data updated");
        }else{
            $error = $this->db->error();
        }

        // calculate / descrease source stock data //
        log_message('info', " > calculating source stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source') - $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - source stock data updated");
        }else{
            $error = $this->db->error();
        }

        // insert movement data history //
        // trans_type	pallet_source	pallet_desti	location_source	location_desti	item_code	lot_no	quantity	created_by
        log_message('info', " > inserting stock movement history");
        // disable trigger //
        $sql = "ALTER TABLE mobt200t DISABLE TRIGGER ALL";
        $this->db->query($sql);

        $sql = "INSERT INTO mobt200t 
        (trans_type, pallet_source, pallet_desti, location_source, location_desti, item_code, lot_no, quantity, created_by) VALUES
        ('$trx', '$pallet_source', '$pallet_dest', '$rack_source', '$rack_dest', '$item_code', '$lot_no', $qty, '$username')";

        if($query = $this->db->query($sql)){
            log_message('info', " - stock movement history saved");
        }else{
            $error = $this->db->error();
        }

        // enable trigger //
        $sql = "ALTER TABLE mobt200t ENABLE TRIGGER ALL";
        $this->db->query($sql);

        // enable trigger //
        // $sql = "ALTER TABLE dsinv002t ENABLE TRIGGER ALL";
        // $this->db->query($sql);
    }

    function _move_stock($trx, $pallet_source, $pallet_dest, $rack_source, $rack_dest, $item_code, $lot_no, $qty, $username="unknown"){
        log_message('info', " > moving stock data");
        // disable trigger //
        // $sql = "ALTER TABLE dsinv002t DISABLE TRIGGER ALL";
        // $this->db->query($sql);

        // update stock table index //
        log_message('info', " > updating stock index");
        $sql = "INSERT INTO dsinv002t (item_code, lot_no, pallet_code, str_location, inv_on_hand, inv_allocated, created_by) VALUES ('$item_code', '$lot_no', '$pallet_dest', '$rack_dest', 0, 0, '$username') ON CONFLICT (item_code, lot_no, pallet_code, str_location) DO NOTHING";
        log_message('debug', $sql);
        
        if($query = $this->db->query($sql)){
            log_message('info', " - stock index updated");
        }else{
            $error = $this->db->error();
        }

        // calculate destination stock data //
        log_message('info', " > calculating destination stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest') + $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - destination stock data updated");
        }else{
            $error = $this->db->error();
        }

        // calculate source stock data //
        log_message('info', " > calculating source stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source') - $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - source stock data updated");
        }else{
            $error = $this->db->error();
        }

        // insert movement data history //
        // trans_type	pallet_source	pallet_desti	location_source	location_desti	item_code	lot_no	quantity	created_by
        log_message('info', " > inserting stock movement history");
        // disable trigger //
        $sql = "ALTER TABLE mobt200t DISABLE TRIGGER ALL";
        $this->db->query($sql);

        $sql = "INSERT INTO mobt200t 
        (trans_type, pallet_source, pallet_desti, location_source, location_desti, item_code, lot_no, quantity, created_by) VALUES
        ('$trx', '$pallet_source', '$pallet_dest', '$rack_source', '$rack_dest', '$item_code', '$lot_no', $qty, '$username')";

        if($query = $this->db->query($sql)){
            log_message('info', " - stock movement history saved");
        }else{
            $error = $this->db->error();
        }

        // enable trigger //
        $sql = "ALTER TABLE mobt200t ENABLE TRIGGER ALL";
        $this->db->query($sql);

        // enable trigger //
        // $sql = "ALTER TABLE dsinv002t ENABLE TRIGGER ALL";
        // $this->db->query($sql);
    }


    // -- STOCK STAGING -- //
    function staging($pallet_source, $pallet_dest, $rack_source, $rack_dest, $item_code, $lot_no, $qty, $username="unknown"){
        log_message('info', " > moving stock data");
        // update stock table index //
        log_message('info', " > updating stock index");
        $sql = "INSERT INTO dsinv002t (item_code, lot_no, pallet_code, str_location, inv_on_hand, inv_allocated, created_by) VALUES ('$item_code', '$lot_no', '$pallet_dest', '$rack_dest', 0, 0, '$username') ON CONFLICT (item_code, lot_no, pallet_code, str_location) DO NOTHING";
        log_message('debug', $sql);
        
        if($query = $this->db->query($sql)){
            log_message('info', " - stock index updated");
        }else{
            $error = $this->db->error();
        }

        // calculate destination stock data //
        log_message('info', " > calculating destination stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest') + $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - destination stock data updated");
        }else{
            $error = $this->db->error();
        }

        // calculate source stock data //
        log_message('info', " > calculating source stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source') - $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - source stock data updated");
        }else{
            $error = $this->db->error();
        }

        // insert movement data history //
        // trans_type	pallet_source	pallet_desti	location_source	location_desti	item_code	lot_no	quantity	created_by
        log_message('info', " > inserting stock movement history");
        $sql = "INSERT INTO mobt200t 
        (trans_type, pallet_source, pallet_desti, location_source, location_desti, item_code, lot_no, quantity, created_by) VALUES
        ('rack_to_rack', '$pallet_source', '$pallet_dest', '$rack_source', '$rack_dest', '$item_code', '$lot_no', $qty, '$username')";

        if($query = $this->db->query($sql)){
            log_message('info', " - stock movement history saved");
        }else{
            $error = $this->db->error();
        }
    }


    // -- STOCK SPLITTING -- //
    function splitting($pallet_source, $pallet_dest, $rack_source, $rack_dest, $item_code, $lot_no, $qty, $username="unknown"){
        log_message('info', " > moving stock data");
        // update stock table index //
        log_message('info', " > updating stock index");
        $sql = "INSERT INTO dsinv002t (item_code, lot_no, pallet_code, str_location, inv_on_hand, inv_allocated, created_by) VALUES ('$item_code', '$lot_no', '$pallet_dest', '$rack_dest', 0, 0, '$username') ON CONFLICT (item_code, lot_no, pallet_code, str_location) DO NOTHING";
        log_message('debug', $sql);
        
        if($query = $this->db->query($sql)){
            log_message('info', " - stock index updated");
        }else{
            $error = $this->db->error();
        }

        // calculate destination stock data //
        log_message('info', " > calculating destination stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest') + $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_dest' AND str_location = '$rack_dest'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - destination stock data updated");
        }else{
            $error = $this->db->error();
        }

        // calculate source stock data //
        log_message('info', " > calculating source stock data");  
        $sql = "UPDATE dsinv002t SET 
            inv_on_hand = 
            (SELECT inv_on_hand FROM dsinv002t WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source') - $qty, 
            last_updated_by = '$username' 
            WHERE item_code = '$item_code' AND lot_no = '$lot_no' AND pallet_code = '$pallet_source' AND str_location = '$rack_source'";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - source stock data updated");
        }else{
            $error = $this->db->error();
        }

        // insert movement data history //
        // trans_type	pallet_source	pallet_desti	location_source	location_desti	item_code	lot_no	quantity	created_by
        log_message('info', " > inserting stock movement history");
        $sql = "INSERT INTO mobt200t 
        (trans_type, pallet_source, pallet_desti, location_source, location_desti, item_code, lot_no, quantity, created_by) VALUES
        ('rack_to_rack', '$pallet_source', '$pallet_dest', '$rack_source', '$rack_dest', '$item_code', '$lot_no', $qty, '$username')";

        if($query = $this->db->query($sql)){
            log_message('info', " - stock movement history saved");
        }else{
            $error = $this->db->error();
        }
    }


    // - ALLOCATE STOCK QTY - //
    function allocate_stock($item_code, $lot_no, $rack, $pallet, $qty){
        // calculate source stock data //
        log_message('info', " > allocating stock qty to $item_code, $lot_no, $rack, $pallet");  
        $sql = "
        UPDATE dsinv002t dt SET
            inv_allocated = dt.inv_allocated + $qty
        WHERE 
            item_code = '$item_code' AND
            lot_no = '$lot_no' AND
            pallet_code = '$pallet' AND
            str_location = '$rack';";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - allocated stock qty updated");
        }else{
            $error = $this->db->error();
        }
    }


    // - REFRESH / RECALCULATE ALLOCATE STOCK QTY - //
    function refresh_allocated_stock($item_code){
        // calculate source stock data //
        log_message('info', " > recalculating allocated stock qty for $item_code");  
        $sql = "
        UPDATE dsinv002t inv SET 
            inv_allocated = (
                -- on process picking delivery --
                COALESCE((SELECT SUM(inv_qty) FROM mobt400t_temp mtt WHERE 
                mtt.item_code = inv.item_code AND
                mtt.lot_no = inv.lot_no AND
                mtt.pallet_no = inv.pallet_code AND
                mtt.storage_location = inv.str_location), 0) +
                -- on process reservation prod --
                COALESCE((SELECT SUM(quantity) FROM mobt300t_temp mtt WHERE 
                mtt.item_code = inv.item_code AND
                mtt.lot_no = inv.lot_no AND
                mtt.pallet_no = inv.pallet_code AND
                mtt.storage_location = inv.str_location), 0)
            )
        WHERE item_code LIKE '%$item_code%' AND inv_on_hand > '0' AND whs_code != 'VIRTUAL';";
        log_message('debug', $sql);
        if($query = $this->db->query($sql)){
            log_message('info', " - allocated stock qty updated");
        }else{
            $error = $this->db->error();
        }
    }


    // - get rack list from pallet - //
    function get_rack_pallet($pallet){
        $builder = $this->db->table('dsinv002t');
        $result = $builder->distinct()
                ->select('str_location')
                ->where('pallet_code', $pallet)
                ->where('inv_on_hand > 0')
                ->get()
                ->getResultArray();
        return $result;
    }


}


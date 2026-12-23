<?php

namespace App\Controllers;

class PalletizingController extends BaseController
{
    // - palletizing main page - //
    public function index()
    {
        $data = [
            'nav' => 'Palletizing',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/palletizing_view', $data);
    }


    // - add item page - //
    public function add_item_page()
    {
        $data = [
            'nav' => 'Palletizing - Add Item',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/palletizing_add_view', $data);
    }


    // - add item scan page - //
    public function scan()
    {
        $data = [
            'nav' => 'Palletizing - Add Item - Scan',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/palletizing_scan_view', $data);
    }

    // - edit item page - //
    public function edit_item_page()
    {
        $data = [
                'nav' => 'Palletizing - Edit Item',
                'username' => session()->get('username'),
                'default_plant' => 'ID1A',
            ];

        return view('transaction/palletizing_edit_view', $data);
        /*
        $id = $this->request->getGet('id');
        $model = new \App\Models\WmsModel();
        $row = $model->open_tmp_pltz($id);
        if(count($row) > 0){
            log_message('debug', print_r($row, TRUE));
            $row = $model->open_tmp_pltz($id)[0];
            $data = [
                'nav' => 'Palletizing - Edit Item',
                'username' => session()->get('username'),
                'default_plant' => 'ID1A',
                'id' => $id,
                'item_code' => $row['item_code'],
                'item_desc' => $row['item_desc'],
                'lot_no' => $row['lot_no'],
                'qty_pcs' => $row['qty_pcs'],
                'packing_size' => $row['packing_size'],
                'total_qty' => $row['total_qty'],
                'packaging' => $row['packaging'],
            ];
            return view('transaction/palletizing_edit_view', $data);
        }else{
            
            return "- ITEM NOT FOUND -";
        }
        */

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        

        
    }


    // - search pallet code - //
    public function search_pallet(){
        $get = $this->request->getGet();
        $plant = $get['plant'];
        $search_text = $get['search'];

        // $item_code = $this->request->getGet('item_code');
        // echo $item_code;
        $model = new \App\Models\PalletModel();
        $result = $model->search_pallet($plant, $search_text);

        // print_r($result);
        
        // prepare data list response//
        $data_list = Array();
        foreach ($result as $row) {
            $pallet_code = $row['pallet_code'];
            $data = ["label" => "$pallet_code", "value" => "$pallet_code", "description" => "$pallet_code"];
            array_push($data_list, $data);
        }

        $response['status'] = "ok";
        $response['data'] = $data_list;

        // echo json_encode($response);
        return $this->response->setJSON($response);
    }


    // - search rack code - //
    public function search_rack(){
        $get = $this->request->getGet();
        $plant = $get['plant'];
        $search_text = $get['search'];

        // $item_code = $this->request->getGet('item_code');
        // echo $item_code;
        $model = new \App\Models\RackModel();
        $result = $model->search_rack($plant, $search_text);

        // print_r($result);
        
        // prepare data list response//
        $data_list = Array();
        foreach ($result as $row) {
            $rack_code = $row['rack_code'];
            $data = ["label" => "$rack_code", "value" => "$rack_code", "description" => "$rack_code"];
            array_push($data_list, $data);
        }

        $response['status'] = "ok";
        $response['data'] = $data_list;

        // echo json_encode($response);
        return $this->response->setJSON($response);
    }


    // - validate pallet api - //
    function check_pallet(){
        $pallet_code = $this->request->getGet('pallet');
        log_message('info', $pallet_code);
        // check pallet code //
        $model = new \App\Models\PalletModel();
        $pallet_valid = $model->validate_pallet($pallet_code);
        if($pallet_valid){
            $response['status'] = "ok";
        }else{
            $response['status'] = "error";
            $response['message'] = "Nomor pallet <b>$pallet_code</b> tidak ditemukan di sistem!";
        }
        return $this->response->setStatusCode(200)->setJSON($response);
    }


    // -- save palletizing item -- //
    public function save_item()
    {
        log_message('info', ' > saving temporary palletizing item');

        $item_data = Array();

        $item_code = $this->request->getGet('item_code');
        $item_desc = $this->request->getGet('item_desc');
        $lot_no = strtoupper(trim($this->request->getGet('lot_no')));
        $qty_pcs = $this->request->getGet('qty_pcs');
        $packaging = $this->request->getGet('packaging');
        $size = $this->request->getGet('size');
        $qty = $this->request->getGet('qty');
        $username = session()->get('username');

        $model = new \App\Models\WmsModel();
        $result = $model->pltz_save_item($item_code, $item_desc, $lot_no, $qty_pcs, $packaging, $size, $qty, $username);

        if($result){
            $response['status'] = "ok";
        }else{
            $response['status'] = "error";
        }
        
        return $this->response->setStatusCode(200)->setJSON($response);
    }


    // -- update modified palletizing item -- //
    public function update_item()
    {
        log_message('info', ' > updating temporary palletizing item');

        $item_data = Array();
        $id = $this->request->getGet('id');
        $item_code = $this->request->getGet('item_code');
        $item_desc = $this->request->getGet('item_desc');
        $lot_no = strtoupper(trim($this->request->getGet('lot_no')));
        $qty_pcs = $this->request->getGet('qty_pcs');
        $packaging = $this->request->getGet('packaging');
        $size = $this->request->getGet('size');
        $qty = $this->request->getGet('qty');
        $username = session()->get('username');

        $model = new \App\Models\WmsModel();
        $result = $model->pltz_update_item($id, $item_code, $item_desc, $lot_no, $qty_pcs, $packaging, $size, $qty, $username);

        if($result){
            $response['status'] = "ok";
        }else{
            $response['status'] = "error";
        }
        
        return $this->response->setStatusCode(200)->setJSON($response);
    }


    // -- delete temporary palletizing item -- //
    public function delete_item()
    {
        log_message('info', ' > deleting temporary palletizing item');
        $id = $this->request->getGet('id');
        $username = session()->get('username');

        $model = new \App\Models\WmsModel();
        $result = $model->pltz_delete_item($id, $username);

        if($result){
            $response['status'] = "ok";
        }else{
            $response['status'] = "error";
        }
        
        return $this->response->setStatusCode(200)->setJSON($response);
    }


    // - get temporary palletizing items list - //
    public function get_tmp_pltz()
    {
        log_message('info', ' > get temporary palletizing items list');

        $model = new \App\Models\WmsModel();
        $result = $model->get_tmp_pltz();
        
        return $this->response->setStatusCode(200)->setJSON($result);
    }


    // -- SAVE PALLETIZING DATA -- //
    public function save()
    {
        log_message('info', ' > saving palletizing data');

        $plant = $this->request->getGet('plant');
        $transaction = $this->request->getGet('transaction');
        $doc_no = $this->request->getGet('doc_no');
        $pallet = $this->request->getGet('pallet');
        $rack = $this->request->getGet('rack');
        // $item_code = $item_data['item_code'];
        // $item_desc = $item_data['item_desc'];
        // $lot_no = strtoupper(trim($item_data['lot_no']));
        // $qty = $item_data['total_qty'];
        $username = session()->get('username');
        $items_list = json_decode(json_decode($this->request->getGet('items_list')), TRUE);
        log_message('debug', print_r($items_list, TRUE));
        log_message('debug', " >>> ".count($items_list)." items found");
        

        // log_message('info', ' > get temporary palletizing items');
        // $model = new \App\Models\WmsModel();
        // $items_list = $model->get_tmp_pltz();
        // log_message('debug', print_r($items_list, TRUE));
        foreach ($items_list as $item_data) {
            # code...
            log_message('debug', print_r($item_data, TRUE));

            $plant = $this->request->getGet('plant');
            $transaction = $this->request->getGet('transaction');
            $doc_no = $this->request->getGet('doc_no');
            $pallet = $this->request->getGet('pallet');
            $rack = $this->request->getGet('rack');
            $item_code = $item_data['item_code'];
            $item_desc = $item_data['item_desc'];
            $lot_no = strtoupper(trim($item_data['lot_no']));
            $qty = $item_data['qty'];
            $username = session()->get('username');
            
            // insert / update stock table //
            $model = new \App\Models\StockModel();
            $query = $model->insert_stock($transaction, $doc_no, $item_code, $lot_no, $rack, $pallet, $qty, 0, $username);

            // delete inserted stock from palletizing list //
            // $model = new \App\Models\WmsModel();
            // $model->pltz_delete_item($item_data['id'], $item_data['username']);
        }
/*
            // check pallet code //
            $model = new \App\Models\PalletModel();
            $pallet_valid = $model->validate_pallet($pallet);
            if($pallet_valid){
                // check rack code //
                $model = new \App\Models\RackModel();
                $rack_valid = $model->validate_rack($rack);
                if($rack_valid){
                    // update stock table //
                    $model = new \App\Models\StockModel();
                    $query = $model->insert_stock($transaction, $doc_no, $item_code, $lot_no, $rack, $pallet, $qty, 0, $username);
                    $response['status'] = "ok";
                    
                }else{
                    // invalid rack code //
                    $response['status'] = "error";
                    $response['message'] = "Kode rack <b>$rack</b> tidak ditemukan di sistem!";
                }
            }else{
                // invalid pallet code //
                $response['status'] = "error";
                $response['message'] = "Nomor pallet <b>$pallet</b> tidak ditemukan di sistem!";
            }

        }
*/            
/*
        // clear temporary palletizing items //
        $model = new \App\Models\WmsModel();
        $model->pltz_clear_item($username);

        $item_data = Array();
*/
        $response = Array();
        $response['status'] = "ok";

/*
        $plant = $this->request->getGet('plant');
        $item_data['plant'] = $plant;
        $transaction = $this->request->getGet('transaction');
        $item_data['transaction'] = $transaction;
        $doc_no = $this->request->getGet('doc_no');
        $item_data['doc_no'] = $doc_no;
        $pallet = $this->request->getGet('pallet');
        $item_data['pallet'] = $plant;
        $rack = $this->request->getGet('rack');
        $item_data['rack'] = $rack;
        $item_code = $this->request->getGet('item_code');
        $item_data['item_code'] = $item_code;
        $item_desc = $this->request->getGet('item_desc');
        $item_data['item_desc'] = $item_desc;
        $lot_no = strtoupper(trim($this->request->getGet('lot_no')));
        // log_message('debug', $lot_no);
        $item_data['lot_no'] = $lot_no;
        $qty = $this->request->getGet('qty');
        $item_data['qty'] = $qty;
        $username = session()->get('username');
        $item_data['username'] = $username;

        // check pallet code //
        $model = new \App\Models\PalletModel();
        $pallet_valid = $model->validate_pallet($pallet);
        if($pallet_valid){
            // check rack code //
            $model = new \App\Models\RackModel();
            $rack_valid = $model->validate_rack($rack);
            if($rack_valid){
                // update stock table //
                $model = new \App\Models\StockModel();
                $query = $model->insert_stock($transaction, $doc_no, $item_code, $lot_no, $rack, $pallet, $qty, 0, $username);
                $response['status'] = "ok";

                // clear temporary palletizing items //
                $model = new \App\Models\WmsModel();
                $model->pltz_clear_item($username);
                
            }else{
                // invalid rack code //
                $response['status'] = "error";
                $response['message'] = "Kode rack <b>$rack</b> tidak ditemukan di sistem!";
            }
        }else{
            // invalid pallet code //
            $response['status'] = "error";
            $response['message'] = "Nomor pallet <b>$pallet</b> tidak ditemukan di sistem!";
        }

        // log_message('debug', print_r($item_data, TRUE));
        
*/        
        echo json_encode($response);

    }


    // -- SAVE PALLETIZING DATA FROM MOBILE -- //
    public function save_mobile()
    {
        log_message('info', ' > saving palletizing data from mobile device');

        $username = session()->get('username');
        $transaction = $this->request->getGet('transaction');
        $doc_no = trim($this->request->getGet('doc_no'));
        $pallet = trim($this->request->getGet('pallet'));
        $rack = trim($this->request->getGet('rack'));
        $items_list = $this->request->getGet('items_list');

        log_message('debug', print_r($this->request->getGet(), TRUE));

        foreach ($items_list as $item) {
            // print_r($item);
            
            $item_code = trim($item['item_code']);
            $lot_no = trim($item['lot_no']);
            log_message('debug', "lot_no: '$lot_no'");
            $qty = $item['total_qty'];

            // insert new stock data //
            $model = new \App\Models\StockModel();
            $query = $model->insert_stock($transaction, $doc_no, $item_code, $lot_no, $rack, $pallet, $qty, 0, $username);
        }
/*
        $item_data = Array();

        $plant = $this->request->getGet('plant');
        

        log_message('debug', print_r($item_data, TRUE));
*/
/*        
        // insert new stock data //
        $model = new \App\Models\StockModel();
        $query = $model->insert_stock($transaction, $doc_no, $item_code, $lot_no, $rack, $pallet, $qty, 0, $username);
*/
        $response['status'] = "ok";
        $response['message'] = "palletizing items saved";

        return $this->response->setJSON($response);

    }



    public function search()
    {
        $item_desc = $this->request->getGet('item_desc');
        // echo $item_desc;

        // search stock data //
        $model = new \App\Models\StockModel();
        $results = $model->stockSearch([
            'item_desc' => "%$item_desc%",
        ]);

        print_r($results);

        // build table data //
        $data = Array();
        foreach ($results as $row) {
            $line = Array();            
            array_push($line, $row['whs_code']);
            array_push($line, $row['item_code']);
            array_push($line, $row['item_desc']);
            array_push($line, $row['lot_no']);
            array_push($line, $row['str_location']);
            array_push($line, $row['pallet_code']);
            array_push($line, $row['inv_on_hand']);
            $actions = "";
            array_push($line, $actions);        
            array_push($data, $line);
        }
        $response['data'] = $data;

        echo json_encode($response);

        // print_r($results);

        // var_dump($results);
        
        // return view('products/search', ['results' => $results]);
    }

/*
    // - get stock detail - //
    public function get_stock_detail()
    {
        $data = [
            'nav' => 'Stock Detail',
            'username' => session()->get('username'),
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('stock_detail', $data);
    }
*/        
}

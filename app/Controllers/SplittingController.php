<?php

namespace App\Controllers;

class SplittingController extends BaseController
{
    // splitting main page //
    public function index()
    {
        $data = [
            'nav' => 'Splitting',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/splitting/splitting_main_view', $data);
    }


    // get rack items for pallet page //
    public function get_rack_pallet()
    {
        $data = [
            'nav' => 'Rack Items Pallet',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/splitting_rack_pallet_view', $data);
    }


    // choose rack page //
    public function choose_rack()
    {
        // get rack list from pallet //
        $pallet = $this->request->getGet('pallet');
        $model = new \App\Models\StockModel();
        $rack_list = array_column($model->get_rack_pallet($pallet), 'str_location');

        $data = [
            'nav' => 'Splitting > Choose Rack',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
            'rack_list' => $rack_list,
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/splitting/splitting_choose_rack_view', $data);
    }


    // choose items page //
    public function choose_items()
    {
        $rack = $this->request->getGet('rack');
        $data = [
            'nav' => 'Splitting > Choose Items',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
            'rack' => $rack,
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/splitting/splitting_choose_item_view', $data);
    }



    // splitting destination page //
    public function destination()
    {
        $data = [
            'nav' => 'Splitting Destination',
            'username' => session()->get('username'),
            'default_plant' => 'ID1A',
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('transaction/splitting/splitting_dest_view', $data);
    }


    // -- SAVE SPLITTING DATA -- //
    public function save()
    {
        // print_r($this->request->getGet('items_list'));

        log_message('info', ' > saving splitting data');
        log_message('debug', print_r($this->request->getGet('plant'), TRUE));
        log_message('debug', print_r($this->request->getGet('items_list'), TRUE));

        // $item_data = Array();
        $plant = $this->request->getGet('plant');
        $pallet_source = $this->request->getGet('pallet_source');
        $pallet_dest = $this->request->getGet('pallet_dest');

        // define the transcation type //
        if($pallet_source == $pallet_dest){
            $trans_type = "rack_to_rack";
        }else{
            $trans_type = "pallet_to_pallet";
        }
        $rack_source = $this->request->getGet('rack_source');
        $rack_dest = $this->request->getGet('rack_dest');
        $username = session()->get('username');

        // get items list //
        $items_list = json_decode($this->request->getGet('items_list'), TRUE);
        $model = new \App\Models\StockModel();
        foreach ($items_list as $item_data) {
            // parse stock data to move //
            $item_code = $item_data['item_code'];
            $lot_no = $item_data['lot_no'];
            $qty = ((float)$item_data['qty_available']);

            // move stock from one location to another //
            $model->move_stock($trans_type, $pallet_source, $pallet_dest, $rack_source, $rack_dest, $item_code, $lot_no, $qty, $username);
        }

        // $item_code = $this->request->getGet('item_code');
        // $lot_no = $this->request->getGet('lot_no');
        // $qty = $this->request->getGet('qty');
        

/*        
        $model = new \App\Models\StockModel();
        // get current stock qty //
        $current_stock = $model->get_current_stock($plant, $item_code, $lot_no, $rack_source, $pallet_source);

        log_message('debug', print_r($current_stock, TRUE));


        // move stock data //
        $model->splitting($pallet_source, $pallet_dest, $rack_source, $rack_dest, $item_code, $lot_no, $qty, $username);
*/

        if($model){
            $response['status'] = "ok";
            $response['message'] = "splitting data saved";
        }else{
            $response['status'] = "error";
        }


/*
        // check for destination rack code //
        log_message('info', " > checking destination rack code $rack_dest");
        $model = new \App\Models\MasterDataModel();
        $results = $model->check_rack($rack_dest);
        // if rack code valid //
        if(floatval($results['valid']) > 0){
            // log_message('debug', print_r($item_data, TRUE));
            log_message('info', " > get list of items inside pallet source $pallet");

            // get items inside pallet //
            $model = new \App\Models\StockModel();
            $results = $model->get_stock_detail("%%", "%%", "%%", "%%", "%%", "%$pallet%");

            // if items empty //
            if(count($results) > 0){
                // parse data row //
                $line = Array();
                foreach ($results as $row) {
                    $data = Array();
                    $data['plant'] = $row['whs_code'];
                    $data['item_code'] = $row['item_code'];
                    $data['item_desc'] = $row['item_desc'];
                    $data['lot_no'] = $row['lot_no'];
                    $data['rack'] = $row['str_location'];
                    $data['pallet'] = $row['pallet_code'];
                    $data['qty_on_hand'] = $row['inv_on_hand'];
                    $data['qty_allocated'] = $row['inv_allocated'];
                    $data['qty_available'] = $row['available_stock'];
                    array_push($line, $data);

                    // log_message('info', " > moving stock data");
                    // log_message('debug', print_r($data, TRUE));

                    // moving each stock //
                    $query = $model->move_stock($data['pallet'], $data['pallet'], $data['rack'], $rack_dest, $data['item_code'], $data['lot_no'], $data['qty_available'], $username);

                    if($query){
                        log_message('info', " - stock data moved ");
                    }
                }
                
                $response['status'] = "ok";
                $response['data'] = print_r($results, TRUE);
            }else{
                $response['status'] = "error";
                $response['message'] = "Cannot staging empty pallet!";
                log_message('info', " - pallet empty, stopped");
            }
        }else{
            log_message('info', " - rack code $rack_dest not found");
            $response['status'] = "error";
            $response['message'] = "Destination rack <strong>$rack_dest</strong> not found!";
        }

        

        // log_message('debug', print_r($results, true));
        // print_r($results);

        
*/
        
        return $this->response->setJSON($response);

    }


    // - check pallet code - //
    public function check_pallet_code(){
        $pallet = $this->request->getGet('pallet');
        log_message('info', " > checking pallet code $pallet");
        $model = new \App\Models\MasterDataModel();
        $results = $model->check_pallet($pallet);
        // if pallet code valid //
        if($results['valid']){
            $response['status'] = "ok";
            $response['message'] = "pallet code valid";
            log_message('info', " - pallet code $pallet valid");
        }else{
            $response['status'] = "error";
            $response['message'] = "pallet code not found";
            log_message('info', " - pallet code $pallet not found");
        }
        return $this->response->setJSON($response);
    }


    // - check rack code - //
    public function check_rack_code(){
        $rack = $this->request->getGet('rack');
        log_message('info', " > checking rack code $rack");
        $model = new \App\Models\MasterDataModel();
        $results = $model->check_rack($rack);
        // if pallet code valid //
        if($results['valid']){
            $response['status'] = "ok";
            $response['message'] = "rack code valid";
            log_message('info', " - rack code $rack valid");
        }else{
            $response['status'] = "error";
            $response['message'] = "rack code not found";
            log_message('info', " - rack code $rack not found");
        }
        return $this->response->setJSON($response);
    }


    // - get items inside pallet - //
    public function get_item_pallet(){
        $pallet = $this->request->getGet('pallet');
        $line = Array();
        if(strlen($pallet) > 0){
            log_message('info', " > get item from pallet $pallet");

            // search available stock data //
            $model = new \App\Models\StockModel();
            // $results = $model->get_stock_detail("%%", "%%", "%%", "%%", "%%", "$pallet");
            $results = $model->get_available_stock_detail("%%", "%%", "%%", "%%", "%%", $pallet);

            // log_message('debug', print_r($results, true));
            // print_r($results);

            // parse data row //
            $id = 1;
            foreach ($results as $row) {
                $data = Array();
                $data['id'] = strval($id);
                $data['plant'] = $row['whs_code'];
                $data['item_code'] = $row['item_code'];
                $data['item_desc'] = $row['item_desc'];
                $data['lot_no'] = $row['lot_no'];
                $data['rack'] = $row['str_location'];
                $data['pallet'] = $row['pallet_code'];
                $data['qty_on_hand'] = $row['inv_on_hand'];
                $data['qty_allocated'] = $row['inv_allocated'];
                $data['qty_available'] = $row['available_stock'];
                array_push($line, $data);
                $id++;
            }
            // print_r($line);
            $response['status'] = "ok";
            $response['data'] = $line;
        }else{
            // empty pallet code //
            $response['status'] = "error";
            $response['data'] = Array();
        }
        

        // return $this->response->setJSON($response);
        return $this->response->setJSON($line);

    }
    
    // - get items inside pallet - //
    public function get_item_pallet2(){
        $pallet = $this->request->getGet('pallet');
        if(strlen($pallet) > 0){
            log_message('info', " > get item from pallet $pallet");

            // search stock data //
            $model = new \App\Models\StockModel();
            $results = $model->get_stock_detail("%%", "%%", "%%", "%%", "%%", "$pallet");

            // log_message('debug', print_r($results, true));
            // print_r($results);

            // parse data row //
            $line = Array();
            foreach ($results as $row) {
                $data = Array();
                $data['plant'] = $row['whs_code'];
                $data['item_code'] = $row['item_code'];
                $data['item_desc'] = $row['item_desc'];
                $data['lot_no'] = $row['lot_no'];
                $data['rack'] = $row['str_location'];
                $data['pallet'] = $row['pallet_code'];
                $data['qty_on_hand'] = $row['inv_on_hand'];
                $data['qty_allocated'] = $row['inv_allocated'];
                $data['qty_available'] = $row['available_stock'];
                array_push($line, $data);
            }
            // print_r($line);
            $response['status'] = "ok";
            $response['data'] = $line;
        }else{
            // empty pallet code //
            $response['status'] = "error";
            $response['data'] = Array();
        }
        

        return $this->response->setJSON($response);

    }





    // - get rack list from pallet API - //
    public function get_rack_pallet_api(){
        $pallet = $this->request->getGet('pallet');
        log_message('info', " > get rack list from pallet $pallet");
        $model = new \App\Models\StockModel();
        $rack_list = array_column($model->get_rack_pallet($pallet), 'str_location');
        
        // check for stock inside pallet //
        if(count($rack_list) > 0){
            $response['status'] = "ok";
            $response['message'] = "found stock inside pallet";
            $response['rack_count'] = count($rack_list);
            $response['data'] = $rack_list;

            // if stock found on multiple locations //
            if(count($rack_list) > 1){
                $response['status'] = "ok";
                $response['message'] = "multiple rack locations found inside pallet";
                $response['data'] = $rack_list;
            }
        }else{
            // no stock found inside pallet //
            $response['status'] = "error";
            $response['message'] = "no stock found inside pallet";
        }
        return $this->response->setJSON($response);
        
    }

}

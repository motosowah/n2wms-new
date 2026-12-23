<?php

namespace App\Controllers;

class ApiController extends BaseController
{
    public function index()
    {
        $data = [
            'nav' => 'Stock Detail',
            'username' => session()->get('username'),
        ];

        // authentication required //
        if (!session()->get('isLoggedIn')) {
            // return redirect()->to('/login');
            // Returns a 401 response with a custom message
            return ('You must be logged in to access this resource.');
        }

        echo " > API index";

        // return view('stock_detail', $data);
        
    }


    // get stock detail //
    public function stock_detail()
    {

        // log_message('error', 'Something went wrong.');
        // log_message('debug', 'This is a debug message.');
        // log_message('info', 'Informational message.');

        log_message('info', ' > parsing stock table data');

        $plant = $this->request->getGet('plant');
        $item_code = $this->request->getGet('item_code');
        $item_desc = $this->request->getGet('item_desc');
        $lot_no = $this->request->getGet('lot_no');
        $rack = $this->request->getGet('rack');
        $pallet = $this->request->getGet('pallet');

        // search stock data //
        $model = new \App\Models\StockModel();
        $results = $model->stock_detail_model($plant, $item_code, "%$item_desc%", $lot_no, $rack, $pallet);

        // parse data row //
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
            array_push($line, $row['inv_allocated']);
            array_push($line, $row['available_stock']);
            $actions = "";
            array_push($line, $actions);        
            array_push($data, $line);
        }
        $response['data'] = $data;

        echo json_encode($response);

    }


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


    // - parse barcode scan data - //
    function barcode_scan(){
        $response = Array();
        $scan = $this->request->getGet('data');
        $scan = trim($scan);
        $scan = trim($scan, "\x1D");  // clean GS1 chars //
        // echo strlen($scan)." chars length";

        // validate raw barcode length //
        $length = strlen($scan);
        if ($length == 98){
            // separate GS1 datamatrix parts //
            $parts = explode(chr(29), $scan);
            // extract item code //
            $group0 = $parts[0];
            $item_code = substr($group0, 19);
            $response['item_code'] = $item_code;
            
            // - get item description from item master table - //
            $model = new \App\Models\WmsModel();
            $row = $model->db->table('_item_master')
                ->where('item_code', $item_code)
                ->get()
                ->getRowArray();
            
            // if item code valid //
            if($row){
                $response['status'] = "ok";
                $response['item_code'] = $item_code;
                $response['item_desc'] = $row['item_desc'];
                // extract lot number //
                $group2 = $parts[2];
                $lot_no = substr($group2, 2);
                $response['lot_no'] = $lot_no;
                
                // extract packing size //
                $group3 = $parts[3];
                $size = substr($group3, 7);
                $response['size'] = floatval($size);
            }else{
                $response['status'] = "error";
                $response['message'] = "item code $item_code not found";
            }

        }else{
            // invalid barcode length //
            log_message('error', " > invalid barcode length ($length chars)");
            $response['status'] = "error";
            $response['message'] = "invalid barcode";
        }

        
        

        return $this->response->setJSON($response);
    }
}

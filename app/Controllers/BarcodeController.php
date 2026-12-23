<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class BarcodeController extends BaseController
{
    public function index()
    {
        //
    }


    // - extract scanned barcode - //
    function scan(){
        $response = Array();
        $scan = $this->request->getGet('scan');
        $scan = trim($scan);
        log_message('debug', " >> raw barcode value $scan");
        log_message('debug', strlen($scan)." chars length");
        log_message('info', " -- standard TOYOINK datamatrix barcode detected --");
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
            log_message('info', " > item code [$item_code]");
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

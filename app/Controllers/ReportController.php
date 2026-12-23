<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class ReportController extends BaseController
{
    public function index()
    {
        //
    }


    // palletizing report view //
    public function palletizing(){
        // set default date //
        $cur_month = date("Y-m-");
        $default_date_from = $cur_month."01";
        $default_date_to = date("Y-")."12-31";
        $data = [
            'nav' => 'Palletizing Report',
            'username' => session()->get('username'),
            'cur_month' => $cur_month,
            'default_date_from' => $default_date_from,
            'default_date_to' => $default_date_to,
        ];

        
        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('report/palletizing_report_view', $data); // automatically uses the layout
    }


    // movement report view //
    public function movement(){
        // set default date //
        $cur_month = date("Y-m-");
        $default_date_from = $cur_month."01";
        $default_date_to = date("Y-")."12-31";
        $data = [
            'nav' => 'Movement Report',
            'username' => session()->get('username'),
            'cur_month' => $cur_month,
            'default_date_from' => $default_date_from,
            'default_date_to' => $default_date_to,
        ];

        
        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('report/movement_report_view', $data); // automatically uses the layout
    }


    // outbound report view //
    public function outbound(){
        // set default date //
        $cur_month = date("Y-m-");
        $default_date_from = $cur_month."01";
        $default_date_to = date("Y-")."12-31";
        $data = [
            'nav' => 'Outbound Report',
            'username' => session()->get('username'),
            'cur_month' => $cur_month,
            'default_date_from' => $default_date_from,
            'default_date_to' => $default_date_to,
        ];

        
        // authentication required //
        if (!session()->get('isLoggedIn')) {
            return redirect()->to('/login');
        }

        return view('report/outbound_report_view', $data); // automatically uses the layout
    }


    // - get palletizing report data - //
    public function get_palletizing_report()
    {

        log_message('info', ' > parsing palletizing data table');
        // get search parameter //
        $date_from = $this->request->getGet('date_from');
        $date_to = $this->request->getGet('date_to');
        $item_code = $this->request->getGet('item_code');
        $item_desc = $this->request->getGet('item_desc');
        $lot_no = $this->request->getGet('lot_no');
        $rack = $this->request->getGet('rack');
        $pallet = $this->request->getGet('pallet');
        $username = $this->request->getGet('username');
        
        // search palletizing data //
        $model = new \App\Models\ReportModel();
        $results = $model->get_palletizing_data($date_from, $date_to, $item_code, $item_desc, $lot_no, $rack, $pallet, $username);

        // parse data row //
        $data = Array();
        foreach ($results as $row) {
            $line = Array();          
              
            array_push($line, $row['id']);
            array_push($line, $row['trans_type']);
            array_push($line, $row['doc_number']);
            array_push($line, $row['item_code']);
            array_push($line, $row['item_desc']);
            array_push($line, $row['lot_no']);
            array_push($line, $row['rack']);
            array_push($line, $row['pallet']);
            array_push($line, $row['qty']);
            array_push($line, $row['username']);
            // convert datetime format //
            $formattedDate = date('Y-m-d H:i:s', strtotime($row['created_date']));
            array_push($line, $formattedDate);   
            array_push($data, $line);
            
        }
        $response['data'] = $data;

        echo json_encode($response);

    }


    // - get movement report data - //
    public function get_movement_report()
    {

        log_message('info', ' > parsing movement data table');
        // get search parameter //
        $date_from = $this->request->getGet('date_from');
        $date_to = $this->request->getGet('date_to');
        $item_code = $this->request->getGet('item_code');
        $item_desc = $this->request->getGet('item_desc');
        $lot_no = $this->request->getGet('lot_no');
        $rack_source = $this->request->getGet('rack_source');
        $rack_dest = $this->request->getGet('rack_dest');
        $pallet_source = $this->request->getGet('pallet_source');
        $pallet_dest = $this->request->getGet('pallet_dest');
        $username = $this->request->getGet('username');
        
        // search movement data //
        $model = new \App\Models\ReportModel();
        $results = $model->get_movement_data($date_from, $date_to, $item_code, $item_desc, $lot_no, $rack_source, $rack_dest, $pallet_source, $pallet_dest, $username);

        // parse data row //
        $data = Array();
        foreach ($results as $row) {
            $line = Array();          
              
            array_push($line, $row['id']);
            array_push($line, $row['trans_type']);
            array_push($line, $row['item_code']);
            array_push($line, $row['item_desc']);
            array_push($line, $row['lot_no']);
            array_push($line, $row['rack_source']);
            array_push($line, $row['rack_dest']);
            array_push($line, $row['pallet_source']);
            array_push($line, $row['pallet_dest']);
            array_push($line, $row['qty']);
            array_push($line, $row['username']);
            // convert datetime format //
            $formattedDate = date('Y-m-d H:i:s', strtotime($row['created_date']));
            array_push($line, $formattedDate);   
            array_push($data, $line);
            
        }
        $response['data'] = $data;

        echo json_encode($response);

    }


    // - get outbound report data - //
    public function get_outbound_report()
    {

        log_message('info', ' > parsing outbound report data table');
        // get search parameter //
        $date_from = $this->request->getGet('date_from');
        $date_to = $this->request->getGet('date_to');
        $item_code = $this->request->getGet('item_code');
        $item_desc = $this->request->getGet('item_desc');
        $lot_no = $this->request->getGet('lot_no');
        $rack = $this->request->getGet('rack');
        $pallet = $this->request->getGet('pallet');
        
        // search outbound report data //
        $model = new \App\Models\ReportModel();
        $results = $model->get_outbound_report($date_from, $date_to, $item_code, $item_desc, $lot_no);

        // parse data row //
        $data = Array();
        foreach ($results as $row) {
            $line = Array();          
              
            array_push($line, $row['id']);
            array_push($line, $row['trans_type']);
            array_push($line, $row['doc_number']);
            array_push($line, $row['item_code']);
            array_push($line, $row['item_desc']);
            array_push($line, $row['lot_no']);
            array_push($line, $row['rack']);
            array_push($line, $row['pallet']);
            array_push($line, $row['qty']);
            array_push($line, $row['username']);
            // convert datetime format //
            $formattedDate = date('Y-m-d H:i:s', strtotime($row['created_date']));
            array_push($line, $formattedDate);   
            array_push($data, $line);
            
        }
        $response['data'] = $data;

        echo json_encode($response);

    }
}

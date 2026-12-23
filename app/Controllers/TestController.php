<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class TestController extends BaseController
{
    public function index()
    {
        //
        echo "<h3>Test Controller</h3>";
        return true;
    }


    // api test //
    public function api_test(){

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'API test success'
        ]);

    }


    // create new item //
    public function store_item()
    {
        //
        // print_r($_GET);

        echo "store_item controller";
        $item_code = $this->request->getGet('item_code');
        $item_name = $this->request->getGet('item_name');

        $testItemModel = new \App\Models\TestItemModel();

        $data = [
            'item_code' => $item_code,
            'item_name' => $item_name
        ];

        $testItemModel->insert($data);


        return $this->response->setJSON([
            'status' => 'success',
            'code' => $item_code,
            'name' => $item_name
        ]);
    }
}

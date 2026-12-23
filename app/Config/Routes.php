<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Dashboard::index');
$routes->get('/dashboard', 'Dashboard::index');

// item master //
$routes->get('/item', 'ItemController::index');

$routes->get('/item/get_item_desc/(:segment)', 'ItemController::get_item_desc/$1');   // get item description from item code //



$routes->get('/search_pallet', 'PalletizingController::search_pallet');   // search pallet for palletizing //
$routes->get('/search_rack', 'PalletizingController::search_rack');   // search rack for palletizing //

$routes->get('/barcode/scan', 'BarcodeController::scan');   // scan barcode //

// master data //
$routes->get('/master', 'MasterDataController::index');
$routes->get('/master/search_pallet', 'MasterDataController::search_pallet');   // search pallet //
$routes->get('/master/search_rack', 'MasterDataController::search_rack');   // search rack //
$routes->get('/master/search_item', 'MasterDataController::search_item');   // search item //
$routes->get('/master/get_item_desc', 'MasterDataController::get_item_desc');   // get item description from item code //
$routes->get('/master/check_pallet_code', 'MasterDataController::check_pallet_code');
$routes->get('/master/check_rack_code', 'MasterDataController::check_rack_code');


// - REPORT - //
$routes->get('/report/palletizing', 'ReportController::palletizing');   // palletizing report page //
$routes->get('/report/movement', 'ReportController::movement');   // movement report page //
$routes->get('/report/outbound', 'ReportController::outbound');   // outbound report page //
$routes->get('/report/get_palletizing_report', 'ReportController::get_palletizing_report');     // get palletizing report data //
$routes->get('/report/get_movement_report', 'ReportController::get_movement_report');     // get movement report data //
$routes->get('/report/get_outbound_report', 'ReportController::get_outbound_report');     // get outbound report data //


// delivery //
$routes->get('/delivery', 'DeliveryController::index');
$routes->get('/delivery/get_sap_data', 'DeliveryController::get_sap_data');
$routes->get('/delivery/get_generate', 'DeliveryController::get_generate');
$routes->get('/delivery/get_on_process', 'DeliveryController::get_on_process');
$routes->get('/delivery/delete_on_process/(:segment)', 'DeliveryController::delete_on_process/$1');
$routes->get('/delivery/process_picking/(:segment)', 'DeliveryController::process_picking/$1');
$routes->get('/delivery/open_picking/(:segment)', 'DeliveryController::open_picking/$1');
$routes->get('/delivery/save_picking', 'DeliveryController::save_picking');
$routes->get('/delivery/get_finished', 'DeliveryController::get_finished');
$routes->get('/delivery/get_balance', 'DeliveryController::get_balance');
$routes->get('/delivery/generate', 'DeliveryController::generate');
$routes->get('/delivery/generate/(:segment)', 'DeliveryController::generate/$1');
$routes->get('/delivery/test', 'DeliveryController::test');
// $routes->get('item/get/(:segment)', 'Item::get/$1');
$routes->post('/delivery/create_delivery', 'DeliveryController::create_delivery');
$routes->get('/delivery/delete_sap/(:segment)', 'DeliveryController::delete_sap/$1');   // delete delivery sap data 


// palletizing main page //
$routes->get('/palletizing', 'PalletizingController::index');
// palletizing add item page //
$routes->get('/palletizing/add', 'PalletizingController::add_item_page');
// palletizing edit item page //
$routes->get('/palletizing/edit_item', 'PalletizingController::edit_item_page');
// palletizing add item scan barcode page //
$routes->get('/palletizing/scan', 'PalletizingController::scan');

// palletizing check pallet api //
$routes->get('/palletizing/check_pallet', 'PalletizingController::check_pallet');
// palletizing save new temporary items api //
$routes->get('/palletizing/save_item', 'PalletizingController::save_item');
// palletizing update temporary items api //
$routes->get('/palletizing/update_item', 'PalletizingController::update_item');
// palletizing delete temporary item api //
$routes->get('/palletizing/delete_item', 'PalletizingController::delete_item');
// palletizing get temporary items list api //
$routes->get('/palletizing/get_tmp_pltz', 'PalletizingController::get_tmp_pltz');
// save palletizing items api //
$routes->get('/palletizing/save', 'PalletizingController::save');

$routes->get('/palletizing/save_mobile', 'PalletizingController::save_mobile'); // save palletizing from mobile device //


// - STAGING - //
$routes->get('/staging', 'StagingController::index');
$routes->get('/staging/get_item_pallet', 'StagingController::get_item_pallet');
$routes->get('/staging/check_pallet_code', 'StagingController::check_pallet_code');
$routes->get('/staging/check_rack_code', 'StagingController::check_rack_code');
$routes->get('/staging/save', 'StagingController::save');


// - SPLITTING - //
// main page //
$routes->get('/splitting', 'SplittingController::index');
// destination page //
$routes->get('/splitting/dest', 'SplittingController::destination');
// choose rack page //
$routes->get('/splitting/choose_rack', 'SplittingController::choose_rack');
// choose items //
$routes->get('/splitting/choose_items', 'SplittingController::choose_items');
$routes->get('/splitting/get_item_pallet', 'SplittingController::get_item_pallet');
$routes->get('/splitting/check_pallet_code', 'SplittingController::check_pallet_code');
$routes->get('/splitting/check_rack_code', 'SplittingController::check_rack_code');
// get rack list from pallet stock //
$routes->get('/splitting/get_rack_pallet_api', 'SplittingController::get_rack_pallet_api'); 
// save splitting data //
$routes->get('/splitting/save', 'SplittingController::save');

$routes->get('/stock-detail', 'StockController::index');
$routes->get('/stock/get_stock_detail', 'StockController::get_stock_detail');
// $routes->get('/stock-detail/search', 'Stock::search');


// - mobile interface - //
$routes->get('/mobile', 'MobileController::index');
$routes->get('/mobile/barcode', 'MobileController::barcode');   // scan barcode //
// palletizing page //
$routes->get('/mobile/palletizing', 'MobileController::palletizing');
// staging page //
$routes->get('/mobile/staging', 'MobileController::staging');
// splitting page //
$routes->get('/mobile/splitting', 'MobileController::splitting');
$routes->get('/mobile/split_target', 'MobileController::split_target');   // split into target //

$routes->get('/mobile/add_item', 'MobileController::add_item');
$routes->get('/mobile/add_temp_pltz', 'MobileController::add_temp_pltz');   // insert temporary palletizing item //
$routes->get('/mobile/get_temp_pltz', 'MobileController::get_temp_pltz');   // get list of temporary palletizing item //
$routes->get('/mobile/edit_temp_pltz', 'MobileController::edit_temp_pltz');   // open temporary palletizing item for editing //
$routes->get('/mobile/save_temp_pltz', 'MobileController::save_temp_pltz');   // save modified temporary palletizing item //
$routes->get('/mobile/clear_temp_pltz', 'MobileController::clear_temp_pltz');   // clear temporary palletizing item //
$routes->get('/mobile/delete_temp_pltz', 'MobileController::delete_temp_pltz');   // delete temporary palletizing item //
$routes->get('/mobile/search_pallet', 'MobileController::search_pallet');   // search pallet code for autocomplete //
$routes->get('/mobile/search_rack', 'MobileController::search_rack');   // search rack code for autocomplete //
$routes->get('/mobile/validate_pallet/(:segment)', 'MobileController::validate_pallet/$1');   // validate pallet code //
$routes->get('/mobile/validate_rack/(:segment)', 'MobileController::validate_rack/$1');   // validate rack code //
$routes->get('/mobile/search_item', 'MobileController::search_item');   // search item for autocomplete //
$routes->get('/mobile/get_pallet_items/(:segment)', 'MobileController::get_pallet_items/$1');   // get items inside pallet //
$routes->get('/mobile/get_pallet_items_split/(:segment)', 'MobileController::get_pallet_items_split/$1');   // get items inside pallet for splitting //


// auth system //
$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::doLogin');
$routes->get('/logout', 'Auth::logout');

// database api //
$routes->get('/api', 'ApiController::index');
$routes->get('/api/stock-detail', 'ApiController::stock_detail');
$routes->get('/api/barcode/scan', 'ApiController::barcode_scan');   // scan barcode //

// sandbox page //
$routes->get('/sb', 'SbController::index');
$routes->get('/sb/text_editor', 'SbController::text_editor');
$routes->post('/sb/save_text', 'SbController::save_text');
$routes->get('/sb/barcode_test', 'SbController::barcode_test');
$routes->get('/sb/barcode_test_ajax', 'SbController::barcode_test_ajax');
$routes->get('/sb/model_test', 'SbController::model_test');
$routes->get('/sb/list_users', 'SbController::list_users');
$routes->get('/sb/update_stock', 'SbController::update_stock');

// test controller //
$routes->get('/test', 'TestController::index');
$routes->get('/test/store_item', 'TestController::store_item');
// $routes->post('/test/store_item', 'TestController::store_item');
$routes->options('test/store_item', 'TestController::store_item'); // for CORS preflight
$routes->get('/test/api', 'TestController::api_test');
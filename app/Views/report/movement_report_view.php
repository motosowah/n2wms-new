<?= $this->extend('layouts/n2wms_layout') ?>

<?= $this->section('title') ?>
Movement Report - N2WMS New | Warehouse Management System
<?= $this->endSection() ?>


<!-- page content start -->
<?= $this->section('content') ?>

<style>
.table-overlay{
    display: none;
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(255,255,255,0.7);
    z-index: 1000;

    display: flex;
    justify-content: center;
    align-items: center;

    font-size: 20px;
    color: #333;
}

/* invalid entry message */
.invalid-feedback{
    display: none;
}
</style>

<div class="card">
  <div class="card-body">
    <div class="row gx-1">
        <div class="row g-1">
            <div class="col-2">
                <label for="date_from" class="form-label">Date From</label>
                <input type="date" class="datepicker form-control" id="date_from" placeholder="Date From" value="<?= $default_date_from ?>">
                <div class="invalid-feedback" id="invalid_date_from_sap_data">Please Enter Date From</div>
            </div>
            <div class="col-2">
                <label for="date_to" class="form-label">Date To</label>
                <input type="date" class="form-control" id="date_to" placeholder="Date To" value="<?= $default_date_to ?>">
                <div class="invalid-feedback" id="invalid_date_to_sap_data">Please Enter Date To</div>
            </div>
            <div class="col-2">
                <label for="item_code" class="form-label">Item Code</label>
                <input type="text" class="form-control" id="item_code" placeholder="Item Code">
            </div>
            <div class="col">
                <label for="item_desc" class="form-label">Item Description</label>
                <input type="text" class="form-control" id="item_desc" placeholder="Item Description">
            </div>
            <div class="col">
                <label for="lot_no" class="form-label">Lot Number</label>
                <input type="text" class="form-control" id="lot_no" placeholder="Lot Number">
            </div>
        </div>

        <div class="row g-1 align-items-end">
            <div class="col">
                <label for="rack_source" class="form-label">Rack Source</label>
                <input type="text" class="form-control" id="rack_source" placeholder="Rack Source">
            </div>
            <div class="col">
                <label for="rack_dest" class="form-label">Rack Destination</label>
                <input type="text" class="form-control" id="rack_dest" placeholder="Rack Destination">
            </div>
            <div class="col">
                <label for="pallet_source" class="form-label">Pallet Source</label>
                <input type="text" class="form-control" id="pallet_source" placeholder="Pallet Source">
            </div>
            <div class="col">
                <label for="pallet_dest" class="form-label">Pallet Destination</label>
                <input type="text" class="form-control" id="pallet_dest" placeholder="Pallet Destination">
            </div>
            <div class="col">
                <label for="username" class="form-label">User Name</label>
                <input type="text" class="form-control" id="username" placeholder="User Name">
            </div>
            <div class="col">
                <button id="btn_search" class="btn btn-primary">Search</button>
            </div>
            <div class="col">
                <div class="spinner-border text-primary" role="status" id="loading">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
        </div>

    </div>
  </div>

    <hr/>
    <div id="table-container" style="position: relative;">
        <div id="table_movement_report_overlay" class="table-overlay">
            Loading...
        </div>
        <table id="table_movement_report" class='table table-striped nowrap' width="100%">
        <thead>
        <tr>
            <th>ID</th>
            <th>Transaction</th>
            <th>Item Code</th>
            <th>Item Description</th>
            <th>Lot Number</th>
            <th>Rack Source</th>
            <th>Rack Destination</th>
            <th>Pallet Source</th>
            <th>Pallet Destination</th>
            <th>Qty</th>
            <th>User Name</th>
            <th>Time</th>
        </tr>
        </thead>
        <tbody></tbody>
    </table>
    </div>
    <hr/>
</div>


<script>
$(document).ready(function() {

    // activate datatable //
    var table = $('#table_movement_report').DataTable( {
        ajax: {
            url: '/report/get_movement_report',
            "data": function(d) {
                // get search input parameter //
                var date_from = $('#date_from').val();
                var date_to = $('#date_to').val();
                var item_code = $('#item_code').val();
                var item_desc = $('#item_desc').val();
                var lot_no = $('#lot_no').val();
                var rack_source = $('#rack_source').val();
                var rack_dest = $('#rack_dest').val();
                var pallet_source = $('#pallet_source').val();
                var pallet_dest = $('#pallet_dest').val();
                var username = $('#username').val();

                d.date_from = date_from;
                d.date_to = date_to;
                d.item_code = item_code;
                d.item_desc = item_desc;
                d.lot_no = lot_no;
                d.rack_source = rack_source;
                d.rack_dest = rack_dest;
                d.pallet_source = pallet_source;
                d.pallet_dest = pallet_dest;
                d.username = username;

            },
            beforeSend: function () {
                console.log("> fetching ajax data");
                $("#loading").show().css("display", "inline-block"); // Show loading animation
                $("#table_movement_report_overlay").show(); // display table overlay //
                miniLoading(true);
            },
            complete: function () {
                $("#loading").hide(); // Hide loading animation
                $("#table_movement_report_overlay").hide(); // display table overlay //
                miniLoading(false);
            },
            error: function(xhr, status, error) {
                console.log("Invalid server response!\n" + status);
                console.error('AJAX status:', status); // e.g. "timeout", "error", "abort", "parsererror"
                console.error('HTTP status code:', xhr.status); // e.g. 502, 0, 404
                console.error('Server Error:', error);
                console.error('Invalid server response:', xhr.responseText);
                Swal.fire({
                    icon: "error",
                    text: "Server response error! (get_movement_report)",
                    footer: "- Please check error logs!"
                });
            },
        },
        scrollX: true,
        "columnDefs": [
            {
                "targets": [9],
                "createdCell": function(td, cellData, rowData, row, col) {
                    // Format the number with thousand separators and 2 decimal places
                    var formattedValue = Number(cellData).toLocaleString('en-US', { 
                        minimumFractionDigits: 3, 
                        maximumFractionDigits: 3 
                    });
                    
                    // Set the formatted value in the cell
                    $(td).text(formattedValue);
                },
                "className": 'dt-right' // Align the column to the right
            }
        ],
        dom: 'Bfrtip',
        "iDisplayLength": 25,
        // fixedHeader: true,
        responsive: true,
        "order": [[0, 'desc']], // Default sorting by first column (index 0) in ascending order
        buttons: [
            'copy',
            {
                extend: 'excel',
                title: ''
            }
        ]
    } );

    // on search button clicked //
    $('#btn_search').click(function(){
        // reload table data //
        table.ajax.reload(null, false);

    })    

    // - on input enter key - //
    $('.form-control').on('keydown', function (e) {
        if (e.key === 'Enter' || e.keyCode === 13) {
            // Your code here
            e.preventDefault(); // Optional: prevents form submission if it's in a form
            $('#btn_search').click();
        }
    });
});


// toggle sap stock upload form //
function toggle_wms_stock_upload(){
    $('#upload_wms_stock_container').toggle();
}

// - preview sap stock data text - //
function preview_wms_stock(){
    // get text data //
    var text_data_val = $('#text_wms_stock_data').val();
    // console.log(text_data_val);
    if(text_data_val.length > 0){
        $('.loading').show();
        $('#btn_preview').disable();
        $('#progress-text').html("Checking ...");
        var ajax = $.ajax({
                url: baseUrl + '/api?cmd=preview_wms_stock',
                // url: "./api/master-api.php?cmd=preview_wms_stock",
                method: "POST",
                data: {
                    // cmd: "wms_stock_preview",
                    text_data: text_data_val
                },
                beforeSend: function () {
                    $("#preview_loading").show().css("display", "inline-block"); // Show loading animation
                    // $("#table_container").hide(); // hide the table
                },
                complete: function () {
                    $("#preview_loading").hide(); // Hide loading animation
                    // $("#table_container").show(); // show the table
                }
            });
        
        ajax.done(function(msg){
            $('.loading').hide();
            // console.log(msg);
            try {
                // var response = JSON.parse(msg);
                var response = msg;
                // hide text data editor //
                $('#text_wms_stock_data').hide();
                // data valid //
                if(response['status'] == 'ok'){
                    // display output preview //
                    $('#sap_stock_upload_preview_output').html(response['data']);
                    // enable upload button //
                    $('#btn_upload').prop("disabled", false);
                    $('#btn_preview').prop("disabled", true);
                }else{
                    // data invalid //
                    // alert(response['message']);
                    $('#sap_stock_upload_preview_output').html(response['message']);
                    // disable button //
                    $('#btn_upload').prop("disabled", true);
                    $('#btn_preview').prop("disabled", true);
                }
            } catch (error) {
                alert(error);
                console.error(error);
            }
            
            // alert(msg);
            
        });

        ajax.fail(function(err){
            console.log(err);
            $('.loading').hide();
            alert("Invalid server response!");
            display_error("Invalid server response!<hr/>" + err.responseText);
        });
        
    }else{
        alert("Text data cannot be empty");
    }
    
}

// - upload sap stock data text - //
function upload_wms_stock(){
    if(confirm("Are you sure to upload this data?")){
        // get text data //
        var text_data_val = $('#text_wms_stock_data').val();
        // console.log(text_data_val);
        if(text_data_val.length > 0){
            $('.loading').show();
            $('#progress-text').html("Uploading ...");
            $('#btn_upload').disable();
            var ajax = $.ajax({
                // url: "./api/master-api.php?cmd=upload_wms_stock",
                    url: baseUrl + '/api?cmd=upload_wms_stock',
                    method: "POST",
                    data: {
                        text_data: text_data_val
                    },
                    beforeSend: function () {
                        $("#upload_loading").show().css("display", "inline-block"); // Show loading animation
                        // $("#table_container").hide(); // hide the table
                    },
                    complete: function () {
                        $("#upload_loading").hide(); // Hide loading animation
                        // $("#table_container").show(); // show the table
                    }
                });
            
            ajax.done(function(msg){
                $('.loading').hide();
                $('#btn_upload').enable();
                // console.log(msg);
                try {
                    // var response = JSON.parse(msg);
                    var response = msg;
                    // data valid //
                    if(response['status'] == 'ok'){
                        // display output preview //
                        $('#sap_stock_upload_preview_output').html(response['message']);
                        alert(response['message']);
                        location.reload();
                    }else{
                        // data invalid //
                        $('#sap_stock_upload_preview_output').html(response['message']);
                        alert(response['message']);
                    }
                } catch (error) { 
                    alert(error);
                    console.error(msg);
                    console.error(error);
                    display_error(error);
                }

            });

            ajax.fail(function(err){
                console.log(err);
                $('.loading').hide();
                $('#btn_upload').enable();
                alert("Invalid server response!");
                display_error("Invalid server response!<hr/>" + err.responseText);
            });
            
        }else{
            alert("Text data cannot be empty");
        }
    }
    
}
</script>

<?= $this->endSection() ?>
<!-- page content end -->
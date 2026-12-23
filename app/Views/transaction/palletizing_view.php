<?= $this->extend('layouts/n2wms_layout') ?>

<?= $this->section('title') ?>
Palletizing - N2WMS New | Warehouse Management System
<?= $this->endSection() ?>


<!-- page content start -->
<?= $this->section('content') ?>

<style>

/* invalid entry message */
.invalid-feedback{
    display: none;
}

.spinner-border{
    display: none;
}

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
</style>

<!-- Scan Barcode Modal -->
<div class="modal fade" id="scanModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel">Scan Barcode / QR Code</h5>
      </div>
      <div class="modal-body">
        <input type="text" class="form-control" id="input_barcode" placeholder="Scan Barcode / QR Code" value="" />
        <div class="invalid-feedback" id="invalid_barcode">Barcode tidak ditemukan / tidak valid!</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-primary" onclick="submit_barcode()">OK</button>
      </div>
    </div>
  </div>
</div>


<div class="card card-outline card-primary" style="max-width: 550px;">
  <div class="card-body">
    <label for="plant" class="form-label">Plant</label>
    <select class="form-select" id="plant" required="">
        <option>ID1A</option>
        <option>ID1C</option>
        <option>ID1D</option>
        <option>ID1E</option>
    </select>
    <div class="invalid-feedback" id="invalid_plant">Please Enter Plant</div>

    <label for="transaction" class="form-label">Transaction Type</label>
    <select class="form-select" id="transaction" required="">
        <option>production receipt</option>
        <option>purchase receipt</option>
        <option>sales return</option>
        <option>production return</option>
        <option>stock adjustment</option>
        <option>others</option>
    </select>

    <label for="doc_no" class="form-label">Document Number</label>
    <input type="text" class="form-control" id="doc_no" placeholder="Document Number" value="NO_DOC" />

    <label for="pallet" class="form-label">Pallet Code</label>
    <input type="text" class="form-control" id="pallet" placeholder="Pallet Code" value="" />
    <div class="invalid-feedback" id="invalid_pallet">Invalid Pallet Code</div>

    <label for="rack" class="form-label">Rack Code</label>
    <input type="text" class="form-control" id="rack" placeholder="Rack Code" value="TEMP_REC" />
    <div class="invalid-feedback" id="invalid_rack">Invalid Rack Code</div>

    <hr/>
    <!-- ITEMS LIST -->
    <div id="items-table" style="width: 100%;"></div>
    <!-- tabulator table -->
    <script>
    $(document).ready(function() {
        // console.log("running tabulator");

        // create tmp_palletizing data list inside localstorage //
        if(Array.isArray(JSON.parse(localStorage.getItem('tmp_palletizing')))){
            // data already exist //
            console.log('temporary palletizing items list already exist')
        }else{
            // create empty items list //
            console.log('> creating empty temporary palletizing items list');
            var items_list = Array();
            localStorage.setItem('tmp_palletizing', JSON.stringify(items_list));
        }

        // A simple helper function to generate our custom URL links
        function linkFormatter(cell) {
            var rowData = cell.getRow().getData(); // Get data for the specific row
            var id = rowData.id;                  // Extract row item id
            var cellValue = cell.getValue();      // Get cell's current text string
            var rowIndex = cell.getRow().getPosition(); 

            // Build the dynamic URL. Update "/items/details.php?id=" to your actual route path!
            var destinationUrl = "/palletizing/edit_item/?id=" + id; 
            // var destinationUrl = "/palletizing/edit_item/?id=" + rowIndex; 

            // Return a raw native link component
            return '<a class="table-row-link" href="' + destinationUrl + '">' + cellValue + '</a>';
        }

        // 4. Sample dataset to display inside the table
        var tabledata = [
            {id:1, item_code: "item_code1", item_desc: "Item Description 1", lot_no: "Lot Number 1", qty: 1.234},
            {id:2, item_code: "item_code2", item_desc: "Item Description 2 - some long name", lot_no: "Lot Number 2", qty: 2.345},
            {id:3, item_code: "item_code3", item_desc: "0123456789012345678901234567890123456789", lot_no: "0123456789", qty: 3.456},
            {id:4, item_code: "item_code4", item_desc: "Item Description 4", lot_no: "Lot Number 4", qty: 124.567},
            {id:5, item_code: "item_code5", item_desc: "Item Description 5", lot_no: "Lot Number 5", qty: 5.678},
        ];

        var tabledata = [
            {
                "id": "21",
                "item_code": "M1AF02807026",
                "item_desc": "MSFI 61 WHITE SLIP UF-4",
                "lot_no": "1A2520544G",
                "username": "mardhika",
                "qty_pcs": "14",
                "packing_size": "18",
                "total_qty": "252",
                "packaging": "CAN",
                "created_at": "2026-09-01 11:10:02.258912",
                "updated_at": "2026-09-01 11:10:02.258912"
            },
            {
                "id": "25",
                "item_code": "M1AF02009012",
                "item_desc": "OP MAX MEDIUM NP",
                "lot_no": "1A2520431G",
                "username": "mardhika",
                "qty_pcs": "14",
                "packing_size": "15",
                "total_qty": "210",
                "packaging": "CAN",
                "created_at": "2026-09-01 11:11:59.05623",
                "updated_at": "2026-09-01 11:11:59.05623"
            },
            {
                "id": "22",
                "item_code": "M1AF03000043",
                "item_desc": "SOLVENT 631 L",
                "lot_no": "1A2520344G",
                "username": "mardhika",
                "qty_pcs": "13",
                "packing_size": "15",
                "total_qty": "195",
                "packaging": "CAN",
                "created_at": "2026-09-01 11:10:24.077233",
                "updated_at": "2026-09-01 11:10:24.077233"
            }
        ];

        // get temporary palletizing items from localstorage //
        var tabledata = JSON.parse(localStorage.getItem('tmp_palletizing'));

        /*
        Your server's API response network body should look exactly like this:json[
            {"id":1, "item_code": "item_code1", "item_desc": "Item Description 1", "lot_no": "Lot Number 1", "qty": 1.234},
            {"id":2, "item_code": "item_code2", "item_desc": "Item Description 2", "lot_no": "Lot Number 2", "qty": 2.345}
        ]
        */
       
        // 5. Initialize the table on your target element
        table = new Tabulator("#items-table", {
        // $("#items-table").tabulator({
            // 1. Point this directly to your server-side API or file route
            // ajaxURL: "/palletizing/get_tmp_pltz", 
            // 2. Optional: HTTP request method (defaults to "GET")
            // ajaxConfig: "GET",
            data: tabledata,           // Load data into rows
            // layout: "fitColumns",      // Fit columns to width of table
            layout: "fitData", 
            // responsiveLayout: "hide",  // Hide columns that don't fit
            history: true,             // Allow undo/redo actions
            // pagination: "local",       // Enable local pagination
            // paginationSize: 10,        // Rows per page
            movableColumns: true,      // Allow column dragging
            resizableRows: true,       // Allow row resizing
            initialSort: [             // Set initial sorting criteria
                {column: "item_desc", dir: "asc"},
            ],
            columns: [                 // Define table columns
                // {title: "Item Code", field: "item_code", formatter: linkFormatter},
                {title: "Item Description", field: "item_desc", formatter: linkFormatter},
                {title: "Lot Number", field: "lot_no", formatter: linkFormatter},
                {title: "Qty", field: "qty", hozAlign: "right", formatter: linkFormatter},
            ],
            // Triggered whenever a user clicks anywhere on a row
            rowClick: function(e, row){
                console.log('row clicked');
                // 1. Get the data object for the clicked row
                var rowData = row.getData(); 
                
                // 2. Extract the specific 'id' parameter
                var rowId = rowData.id; 
                
                // 3. Execute your custom callback function
                alert(rowId);
            },
        });
    });
    </script>
    <style>
        /* Force the link to expand to 100% height and width of the table cell grid */
        .tabulator .tabulator-cell a.table-row-link {
            display: block;
            width: 100%;
            height: 100%;
            color: inherit;           /* Keeps text color looking like a clean standard table */
            text-decoration: none;    /* Removes ugly default blue link underlines */
            padding: 4px;             /* Matches padding gaps to make the entire box area clickable */
        }

        /* Optional hover highlight indicator for UX */
        .tabulator-row:hover {
            background-color: #f3f4f6 !important; 
        }
    </style>

    <hr/>
    <a href="/palletizing/add"><button type="button" class="btn btn-block btn-primary" id="btn_add">
        <i class="bi bi-plus me-2"></i>Tambah
    </button></a> 
    <button id="btn_save" class="btn btn-success text-nowrap" onclick="save()">
        <i class="bi bi-floppy2-fill me-2"></i> SAVE
    </button>

  </div>
</div>


<script>

function createToast(title, body, type = 'primary') {
  // Create a container if it doesn't exist
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '1055';
    document.body.appendChild(container);
  }

  // Toast HTML template
  const toastId = 'toast-' + Date.now();
  const toastHtml = `
    <div id="${toastId}" class="toast toast-${type} align-items-center text-bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="toast-header">
        <strong class="me-auto">${title}</strong>
        <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
      <div class="toast-body">${body}</div>
    </div>`;

  container.insertAdjacentHTML('beforeend', toastHtml);

  // Initialize and show
  const toastElement = document.getElementById(toastId);
  const toast = new bootstrap.Toast(toastElement);
  toast.show();

  // Remove element from DOM after it hides
  toastElement.addEventListener('hidden.bs.toast', () => {
    toastElement.remove();
  });
}

// - on leaving page event - //
$(window).on('beforeunload', function(e) {
    // store temporary location data //
    Cookies.set('plant', $('#plant').val());
    Cookies.set('pallet', $('#pallet').val());
    Cookies.set('rack', $('#rack').val());
    // Check if your form is actually dirty/changed first
    if (hasUnsavedChanges) { 
        e.preventDefault();
        return "Are you sure you want to leave?"; 
    }
});


// - test function - //
function test(){
    console.log("calling test function");
    // Usage Example
    // createToast('System Alert', 'Your session is about to expire.', 'warning');
    createToast('Success!', 'Something successfully executed', 'sucess');
}

// - send barcode data to server - //
function send_barcode(){
  $('#barcode_helper').show();
  var barcode = $('#input_barcode').val();
  console.log(barcode);
  // if barcode not empty //
  if(barcode.length > 0){
    // send barcode data to server //
    $.ajax({
      url: '/barcode/scan',
      type: 'GET',
      data: {
          scan: barcode,
      },
      dataType: 'json', 
      success: function(response) {
            miniLoading(true);
          console.log(response);
          if(response.status == "ok"){
            // - response ok - //
            console.log(response);
            $('#scanModal').modal('hide');
            // place item data into forms //
            $('#item_code').val(response.item_code);
            $('#item_desc').val(response.item_desc);
            $('#lot_no').val(response.lot_no);
            $('#size').val(response.size);
            // focus to input pcs //
            $('#qty_pcs').focus();
            
          }else if(response.status == "error"){
            // - errors found - //
            // alert('invalid barcode');
            $('#input_barcode').focus();
            // open modal window //
            $('#invalid_barcode').show();
          }
      },
      error: function(xhr, status, error) {
          // if server send invalid JSON reply //
          console.error('Error:', error); 
          console.error('Invalid server response:', xhr.responseText);
      },
      beforeSend: function () {
          $(".progress").show(); // display progress
          miniLoading(true);
      },
      complete: function () {
          $(".progress").hide(); // hide progress
          miniLoading(false);
      }
    });
  }else{
    // invalid barcode //
    console.log('invalid barcode');
    $('#barcode_helper').show();
  }
  
}

// - on page load completed - //
$(document).ready(function() {
    // - plant list - //
    /*
    var plant_list = ['', 'ID1A', 'ID1C', 'ID1D', 'ID1E'];
    $("#plant").autocomplete({
        source: plant_list,
        minLength: 0 // Allow search with zero characters
    }).on("focus", function() {
        $(this).autocomplete("search", ""); // Trigger search with an empty string
    });
    */

    // autofill stored location data //
    $("#pallet").val(Cookies.get('pallet'));
    $("#rack").val(Cookies.get('rack'));
    var rack = Cookies.get('rack');
    console.log(rack.length);
    if(rack.length > 0){
        $("#rack").val(Cookies.get('rack'));
    }else{
        $("#rack").val('TEMP_REC');
    }
    $('#pallet').focus();

    
    // on enter key pressed //
    $('#pallet').on('keyup', function(event) {
        if (event.key === "Enter") {
            event.preventDefault();
            console.log("validating pallet code");
            validate_pallet();
        }
    });

});


// - validate pallet code - //
function validate_pallet(){
    var return_val = false;
    $.ajax({
        url: '/palletizing/check_pallet',
        type: 'GET',
        data: {
            pallet: $('#pallet').val(),
        },
        dataType: 'json', 
        success: function(response) {
            console.log(response);
            if(response.status == "ok"){
                // - response ok - //
                console.log("pallet code valid");
                $('#rack').focus();
                $('#rack').select();
                return true;
            }else if(response.status == "warning"){
                // - warning found - //
                console.log("warning found")
                console.log(response);
            }else if(response.status == "error"){
                // - errors found - //   
                createToast('Error!', response.message, 'danger');
                return false;
            }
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
                text: "Server response error! (/palletizing/check_pallet)",
                footer: "- Please check error logs!"
            });
        },
        beforeSend: function () {
            miniLoading(true);
        },
        complete: function () {
            miniLoading(false);
        }
    });
}

// on scan modal opened //
$('#scanModal').on('shown.bs.modal', function () {
    console.log("modal opened");
    $('#input_barcode').val('');
});


// submit barcode button //
function submit_barcode(){
    console.log($('#input_barcode').val());
    $('#scanModal').modal('hide');
    send_barcode();
}


// - auto calculate qty from pcs and size - //
$('#qty_pcs, #size').on('input', function() {
    // console.log('Value changed to: ' + $(this).val());
    $('#qty').val($('#qty_pcs').val() * $('#size').val())
});


// - autocomplete pallet list - //
var plant_val = $('#plant').val();
// jquery autocomplete //
$("#pallet").autocomplete({
    source: function (request, response) {
        $.ajax({
            url: '/search_pallet', 
            dataType: "json",
            data: {
                plant: $("#plant").val(),
                search: $("#pallet").val(),
            },
            timeout: 5000,
            success: function (data) {
                // console.log(data);
                response(data.data); // Pass the data to the autocomplete widget
            },
            beforeSend: function () {
                $("#pallet_loading").show().css("display", "inline-block"); // Show loading animation
                miniLoading(true);
            },
            complete: function () {
                $("#pallet_loading").hide(); // Hide loading animation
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
                    text: "Server response error! (search_pallet)",
                    footer: "- Please check error logs!"
                });
            },
        });
    },
    minLength: 1, // Minimum number of characters before searching
    select: function (event, ui) {
        // console.log("Selected Value: " + ui.item.value);
        // console.log("Selected Label: " + ui.item.label);
    }
})/*
.on("focus", function() {
    $(this).autocomplete("search", ""); // Trigger search with an empty string
})*/
.autocomplete("instance")._renderItem = function (ul, item) {
    // Customize the display of each item
    return $("<li>")
        .append(`<div><strong>${item.description}</strong></div>`)
        .appendTo(ul);
};


// - autocomplete rack list - //
var plant_val = $('#plant').val();
// jquery autocomplete //
$("#rack").autocomplete({
    source: function (request, response) {
        $.ajax({
            url: '/search_rack', 
            dataType: "json",
            data: {
                plant: $("#plant").val(),
                search: $("#rack").val(),
            },
            timeout: 5000,
            success: function (data) {
                // console.log(data);
                response(data.data); // Pass the data to the autocomplete widget
            },
            error: function () {
                console.error("Failed to fetch data");
            },
            beforeSend: function () {
                $("#pallet_loading").show().css("display", "inline-block"); // Show loading animation
                miniLoading(true);
            },
            complete: function () {
                $("#pallet_loading").hide(); // Hide loading animation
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
                    text: "Server response error! (search_rack)",
                    footer: "- Please check error logs!"
                });
            },
        });
    },
    minLength: 1, // Minimum number of characters before searching
    select: function (event, ui) {
        // console.log("Selected Value: " + ui.item.value);
        // console.log("Selected Label: " + ui.item.label);
    }
})/*
.on("focus", function() {
    $(this).autocomplete("search", ""); // Trigger search with an empty string
})*/
.autocomplete("instance")._renderItem = function (ul, item) {
    // Customize the display of each item
    return $("<li>")
        .append(`<div><strong>${item.description}</strong></div>`)
        .appendTo(ul);
};



// packaging autocomplete //
$('#packaging').on('focus', function() {
    console.log("input focused");
    $(this).autocomplete("search", "");
});

$('#packaging').autocomplete({
    source: ["CAN", "PAIL", "DRUM", "IBC", "BAG",
        "PCS",],
    minLength: 0
});


// - save palletizing data - //
function save(){
    // var new_item_code = validate_input("item_code");
    if(confirm("Are you sure?")){
        $.ajax({
            url: '/palletizing/save',
            type: 'GET',
            data: {
                plant: $('#plant').val(),
                transaction: $('#transaction').val(),
                doc_no: $('#doc_no').val(),
                pallet: $('#pallet').val(),
                rack: $('#rack').val(),
                item_code: $('#item_code').val(),
                item_desc: $('#item_desc').val(),
                lot_no: $('#lot_no').val(),
                qty: $('#qty').val(),
                items_list: JSON.stringify(localStorage.getItem('tmp_palletizing')),
            },
            dataType: 'json', 
            success: function(response) {
                console.log(response);
                if(response.status == "ok"){
                    // - response ok - //
                    createToast('Success!', 'Palletizing berhasil disimpan', 'success');

                    // clear form input //
                    $('#pallet, #rack, #item_code, #item_desc, #lot_no, #qty_pcs, #packaging, #size, #qty').val('');
                    $('#rack').val("TEMP_REC");
                    $('#doc_no').val("NO_DOC");
                    $('#pallet').focus();

                    // clear temporary list //
                    console.log(' > clearing temporary palletizing list');
                    var items_list = Array();
                    var action = localStorage.setItem('tmp_palletizing', JSON.stringify(items_list));
                    console.log(action);

                    // reset cookie state //
                    Cookies.set('pallet', '');
                    Cookies.set('rack', 'TEMP_REC');

                    // reload tabulator data list //
                    table.setData();

                }else if(response.status == "warning"){
                    // - warning found - //
                    console.log("warning found")
                    console.log(response);
                }else if(response.status == "error"){
                    // - errors found - //
                    Swal.fire({
                        icon: "error",
                        html: response.message,
                        footer: "Mohon dicek kembali"
                    });
                }
            },
            error: function(xhr, status, error) {
                console.log("Invalid server response!\n" + status);
                console.error('AJAX status:', status); // e.g. "timeout", "error", "abort", "parsererror"
                console.error('HTTP status code:', xhr.status); // e.g. 502, 0, 404
                console.error('Server Error:', error);
                console.error('Invalid server response:', xhr.responseText);
                Swal.fire({
                    icon: "error",
                    text: "Server response error! (/palletizing/save)",
                    footer: "- Please check error logs!"
                });
            },
            beforeSend: function () {
                $("#saving").show().css("display", "inline-block"); // Show loading animation
                miniLoading(true);
            },
            complete: function () {
                $("#saving").hide(); // Hide loading animation
                miniLoading(false);
            }
        });    
    }else{
        // $('#item_desc').val('');
    }
    
}


// -- input validation function -- //
function validate_input(input_id){
    var input_val = $("#" + input_id).val();
    var result = false;
    if(input_val === ""){
        $("#invalid_" + input_id).show();
        return false;
    }else{
        $("#invalid_" + input_id).hide();
        // result = true;
        return input_val;
    };
}


</script>

<?= $this->endSection() ?>
<!-- page content end -->
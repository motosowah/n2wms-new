<?= $this->extend('layouts/n2wms_layout') ?>

<?= $this->section('title') ?>
Palletizing Edit Item - N2WMS New | Warehouse Management System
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

<input type="hidden" id="item_id" value="" />

<div class="card card-outline card-primary" style="max-width: 500px;">
  <div class="card-body">
    <div class="row align-items-end">
        <div class="col-9">
            <label for="item_code" class="form-label">Item Code</label>
            <input type="text" class="form-control" id="item_code" placeholder="Item Code" value="" />
            <div class="invalid-feedback" id="invalid_item_code">Invalid Item Code</div>
        </div>

        <div class="col-3 align-items-center">
            <button type="button" class="btn btn-block btn-secondary" id="btn_scan" data-bs-toggle="modal" data-bs-target="#scanModal">
                <i class="bi bi-upc-scan me-2"></i>SCAN
            </button>
        </div>

    </div>   

    <label for="item_desc" class="form-label">Item Description</label>
    <input type="text" class="form-control" id="item_desc" placeholder="Item Description" value="" readonly />
    
    <label for="lot_no" class="form-label">Lot Number</label>
    <input type="text" class="form-control" id="lot_no" placeholder="Lot Number" value="" maxlength="10" />
    <div class="invalid-feedback" id="invalid_lot_no">Invalid Lot Number</div>

    <div class="row">
        <div class="col-4">
            <label for="qty_pcs" class="form-label">Qty (PCS)</label>
            <input type="number" class="form-control" id="qty_pcs" placeholder="Qty (PCS)" value="" />
        </div>

        <div class="col-4">
            <label for="packaging" class="form-label">Packaging</label>
            <input type="text" class="form-control" id="packaging" placeholder="Packaging" value="" />                
        </div>

        <div class="col-4">
            <label for="size" class="form-label">Size (KG)</label>
            <input type="number" class="form-control" id="size" placeholder="Size (KG)" value="" />
        </div>
    </div>

    <label for="qty" class="form-label">Quantity (KG)</label>
    <input type="number" class="form-control form-control-lg" id="qty" placeholder="Quantity (KG)" value="" />
    <div class="invalid-feedback" id="invalid_qty">Invalid Quantity</div>


    <hr/>
    <div class="row">
        <div class="col-11">
            <button id="btn_save" class="btn btn-danger text-nowrap" onclick="delete_item()">
            <i class="bi bi-trash"></i> DELETE
            </button>
            <button id="btn_save" class="btn btn-success text-nowrap" onclick="update_item()">
            <i class="bi bi-floppy2-fill me-2"></i> SAVE
            </button>
        </div>
        <div class="col-1">
            <div class="spinner-border text-success mb-3" role="status" id="saving">
                <span class="sr-only">Saving...</span>
            </div>
        </div>
    </div>

    <hr/>
    <button id="btn_save" class="btn btn-secondary text-nowrap" onclick="test()">
    <i class="bi bi-arrow-clockwise"></i> Test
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
    <div id="${toastId}" class="toast toast-success align-items-center text-bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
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
    // get id parameter //
    const url = new URL(window.location.href)
    const item_id = url.searchParams.get("id");
    console.log(item_id); // Output: "1789479408041"

    // get item data from localstorage //
    var items_list = JSON.parse(localStorage.getItem('tmp_palletizing'));
    console.log(items_list);
    // find item data by id //
    var item_data = items_list.find(item => item.id === item_id);
    console.log(item_data);

    // put item data into form //
    $('#item_code').focus();
    var item = item_data;
    $('#item_id').val(item.id);
    $('#item_code').val(item.item_code);
    $('#item_desc').val(item.item_desc);
    $('#lot_no').val(item.lot_no);
    $('#qty_pcs').val(item.qty_pcs);
    $('#packaging').val(item.packaging);
    $('#size').val(item.size);
    $('#qty').val(item.qty);

    // on enter key pressed //
    $('#input_barcode').on('keyup', function(event) {
        if (event.key === "Enter") {
            event.preventDefault(); // Prevents default behavior like form submission
            
            // Your code goes here
            // console.log("Enter key pressed! Value: " + $(this).val());
            send_barcode();
        }
    });


    // testing js cookie //
    console.log("testing js cookie libs");
    Cookies.set('test', 'this is test cookie value');
});

// - on leaving page event - //
$(window).on('beforeunload', function(e) {
    Cookies.set('test', 'this is test cookie value');
    Cookies.set('test2', 'this cookie created on leaving page');
    // Check if your form is actually dirty/changed first
    if (hasUnsavedChanges) { 
        e.preventDefault();
        // Modern browsers ignore this text but require it to trigger the alert
        return "Are you sure you want to leave?"; 
    }
});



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



// - autocomplete item code - //
$("#item_code").autocomplete({
    source: function (request, response) {
        $.ajax({
            // url: baseUrl + "/api",
            url: '/master/search_item',
            dataType: "json",
            data: {
                cmd: "search_item",
                plant: Cookies.get('plant'), // get plant value from cookies 
                search_text: $("#item_code").val() // Search term from the input field
            },
            success: function (data) {
                // response(data); // Pass the data to the autocomplete widget
                response(data.data); // Pass the data to the autocomplete widget
            },
            error: function () {
                console.error("Failed to fetch data");
            },
            beforeSend: function () {
                $("#loading_new_do").css("display", "inline-block"); // Show loading animation
            },
            complete: function () {
                $("#loading_new_do").hide(); // Hide loading animation
            }
        });
    },
    minLength: 1, // Minimum number of characters before searching
    select: function (event, ui) {
        // console.log("Selected Value: " + ui.item.value);
        // console.log("Selected Label: " + ui.item.label);
        submitItemCode();
    }
})
.autocomplete("instance")._renderItem = function (ul, item) {
    // Customize the display of each item
    return $("<li>")
        .append(`<div>${item.value} <br/> <strong>${item.description}</strong></div>`)
        .appendTo(ul);
};

// auto choose item code on leaving input //
$('#item_code').blur(function(){
    submitItemCode();
})


// get item description from item code //
function submitItemCode(){
    var item_code = validate_input("item_code");
    if(item_code){
        $.ajax({
            url: '/master/get_item_desc',
            type: 'GET',
            data: {
                item_code: item_code,
            },
            dataType: 'json', 
            success: function(response) {
                miniLoading(false);
                console.log(response);
                if(response.status == "ok"){
                    // - response ok - //
                    $('#item_desc').val(response.item_desc);
                    // focus to lot number //
                    $('#lot_no').focus();
                }else if(response.status == "warning"){
                    // - warning found - //
                    console.log("warning found")
                    console.log(response);
                }else if(response.status == "error"){
                    // - errors found - //                            
                }
            },
            error: function(xhr, status, error) {
                // if server send invalid JSON reply //
                console.error('Error:', error); 
                console.error('Invalid server response:', xhr.responseText); 
            },
            beforeSend: function () {
                $("#loading_new_do").show().css("display", "inline-block"); // Show loading animation
                miniLoading(true);
            },
            complete: function () {
                $("#loading_new_do").hide(); // Hide loading animation
                miniLoading(false);
            }
        });    
    }else{
        $('#item_desc').val('');
    }
}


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


// - update palletizing item  - //
function update_item(){
    var item_id = $('#item_id').val();
    console.log(item_id);
    var items_list = JSON.parse(localStorage.getItem('tmp_palletizing'));
    console.log(items_list);
    // search item to update //
    var selected_item = items_list.find(items_list => items_list.id === item_id);
    console.log(selected_item);
    // update item data //
    if(selected_item){
        selected_item.item_code = $('#item_code').val();
        selected_item.item_desc = $('#item_desc').val();
        selected_item.lot_no = $('#lot_no').val();
        selected_item.qty_pcs = $('#qty_pcs').val();
        selected_item.packaging = $('#packaging').val();
        selected_item.size = $('#size').val();
        selected_item.qty = $('#qty').val();
    }
    // store the new json data //
    localStorage.setItem('tmp_palletizing', JSON.stringify(items_list));
    // return to previous page //
    window.history.back();

    /*
    $.ajax({
        url: '/palletizing/update_item',
        type: 'GET',
        data: {
            id: $('#item_id').val(),
            item_code: $('#item_code').val(),
            item_desc: $('#item_desc').val(),
            lot_no: $('#lot_no').val(),
            qty_pcs: $('#qty_pcs').val(),
            packaging: $('#packaging').val(),
            size: $('#size').val(),
            qty: $('#qty').val(),
        },
        dataType: 'json', 
        success: function(response) {
            console.log(response);
            if(response.status == "ok"){
                // - response ok - //
                console.log(response);
                // return to previous page //
                window.history.back();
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
                text: "Server response error! (/palletizing/update_item)",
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

    */

}



// - delete this item - //
function delete_item(){
    if(confirm("Hapus item ini?")){
        var item_id = $('#item_id').val();
        console.log(item_id);
        var items_list = JSON.parse(localStorage.getItem('tmp_palletizing'));
        console.log(items_list);
        // Keep all items EXCEPT the one matching the ID
        items_list = items_list.filter(items_list => items_list.id !== item_id);

        // search item to update //
        // var selected_item = items_list.find(items_list => items_list.id === item_id);
        // console.log(selected_item);
        // delete selected item //
        // if(selected_item){
            // delete selected_item;
        // }
        // store the new json data //
        localStorage.setItem('tmp_palletizing', JSON.stringify(items_list));
        // return to previous page //
        window.history.back();

    /*
        $.ajax({
            url: '/palletizing/delete_item',
            type: 'GET',
            data: {
                id: $('#item_id').val(),
            },
            dataType: 'json', 
            success: function(response) {
                miniLoading(false);
                console.log(response);
                if(response.status == "ok"){
                    // - response ok - //
                    console.log(response);
                    // return to previous page //
                    window.history.back();
                }else if(response.status == "warning"){
                    // - warning found - //
                    console.log("warning found")
                    console.log(response);
                }else if(response.status == "error"){
                    // - errors found - //                            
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
                    text: "Server response error! (/palletizing/delete_item)",
                    footer: "- Please check error logs!"
                });
            },
            beforeSend: function () {
                $("#loading_new_do").show().css("display", "inline-block"); // Show loading animation
                miniLoading(true);
            },
            complete: function () {
                $("#loading_new_do").hide(); // Hide loading animation
                miniLoading(false);
            }
        });  
    */  
    }else{
        $('#item_desc').val('');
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
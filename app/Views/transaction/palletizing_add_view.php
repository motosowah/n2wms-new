<?= $this->extend('layouts/n2wms_layout') ?>

<?= $this->section('title') ?>
Palletizing Add Item - N2WMS New | Warehouse Management System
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


<div class="card card-outline card-primary" style="max-width: 500px;">
  <div class="card-body">
    <div class="row align-items-end">
        <div class="col-9">
            <label for="item_code" class="form-label">Item Code</label>
            <input type="text" class="form-control" id="item_code" placeholder="Item Code" value="" />
        </div>

        <div class="col-3 align-items-center">
            <a href="/palletizing/scan">
            <button type="button" class="btn btn-block btn-secondary" id="btn_scan">
                <i class="bi bi-upc-scan me-2"></i>SCAN
            </button>
            </a>
        </div>
    </div>   

    <div class="invalid-feedback" id="invalid_item_code">Invalid Item Code</div>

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
            <button id="btn_save" class="btn btn-secondary text-nowrap" onclick="location.reload()">
            <i class="bi bi-arrow-clockwise"></i> Reset
            </button>
            <button id="btn_save" class="btn btn-success text-nowrap" onclick="save_item()">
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
                $('#invalid_item_code').hide();
                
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
    // autofill input fields after barcode scan //
    if(Cookies.get('scanned') == "yes"){
        console.log('scanned item found');
        $('#item_code').val(Cookies.get('item_code'));
        $('#item_desc').val(Cookies.get('item_desc'));
        $('#lot_no').val(Cookies.get('lot_no'));
        $('#size').val(Cookies.get('packing_size'));
        $('#qty_pcs').focus();
        Cookies.remove('scanned');
    }else{
        $('#item_code').focus();
        // on enter key pressed //
        $('#item_code').on('keyup', function(event) {
            if (event.key === "Enter") {
                event.preventDefault(); // Prevents default behavior like form submission
                
                // Your code goes here
                // console.log("Enter key pressed! Value: " + $(this).val());
                submitItemCode();
            }
        });

    }
    // testing js cookie //
    // console.log("testing js cookie libs");
    // Cookies.set('test', 'this is test cookie value');


    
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
        miniLoading(true);
        $.ajax({
            url: '/master/get_item_desc',
            type: 'GET',
            data: {
                item_code: item_code,
            },
            dataType: 'json', 
            success: function(response) {
                console.log(response);
                miniLoading(false);
                if(response.status == "ok"){
                    // - response ok - //
                    $('#item_desc').val(response.item_desc);
                    $('#invalid_item_code').hide();
                    // focus to lot number //
                    $('#lot_no').focus();
                }else if(response.status == "warning"){
                    // - warning found - //
                    console.log("warning found")
                    console.log(response);
                }else if(response.status == "error"){
                    // - errors found - //
                    $('#invalid_item_code').show();
                    createToast('Error!', 'Item code not found!', 'danger');
                }
            },
            error: function(xhr, status, error) {
                // if server send invalid JSON reply //
                console.error('Error:', error); 
                console.error('Invalid server response:', xhr.responseText);
            },
            beforeSend: function () {
                $("#loading_new_do").show().css("display", "inline-block"); // Show loading animation
                console.log(" > get item desc from item code");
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


// - save palletizing item into list - //
function save_item(){
    // create item data //
    var item_data = {
        id: String(Date.now()),
        item_code: $('#item_code').val(),
        item_desc: $('#item_desc').val(),
        lot_no: $('#lot_no').val().toUpperCase(),
        qty_pcs: $('#qty_pcs').val(),
        packaging: $('#packaging').val().toUpperCase(),
        size: $('#size').val(),
        qty: $('#qty').val()
    }
    console.log(item_data);

    // insert item into temporary list //
    var items_list = JSON.parse(localStorage.getItem('tmp_palletizing'));
    items_list.push(item_data);
    console.log(items_list);
    localStorage.setItem('tmp_palletizing', JSON.stringify(items_list));
    // return to previous page //
    window.history.back();
    
/*
    $.ajax({
        url: '/palletizing/save_item',
        type: 'GET',
        data: {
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
                // alert("Saved!");
                /*
                Swal.fire({
                    icon: "success",
                    // title: "Delivery Data Saved",
                    text: "Palletizing Data Saved!",
                    allowOutsideClick: false,
                    // footer: "*You have to fill all required fields"
                }).then((result) => {
                if (result.isConfirmed) {
                    // This runs when the OK (confirm) button is clicked
                    console.log("OK clicked!");
                    $('#pallet').focus();
                } else if (result.isDismissed) {
                    // This runs if the user cancels, clicks outside, or presses Esc
                    console.log("Cancelled!");
                }
                });
                

                // createToast('Success!', 'Palletizing berhasil disimpan', 'sucess');

                // // clear form input //
                // $('#pallet, #rack, #item_code, #item_desc, #lot_no, #qty_pcs, #packaging, #size, #qty').val('');
                // $('#rack').val("TEMP_REC");
                // $('#doc_no').val("NO_DOC");
                // $('#pallet').focus();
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
*/    

    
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
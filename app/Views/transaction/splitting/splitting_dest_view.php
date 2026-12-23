<?= $this->extend('layouts/n2wms_layout') ?>

<?= $this->section('title') ?>
Splitting Destination - N2WMS New | Warehouse Management System
<?= $this->endSection() ?>


<!-- page content start -->
<?= $this->section('content') ?>

<style>
.nav-tabs .nav-link.active {
    background-color: #0d6efd; /* Bootstrap primary blue */
    color: white;
    border-color: #0d6efd #0d6efd #fff;
}

.nav-tabs .nav-link {
    color: #0d6efd; /* Optional: text color for non-active tabs */
}

/* invalid entry message */
.invalid-feedback{
    display: none;
}

.spinner-border{
    /* display: none; */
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

/* Full-screen overlay */
.spinner-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background-color: rgba(255, 255, 255, 0.8); /* semi-transparent background */
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1050; /* higher than modal backdrop */
}


    .dot-spinner {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      height: 1rem;
    }

    .dot-spinner span {
      width: 0.6rem;
      height: 0.6rem;
      background-color: #007bff; /* Bootstrap's primary blue */
      border-radius: 50%;
      animation: blink 1.4s infinite;
      opacity: 0.2;
    }

    .dot-spinner span:nth-child(1) {
      animation-delay: 0s;
    }

    .dot-spinner span:nth-child(2) {
      animation-delay: 0.2s;
    }

    .dot-spinner span:nth-child(3) {
      animation-delay: 0.4s;
    }

    @keyframes blink {
      0%, 80%, 100% {
        opacity: 0.2;
        transform: scale(1);
      }
      40% {
        opacity: 1;
        transform: scale(1.3);
      }
    }
  
</style>

<!-- Spinner Overlay -->
<div id="spinnerOverlay" class="spinner-overlay">
  <div class="d-flex flex-column align-items-center">
    <div class="spinner-border text-primary" style="width: 4rem; height: 4rem;" role="status">
      <span class="visually-hidden">Loading...</span>
    </div>
    <div class="mt-3 fs-5 text-dark">
      Please wait...
    </div>
  </div>
</div>


<script>
// Demo: Remove spinner after 2 seconds
window.addEventListener('load', () => {
    setTimeout(() => {
        document.getElementById('spinnerOverlay').style.display = 'none';
    }, 100);
});

// get selected radio plant //
function get_plant(){
    var selected_plant = $("input[name='radio_plant']:checked").val();
    console.log(selected_plant);
    return selected_plant;
}
</script>


<div class="card card-outline card-primary" style="max-width: 550px; min-height: 500px;">
  <div class="card-body">
    <!-- <img src="/images/angles-right-solid-full.svg" /> -->

    <label for="plant" class="form-label">Plant</label>
    <select class="form-select" id="plant" required="">
        <option>ID1A</option>
        <option>ID1C</option>
        <option>ID1D</option>
        <option>ID1E</option>
    </select>
    <div class="invalid-feedback" id="invalid_plant">Please Enter Plant</div>          

        <!-- DESTINATION PALLET -->
        <label for="dest_pallet" class="form-label">Destination Pallet</label>
        <div class="d-flex align-items-center gap-2">
            <input type="text" class="form-control" id="dest_pallet" placeholder="Destination Pallet" value="" />
            <img src="/images/angles-right-solid-full.svg" style="width: 32px; cursor: pointer;" onclick="check_dest_pallet()" />
            <div class="dot-spinner" id="dest_pallet_loading" style="display: none;">
                <span></span><span></span><span></span>
            </div>
        </div>
        <div class="invalid-feedback" id="invalid_dest_pallet">Invalid Pallet Code</div>

        <!-- DESTINATION RACK -->
        <label for="dest_rack" class="form-label">Destination Rack</label>
        <div class="d-flex align-items-center gap-2">
            <input type="text" class="form-control" id="dest_rack" placeholder="Destination Rack" value="" />
            <img src="/images/angles-right-solid-full.svg" style="width: 32px; cursor: pointer;" onclick="check_dest_rack()" />
            <div class="dot-spinner" id="dest_rack_loading" style="display: none;">
                <span></span><span></span><span></span>
            </div>
        </div>
        <div class="invalid-feedback" id="invalid_dest_rack">Invalid Rack Code</div>

        <hr/>

        <!-- ITEMS LIST -->
        <div id="items-table" style="width: 100%;"></div>
        <!-- tabulator table -->
        <script>
        $(document).ready(function() {
            console.log("running tabulator");
            // create clickable link on table rows //
            function linkFormatter(cell) {
                var rowData = cell.getRow().getData(); // Get data for the specific row
                var id = rowData.id;                  // Extract row item id
                var cellValue = cell.getValue();      // Get cell's current text string

                var destinationUrl = "/palletizing/edit_item/?id=" + id; 

                // Return a raw native link component
                return '<a class="table-row-link" href="' + destinationUrl + '">' + cellValue + '</a>';
            }


            // get selected items from localstorage //
            var tabledata = JSON.parse(localStorage.getItem('splitting_items'));

            // activate the table //
            table = new Tabulator("#items-table", {
                data: tabledata,           // Load data into rows
                ajaxURL: "/splitting/get_item_pallet", 
                ajaxConfig: "GET",
                ajaxParams: {
                    pallet: $('#source_pallet').val(),
                },
                ajaxError: function(error){
                    console.error("Tabulator Ajax Error: ", error);
                },
                layout: "fitData", 
                movableColumns: true,      // Allow column dragging
                resizableRows: false,       // Allow row resizing
                initialSort: [             // Set initial sorting criteria
                    {column: "item_desc", dir: "asc"},
                ],
                selectableRows: false, // Enable row selection functionality
                rowSelectionChanged: function(data, rows) {
                    // 'data' is an array of data objects for all currently selected rows
                    console.log("Currently selected data:", data);
                },
                columns: [
                    /*
                    {
                        formatter: "rowSelection",      // Renders a checkbox in the row
                        titleFormatter: "rowSelection", // Optional: Adds a "Select All" checkbox in the header
                        align: "center",
                        headerSort: false,
                        
                        cellClick: function(e, cell) {
                            cell.getRow().toggleSelect(); // Toggles selection state on click
                        }
                        
                    },
                    */
                    // {title: "Item Code", field: "item_code"},
                    {title: "Item Description", field: "item_desc"},
                    {title: "Lot Number", field: "lot_no"},
                    {title: "Qty", field: "qty_available", hozAlign: "right", editor: "number"},
                ],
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
        <!-- tabulator end -->
    <hr/>

    <input type="hidden" id="rack_source" />
    <input type="hidden" id="items_count" />
    
    <input type="hidden" id="pallet_valid" value="false" />
    <input type="hidden" id="rack_valid" value="false" />
    
    <div class="row">

        <button id="btn_split" class="btn btn-success" onclick="save_splitting()">
            <i class="bi bi-floppy2-fill me-2"></i> SAVE
        </button>

        <!--
        <div class="col-2" style="margin-right: 100px;">
            <button id="btn_save" class="btn btn-success" onclick="save_splitting()">SAVE</button>
            <button onclick="sb()">sb</button>
        </div>
        <div class="col-1 text-end">
            <div class="spinner-border text-success mb-3" role="status" id="saving" style="display: none;">
                <span class="sr-only">Saving...</span>
            </div>
        </div>
        -->
    </div>
    <hr/>

    <script>
    function sb(){
        // 1. Fetch the selected data array
        var selectedData = table.getSelectedData();

        // 2. Do something with the data (e.g., log it or map out specific IDs)
        console.log(selectedData); 

        // store into localstorage //
        localStorage.setItem('splitting_items', JSON.stringify(selectedData));

        // Example: Extracting just the IDs from the selected rows
        var selectedIds = selectedData.map(row => row.id);

        var selectedRows = table.getSelectedRows(); // Returns an array of Row Components
        console.log(selectedRows);
    }
    </script>
    

  
</div>

<pre><?php
    // $http_host = $_SERVER['HTTP_HOST'];
    // echo $http_host;
    // echo "<hr/>";
    // print_r($_SERVER);
?></pre>


<script>
$(document).ready(function() {
    // - plant list - //
    var plant_list = ['', 'ID1A', 'ID1C', 'ID1D', 'ID1E'];
    $("#plant").autocomplete({
        source: plant_list,
        minLength: 0 // Allow search with zero characters
    }).on("focus", function() {
        $(this).autocomplete("search", ""); // Trigger search with an empty string
    });

    $('#dest_pallet').focus();

    // -- on destination pallet entry -- //
    $('#dest_pallet').keyup(function(event){
        // convert to uppercase //
        $('#dest_pallet').val($('#dest_pallet').val().toUpperCase());
        // - on [Enter] key press - //
        if(event.key == "Enter"){
            check_dest_pallet();
        }
        if(event.which > 47 || event.which == 8){  // except backspace //

        }else{
            
        }
    })

    // -- on destination rack entry -- //
    $('#dest_rack').keyup(function(event){
        // convert to uppercase //
        $('#dest_rack').val($('#dest_rack').val().toUpperCase());
        // - on [Enter] key press - //
        if(event.key == "Enter"){
            check_dest_rack();
        }
        if(event.which > 47 || event.which == 8){  // except backspace //

        }else{
            
        }
    })
});



// check destination pallet code //
function check_dest_pallet(){
    var pallet = validate_input("dest_pallet");
    $.ajax({
        url: '/master/check_pallet_code',
        type: 'GET',
        data: {
            pallet: $('#dest_pallet').val(),
        },
        dataType: 'json', 
        success: function(response) {
            console.log(response);
            if(response.status == "ok"){
                // - pallet code valid, get items list - //
                // get_item_pallet();
                // load items into tabulator //
                // table.setData("/splitting/get_item_pallet", { pallet: pallet });
                $('#invalid_dest_pallet').hide();
                $('pallet_valid').val('true');
                // $("#source_pallet").autocomplete("close");
                $('#dest_rack').focus();
            }else{
                // invalid pallet code //
                $('pallet_valid').val('false');
                // $("#source_pallet").autocomplete("close");
                $('#invalid_dest_pallet').text("Pallet code not found!");
                $('#invalid_dest_pallet').show();
                $('#items_container').html('');
                // clear tabulator data //
                // table.clearData();

                // display sweet alert error //
                Swal.fire({
                    icon: "error",
                    title: "Pallet tidak ditemukan!",
                    html: `Kode pallet <b>${pallet}</b> tidak ditemukan di server!`,
                    allowOutsideClick: false,
                }).then((result) => {
                if (result.isConfirmed) {
                    // Run your action here
                    // console.log('OK button was clicked!');
                    // $('#source_pallet').blur();
                }
                });

                // display error toast //
                createToast('Error!', 'Pallet code not found!', 'danger');
            }
        },
        error: function(xhr, status, error) {
            // if server send invalid JSON reply //
            console.error('Error:', error); 
            console.error('Invalid server response:', xhr.responseText); 
        },
        beforeSend: function () {
            $("#spinnerOverlay").show(); // Show loading animation
            $('#dest_pallet_loading').show();
            miniLoading(true);
        },
        complete: function () {
            $("#spinnerOverlay").hide(); // Hide loading animation
            $('#dest_pallet_loading').hide();
            miniLoading(false);
        }
    });
}


// - check destination rack code - //
function check_dest_rack(){
    var rack = validate_input("rack");
    $.ajax({
        url: '/master/check_rack_code',
        type: 'GET',
        data: {
            rack: $('#dest_rack').val(),
        },
        dataType: 'json', 
        success: function(response) {
            console.log(response);
            if(response.status == "ok"){
                $('rack_valid').val('true');
                // get_item_pallet();
                $('#invalid_dest_rack').hide();
                $('#btn_save').focus();
            }else{
                $('rack_valid').val('false');
                $("#rack").autocomplete("close");
                $('#invalid_dest_rack').text("Rack code not found!");
                $('#invalid_dest_rack').show();
                // $('#items_container').html('');
                // display sweet alert error //
                Swal.fire({
                    icon: "error",
                    title: "Rack tidak ditemukan!",
                    html: `Kode rack <b>${rack}</b> tidak ditemukan di server!`,
                    allowOutsideClick: false,
                }).then((result) => {
                if (result.isConfirmed) {
                    // Run your action here
                    // console.log('OK button was clicked!');
                    // $('#source_pallet').blur();
                }
                });

                // display error toast //
                createToast('Error!', 'Rack code not found!', 'danger'); 
                }
        },
        error: function(xhr, status, error) {
            // if server send invalid JSON reply //
            console.error('Error:', error); 
            console.error('Invalid server response:', xhr.responseText);
            
        },
        beforeSend: function () {
            $("#spinnerOverlay").show(); // Show loading animation
            $('#rack_loading').show();
        },
        complete: function () {
            $("#spinnerOverlay").hide(); // Hide loading animation
            $('#rack_loading').hide();
        }
    });
}


// - reset form - //
function reset_form(){
    $('#pallet, #rack').val('');
    $('#items_container').html('');
    $('#pallet').focus();
}




// - autocomplete pallet list - //
var plant_val = $('#plant').val();
$("#dest_pallet").autocomplete({
    source: function (request, response) {
        $.ajax({
            url: '/master/search_pallet', 
            dataType: "json",
            data: {
                plant: $("#plant").val(),
                search: $("#dest_pallet").val(),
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
                // $("#pallet_loading").show().css("display", "inline-block"); // Show loading animation
                $("#source_pallet_loading").show();
            },
            complete: function () {
                $("#source_pallet_loading").hide(); // Hide loading animation
                // $(".dot-spinner").hide(); // Hide loading animation
            }
        });
    },
    minLength: 1, // Minimum number of characters before searching
    select: function (event, ui) {
        check_dest_pallet();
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


// - autocomplete destination rack list - //
var plant_val = $('#plant').val();
$("#dest_rack").autocomplete({
    source: function (request, response) {
        $.ajax({
            url: '/search_rack', 
            dataType: "json",
            data: {
                plant: $("#plant").val(),
                search: $("#dest_rack").val(),
            },
            timeout: 5000,
            success: function (data) {
                // console.log(data);
                response(data.data); // Pass the data to the autocomplete widget
                $("#dest_rack_loading").hide();
            },
            error: function () {
                console.error("Failed to fetch data");
            },
            beforeSend: function () {
                $("#pallet_loading").show().css("display", "inline-block"); // Show loading animation
                miniLoading(true);
                $("#dest_rack_loading").show();
            },
            complete: function () {
                $("#pallet_loading").hide(); // Hide loading animation
                miniLoading(false);
                $("#dest_rack_loading").hide();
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




// -- on rack entry -- //
$('#destination_rack').keyup(function(event){
    // convert to uppercase //
    $('#destination_rack').val($('#destination_rack').val().toUpperCase());
    // - on [Enter] key press - //
    if(event.key == "Enter"){
        check_rack_code();
    }
    if(event.which > 47 || event.which == 8){  // except backspace //

    }else{
        
    }
})


// on input changed //
$('#destination_rack').change(function(event){
    // get_item_pallet();
    check_rack_code();
})


// get items inside palet //
function get_item_pallet(){
    var pallet = validate_input("source_pallet");
    if(true){
        // reload tabulator data list //
        table.setData();

        $.ajax({
            url: '/splitting/get_item_pallet',
            type: 'GET',
            data: {
                pallet: $('#source_pallet').val(),
            },
            dataType: 'json', 
            success: function(response) {
                console.log(response);
                

                if(response.status == "ok"){
                    // - response ok - //
                    var data = response.data;
                    console.log(data);
                    console.log(data.length);
                    var items_count = data.length;
                    $('#items_count').val(items_count);

                    // clear content //
                    $('#card_items_container').hide();
                    $('#items_container').html('');

                    // display item list inside item container //
                    data.forEach(function(item){
                        console.log(item);
                        var item_code = item['item_code'];
                        var item_desc = item['item_desc'];
                        var lot_no = item['lot_no'];
                        var qty = item['qty_available'];
                        var rack = item['rack'];
                        var pallet = item['pallet'];

                        var card_html = `
                        <div class='card mb-3'>
                        <div class='card-body' style='cursor: pointer;' onclick='choose_item("${item_code}", "${item_desc}", "${lot_no}", "${qty}", "${rack}");'>
                            <div class='row'>
                                <div class='col-5'>Item Code</div>
                                <div class='col-7'><b>${item_code}</b></div>
                            </div>
                            <div class='row'>
                                <div class='col-5'>Item Description</div>
                                <div class='col-7'><b>${item_desc}</b></div>
                            </div>
                            <div class='row'>
                                <div class='col-5'>Lot Number</div>
                                <div class='col-7'><b>${lot_no}</b></div>
                            </div>
                            <div class='row'>
                                <div class='col-5'>Qty</div>
                                <div class='col-7'><b>${qty}</b></div>
                            </div>
                            <div class='row'>
                                <div class='col-5'>Current Rack</div>
                                <div class='col-7'><b>${rack}</b></div>
                            </div>
                            <div class='row'>
                                <div class='col-5'>Current Pallet</div>
                                <div class='col-7'><b>${pallet}</b></div>
                            </div>
                        </div>
                        </div>
                        `;

                        $('#items_container').append(card_html);
                        
                    });

                    $('#card_items_container').show();


                }else if(response.status == "warning"){
                    // - warning found - //
                    console.log("warning found")
                    console.log(response);
                }else if(response.status == "error"){
                    // - errors found - //
                    $('#card_items_container').hide();
                }
            },
            error: function(xhr, status, error) {
                // if server send invalid JSON reply //
                console.error('Error:', error); 
                console.error('Invalid server response:', xhr.responseText); 
            },
            beforeSend: function () {
                $("#saving").show().css("display", "inline-block"); // Show loading animation
                $('#card_items_container').hide();
            },
            complete: function () {
                $("#saving").hide(); // Hide loading animation
                $('#card_items_container').show();
            }
        });    
    }else{
        // $('#item_desc').val('');
    }
}


// choose item for destination //
function choose_item(item_code, item_desc, lot_no, qty, rack){
    // alert(item_code);
    console.log(item_code);
    console.log(item_desc);
    console.log(lot_no);
    $('#tab1-tab').tab('show');
    $('#destination_item_code').text(item_code);
    $('#destination_item_desc').text(item_desc);
    $('#destination_lot_no').text(lot_no);
    $('#current_qty').text(qty);
    $('#current_rack').text(rack);
    $('#rack_source').val(rack);

    $('#destination_pallet').focus();

}


// submit selected items //
function split(){
    // get selected items //
    var selectedData = table.getSelectedData();
    console.log(selectedData); 

    // store into localstorage //
    localStorage.setItem('splitting_items', JSON.stringify(selectedData));
    

}


// - save splitting data - //
function save_splitting(){
    var dest_pallet = validate_input("dest_pallet");
    var dest_rack = validate_input("dest_rack");
    console.log(table.getData());
    $.ajax({
        url: '/splitting/save',
        type: 'GET',
        data: {
            plant: $('#plant').val(),
            pallet_source: localStorage.getItem('pallet_source'),
            pallet_dest: $('#dest_pallet').val(),
            rack_source: localStorage.getItem('rack_source'),
            rack_dest: $('#dest_rack').val(),
            // items_list: localStorage.getItem('splitting_items'),
            items_list: JSON.stringify(table.getData()),

            // item_code: $('#destination_item_code').text(),
            // lot_no: $('#destination_lot_no').text(),
            // qty: $('#destination_qty').val(),
        },
        dataType: 'json', 
        success: function(response) {
            console.log(response);
            if(response.status == "ok"){
                // - response ok - //
                // alert("Saved!");
                Swal.fire({
                    icon: "success",
                    title: "Success",
                    text: "Splitting Data Saved!",
                    timer: 2000,
                    allowOutsideClick: false,
                });

                // clear source pallet //
                localStorage.setItem('pallet_source', '');

                setTimeout(() => {
                    console.log("2 seconds later");
                    // go to splitting main page //
                    window.location.href = "/splitting";
                }, 3000);
                
            }else if(response.status == "warning"){
                // - warning found - //
                console.log("warning found")
                console.log(response);
            }else if(response.status == "error"){
                // - errors found - //
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    html: response.message,
                    allowOutsideClick: false,
                    // timer: 2000,
                    footer: "Please check your entry"
                });                        
            }
        },
        error: function(xhr, status, error) {
            // if server send invalid JSON reply //
            console.error('Error:', error); 
            console.error('Invalid server response:', xhr.responseText); 
        },
        beforeSend: function () {
            $("#saving").show().css("display", "inline-block"); // Show loading animation
            $('#btn_save').prop("disabled", true);
            $('#btn_save').text("SAVING");
            $('#spinnerOverlay').show();
        },
        complete: function () {
            $("#saving").hide(); // Hide loading animation
            $('#btn_save').prop("disabled", false);
            $('#btn_save').text("SAVE");
            $('#spinnerOverlay').hide();
        }
    });
/*
    var items_count = parseFloat($('#items_count').val());
    // if items inside pallet not empty //
    var items_count_valid = false;
    if(items_count > 0){
        items_count_valid = true;
    }else{
        items_count_valid = false;
    }
    if(items_count_valid){
        // check for destination rack //
        var rack_valid = $('#rack_valid').val();
        console.log(rack_valid);
        if(rack_valid){
            if(confirm("Are you sure?")){
                $.ajax({
                    url: '/splitting/save',
                    type: 'GET',
                    data: {
                        plant: $('#plant').val(),
                        pallet: $('#pallet').val(),
                        rack: $('#rack').val(),
                    },
                    dataType: 'json', 
                    success: function(response) {
                        console.log(response);
                        if(response.status == "ok"){
                            // - response ok - //
                            // alert("Saved!");
                            Swal.fire({
                                icon: "success",
                                title: "Success",
                                text: "splitting Data Saved!",
                                timer: 2000,
                                allowOutsideClick: false,
                            });
                            // clear form input //
                            reset_form();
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
                        $("#saving").show().css("display", "inline-block"); // Show loading animation
                        $('#btn_save').prop("disabled", true);
                        $('#btn_save').text("SAVING");
                    },
                    complete: function () {
                        $("#saving").hide(); // Hide loading animation
                        $('#btn_save').prop("disabled", false);
                        $('#btn_save').text("SAVE");
                    }
                });    
            }else{
                // $('#item_desc').val('');
            }
        }else{
            // invalid rack rode //
            Swal.fire({
                icon: "error",
                title: "Error",
                text: "Rack Code Not Found!",
                allowOutsideClick: false,
                // timer: 2000,
                footer: "Please check your destination rack"
            });
        }
    }else{
        // pallet items empty //
        Swal.fire({
            icon: "error",
            title: "Error",
            text: "Pallet Empty!",
            allowOutsideClick: false,
            // timer: 2000,
            footer: "Unable to splitting empty pallet"
        });
    }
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
<?= $this->extend('layouts/mobile_layout') ?>

<?= $this->section('title') ?>
Splitting - WMS Mobile New
<?= $this->endSection() ?>

<!-- page content start -->
<?= $this->section('content') ?>

<div class="input-field col s12">
  <input id="pallet" type="text" class="validate">
  <label for="pallet">Pallet Source</label>
  <span class="helper-text" id="pallet_helper" data-error="Invalid pallet code"></span>
</div>

<div class="input-field col s12">
  <input id="rack" type="text" readonly>
  <label for="rack">Rack Source</label>
</div>

<div class="row">
  <div class="input-field col s12">
    <a class="waves-effect waves-light btn-large green full-width" onclick="validate_form()">SPLIT</a>
  </div>
</div>

<div class="progress" style="display: none;">
  <div class="indeterminate"></div>
</div>


<hr/>

<!-- ITEMS LIST -->
<div id="items_list">

</div>


<style>
.btn{
  /* padding: 15px;  */
}

.card-content{
  border: 1px solid silver;
  /* padding: 10px; */
  margin: 5px;
}

.full-width {
  width: 100%;
}

.helper-text{
  display: none;
}
</style>

<script src="/assets/js/jquery.min.js"></script>
<script>
$(document).ready(function(){
  console.log('jquery loaded');
  // activate option select //
  $('select').formSelect();

  // select text on cursor focus //
  $('#pallet').focus(function(){
    $('#pallet').select();
  })
  $('#rack').focus(function(){
    $('#rack').select();
  })

  $('#pallet').focus();


  // autoload pallet and rack values from cookies //
//   $('#pallet').val(CookieUtils.get('pallet'));
//   $('#rack').val(CookieUtils.get('rack'));


  // - autocomplete pallet code - //
  $('#pallet').autocomplete({
    data: {},
    limit: 5, // max results
    minLength: 1, // start after 2 chars
    onAutocomplete: function(val) {
      console.log("Selected:", val);
      // autosave pallet code value //
      CookieUtils.set('pallet', val);
      // load items inside selected pallet //
      var pallet = val;
      load_items(pallet);
    }
  });

  // $('#pallet').on('keyup', function() {
  $('#pallet').on('input', function() {
    let query = $(this).val();

    if (query.length >= 1) {
      $.ajax({
        url: '/mobile/search_pallet',   // your endpoint
        data: { search: query },  // send query string
        success: function(res) {
          // assume res is array: ["Apple", "Banana", "Orange"]
          console.log(res);
          let data = {};
          res.forEach(item => { data[item] = null }); // Materialize expects { "Text": null }
          
          // update autocomplete source
          $('#pallet').autocomplete('updateData', data);
          $('#pallet').autocomplete('open'); // reopen dropdown
        }
      });
    }
  });


  // auto load items on pallet input keyup //
  $('#pallet').on('keyup', function() {
    var pallet = $(this).val();
    // console.log('keyup event' + input);
    if(pallet.length > 0){
        load_items(pallet);
    }
    
  });


  // - autocomplete rack code - //
  $('#rack').autocomplete({
    data: {},
    limit: 5, // max results
    minLength: 1, // start after 2 chars
    onAutocomplete: function(val) {
      console.log("Selected:", val);
      // autosave rack code value //
      CookieUtils.set('rack', val);
    }
  });

  $('#rack').on('input', function() {
    let query = $(this).val();

    if (query.length >= 1) {
      $.ajax({
        url: '/mobile/search_rack',   // your endpoint
        data: { search: query },  // send query string
        success: function(res) {
          // assume res is array: ["Apple", "Banana", "Orange"]
          console.log(res);
          let data = {};
          res.forEach(item => { data[item] = null }); // Materialize expects { "Text": null }
          
          // update autocomplete source
          $('#rack').autocomplete('updateData', data);
          $('#rack').autocomplete('open'); // reopen dropdown
        }
      });
    }
  });



  // load items inside pallet //
//   load_items();

  
});


// - load items inside pallet - //
function load_items(pallet){
  $.ajax({
    url: '/mobile/get_pallet_items_split/' + pallet, 
    type: 'GET',
    data: {
        // pallet: pallet,
    },
    dataType: 'json', 
    success: function(response) {
        console.log(response);
        if(response.status == "ok"){
          // - response ok - //
          console.log(response);
          // display items list //
          $('#items_list').html(response.html);
          // get rack source //
          $('#rack').val(response.rack);
          // refresh input labels //
          M.updateTextFields();

          // put items into cookies //
          var items_list = response.items_list;
          console.log(items_list);
          console.log(JSON.stringify(items_list));
          CookieUtils.set('items_list', JSON.stringify(response.items_list));
          CookieUtils.set('pallet_src', pallet);
          CookieUtils.set('rack_src', response.rack);
          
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
        $(".progress").show(); // display progress
    },
    complete: function () {
        $(".progress").hide(); // hide progress
    }
  });
}


//  validate forms //
function validate_form(){
  $(".progress").show(); // display progress
  var pallet = $('#pallet').val();
  var rack = $('#rack').val();

  var pallet_valid = false;
  var rack_valid = false;

  console.log(pallet.length);

  // if pallet not empty //
  if(pallet.length > 0){
    $.ajax({
      url: '/mobile/validate_pallet/' + pallet,
      type: 'GET',
      data: {},
      dataType: 'json', 
      success: function(response) {
          $(".progress").hide(); // hide progress
          console.log(response);
          if(response.status == "ok"){
            // - response ok - //
            console.log(response);
            // pallet code valid
            pallet_valid = true;
            $('#pallet_helper').hide();

            // - validate rack code - //
            // if rack not empty //
            if(rack.length > 0){
              $.ajax({
                url: '/mobile/validate_rack/' + rack,
                type: 'GET',
                data: {},
                dataType: 'json', 
                success: function(response) {
                    console.log(response);
                    if(response.status == "ok"){
                      // - response ok - //
                      console.log(response);
                      // rack code valid
                      rack_valid = true;
                      $('#rack_helper').hide();
                      // save staging //
                      save_staging();
                    }else if(response.status == "error"){
                      // - errors found - //
                      // invalid rack code - //
                      rack_valid = false;
                      $('#rack').focus();
                      $('#rack').select();
                      $('#rack_helper').show();
                      $('#rack').addClass('invalid').removeClass('valid');
                      M.toast({
                        html: 'Rack code not found!',
                        classes: 'red darken-1 white-text'
                      });
                    }
                },
                error: function(xhr, status, error) {
                    // if server send invalid JSON reply //
                    console.error('Error:', error); 
                    console.error('Invalid server response:', xhr.responseText);
                },
                beforeSend: function () {
                    $(".progress").show(); // display progress
                },
                complete: function () {
                    $(".progress").hide(); // hide progress
                }
              });
            }else{
              // empty rack code //
              rack_valid = false;
              $('#rack').focus();
              $('#rack').select();
              $('#rack_helper').show();
              $('#rack').addClass('invalid').removeClass('valid');
            }
            

          }else if(response.status == "error"){
            $(".progress").hide(); // hide progress
            // - errors found - //
            // invalid pallet code //
            console.log(' > invalid pallet code');
            pallet_valid = false;
            $('#pallet').focus();
            $('#pallet').select();
            $('#pallet_helper').show();
            $('#pallet').addClass('invalid').removeClass('valid');
            M.toast({
              html: 'Pallet code not found!',
              classes: 'red darken-1 white-text'
            });
          }
      },
      error: function(xhr, status, error) {
          $(".progress").hide(); // hide progress
          // if server send invalid JSON reply //
          console.error('Error:', error); 
          console.error('Invalid server response:', xhr.responseText);
      },
      beforeSend: function () {
          $(".progress").show(); // display progress
      },
      complete: function () {
          $(".progress").hide(); // hide progress
      }
    });
  }else{
    $(".progress").hide(); // hide progress
    pallet_valid = false;
    console.log(' > empty pallet code');
    $('#pallet').focus();
    $('#pallet').select();
    $('#pallet_helper').show();
    $('#pallet').addClass('invalid').removeClass('valid');
  }

  var result = pallet_valid && rack_valid;
  return result;
}


// - save staging data - //
function save_staging(){
  $(".progress").show(); // display progress
  // get items list //
  var items_list = JSON.parse(CookieUtils.get('items_list'));
  console.log(items_list.length);
  // if items list not empty //
  if(items_list.length > 0){
    //if(confirm("Confirm save palletizing?")){
      $(".progress").show(); // display progress
      var transaction = $('#transaction').val();
      var doc_no = $('#doc_no').val();
      var pallet = $('#pallet').val();
      var rack = $('#rack').val();
    
      // create item data //
      var data = Array();
      data['pallet'] = $('#pallet').val();
      data['rack'] = $('#rack').val();
      
      console.log(data);
      console.log(' > saving staging items');
      // send item data to server //
      $.ajax({
        url: '/staging/save',
        type: 'GET',
        data: {
          pallet: pallet,
          rack: rack,
        },
        dataType: 'json', 
        success: function(response) {
            console.log(response);
            if(response.status == "ok"){
              // - response ok - //
              console.log(response);
              M.toast({
                html: 'Staging saved!',
                classes: 'green darken-1 white-text'
              });

              // reset form //
              CookieUtils.remove('pallet');
              CookieUtils.set('rack', 'TEMP_REC');
              $('#pallet').val('');
              $('#rack').val('');
              // $('#rack').val(CookieUtils.get('rack'))
              $('#pallet').focus();
              // clear items list //
              load_items();
              
            }else if(response.status == "error"){
              // - errors found - //
              M.toast({
                html: 'Error!',
                classes: 'red darken-1 white-text'
              });
            }
        },
        error: function(xhr, status, error) {
            // if server send invalid JSON reply //
            console.error('Error:', error); 
            console.error('Invalid server response:', xhr.responseText);
        },
        beforeSend: function () {
            $(".progress").show(); // display progress
        },
        complete: function () {
            $(".progress").hide(); // hide progress
        }
      });
    // }
  }else{
    // pallet empty //
    M.toast({
      html: 'Empty pallet stock!',
      classes: 'red darken-1 white-text'
    });
  }

}



// - test function - //
function test(){
  alert('test function');
  console.log($('#transaction').val());
  // display toast message //
  M.toast({html: 'I am a toast!'})
}
</script>


<?= $this->endSection() ?>
<!-- page content end -->
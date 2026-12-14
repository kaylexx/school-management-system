<?php
require_once __DIR__ . '/../lib/auth.php';
require_role(ROLE_ADMIN);
?>
<?php include ('head.php'); ?>
  <!-- Navbar -->
  <?php include ('header.php'); ?>
  <!-- /.navbar -->
    <!-- Main Sidebar Container -->
    <?php include('LeftMenu.php'); ?> 
    <!-- Main Sidebar End Here -->
  <!-- Content Wrapper. Contains page content -->
<!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h3>School</h3>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">School</li>
            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <!-- New Row -->
        <div class="row">
          <!-- left column -->
          <div class="col-md-12">
          <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Existing School(s)</h3>
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-default" style="float:right">
                New School
              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example2" class="table table-bordered table-hover">
                  <thead>
                  <tr>
                    <th style= "width:10px;">SN</th>
					<th>School Name </th>
					<th>Principal </th>
					<th>Address </th>
					<th style= "width:50px;">Contact</th>
					 <th style= "width:50px;">View</th>
                    <th style= "width:50px;">Update</th>
                    <th style= "width:50px;">Delete</th>
                  </tr>
                  </thead>
                  <tbody id="tableData" >

                  </tbody>
                </table>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->
          </div>
        </div>

        <!-- End of Row -->
        
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
    <!-- Modal Start here -->
    <div class="modal fade" id="modal-default">
        <div class="modal-dialog">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Create New School</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
              <div class="modal-body">
                <form id="quickForm" method="post">
					<!-- Row 1 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
                               <label for="schoolname">School Name</label>
							  <input type="text" id ="schoolname" name="schoolname" class="form-control" placeholder="Enter School Name">
                            </div>
                        </div>
                    
						<!-- Row 1 Col2 -->
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
                              <label>Principal</label>
                                <select class="form-control select2" id="principal">
                                    <option value="0">-- Select Principal Name --</option>
                                </select>  
                            </div>
                        </div>
                    </div>
					<!-- Row 2 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
                               <label for="schoollocation">School Location</label>
							  <input type="text" id ="schoollocation" name="schoollocation" class="form-control" placeholder="Enter School Locatioin">
                            </div>
                        </div>
						<!-- Row 2 Col 2 -->
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
                               <label for="schoolcontact">School Contact</label>
							  <input type="text" id ="schoolcontact" name="schoolcontact" class="form-control"  placeholder="Enter School Contact No">
                            </div>
                        </div>
                    </div>
					
					<!-- Row 3 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
                               <label for="schoolfax">School Fax</label>
							  <input type="text" id ="schoolfax" name="schoolfax" class="form-control" placeholder="Enter School Fax">
                            </div>
                        </div>
						<!-- Row 3 Col 3 -->
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
                               <label for="schoolurl">School Web Address</label>
							  <input type="text" id ="schoolurl" name="schoolurl" class="form-control" placeholder="Enter School Web Address">
                            </div>
                        </div>
                    </div>
                </form>
              </div>
              <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary"id="insertschool" name="insertschool">Save</button>
                <input type="hidden" name="programmeID" id="programmeID">
              </div>
          </div>
        <!-- /.modal-content -->
      </div>
      <!-- /.modal-dialog -->

    <!-- Modal End here -->
    
  </div>
  <!-- /.content-wrapper -->
</div>
<!-- ./wrapper -->
<?php include('footer.php'); ?> 
  <!-- Footer End here-->

  <script type="text/javascript">
    $(document).ready(function (){
		var principalID = 0;
		
		const buttonID=0;
      //Load the Table
		LoadContent();
		retrieveCategory();
		
      $('#insertschool').click(function(e){
        if ($('#schoolname').val().length ==0) {
          alert("School name cannot be empty");
        }else if ($('#principal').val().length ==0){
			alert("kindly select a Principal");
		} else if ($('#schoollocation').val().length==0){
			alert("Please, supply the school address");
		}else if ($('#schoolcontact').val().length==0){
			alert("Please, supply the phone number");
		}else if ($('#schoolfax').val().length ==0){
			alert("Fax cannot be empty");
		}else if (isURL($('#schoolurl').val())==false){
			alert("Invalid website Address");
		}else{
			
			//const button = document.getElementById('insertschool'); // Replace 'myButton' with the actual ID of your button
			//const buttonText =  button.innerText;
			var buttonText = $('#insertschool').text();
			if (buttonText=="Save"){
				insertData();
			}else{
				alert("You have clicked Update");
			}
			
        }
      })
      
		$('#principal').change(function () {
            var selectedPrincipal = $(this);
            principalID=selectedPrincipal.val();
        });
		
		$('#gender').change(function () {
            var selectedGender = $(this);
            gender=selectedGender.val();
        });
	});
	
	function isURL(text) {
		const urlRegex = /^(https?:\/\/)?([\w-]+\.)+[\w-]+(\/[\w-]*)*$/;
		return urlRegex.test(text);
	}
	
	function myUpdate() {
		confirm("You clicked Update");
	}
	
	function myDelete() {
		alert("You clicked Delete");
	}
	
	
	function retrieveCategory(){
      $('#principal').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'schooldata.php',
          data: {action: 'Loadprincipal' },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var userID =  response[i]['userID'];
                var principalName = response[i]['principalName'];
                $("#principal").append("<option value='"+ userID +"'>" + principalName + "</option>");
            }
        }
      });
    }
	

    function insertData(){
      event.preventDefault();
          var schoolName=$("#schoolname").val().toUpperCase().trim();
		  var schoolContact=$("#schoolcontact").val().trim();
		  var schoolLocation=$("#schoollocation").val().toUpperCase().trim();
		  var principal=$("#principal").val().trim();
		  var fax=$("#schoolfax").val().toUpperCase().trim();
		  var url=$("#schoolurl").val().trim();
		  $.ajax({
          type: "POST",
          url: "schooldata.php",
          data: {action: "insert", schoolName: schoolName,schoolContact:schoolContact,
		  schoolLocation:schoolLocation,principal:principal,fax:fax, url:url},
          //cache:disable,
          success: function(data) {
           alert(data);
           document.getElementById('quickForm').reset();
           $('#modal-default').modal('hide');
					 $('#example2').DataTable().ajax.reload();
          
        }});
         

    }
	
	
	
    function LoadContent(){
      var dataTable = $('#example2').DataTable({
					"processing":true,
					"serverside":true,
					"order":[],
					"ajax": {
						url: 'schooldata.php',
						method:'POST',
						data: {action:"LoadContent"},
					},
					"columnDefs":[
						{
							
							//{"defaultContent":"<button id='teste' type='button' data-bs-toggle='modal' data-bs-target='#exampleModal' class='btn btn-light-primary'> Detalhes </button>"},
							"target":[0,5,6],
							"orderable":false,
						},
					],
		}) ;
	}
	
	function retireveSingle(){
		event.preventDefault();
          
          $.ajax({
          type: "POST",
          url: "userdata.php",
          data: {action: "retrieve", userID:buttonID},
          //cache:disable,
          success: function(data) {
			// var user = JSON.parse(data);
           // $("#surname").text(user.surName);
           // $("#firstname").text(user.firstName);
          //  $("#userPhone").text(user.phone);
           // $("#userAddress").text(user.address);
		   // document.getElementById('totalquestion').innerHTML=response;
		   var response =JSON.stringify(data)
		   var parse =JSON.stringify(response)
		   alert(parse.userID);
          
        }});
		
	}
  </script>

 <!-- <?php include ('buttom.php'); ?>  -->


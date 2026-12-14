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
            <h3>User</h3>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">User</li>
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
                <h3 class="card-title">Existing User(s)</h3>
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-default" style="float:right">
                New User
              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example2" class="table table-bordered table-hover">
                  <thead>
                  <tr>
                    <th style= "width:10px;">SN</th>
					<th>First Name </th>
					<th>Middle Name </th>
					<th>Last Name </th>
					<th style= "width:50px;">Category</th>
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
              <h5 class="modal-title">Create New User</h5>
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
                                <label>Title</label>
                                <select class="form-control select2" id="title">
                                    <option value="0">-- Select Title --</option>
									 <option value="Mr">Mr</option>
									  <option value="Mrs">Mrs</option>
									   <option value="Ms">Ms</option>
									    <option value="Dr">Dr</option>
                                </select>  
                            </div>
                        </div>
						<div class ="col-md6"> <!-- Col2-->
							<div class="form-group">
							  <label for="surname">Sur Name</label>
							  <input type="text" id ="surname" name="surname" class="form-control" id="surname" placeholder="Enter Surname">
							</div>
						</div>
                    </div>
					<!-- Row 2 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
							  <label for="firstname">First Name</label>
							  <input type="text" id ="firstname" name="firstname" class="form-control" id="firstname" placeholder="Enter Firstname">
							</div>
                        </div>
						<div class ="col-md6"> <!-- Col2-->
							<div class="form-group">
							  <label for="firstname">Middle Name</label>
							  <input type="text" id ="middlename" name="middlename" class="form-control" id="middlename" placeholder="Enter Middlename">
							</div>
						</div>
                    </div>
                    
					<!-- Row 3 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
							  <label for="email">email</label>
							  <input type="text" id ="email" name="email" class="form-control" id="email" placeholder="Enter email">
							</div>
                        </div>
						<div class ="col-md6"> <!-- Col2-->
							<div class="form-group">
							  <label for="phoneno">Phone No.</label>
							  <input type="text" id ="phoneno" name="phoneno" class="form-control" id="phoneno" placeholder="Enter Phone No">
							</div>
						</div>
                    </div>
					<!-- Row 4 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
							<div class="form-group">
                                <label>user Category</label>
                                <select class="form-control select2" id="category">
                                    <option value="0">-- Select Job Title/Category --</option>
                                </select>  
                            </div>
                        </div>
						<div class ="col-md6"> <!-- Col2-->
							<div class="form-group">
                                <label>Gender</label>
                                <select class="form-control select2" id="gender">
                                    <option value="">-- Select Gender --</option>
									 
                                </select>  
                            </div>
						</div>
                    </div>
					<div class="row">
                        <div class="col-md-12"> <!-- Col1 -->
							<div class="form-group">
                                <label>School</label>
                                <select class="form-control select2" id="school">
                                    <option value="0">-- Select School --</option>
                                </select>  
                            </div>
                        </div>
                    </div>
                </form>
              </div>
              <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary"id="insertuser" name="insertuser">Save</button>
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
		var categoryID = 0;
		var gender=0;
		var isMail =false;
		const buttonID=0;
		var schoolID=0;
      //Load the Table
		LoadContent();
		retrieveGender()
		retrieveCategory();
		loadSchool();
      $('#insertuser').click(function(e){
        if ($('#surname').val().length ==0) {
          alert("Surname cannot be empty");
        }else if ($('#firstname').val().length ==0){
			alert("First name cannot be empty");
		} else if ($('#email').val().length==0){
			alert("Please, supply the email address");
		}else if ($('#phoneno').val().length==0){
			alert("Please, supply the phone number");
		}else if (isEmail($('#email').val())==false){
			alert("Invalid Email Address");
		}else{
			
			const button = document.getElementById('insertuser'); // Replace 'myButton' with the actual ID of your button
			const buttonText =  button.innerText;
			if (buttonText=="Save"){
				insertData();
			}else{
				alert("You have clicked Update");
			}
			
        }
      })
      
		$('#category').change(function () {
            var selectedcategory = $(this);
            categoryID=selectedcategory.val();
        });
		
		$('#gender').change(function () {
            var selectedGender = $(this);
            gender=selectedGender.val();
        });
		
		$('#school').change(function () {
            var selectedSchool = $(this);
            schoolID=selectedSchool.val();
        });
	});
	
	
	function retrieveGender(){
      $('#gender').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'userdata.php',
          data: {action: 'loadGender' },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var genderID =  response[i]['genderID'];
                var gender = response[i]['gender'];
                $("#gender").append("<option value='"+ genderID +"'>" + gender + "</option>");
            }
        }
      })
    }
	
	function myView() {
		//alert(event.srcElement.id);
		const button = document.getElementById("insertuser");
		button.textContent = "Save"; // Changes the text to "New Text"
		button.disabled = true;
		buttonID =event.srcElement.id;
		retireveSingle();
		$('#modal-default'). modal('show');
	}
	
	function myUpdate() {
		confirm("You clicked Update");
	}
	
	function myDelete() {
		alert("You clicked Delete");
	}
	
	
	function retrieveCategory(){
      $('#gender').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'userdata.php',
          data: {action: 'loadCategory' },
          success: function(response) {
			  
            var len=response.length;
            for( var i = 0; i<len; i++){
                var categoryID =  response[i]['categoryID'];
                var categoryName = response[i]['category'];
                $("#category").append("<option value='"+ categoryID +"'>" + categoryName + "</option>");
            }
        }
      });
    }
	
	function isEmail(text) {
		const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
		return emailRegex.test(text);
	}

    function insertData(){
      event.preventDefault();
          var surname=$("#surname").val().toUpperCase().trim();
		  var firstname=$("#firstname").val().toUpperCase().trim();
		  var middlename=$("#middlename").val().toUpperCase().trim();
		  var email=$("#email").val().trim();
		  var phoneno=$("#phoneno").val().toUpperCase().trim();
		  var categoryID=$("#category").val().trim();
		  var gender =$("#gender").val().trim();
		  var title=$("#title").val().trim();
		  var schoolID=$("#school").val().trim();
          $.ajax({
          type: "POST",
          url: "userdata.php",
          data: {action: "insert", surname: surname,firstname:firstname,middlename:middlename,
		  email:email,phoneno:phoneno,categoryID:categoryID, gender:gender,title:title,schoolID:schoolID},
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
						url: 'userdata.php',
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
			//$('#title').val( data['title']);
			 var selectedItem =data['title'];
			document.getElementById('title').value =data['title'];
			document.getElementById('surname').value = data['surName'];
			document.getElementById('firstname').value = data['firstName'];
			document.getElementById('middlename').value = data['middleName'];
			document.getElementById('category').value = data['category'];
			document.getElementById('gender').value = data['gender'];
			document.getElementById('email').value = data['email'];
			document.getElementById('phoneno').value = data['phone'];
			const mybutton =document.getElementById('insertuser');
			const title =document.getElementById('title');
			const surname =document.getElementById('surname');
			const firstname =document.getElementById('firstname');
			const middlename =document.getElementById('middlename');
			const email =document.getElementById('email');
			const phoneno  =document.getElementById('phoneno');
			const category =document.getElementById('category');
			const gender =document.getElementById('gender');
			
			title.disabled =true;
			mybutton.disabled =true ;
			surname.disabled=true;
			firstname.disabled =true;
			middlename.disabled=true;
			email.disabled=true;
			phoneno.disabled=true;
			category.disabled=true;
			category.disabled=true;
			gender.disabled =true;
			
			console.val(data['title']);
        }});
		
	}
	
	function loadSchool(){
      $('#gender').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'schooldata.php',
          data: {action: 'loadschool' },
          success: function(response) {
			  
            var len=response.length;
            for( var i = 0; i<len; i++){
                var schoolID =  response[i]['schoolID'];
                var schoolName = response[i]['schoolName'];
                $("#school").append("<option value='"+ schoolID +"'>" + schoolName + "</option>");
            }
        }
      });
    }
  </script>

 <!-- <?php include ('buttom.php'); ?>  -->


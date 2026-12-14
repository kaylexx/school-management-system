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
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h3>Department</h3>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Department</li>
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
                <h3 class="card-title">Existing Department</h3>
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-default" style="float:right">New Department
              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example2" class="table table-bordered table-hover">
                  <thead>
                  <tr>
                    <th style="width:10px;">ID</th>
                    <th>Department</th>
                    <th>School</th>
                    <th style="width:30px;">View</th>
                    <th style="width:30px;">Update</th>
                    <th style="width:30px;">Delete</th>
                  </tr>
                  </thead>
                  <tbody>
                  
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
  </div>
  <!-- /.content-wrapper -->

  <!-- MODAL HERE> -->
<!-- Modal Start here -->
<div class="modal fade" id="modal-default">
    <div class="modal-dialog">
        <div class="modal-content">
          <div class="row">
          <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">New Department</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form id="quickForm">
                <div class="card-body">
                <div class="form-group ">
                  <label for="school">School</label>
                  <select class="custom-select rounded-0" id="school">
                  <option value="0">-- Select School --</option>
                    
                  </select>
                </div>
                  <div class="form-group">
                    <label for="programmetype">Department Name</label>
                    <input type="text" name="department" class="form-control" id="department" placeholder="Enter Department Name">
                  </div>
                </div>
                <!-- /.card-body -->
              </form>
            </div>
            <!-- /.card -->
            </div>
          <!--/.col (left) -->
              <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal" style="float:right">Close</button>
                <button type="button" class="btn btn-primary"id="insertdepartment" name="insertdepartment" style="float:right">Save</button>
                <input type="hidden" name="programmetypeID" id="programmetypeID">
              </div>
          </div>
        <!-- /.modal-content -->
      </div>
      <!-- /.modal-dialog -->

    <!-- Modal End here -->
    
  </div>

  
  
</div>
<!-- ./wrapper -->
  
<!-- ./wrapper -->
  <!-- /.content-wrapper END Here -->
  <!-- Footer Start Here-->
  <?php include('footer.php'); ?> 
  <!-- Footer End here-->


<script type="text/javascript">

    $(document).ready(function (){
        
          var schoolID=0;
          loadSchool();
          loadDepartment();
          $('#insertdepartment').click(function(e){
            if ($('#department').val().length ==0) {
              alert("You've not entered department name!");
            }else if (schoolID<=0){
              alert("You have not selected any school");
            }
            else {
              saveDepartment(schoolID);
            }
            
          })

          $("#school").change(function () {
								var selectedSchool = $(this);
							  schoolID=selectedSchool.val();
						});
    });

    function loadSchool(){
        $('#school').find('option').not(':first').remove();
        $.ajax({
            type: 'POST',
            url: 'departmentdata.php',
            data: {action: 'LoadSchool' },
            success: function(response) {
              var len=response.length;
              for( var i = 0; i<len; i++){
                  var schoolID =  response[i]['schoolID'];
                  var schoolName = response[i]['schoolName'];
                  $("#school").append("<option value='"+ schoolID +"'>" + schoolName + "</option>");  
              }
          }
        })
      }

    function loadDepartment(){
      var dataTable = $('#example2').DataTable({
					"processing":true,
					"serverside":true,
					"order":[],
					"ajax": {
						url: 'departmentdata.php',
						method:'POST',
            data: {action:"LoadContent"},
					},
					"columnDefs":[
						{
							"target":[0,5,6],
							"orderable":false,
						},
					],
				}) ;

    }

    function saveDepartment(schoolID){
      event.preventDefault();
          var departmentName=$("#department").val().toUpperCase().trim();
          $.ajax({
          type: "POST",
          url: "departmentdata.php",
          data: {action: "insert", departmentname: departmentName, schoolID: schoolID},
          //cache:disable,
          success: function(data) {
            alert(data);
           document.getElementById('quickForm').reset();
           $('#modal-default').modal('hide');
					 $('#example2').DataTable().ajax.reload();
          
        }});
          
    }

    
</script>

  <!-- <?php include ('buttom.php'); ?> -->
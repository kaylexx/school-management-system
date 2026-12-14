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
<!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h3>Programme Type</h3>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Programme Type</li>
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
                <h3 class="card-title">Existing Programme Type</h3>
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-default" style="float:right">
                New Programme Type
              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example2" class="table table-bordered table-hover">
                  <thead>
                  <tr>
                    <th style= "width:10px;">SN</th>
                    <th>Programme Type</th>
                    <th>Programme</th>
                    <th style= "width:50px;"> Update</th>
                    <th style= "width:50px;"> Delete</th>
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
  </div>
  <!-- /.content-wrapper -->
  
  
</div>
<!-- ./wrapper -->


<!-- MODAL HERE> -->


<!-- Modal Start here -->
<div class="modal fade" id="modal-default">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Programme</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                  <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="quickForm">
                <div class="card-body">
                  <div class="form-group ">
                    <label for="programmename">Programme Name</label>
                    <select class="custom-select rounded-0" id="programmename"name ="programmename">
                        <option value="0">-- Select Programme --</option>
                    </select>
                  </div>
                    <div class="form-group">
                      <label for="programmetype">Programme Type Name</label>
                      <input type="text" name="programmetype" class="form-control" id="programmetype" placeholder="Enter Programme Type">
                    </div>
                    
                </div>
                  <!-- /.card-body -->
              </form>

              
              <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary"id="insertprogrammetype" name="insertprogrammetype">Save</button>
                <input type="hidden" name="programmetypeID" id="programmetypeID">
              </div>
          </div>
        <!-- /.modal-content -->
      </div>
      <!-- /.modal-dialog -->

    <!-- Modal End here -->
    
  </div>
  <?php include('footer.php'); ?> 
  <!-- Footer End here-->

  <script type="text/javascript">

    $(document).ready(function (){
        
          var programmeValue=0;
          loadProgramme();
          loadProgrammetype();
          $('#insertprogrammetype').click(function(e){
            if ($('#programmetype').val().length ==0) {
              alert("You've not entered programme type!");
            }else if (programmeValue<=0){
              alert("You have not selected any programme");
            }
            else {
              saveProgrammeType(programmeValue);
            }
            
          })

          $("#programmename").change(function () {
								var selectedProgramme = $(this);
								programmeValue=selectedProgramme.val();
						});
    });

    function loadProgramme(){
        $('#programmename').find('option').not(':first').remove();
        $.ajax({
            type: 'POST',
            url: 'programmetypedata.php',
            data: {action: 'LoadProgramme' },
            success: function(response) {
              var len=response.length;
              for( var i = 0; i<len; i++){
                  var programmeID =  response[i]['programmeID'];
                  var programmeName = response[i]['programmeName'];
                  $("#programmename").append("<option value='"+programmeID+"'>" + programmeName + "</option>");  
              }
          }
        })
      }

    function loadProgrammetype(){
      var dataTable = $('#example2').DataTable({
					"processing":true,
					"serverside":true,
					"order":[],
					"ajax": {
						url: 'programmetypedata.php',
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

    function saveProgrammeType(programmeID){
      event.preventDefault();
          var programmeType=$("#programmetype").val().toUpperCase().trim();
          $.ajax({
          type: "POST",
          url: "programmetypedata.php",
          data: {action: "insert", programmetype: programmeType},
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
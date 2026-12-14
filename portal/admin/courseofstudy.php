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
            <h3>Course of Study</h3>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Course of Study</li>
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
                <h3 class="card-title">Existing Course of study</h3>
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-default" style="float:right">New Course of Study
              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example2" class="table table-bordered table-hover">
                  <thead>
                  <tr>
                    <th style ="width:5%" >ID</th>
                    <th>Course of Study</th>
                    <th>Department</th>
                    <th>Programme Type</th>
                    <th style ="width:5%" >View</th>
                    <th style ="width:5%" >Update</th>
                    <th style ="width:5%" >Delete</th>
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
                  <label for="programmetype">Programme Type</label>
                  <select class="custom-select rounded-0" id="programmetype">
                    <option value="0">-- Select Programme Type --</option>
                  </select>
                </div>
                <div class="form-group ">
                  <label for="department">Department</label>
                  <select class="custom-select rounded-0" id="department">
                    <option value="0">-- Select Department --</option>
                  </select>
                </div>
                  <div class="form-group">
                    <label for="courseofstudy">Course of Study</label>
                    <input type="text" name="courseofstudy" class="form-control" id="courseofstudy" placeholder="Enter Course of Study">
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
                <button type="button" class="btn btn-primary"id="btnsave" name="btnsave" style="float:right">Save</button>
                <input type="hidden" name="courseofstudyID" id="courseofstudyID">
              </div>
          </div>
        <!-- /.modal-content -->
      </div>
      <!-- /.modal-dialog -->

    <!-- Modal End here -->

  
  </div>
</div>
<!-- ./wrapper -->
<?php include('footer.php'); ?> 
  <!-- Footer End here-->

  <script type="text/javascript">

$(document).ready(function (){
    
      var departmentID = 0;
      var programmetypeID = 0;
      loadDepartment();
      loadProgrammeType();
      loadcourse();
      $('#btnsave').click(function(e){
        if (programmetypeID<=0){
          alert("Please, select a programme type!");
        }else if (departmentID<=0){
          alert("Please, select a department!");
        }else if ($('#courseofstudy').val().length ==0) {
          alert("You've not entered Course of Study!");
        }else {
          savecourseofStudy(programmetypeID,departmentID);
        }
        
      })

      $('#programmetype').change(function () {
            var selectedprogrammeType = $(this);
            programmetypeID=selectedprogrammeType.val();
      });

      $('#department').change(function () {
          var selectedDepartment = $(this);
          departmentID=selectedDepartment.val();
      });
});

function loadDepartment(){
    $('#department').find('option').not(':first').remove();
    $.ajax({
        type: 'POST',
        url: 'courseofstudydata.php',
        data: {action: 'LoadDepartment' },
        success: function(response) {
          var len=response.length;
          for( var i = 0; i<len; i++){
              var departmentID =  response[i]['departmentID'];
              var departmentName = response[i]['departmentName'];
              $("#department").append("<option value='"+ departmentID +"'>" + departmentName + "</option>");  
          }
      }
    })
  }

  function loadProgrammeType(){
    $('#programmetype').find('option').not(':first').remove();
    $.ajax({
        type: 'POST',
        url: 'courseofstudydata.php',
        data: {action: 'LoadProgrammeType' },
        success: function(response) {
          var len=response.length;
          for( var i = 0; i<len; i++){
              var programmetypeID =  response[i]['programmetypeID'];
              var programmetypeName = response[i]['programmetypeName'];
              $("#programmetype").append("<option value='"+ programmetypeID +"'>" + programmetypeName + "</option>");  
          }
      }
    })
  }

function loadcourse(){
  var dataTable = $('#example2').DataTable({
      "processing":true,
      "serverside":true,
      "order":[],
      "ajax": {
        url: 'courseofstudydata.php',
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

function savecourseofStudy(programmetypeID, departmentID){
  event.preventDefault();
      var courseofstudy=$("#courseofstudy").val().toUpperCase().trim();
      $.ajax({
      type: "POST",
      url: "courseofstudydata.php",
      data: {action: "insert", courseofstudy:courseofstudy, programmetypeID: programmetypeID, departmentID: departmentID},
      //cache:disable,
      success: function(data) {
        alert(data);
       document.getElementById('quickForm').reset();
       $('#modal-default').modal('hide');
       $('#example2').DataTable().ajax.reload();
      
    }});

      
}


</script>
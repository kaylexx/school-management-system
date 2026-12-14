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
            <h1>Create Course</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Course Registration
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
                <h3 class="card-title">Existing Course(s)</h3>
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-default" style="float:right">New Course              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example2" class="table table-bordered table-hover">
                  <thead>
                  <tr>
                    <th style="width:10px;">SN</th>
                    <th>Code</th>
                    <th>Title</th>
                    <th>Course of Study</th>
                    <th style="width:30px;">Level</th>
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
                <h3 class="card-title">New Course</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form id="quickForm">
                <div class="card-body">
                    <!-- Row 1 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
                            <div class="form-group">
                                <label>Programme</label>
                                <select class="form-control select2" style="width: 100%;"  id="programme">
                                    <option value="0">-- Select Programme --</option>
                                </select>  
                            </div>
                        </div>
                        <div class="col-md-6"> <!-- Col2 -->
                            <div class="form-group">
                                <label>Programme Type</label>
                                <select class="form-control select2" style="width: 100%;"  id="programmetype">
                                    <option value="0">-- Select Programme Type --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <!-- Row 2 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
                            <div class="form-group">
                                <label>School</label>
                                <select class="form-control select2" style="width: 100%;"  id="school">
                                    <option value="0">-- Select School --</option>
                                </select>  
                            </div>
                        </div>
                        <div class="col-md-6"> <!-- Col2 -->
                            <div class="form-group">
                                <label>Department</label>
                                <select class="form-control select2" style="width: 100%;"  id="department">
                                    <option value="0">-- Select Department --</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <!-- Row 3 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
                            <div class="form-group">
                                <label>Courses of Study</label>
                                <select class="form-control select2" style="width: 100%;"  id="courseofstudy">
                                    <option value="0">-- Select Course of Study --</option>
                                </select>  
                            </div>
                        </div>
                        <div class="col-md-6"> <!-- Col2 -->
                            <div class="form-group">
                                <label>Level</label>
                                <select class="form-control select2" style="width: 100%;"  id="level">
                                    <option value="0">-- Select Level --</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Row 4 -->
                    <div class="row">
                        <div class="col-md-6"> <!-- Col1 -->
                            <div class="form-group">
                                <label for="courseofstudy">Course Code</label>
                                <input type="text" name="coursecode" class="form-control" id="coursecode" placeholder="Enter Course Code">  
                            </div>
                        </div>
                        <div class="col-md-6"> <!-- Col2 -->
                            <div class="form-group">
                                <label for="courseofstudy">Course Title</label>
                                <input type="text" name="coursetitle" class="form-control" id="coursetitle" placeholder="Enter Course Title">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer ">
                        <button type="button" class="btn btn-default" data-dismiss="modal" style="float:left">Close</button>
                        <button type="button" class="btn btn-primary"id="btnsave" name="btnsave" style="float:right">Save</button>
                    </div>



                </div> <!-- /.card-body -->
              </form>
            </div>
            <!-- /.card -->
            <!-- /.card-body -->
              </form>
            </div>
            <!-- /.card -->
            </div>
          <!--/.col (left) -->
          <!-- right column -->
          <div class="col-md-6">

          </div>
          <!--/.col (right) -->
        </div>
        <!-- /.row -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->
<?php include('footer.php'); ?> 
  <!-- Footer End here-->

<script type="text/javascript">

    $(document).ready(function (){
          var schoolID=0;
          var programmeID=0;
          var departmentID = 0;
          var programmetypeID = 0;
          var courseofstudyID=0
          var levelID=0;
          loadProgramme();
          loadProgrammeType();
          loadSchool();
          loadsession();
          loadcourse();

          $('#btnsave').click(function(e){
            if (programmeID<=0){
              alert("Please, select a programme!");
            }else if (programmetypeID<=0){
              alert("Please, select a programme type!");
            }else if (departmentID<=0){
              alert("Please, select a department!");
            }else if (courseofstudyID<=0){
              alert("Please, select a department!");
            }else if ($('#coursecode').val().length ==0) {
              alert("You've not entered a course code!");
            }else if ($('#coursetitle').val().length ==0) {
              alert("You've not entered a course title!");
            }else {
              saveCourse(programmeID,programmetypeID,departmentID,courseofstudyID,levelID);
            }
            
          })

          $('#programme').change(function () {
                var selectedProgramme = $(this);
                programmeID=selectedProgramme.val();
          });

          $('#programmetype').change(function () {
                var selectedProgrammetype = $(this);
                programmetypeID=selectedProgrammetype.val();
                loadLevel(programmetypeID);
          });

          $('#school').change(function () {
                var selectedSchool = $(this);
                schoolID=selectedSchool.val();
                loadDepartment(schoolID);
          });

          $('#department').change(function () {
              var selectedDepartment = $(this);
              departmentID=selectedDepartment.val();
              loadCourseofstudy(departmentID);
          });
          $('#courseofstudy').change(function () {
              var selectedCourseofstudy = $(this);
              courseofstudyID=selectedCourseofstudy.val();
          });
          $('#level').change(function () {
              var selectedLevel = $(this);
              levelID=selectedLevel.val();
          });
    });

    function loadProgramme(){
      $('#programme').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'programmetypedata.php',
          data: {action: 'LoadProgramme' },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var programmeID =  response[i]['programmeID'];
                var programmeName = response[i]['programmeName'];
                $("#programme").append("<option value='"+ programmeID +"'>" + programmeName + "</option>");  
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

    function loadDepartment(schoolID){
      $('#department').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'uploaddata.php',
          data: {action: 'LoadDepartment', schoolID:schoolID },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var departmentID =  response[i]['departmentID'];
                var departmentName = response[i]['departmentName'];
                $("#department").append("<option value='"+ departmentID  +"'>" + departmentName + "</option>");  
            }
        }
      })
    }

    function loadCourseofstudy(departmentID){
      $('#courseofstudy').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'uploaddata.php',
          data: {action: 'LoadCourseofstudy', departmentID:departmentID },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var courseofstudyID =  response[i]['courseofstudyID'];
                var courseofstudy = response[i]['courseofstudy'];
                $("#courseofstudy").append("<option value='"+ courseofstudyID  +"'>" + courseofstudy + "</option>");  
            }
        }
      })
    }

    function loadsession(){
      $('#session').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'uploaddata.php',
          data: {action: 'LoadSession' },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var sessionID =  response[i]['sessionID'];
                var sessionName = response[i]['session'];
                $("#session").append("<option value='"+ sessionID +"'>" + sessionName + "</option>");  
            }
        }
      })
    }

    function loadLevel(programmetypeID){
      $('#level').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'uploaddata.php',
          data: {action: 'LoadLevel', programmetypeID:programmetypeID },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var levelID =  response[i]['levelID'];
                var levelName = response[i]['levelName'];
                $("#level").append("<option value='"+ levelID +"'>" + levelName + "</option>");  
            }
        }
      })
    }

    function saveCourse(programmeID,programmetypeID,departmentID,courseofstudyID,levelID){
          event.preventDefault();
          var courseCode=$("#coursecode").val().toUpperCase().trim();
          var courseTitle=$("#coursetitle").val().toUpperCase().trim();
          $.ajax({
          type: "POST",
          url: "coursedata.php",
          data: {action: "insert", courseCode: courseCode, courseTitle: courseTitle, courseofstudyID: courseofstudyID,
                  levelID: levelID, departmentID: departmentID, programmeID: programmeID, programmetypeID: programmetypeID},
          //cache:disable,
          success: function(data) {
            alert(data);
            document.getElementById('quickForm').reset();
            $('#modal-default').modal('hide');
            $('#example2').DataTable().ajax.reload();
          
        }});
          
    }

    function loadcourse(){
      var dataTable = $('#example2').DataTable({
          "processing":true,
          "serverside":true,
          "order":[],
          "ajax": {
            url: 'coursedata.php',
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
    

</script>

  <!-- <?php include ('buttom.php'); ?> -->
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
            <h1>Upload Question</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Upload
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
                <h3 class="card-title">Question Bank</h3>
                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#modal-default" style="float:right">New Upload             </div>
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
                    <th style="width:30px;">Session</th>
                    <th style="width:30px;">Action</th>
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
  <!-- MODAL HERE> -->
<!-- Modal Start here -->
<div class="modal fade" id="modal-default">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
        <div class="row">
          <!-- left column -->
          <div class="col-md-12">
            <!-- jquery validation -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Question Upload</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form id="quickForm" enctype="multipart/form-data">
                <div class="card-body">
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
                  <!-- Row 3-->
                  <div class="row">
                    <div class="col-md-6"> <!-- Col1 -->
                      <div class="form-group">
                        <label>Course of Study</label>
                        <select class="form-control select2" style="width: 100%;"  id="courseofstudy">
                        <option value="0">-- Select Course of Study --</option>

                        </select>
                      </div>
                    </div>
                    <div class="col-md-6"> <!-- Col2 -->
                      <div class="form-group">
                        <label>Session</label>
                        <select class="form-control select2" style="width: 100%;"  id="session">
                          <option value="0">-- Select Session --</option>
                        </select>
                      </div>
                    </div>
                  </div>
                  <!-- Row 4-->
                  <div class="row">
                    <div class="col-md-6"> <!-- Col1 -->
                      <div class="form-group">
                        <label>Level</label>
                        <select class="form-control select2" style="width: 100%;"  id="level">
                        <option value="0">-- Select Programme Level --</option>

                        </select>
                      </div>
                    </div>
                    <div class="col-md-6"> <!-- Col2 -->
                      <div class="form-group">
                        <label>Course Code</label>
                        <select class="form-control select2" style="width: 100%;"  id="coursecode">
                          <option value="0">-- Select Course Code --</option>
                        </select>
                      </div>
                    </div>
                  </div>
                  <!-- Row 5 -->
                  <div class="row">
                    <div class="col-md-6"> <!-- Col1 -->
                      <div class="form-group">
                          <label for="courseofstudy">Course Title</label>
                          <input type="text" name="coursetitle" class="form-control" id="coursetitle" placeholder="">
                        </div>
                    </div>
                    <div class="col-md-6"> <!-- Col2 -->
                      <div class="form-group">
                        <label for ="questionFile">Select File</label>
                        <div class="custom-file">
                        <label class="custom-file-label" for="customFile">Choose file</label>
                          <input type="file" class="custom-file-input" name ="questionFile" id="questionFile">
                      </div>
                    </div>
                  </div>
                </div>
                <!-- /.card-body -->
                <div class="">
                  <button type="button" class="btn btn-default" data-dismiss="modal" style="float:right; padding-left:10px;">Close</button>
                  <button type="button" class="btn btn-primary" name="btnsubmit" id ="btnsubmit" style="float:right;">Submit</button>
                </div>
              </form>
            </div>
            <!-- /.card -->
            </div>
        </div>
        <!-- /.row -->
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
          var schoolID;
          var programmeID;
          var departmentID = 0;
          var programmetypeID = 0;
          var courseofstudyID=0;
          var levelID=0;
          var sessionID=0;
          var courseID=0;
          loadQuestion()
          loadProgramme();
          loadProgrammeType();
          loadSchool();
          loadsession();

          $('#btnsubmit').click(function(e){
            if (programmetypeID<=0){
              alert("Please, select a programme type!");
            }else if (departmentID<=0){
              alert("Please, select a department!");
            }else if (courseofstudyID<=0) {
              alert("You've not entered Course of Study!");
            }else if (levelID<=0){
              alert ("Kindly select a Level");
            }else {
              var extension =$('#questionFile').val().split('.').pop().toLowerCase();
              if (extension != ''){
                if(jQuery.inArray(extension,['pdf'])== -1){
                  alert ("Only PDF File is allowed");
                  exit();
                }else {
                  var mydata = new FormData(document.getElementById("quickForm"));
                  mydata.append('programmetypeID',programmetypeID);
                  mydata.append('departmentID',departmentID);
                  mydata.append('courseofstudyID',courseofstudyID);
                  mydata.append('sessionID',sessionID);
                  mydata.append('levelID',levelID);
                  mydata.append('courseID',courseID);
                  $.ajax({
                  type: "POST",
                  url: "uploaddata.php",
                  data: mydata,
                  contentType:false,
                 // cache: false,
                  processData: false,
                  cache:false,
                  success: function(response) {
                    alert(response);
                    document.getElementById('quickForm').reset();
                    //$('#modal-default').modal('hide');
                    $('#example2').DataTable().ajax.reload();
                  }});

                }
              }
            }

          })


          $(document).on ('click', '#download', function(){
            alert("Do you want to edit?");
          });

          $('#programmetype').change(function () {
                var selectedProgramme = $(this);
                programmetypeID=selectedProgramme.val();
                loadLevel(programmetypeID);
                if (courseofstudyID>0){
                  $('#courseofstudy').find('option').not(':first').remove();
                  $('#coursecode').find('option').not(':first').remove();
                  loadCourseofstudy(departmentID, programmetypeID);
                }

          });

          $('#school').change(function () {
                var selectedSchool = $(this);
                schoolID=selectedSchool.val();
                loadDepartment(schoolID);
          });

          $('#department').change(function () {
              var selectedDepartment = $(this);
              departmentID=selectedDepartment.val();
              loadCourseofstudy(departmentID,programmetypeID);
          });

          $('#courseofstudy').change(function () {
              var selectedCourse = $(this);
              courseofstudyID=selectedCourse.val();
          });

          $('#session').change(function () {
              var selectedSession = $(this);
              sessionID=selectedSession.val();
          });

          $('#level').change(function () {
              var selectedLevel = $(this);
              levelID=selectedLevel.val();
              loadCoursecode(levelID,courseofstudyID);
          });

          $('#coursecode').change(function () {
                var selectedCode = $(this);
                courseID=selectedCode.val();
                loadcourseTitle(courseID);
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

    function loadCourseofstudy(departmentID, programmetypeID){
      $('#courseofstudy').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'uploaddata.php',
          data: {action: 'LoadCourseofstudy', departmentID:departmentID , programmetypeID:programmetypeID},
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

    function loadCoursecode(levelID,courseofstudyID){
      $('#coursecode').find('option').not(':first').remove();
      $.ajax({
          type: 'POST',
          url: 'uploaddata.php',
          data: {action: 'LoadCoursecode', levelID:levelID,courseofstudyID:courseofstudyID },
          success: function(response) {
            var len=response.length;
            for( var i = 0; i<len; i++){
                var courseID =  response[i]['courseID'];
                var courseCode = response[i]['courseCode'];
                $("#coursecode").append("<option value='"+ courseID +"'>" + courseCode + "</option>");
            }
        }
      })
    }

    function loadcourseTitle(courseID){
      $.ajax({
          type: 'POST',
          url: 'uploaddata.php',
          data: {action: 'LoadCoursetitle', courseID:courseID },
          success: function(response) {
            alert(response);
            let cTitle = document.getElementById ("coursetitle");
            cTitle.innerHTML="";
            cTitle.innerHTML +=response;
        }
      })
    }

    function uploadFile(programmetypeID,departmentID, courseofstudyID, sessionID, levelID, courseID){
      event.preventDefault();
      var mydata = new FormData(document.getElementById("quickForm"));
      mydata.append('programmetypeID',programmetypeID);
      mydata.append('departmentID',departmentID);
      mydata.append('courseofstudyID',courseofstudyID);
      mydata.append('sessionID',sessionID);
      mydata.append('levelID',levelID);
      mydata.append('courseID',courseID);
          $.ajax({
          type: "POST",
          url: "uploaddata.php",
          data: {mydata},
                  //programmeID: programmeID, programmetypeID: programmetypeID
          cache:false,
          success: function(response) {
            alert(response);
            //document.getElementById('quickForm').reset();
           // $('#modal-default').modal('hide');
           // $('#example2').DataTable().ajax.reload();

        }});

    }
    function loadQuestion(){
      var dataTable = $('#example2').DataTable({
          "processing":true,
          "serverside":true,
          "order":[],
          "ajax": {
            url: 'uploaddata.php',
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


    $(function () {
      bsCustomFileInput.init();
    });


</script>



<!-- <?php include ('buttom.php'); ?> -->

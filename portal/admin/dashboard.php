<?php
require_once __DIR__ . '/../lib/auth.php';
require_role(ROLE_ADMIN);
?>
<?php include ('head.php'); ?>
  <!-- Navbar -->
  
  <!-- /.navbar -->
    <!-- Main Sidebar Container -->
    <?php include('LeftMenu.php'); ?> 
    <!-- Main Sidebar End Here -->
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Dashboard</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Dashboard</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
        <div class="row">
          <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box bg-info">
              <div class="inner">
                <h3 id="school"></h3>
                <p>School(s)</p>
              </div>
              <div class="icon">
                <i class="ion ion-bag"></i>
              </div>
              <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
          <!-- ./col -->
          <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box bg-success">
              <div class="inner">
                <h3 id="teacher">53<sup style="font-size: 20px">%</sup></h3>

                <p>Teacher(s)</p>
              </div>
              <div class="icon">
                <i class="ion ion-stats-bars"></i>
              </div>
              <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
          <!-- ./col -->
          <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box bg-warning">
              <div class="inner">
                <h3 id="student"></h3>
                <p>Student(s)</p>
              </div>
              <div class="icon">
                <i class="ion ion-person-add"></i>
              </div>
              <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
          <!-- ./col -->
          <div class="col-lg-3 col-6">
            <!-- small box -->
            <div class="small-box bg-danger">
              <div class="inner">
                <h3 id ="parent"></h3>
                <p>Parent(s)</p>
              </div>
              <div class="icon">
                <i class="ion ion-pie-graph"></i>
              </div>
              <a href="#" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
          <!-- ./col -->
        </div>
        <!-- /.row -->
        <!-- Main row -->
        <div class="card">
              <div class="card-header">
                <h3 class="card-title">Recently Added School(s)</h3>
              </div>
              <!-- /.card-header -->
              <div class="card-body">
                <table id="example2" class="table table-bordered table-striped">
                  <thead>
                   <tr>
                    <th style="width:10px;">SN</th>
                    <th>School Name</th>
                    <th>Location</th>
                    <th>Telephone</th>
                    <th>Fax</th>
                    <th>View</th>
					<th>Edit</th>
					<th>Delete</th>
                  </tr>
                  </thead>
                  <tbody>

                  </tbody>
                </table>
              </div>
              <!-- /.card-body -->
            </div>
          <!-- /.Left col -->
          <!-- right col (We are only adding the ID to make the widgets sortable)-->
    </section>
    <!-- /.content -->
  </div>

  <!-- <?php include('footer.php'); ?> -->
  <!-- Footer End here-->

<script type="text/javascript">
  $(document).ready(function (){
	  loadSchool();
	  countSchool();
	  countTeacher()
	  countParent();
	  countStudent();
	  
});

    function loadSchool(){

      var dataTable = $('#example2').DataTable({
		  "destroy": true,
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
              "target":[0,5,6],
              "orderable":false,
            },
          ],
      }) ;
	  
	  dataTable.destroy();

    }
	
	function countSchool(){
		$.ajax({
          type: 'POST',
          url: 'dashboarddata.php',
          data: {action: 'school' },
          success: function(response) {
            console.log(response);
            document.getElementById('school').innerHTML=response;
          }
      })
	}
	
	function countTeacher(){
		$.ajax({
          type: 'POST',
          url: 'dashboarddata.php',
          data: {action: 'teacher' },
          success: function(response) {
            console.log(response);
            document.getElementById('teacher').innerHTML=response;
          }
      })
	}
	
	function countParent(){
		$.ajax({
          type: 'POST',
          url: 'dashboarddata.php',
          data: {action: 'parent' },
          success: function(response) {
            console.log(response);
            document.getElementById('parent').innerHTML=response;
          }
      })
	}
	
	function countStudent(){
		$.ajax({
          type: 'POST',
          url: 'dashboarddata.php',
          data: {action: 'student' },
          success: function(response) {
            console.log(response);
            document.getElementById('student').innerHTML=response;
          }
      })
	}
</script>

  <!-- <?php include ('buttom.php'); ?> -->

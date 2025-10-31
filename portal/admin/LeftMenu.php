<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
	ini_set('session.cookie_secure', 1); // Only if using HTTPS
	ini_set('session.use_strict_mode', 1);
    session_start();
}
$firstName=ucfirst(strtolower($_SESSION['firstName'])) ;
$surName= ucfirst($_SESSION['surName']);
$userName=$firstName. ' ' . $surName;

?>

<aside class="main-sidebar sidebar-dark-primary elevation-4">
  <!-- Brand Logo -->
  <a href="index.php" class="brand-link">
    <img src="../dist/img/logo.png" alt="Maryland State Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
    <span class="brand-text font-weight-light">Maryland State</span>
    <h6 style="text-align:center;">Public Schools</h6>
  </a>

  <!-- Sidebar -->
  <div class="sidebar">
    <!-- User Panel -->
    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
      <div class="image">
        <img src="../dist/img/user2-160x160.jpg" class="img-circle elevation-2" alt="User Image">
      </div>
      <div class="info">
        <a href="#" class="d-block"><?php echo htmlentities($userName); ?></a>
      </div>
    </div>

    <!-- Sidebar Menu -->
    <nav class="mt-2">
      <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        
        <!-- Dashboard -->
        <li class="nav-item menu-open">
          <a href="index.php" class="nav-link active">
            <i class="nav-icon fas fa-tachometer-alt"></i>
            <p>Dashboard</p>
          </a>
        </li>

        <!-- User -->
        <li class="nav-item">
          <a href="user.php" class="nav-link">
            <i class="nav-icon fas fa-users"></i>
            <p>User</p>
          </a>
        </li>

        <!-- School -->
        <li class="nav-item">
          <a href="school.php" class="nav-link">
            <i class="nav-icon fas fa-school"></i>
            <p>School</p>
          </a>
        </li>

        <!-- User Profile -->
        <li class="nav-item">
          <a href="#" class="nav-link">
            <i class="nav-icon fas fa-id-badge"></i>
            <p>User Profile</p>
          </a>
        </li>

        <!-- Logout -->
        <li class="nav-item">
          <a href="logout.php" class="nav-link">
            <i class="nav-icon fas fa-sign-out-alt"></i>
            <p>Logout</p>
          </a>
        </li>

      </ul>
    </nav>
  </div>
  <!-- /.sidebar -->
</aside>

 <script type="text/javascript">
  $(document).ready(function (){
	  getuserData();
	  
}); 
  function getuserData(){
		$.ajax({
          type: 'POST',
          url: 'dashboarddata.php',
          data: {action: 'userdata' },
          success: function(response) {
            console.log(response);
			alert(response);
            document.getElementById('userdetails').innerHTML=response;
			
          }
      })
	}
</script>
<?php
	function check_session()
	{
		$time = $_SERVER['REQUEST_TIME'];
		$timeout_duration = 3000;
		
		if (isset($_SESSION['LAST_ACTIVITY']) && ($time - $_SESSION['LAST_ACTIVITY']) > $timeout_duration) {
			session_unset();
			session_destroy();
			echo "<script type='text/javascript'> alert('Your session has expired') </script>";
			header("Location: ../index.php"); 
		}else{
			$_SESSION['LAST_ACTIVITY'] = $time;
			return;
		}
			
	}
	
	function check_login(){
		if(strlen($_SESSION['alogin'])=="")
		{   
			header("Location: ../index.php"); 
		}
		else{
			return 1;
		}
	}
?>
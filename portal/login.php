<?php
// This code can be placed in .htaccess file or in php.ini or at the top of entry script before session_start()
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1); // Only if using HTTPS
ini_set('session.use_strict_mode', 1);

session_start(); // Start session

include('../essentials/config.php'); // DB connection

// Check if database connection is working
if (!isset($dbh)) {
    $output = array();
    $output['action'] = "index.php";
    $output['response'] = "Database connection failed";
    header('Content-type: application/json');
    echo json_encode($output);
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Hash the password using MD5 (consider using stronger hash like password_hash)
    $password = md5($password);

    $sql = "SELECT email, password, categoryID, UserID, surName, firstName, middleName, schoolID 
            FROM usertable 
            WHERE email = :email AND password = :password";

    try {
        $query = $dbh->prepare($sql);
        $query->bindParam(':email', $email, PDO::PARAM_STR);
        $query->bindParam(':password', $password, PDO::PARAM_STR);
        $query->execute();

        $results = $query->fetchAll(PDO::FETCH_ASSOC);
        $output=array();
        if ($query->rowCount() > 0) {
        $user = $results[0];
        $_SESSION['login'] = $user['email'];
        $_SESSION['userID'] = $user['UserID'];
        $_SESSION['categoryID'] = $user['categoryID'];
        $_SESSION['surName'] = $user['surName'];
        $_SESSION['firstName'] = $user['firstName'];
		$_SESSION['schoolID'] = $user['schoolID'];
		$categoryID=$user ['categoryID'] ;
		$output['userID']=$user ['UserID'];

        // Redirect to dashboard
        //header("Location: admin/dashboard.php");
		if ($categoryID==1 ){
			$output['action']="admin/index.php";
			$output['response']="Login Successful";
		}
		else if ($categoryID==2){
			$output['action']="principal/index.php";
			$output['response']="Login Successful";
			
		}
		else if ($categoryID==3){
			$output['action']="teacher/index.php";
			$output['response']="Login Successful";
		}
		else if ($categoryID==4){
			$output['action']="parent/index.php";
			$output['response']="Login Successful";
		}
		else if ($categoryID==5){
			$output['action']="student/index.php";
			$output['response']="Login Successful";
		}
		
       // exit();
        } else {
            $output['action']="index.php";
            $output['response']="Login Fail due to Invalid Credentials";
        }
    } catch (PDOException $e) {
        $output = array();
        $output['action'] = "index.php";
        $output['response'] = "Database error: " . $e->getMessage();
    }
	header('Content-type: application/json');
    echo json_encode ($output);
}
?>

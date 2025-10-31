<?php

  error_reporting(0);
    
    $action=$_POST['action'];
    if(isset($_POST['email'])){
        $email=($_POST[trim('email')]);
		$phone=($_POST[trim('phone')]);
    }

    if ($action=='insert'){
      $response=checkExist($email, $phone);
      if ($response=="No"){
        echo(insertuser());
      }else{
        echo("User Already Exist");
      }
    } elseif ($action=='update'){
 
    }elseif ($action=='loadGender'){
        echo (LoadmyGender());  
	}elseif ($action=='loadCategory'){
       echo (LoadmyCateogory());
	   //echo($action);
    } elseif ($action == 'LoadContent'){
		echo LoadUser();
	} elseif ($action == 'retrieve'){
		echo LoadSingleUser();
	} else {	  
      echo("Invalid Operation");
    }


    function insertuser(){
        include('../../essentials/config.php');
        $msg="";
        $title = ($_POST[trim('title')]); 
        $surname =($_POST[trim('surname')]); 
		$firstname =($_POST[trim('firstname')]); 
		$middlename =($_POST[trim('middlename')]); 
		$email =($_POST[trim('email')]); 
		$phoneno =($_POST[trim('phoneno')]); 
		$gender =($_POST[trim('gender')]); 
		$categoryID=($_POST[trim('categoryID')]); 
		$password=md5("password");
		$logincount=0;
		//$password=($_POST[trim('surname')]); 
		$schoolID=($_POST[trim('schoolID')]);

        try {
            $query = "INSERT INTO usertable (title, surname, firstname, middlename,email, phone, gender, categoryID, logincount, password,schoolID)VALUES 
			(:title,:surname, :firstname, :middlename, :email, :phone, :gender, :categoryID, :logincount, :password,:schoolID)" ;
            $stmt = $dbh->prepare($query);
			$stmt->bindParam(':title',$title,PDO::PARAM_STR);
            $stmt->bindParam(':surname',$surname,PDO::PARAM_STR);
            $stmt->bindParam(':firstname',$firstname,PDO::PARAM_STR);
            $stmt->bindParam(':middlename',$middlename,PDO::PARAM_STR);
			$stmt->bindParam(':email',$email,PDO::PARAM_STR);
			$stmt->bindParam(':phone',$phoneno,PDO::PARAM_STR);
			$stmt->bindParam(':gender',$gender,PDO::PARAM_STR);
			$stmt->bindParam(':categoryID',$categoryID,PDO::PARAM_STR);
			$stmt->bindParam(':logincount',$logincount,PDO::PARAM_STR);
			$stmt->bindParam(':password',$password,PDO::PARAM_STR);
			$stmt->bindParam(':schoolID',$schoolID,PDO::PARAM_STR);
            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New Record successfully created";
            }
            else {
                $msg="Something went wrong. Please try again";		
            }
            return($msg);
        }
        catch (Exception $e){
            return($e->getMessage()) ;
        }
    }


  function LoadmyGender(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  genderid, gender FROM gendertable";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){   
          $res['genderID'] = $result['genderid'];
          $res['gender']= $result['gender'];
          array_push($response, $res);
        }
        header('Content-type: application/json');
        echo json_encode($response);
        exit;
      }
	}catch(exception $e){
      echo $e->getMessage();
	}
  }
  
  function LoadmyCateogory(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  * FROM categorytable";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){   
          $res['categoryID'] = $result['categoryID'];
          $res['category']= $result['category'];
          array_push($response, $res);
        }
        header('Content-type: application/json');
        echo json_encode($response);
        exit;
      }
  }catch(exception $e){
      echo $e->getMessage();
  }
  }


  function checkExist($email, $phone){
       
    include('../../essentials/config.php');
    try {
      $response ="No"; 
      $sql = "SELECT  email FROM usertable  WHERE email=:email or phone=:phone ";
      $query = $dbh->prepare($sql);
      $query->bindParam(':email', $email, PDO::PARAM_STR);   
	  $query->bindParam(':phone', $phone, PDO::PARAM_STR);
      $query->execute();
      if($query->rowCount() > 0){
          $response="Yes";
      }else{
          $response="No";
      }
      return($response);

    }catch (exception $e){
      echo $e->getMessage();
    }
    
  }
  
function LoadUser(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  userid, surname, firstname, middlename, category FROM usertable JOIN categorytable ON usertable.categoryid=categorytable.categoryid";
      $query = $dbh->prepare($sql);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
          foreach($results as $key => $result){
	
              $response ['data'][] = array ( $sn, $result['firstname'], $result['middlename'], $result['surname'], $result['category'],
                  '<button type ="button" name ="view" onclick="myView()" id ="'.$result["userid"].'" class="btn btn-success btn-xs">View</button>',
                  '<button type ="button" name ="update" onclick="myUpdate()" id ="'.$result["userid"].'" class="btn btn-primary btn-xs">Update</button>',
                  '<button type ="button" name ="delete" onclick="myDelete()" id ="'.$result["userid"].'" class="btn btn-danger btn-xs">Delete</button>',
              );
              $sn=$sn+1;
          }
      }
      header('Content-type: application/json');
      echo json_encode ($response);
    }catch(exception $e){
      echo $e->getMessage();
    }
  }


function LoadSingleUser(){
    try {
      include('../../essentials/config.php');
	  $userID = ($_POST[trim('userID')]); 
      $sql = "SELECT  userid, surname, firstname, middlename, categoryid, title, email, phone,gender FROM usertable WHERE userid=:userid";
      $query = $dbh->prepare($sql);
	  $query->bindParam(':userid',$userID,PDO::PARAM_STR);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
        foreach($results as $result){
          $response['userID'] = $result['userid'];
          $response['surName']= $result['surname'];
		  $response['firstName'] = $result['firstname'];
          $response['middleName']= $result['middlename'];
		  $response['category'] = $result['categoryid'];
          $response['title']= $result['title'];
		  $response['email'] = $result['email'];
          $response['phone']= $result['phone'];
		  $response['gender']= $result['gender'];
        }
	  }
      header('Content-type: application/json');
      echo json_encode ($response);
    }catch(exception $e){
      echo $e->getMessage();
    }
  }

?>
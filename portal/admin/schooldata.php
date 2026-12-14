<?php
require_once __DIR__ . '/../lib/auth.php';
require_role_json(ROLE_ADMIN);
?>
<?php

  error_reporting(0);
    $action=$_POST['action'];
    if(isset($_POST['schoolName'])){
        $schoolName=($_POST[trim('schoolName')]);
		$location=($_POST[trim('location')]);
    }

    if ($action=='insert'){
     $response=checkExist($schoolname, $location);
      if ($response=="No"){
        echo(insertschool());
      }else{
        echo("School Already Exist");
      }
    } elseif ($action=='update'){
 
	}elseif ($action=='Loadprincipal'){
       echo (Loadprincipal());
	   //echo($action);
    } elseif ($action == 'LoadContent'){
		echo LoadSchool();
	} elseif ($action == 'retrieve'){
		echo LoadSingleUser();
	} else if ($action == 'loadschool') {
		echo multiSchool();
	}else {	  
      echo("Invalid Operation");
    }


    function insertschool(){
        include('../../essentials/config.php');
        $msg="";
        $schoolName = ($_POST[trim('schoolName')]); 
        $principal =($_POST[trim('principal')]); 
		$schoollocation =($_POST[trim('schoolLocation')]); 
		$schoolcontact =($_POST[trim('schoolContact')]); 
		$schoolfax =($_POST[trim('fax')]); 
		$schoolurl =($_POST[trim('url')]); 


        try {
            $query = "INSERT INTO schooltable (schoolName, principal, location, phone, fax, website)VALUES 
			(:schoolName, :principal, :location, :phone, :fax, :website)" ;
            $stmt = $dbh->prepare($query);
			$stmt->bindParam(':schoolName',$schoolName,PDO::PARAM_STR);
            $stmt->bindParam(':principal',$principal,PDO::PARAM_STR);
            $stmt->bindParam(':location',$schoollocation,PDO::PARAM_STR);
            $stmt->bindParam(':phone',$schoolcontact,PDO::PARAM_STR);
			$stmt->bindParam(':fax',$schoolfax,PDO::PARAM_STR);
			$stmt->bindParam(':website',$schoolurl,PDO::PARAM_STR);

            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New School successfully created";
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

  
  function Loadprincipal(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT userid, firstname, middlename, surname FROM usertable WHERE categoryID=2";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){   
          $res['userID'] = $result['userid'];
          $res['principalName'] = $result['firstname'] . ' ' . $result['surname'];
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

  function checkExist($schoolName, $location){
       
    include('../../essentials/config.php');
    try {
      $response ="No"; 
      $sql = "SELECT  schoolName, location FROM schooltable  WHERE schoolName=:schoolName AND  location =:location";
      $query = $dbh->prepare($sql);
      $query->bindParam(':schoolName', $schoolName, PDO::PARAM_STR); 
	  $query->bindParam(':location', $location, PDO::PARAM_STR);	  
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
  
function LoadSchool(){
    try {
		//echo("<script? alert('Here i am')</script>;");
		//exit;
      include('../../essentials/config.php');
      $sql = "SELECT  schooltable.schoolID, schoolName, location,  schooltable.phone,  firstname,  surname  FROM schooltable JOIN usertable ON schooltable.principal = usertable.userid";
      $query = $dbh->prepare($sql);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
          foreach($results as $key => $result){
	
              $response ['data'][] = array ( $sn, $result['schoolName'], $result['firstname']. ' '  . $result['surname'], $result['location'], $result['phone'],
                  '<button type ="button" name ="view" onclick="myView()" id ="'.$result["schoolID"].'" class="btn btn-success btn-xs">View</button>',
                  '<button type ="button" name ="update" onclick="myUpdate()" id ="'.$result["schoolID"].'" class="btn btn-primary btn-xs">Update</button>',
                  '<button type ="button" name ="delete" onclick="myDelete()" id ="'.$result["schoolID"].'" class="btn btn-danger btn-xs">Delete</button>',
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

function multiSchool(){
	try {
		//echo("<script? alert('Here i am')</script>;");
		//exit;
      include('../../essentials/config.php');
      $sql = "SELECT  schoolID, schoolName  FROM schooltable";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){   
          $res['schoolID'] = $result['schoolID'];
          $res['schoolName'] = $result['schoolName'] ;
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

function LoadSingleUser(){
    try {
      include('../../essentials/config.php');
	  $userID = ($_POST[trim('userID')]); 
      $sql = "SELECT  userid, surname, firstname, middlename, category, title, email, phone FROM usertable JOIN categorytable ON usertable.categoryid=categorytable.categoryid WHERE userid=:userid";
      $query = $dbh->prepare($sql);
	  $query->bindParam(':userid',$userID,PDO::PARAM_STR);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
        foreach($results as $result){
          $res['userID'] = $result['userid'];
          $res['surName']= $result['surname'];
		  $res['firstName'] = $result['firstname'];
          $res['middleName']= $result['middleName'];
		  $res['category'] = $result['category'];
          $res['title']= $result['title'];
		  $res['email'] = $result['email'];
          $res['phone']= $result['phone'];
          array_push($response, $res);
        }
	  }
      header('Content-type: application/json');
      echo json_encode ($response);
    }catch(exception $e){
      echo $e->getMessage();
    }
  }

?>
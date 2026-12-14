<?php
require_once __DIR__ . '/../lib/auth.php';
require_role_json(ROLE_ADMIN);
?>
<?php

  error_reporting(0);

    $action=$_POST['action'];
    if(isset($_POST['departmentID'])){
        $departmentID=($_POST[trim('departmentID')]);
    }


    if ($action=='insert'){
      $response=checkExist();
      if ($response=="No"){
        echo(insertDepartment());
      }else{
        echo("Programme Type Already Exist");
      }
    } elseif ($action=='update'){


    }elseif ($action=='LoadSchool'){
        echo (LoadSchool());
    }  elseif ($action=='LoadContent'){
        $response=LoadDepartment();
        echo($response);
    }
      else{
      echo("Invalid Operation");
    }


    function insertDepartment(){

        include('../../essentials/config.php');
        $msg="";
        $departmentname=($_POST[trim('departmentname')]);
        $schoolID=($_POST[trim('schoolID')]);
        try {
            $query = "INSERT INTO departmenttable (departmentname, schoolid)VALUES (:departmentname, :schoolid)" ;
            $stmt = $dbh->prepare($query);
            $stmt->bindParam(':departmentname',$departmentname,PDO::PARAM_STR);
            $stmt->bindParam(':schoolid',$schoolID,PDO::PARAM_STR);
            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New Deparatment Sucessfully Created";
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

  function LoadSchool(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  schoolID, schoolName FROM schooltable";
      $query = $dbh->prepare($sql);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){
          $res['schoolID'] = $result['schoolID'];
          $res['schoolName']= $result['schoolName'];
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

  function LoadDepartment(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  departmentID, departmentname, schooltable.schoolname  FROM departmenttable JOIN schooltable ON departmenttable.schoolID=schooltable.schoolid";
      $query = $dbh->prepare($sql);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
          foreach($results as $key => $result){
              $response ['data'][]=array ( $sn, $result['departmentname'], $result['schoolname'],
                  '<button type ="button" name ="view" id ="'.$result["departmentID"].'" class="btn btn-success btn-xs">View</button>',
                  '<button type ="button" name ="update" id ="'.$result["departmentID"].'" class="btn btn-primary btn-xs" > Delete</button>' ,
                  '<button type ="button" name ="delete" id ="'.$result["departmentID"].'" class="btn btn-danger btn-xs" >Delete</button>'
              );
              $sn=$sn+1;
          }
      }
      //header('Content-type: application/json');
      echo json_encode ($response);
    }catch(exception $e){
      echo $e->getMessage();
    }
  }

  function checkExist(){

    include('../../essentials/config.php');
    $department=($_POST[trim('department')]);
    $response ="No";
    $sql = "SELECT  departmentname FROM departmenttable  WHERE departmentname=:departmentname ";
    $query = $dbh->prepare($sql);
    $query->bindParam(':departmentname', $departmentame, PDO::PARAM_STR);
    $query->execute();
    if($query->rowCount() > 0){
        $response="Yes";
    }else{
        $response="No";
    }
    return($response);
  }

?>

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
        echo(insertcourseofStudy());
      }else{
        echo("Course of Study Already Exist");
      }
    } elseif ($action=='update'){


    }elseif ($action=='LoadDepartment'){
        echo (LoadDepartment());
    }elseif ($action=='LoadProgrammeType'){
        echo (LoadProgrammeType());
    }  elseif ($action=='LoadContent'){
        $response=Loadcourseofstudy();
        echo($response);
    }
      else{
      echo("Invalid Operation");
    }


    function insertcourseofStudy(){
        include('../../essentials/config.php');
        $msg="";
        $courseofstudy = ($_POST[trim('courseofstudy')]); 
        $departmentID =($_POST[trim('departmentID')]); 
        try {
            $programmetypeID =($_POST[trim('programmetypeID')]); 
            $query = "INSERT INTO courseofstudytable (courseofStudy, departmentid, programmetypeid)VALUES (:courseofstudy, :departmentid, :programmetypeid)" ;
            $stmt = $dbh->prepare($query);
            $stmt->bindParam(':courseofstudy',$courseofstudy,PDO::PARAM_STR);
            $stmt->bindParam(':departmentid',$departmentID,PDO::PARAM_STR);
            $stmt->bindParam(':programmetypeid',$programmetypeID,PDO::PARAM_STR);
            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New Course of Study Sucessfully Created";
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

  function LoadDepartment(){
      try {
        include('../../essentials/config.php');
        $sql = "SELECT  departmentID, departmentName FROM departmenttable";
        $query = $dbh->prepare($sql);       
        $query->execute();
        $results=$query->fetchAll(PDO::FETCH_ASSOC);
        $response = array();
        if($query->rowCount() > 0){
          foreach($results as $result){   
            $res['departmentID'] = $result['departmentID'];
            $res['departmentName']= $result['departmentName'];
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


  function LoadProgrammeType(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  programmetypeID, programmetypeName FROM programmetypetable";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){   
          $res['programmetypeID'] = $result['programmetypeID'];
          $res['programmetypeName']= $result['programmetypeName'];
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


  function Loadcourseofstudy(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  courseofstudyID, courseofstudy, programmetypetable.programmetypename, departmenttable.departmentname  FROM courseofstudytable JOIN departmenttable ON departmenttable.departmentID=courseofstudytable.departmentid JOIN programmetypetable ON programmetypetable.programmetypeID=courseofstudytable.programmetypeID";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
          foreach($results as $key => $result){ 
              $response ['data'][]=array ( $sn, $result['courseofstudy'], $result['departmentname'], $result['programmetypename'],
                  '<button type ="button" name ="view" id ="'.$result["courseofstudyID"].'" class="btn btn-success btn-xs">View</button>', 
                  '<button type ="button" name ="delete" id ="'.$result["courseofstudyID"].'" class="btn btn-primary btn-xs" > Update</button>' ,
                  '<button type ="button" name ="delete" id ="'.$result["courseofstudyID"].'" class="btn btn-danger btn-xs" > Delete</button>' 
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
    try {
      $courseofStudy=($_POST[trim('courseofstudy')]); 
      $response ="No"; 
      $sql = "SELECT  courseofstudy FROM courseofstudytable  WHERE courseofstudy=:courseofstudy ";
      $query = $dbh->prepare($sql);
      $query->bindParam(':courseofstudy', $courseofStudy, PDO::PARAM_STR);        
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

?>
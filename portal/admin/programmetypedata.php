<?php
require_once __DIR__ . '/../lib/auth.php';
require_role_json(ROLE_ADMIN);
?>
<?php

  error_reporting(0);
    
    $action=$_POST['action'];
    if(isset($_POST['programmeID'])){
        $programmeID=($_POST[trim('programmeID')]);
    }


    if ($action=='insert'){
      echo(insertType());

    }elseif ($action=='update'){


    }elseif ($action=='LoadProgramme'){
        echo (LoadProgramme());
    }  elseif ($action=='LoadContent'){
        $response=LoadProgrammeType();
        echo($response);
    }
      else{
      echo("Invalid Operation");
    }


    function insertType(){
      $response=checkExist();
      if ($response=="No"){
        include('../../essentials/config.php');
        $msg="";
        $programmename=($_POST[trim('programmename')]); 
        $programmeID($_POST[trim('programmeType')]); 
        try {
            $query = "INSERT INTO programmetypetable (programmetype, programmeid)VALUES (:programmename, :programmetype)" ;
            $stmt = $dbh->prepare($query);
            $stmt->bindParam(':programmename',$programmename,PDO::PARAM_STR);
            $stmt->bindParam(':programmeid',$programmeID,PDO::PARAM_STR);
            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New Programme Type Sucessfully Created";
            }
            else {
                $msg="Something went wrong. Please try again";		
            }
            return($msg);
        }
        catch (Exception $e){
            return($e->getMessage()) ;
        }
      }else{
        echo("Programme Type Already Exist");
      }
    }

  function LoadProgramme(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  programmeid, programmename FROM programmetable";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){   
          $res['programmeID'] = $result['programmeid'];
          $res['programmeName']= $result['programmename'];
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
      $sql = "SELECT  programmetypeID, programmetable.programmename, programmetypename FROM programmetypetable JOIN programmetable ON programmetable.programmeID=programmetypetable.programmeid";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
          foreach($results as $key => $result){ 
              $response ['data'][]=array ( $sn, $result['programmetypename'], $result['programmename'], 
                  '<button type ="button" name ="update" id ="'.$result["programmetypeID"].'" class="btn btn-success btn-xs">Update</button>', 
                  '<button type ="button" name ="delete" id ="'.$result["programmetypeID"].'" class="btn btn-danger btn-xs" > <i class="fas fa-trash">Delete</button>' 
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
    $programmetype=($_POST[trim('programmeType')]); 
    $response ="No"; 
    $sql = "SELECT  programmetypename FROM programmetypetable  WHERE programmetypename=:programmetypename ";
    $query = $dbh->prepare($sql);
    $query->bindParam(':programmetypename', $programmetypename, PDO::PARAM_STR);        
    $query->execute();
    if($query->rowCount() > 0){
        $response="Yes";
    }else{
        $response="No";
    }
    return($response);
  }

?>
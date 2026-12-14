<?php
require_once __DIR__ . '/../lib/auth.php';
require_role_json(ROLE_ADMIN);
?>
<?php

  error_reporting(0);
    
    $action=$_POST['action'];
    if(isset($_POST['levelID'])){
        $levelID=($_POST[trim('levelID')]);
    }


    if ($action=='insert'){
      $response=checkExist();
      if ($response=="No"){
        echo(insertLevel());
      }else{
        echo("Programme Type Already Exist");
      }
    } elseif ($action=='update'){


    }  elseif ($action=='LoadContent'){
        $response=LoadLevel();
        echo($response);
    }
      else{
      echo("Invalid Operation");
    }


    function insertLevel(){
     
        include('../../essentials/config.php');
        $msg="";
        $levelname=($_POST[trim('levelname')]); 
        $programmetypeID=($_POST[trim('programmetypeID')]); 
        try {
            $query = "INSERT INTO leveltable (levelName, programmetypeID)VALUES (:levelname, :programmetypeid)" ;
            $stmt = $dbh->prepare($query);
            $stmt->bindParam(':levelname',$levelname,PDO::PARAM_STR);
            $stmt->bindParam(':programmetypeid',$programmetypeID,PDO::PARAM_STR);
            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New Level Sucessfully Created";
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

  
  function LoadLevel(){
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  levelID, levelname, programmetypetable.programmetypename  FROM leveltable JOIN programmetypetable ON leveltable.programmetypeID=programmetypetable.programmetypeid";
      $query = $dbh->prepare($sql);       
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn = 1;
      if($query->rowCount() > 0){
          foreach($results as $key => $result){ 
              $response ['data'][]=array ( $sn, $result['levelname'], $result['programmetypename'], 
                  '<button type ="button" name ="view" id ="'.$result["levelID"].'" class="btn btn-success btn-xs">View</button>', 
                  '<button type ="button" name ="delete" id ="'.$result["levelID"].'" class="btn btn-danger btn-xs" > Update</button>' ,
                  '<button type ="button" name ="delete" id ="'.$result["levelID"].'" class="btn btn-danger btn-xs" > Delete</button>' 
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
    $levelName=($_POST[trim('levelname')]); 
    $response ="No"; 
    $sql = "SELECT  levelname FROM leveltable  WHERE levelname=:levelname ";
    $query = $dbh->prepare($sql);
    $query->bindParam(':levelname', $levelName, PDO::PARAM_STR);        
    $query->execute();
    if($query->rowCount() > 0){
        $response="Yes";
    }else{
        $response="No";
    }
    return($response);
  }

?>
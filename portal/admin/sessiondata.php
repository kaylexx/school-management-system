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
    
    
    if($action=="insert") {//CHECK IF ACTION IS INSERT
       //CHECK IF SESSION ALREADY EXIST
        //IF ALREADY EXIST THEN
        $reply=checkExist();
        if ($reply=="No"){
            $response=insertData();
            echo($response);
        }else{//INSERT THE PROGRAMME INTO THE DATABASE
            echo("Session Already Exist");
        }
    }else if ($action=="update"){
       // $response=editSession($sessionID, $sessionname);
       // echo ($response);
    }elseif ($action=='Delete'){

    }
    else if($action=="LoadContent") {
        $response=retrieveAll();
        echo($response);
    } else{
        // echo("Unresolved Error!");
    }


    function insertData(){
        include('../../essentials/config.php');
        $msg="";
        $sessionname=($_POST[trim('sessionname')]); 
        try {
            $query = "INSERT INTO sessiontable (sessionName)VALUES (:sessionname)" ;
            $stmt = $dbh->prepare($query);
            $stmt->bindParam(':sessionname', $sessionname,PDO::PARAM_STR);
            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New Session Sucessfully Created";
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

    function checkExist(){
        include('../../essentials/config.php');
        try{
          $sessionName=($_POST[trim('sessionname')]); 
          $response ="No"; 
          $sql = "SELECT  sessionName FROM sessiontable  WHERE sessionName=:sessionname ";
          $query = $dbh->prepare($sql);
          $query->bindParam(':sessionname', $sessionName, PDO::PARAM_STR);        
          $query->execute();
          if($query->rowCount() > 0){
              $response="Yes";
          }else{
              $response="No";
          }
          return($response);
        }catch(Exception $e){
            return($e->getMessage());
        }
        
    }

    function updateData(){
        include('../../essentials/config.php');

    }

    function deleteData(){

        include('../../essentials/config.php');
    }

    function retrieveAll(){
      include('../../essentials/config.php');
        try {
            $sql = "SELECT  sessionID, sessionName FROM sessiontable";
            $query = $dbh->prepare($sql);       
            $query->execute();
            $results=$query->fetchAll(PDO::FETCH_ASSOC);
            $response=array();
            $sn=1;
            if($query->rowCount() > 0){
                foreach($results as $key => $result){ 
                    $response ['data'][]=array ( $sn, $result['sessionName'], 
                        '<button type ="button" name ="view" id ="'.$result["sessionID"].'" class="btn btn-success btn-xs">View</button>', 
                        '<button type ="button" name ="update" id ="'.$result["sessionID"].'" class="btn btn-primary btn-xs" > Update</button>',
                        '<button type ="button" name ="delete" id ="'.$result["sessionID"].'" class="btn btn-danger btn-xs" > Delete</button>' 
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

    function retrieveSpecific($programmeID){
        include('../../essentials/config.php');
    }
?>
<?php
require_once __DIR__ . '/../lib/auth.php';
require_role_json(ROLE_ADMIN);
?>
<?php
  error_reporting(0);
    
  $action=$_POST['action'];
    try{
        if($action=="insert") {//CHECK IF ACTION IS INSERT
            //CHECK IF PROGRAMME ALREADY EXIST
             //IF ALREADY EXIST THEN
             $reply=checkExist();
             if ($reply=="No"){
                 $response=inserData();
                 echo($response);
             }else{//INSERT THE PROGRAMME INTO THE DATABASE
                 echo("Programme Already Exist");
             } 
         }else if ($action=="update"){
             $response=editProgramme($programmeID, $programmename);
            // echo ($response);
         }elseif ($action=='Delete'){
     
         }
         else if($action=="LoadContent") {
             $response=retrieveAll();
             echo($response);
         } else{
             // echo("Unresolved Error!");
         }

    }catch (exception $e){
        echo($e->getMessage());
    }
    


    function inserData(){
        include('../../essentials/config.php');
        $msg="";
        
        try {
            $courseCode=($_POST[trim('courseCode')]); 
            $courseTitle=($_POST[trim('courseTitle')]); 
            $levelID=($_POST[trim('levelID')]); 
            $courseofstudyID=($_POST[trim('courseofstudyID')]); 
            $departmentID=($_POST[trim('departmentID')]);
            $programmeID=($_POST[trim('programmeID')]);
            $programmetypeID=($_POST[trim('programmetypeID')]);
            $query = "INSERT INTO coursetable (courseCode, courseTitle, levelID, departmentID, courseofstudyID, programmeID, programmetypeID) VALUES (:courseCode, :courseTitle, :levelID, :departmentID, :courseofstudyID, :programmeID, :programmetypeID)" ;
            $stmt = $dbh->prepare($query);
            $stmt->bindParam(':courseCode',$courseCode,PDO::PARAM_STR);
            $stmt->bindParam(':courseTitle',$courseTitle,PDO::PARAM_STR);
            $stmt->bindParam(':levelID',$levelID,PDO::PARAM_STR);
            $stmt->bindParam(':courseofstudyID',$courseofstudyID,PDO::PARAM_STR);
            $stmt->bindParam(':departmentID',$departmentID,PDO::PARAM_STR);
            $stmt->bindParam(':programmeID',$programmeID,PDO::PARAM_STR);
            $stmt->bindParam(':programmetypeID',$programmetypeID,PDO::PARAM_STR);
            $stmt->execute();
            $lastInsertId = $dbh->lastInsertId();
            if($lastInsertId)   {
                $msg="New course Sucessfully Added";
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
        $courseCode=($_POST[trim('courseCode')]); 
        try {
            $response ="No"; 
            $sql = "SELECT  courseCode FROM coursetable  WHERE courseCode=:courseCode ";
            $query = $dbh->prepare($sql);
            $query->bindParam(':courseCode', $courseCode, PDO::PARAM_STR);        
            $query->execute();
            if($query->rowCount() > 0){
                $response="Yes";
            }else{
                $response="No";
            }
            return($response);
        }catch(exception $e){
            return ($e->getMessage());
        }
        
    }

    function updateData(){
        include('../../essentials/config.php');

    }

    function deleteData(){

        include('../../essentials/config.php');
    }

    function retrieveAll(){
        try {
            include('../../essentials/config.php');
            $sql = "SELECT  courseID, courseCode, courseTitle, leveltable.levelName, courseofstudytable.courseofstudy FROM coursetable  JOIN leveltable ON coursetable.levelID = leveltable.levelID JOIN courseofstudytable ON coursetable.courseofstudyid=courseofstudytable.courseofstudyid";
            $query = $dbh->prepare($sql);       
            $query->execute();
            $results=$query->fetchAll(PDO::FETCH_ASSOC);
            $response=array();
            $sn=1;
            if($query->rowCount() > 0){
                foreach($results as $key => $result){ 
                    $response ['data'][]=array ( $sn, $result['courseCode'], $result['courseTitle'], $result['courseofstudy'], $result['levelName'], 
                        '<button type ="button" name ="view" id ="'.$result["coursesID"].'" class="btn btn-success btn-xs">View</button>',
                        '<button type ="button" name ="update" id ="'.$result["coursesID"].'" class="btn btn-primary btn-xs">Update</button>', 
                        '<button type ="button" name ="delete" id ="'.$result["courseID"].'" class="btn btn-danger btn-xs" > Delete</button>' 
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
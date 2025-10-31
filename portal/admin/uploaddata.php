<?php
error_reporting(0);

$action=$_POST['action'];
if ($action=='LoadDepartment'){
    echo (LoadDepartment());
}  else if ($action=='LoadCourseofstudy'){
    echo(LoadCourseofstudy());
}else if ($action=='LoadSession'){
    loadSession();
}else if ($action=="LoadLevel"){
    echo(LoadLevel());
}else if ($action=="LoadCoursecode"){
    echo(LoadCoursecode());
}else if($action=="upload"){
    echo(upload());
}else if ($action=='LoadCoursetitle'){
   echo(Loadcoursetitle());
}else if ($action=="LoadContent"){
  echo(retrieveAll());
} else{
  $fileName=$_FILES['questionFile']['name'];
  try {
    if ( $_FILES['questionFile']['name'] != '') {
      echo (upload());
    }else {
      echo("Invalid Operation");
    }
  }catch(exception $e){
    echo $e->getMessage();
  }

}

function LoadDepartment(){
  $schoolID=($_POST[trim('schoolID')]);
  try {
    include('../../essentials/config.php');
    $sql = "SELECT  departmentID, departmentName FROM departmenttable WHERE schoolID=:schoolID";
    $query = $dbh->prepare($sql);
    $query->bindParam(':schoolID', $schoolID, PDO::PARAM_STR);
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
    }
    }catch(exception $e){
        echo $e->getMessage();
    }
}

function LoadCourseofstudy(){
  $departmentID=($_POST[trim('departmentID')]);
  $programmetypeID=($_POST[trim('programmetypeID')]);

  try {
    include('../../essentials/config.php');
    $sql = "SELECT  courseofstudyid, courseofstudy FROM courseofstudytable WHERE departmentID=:departmentID AND programmetypeID=:programmetypeID";
    $query = $dbh->prepare($sql);
    $query->bindParam(':departmentID', $departmentID, PDO::PARAM_STR);
    $query->bindParam(':programmetypeID', $programmetypeID, PDO::PARAM_STR);
    $query->execute();
    $results=$query->fetchAll(PDO::FETCH_ASSOC);
    $response = array();
    if($query->rowCount() > 0){
      foreach($results as $result){
        $res['courseofstudyID'] = $result['courseofstudyid'];
        $res['courseofstudy']= $result['courseofstudy'];
        array_push($response, $res);
      }
      header('Content-type: application/json');
      echo json_encode($response);
    }
    }catch(exception $e){
        echo $e->getMessage();
    }
}

function LoadSession(){
  $sessionID=($_POST[trim('sessionID')]);
  try {
    include('../../essentials/config.php');
    $sql = "SELECT  sessionid, sessionName FROM sessiontable";
    $query = $dbh->prepare($sql);
    $query->execute();
    $results=$query->fetchAll(PDO::FETCH_ASSOC);
    $response = array();
    if($query->rowCount() > 0){
      foreach($results as $result){
        $res['sessionID'] = $result['sessionid'];
        $res['session']= $result['sessionName'];
        array_push($response, $res);
      }
      header('Content-type: application/json');
      echo json_encode($response);
    }
    }catch(exception $e){
        echo $e->getMessage();
    }
}

function LoadLevel(){
  $programmetypeID=($_POST[trim('programmetypeID')]);
  try {
    include('../../essentials/config.php');
    $sql = "SELECT  levelid, levelname FROM leveltable WHERE programmetypeID=:programmetypeID";
    $query = $dbh->prepare($sql);
    $query->bindParam(':programmetypeID', $programmetypeID, PDO::PARAM_STR);
    $query->execute();
    $results=$query->fetchAll(PDO::FETCH_ASSOC);
    $response = array();
    if($query->rowCount() > 0){
      foreach($results as $result){
        $res['levelID'] = $result['levelid'];
        $res['levelName']= $result['levelname'];
        array_push($response, $res);
      }
      header('Content-type: application/json');
      echo json_encode($response);
    }
    }catch(exception $e){
        echo $e->getMessage();
    }
}

  function LoadCoursecode(){
    $levelID=($_POST[trim('levelID')]);
    $courseofstudyID=($_POST[trim('courseofstudyID')]);
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  courseID, courseCode FROM coursetable WHERE levelID=:levelID AND courseofstudyID=:courseofstudyID";
      $query = $dbh->prepare($sql);
      $query->bindParam(':levelID', $levelID, PDO::PARAM_STR);
      $query->bindParam(':courseofstudyID', $courseofstudyID, PDO::PARAM_STR);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response = array();
      if($query->rowCount() > 0){
        foreach($results as $result){
          $res['courseID'] = $result['courseID'];
          $res['courseCode']= $result['courseCode'];
          array_push($response, $res);
        }
        header('Content-type: application/json');
        echo json_encode($response);
      }
      }catch(exception $e){
          echo $e->getMessage();
      }

  }

  function Loadcoursetitle(){
    $courseID=($_POST[trim('courseID')]);
    $msg="";
    try {
      include('../../essentials/config.php');
      $sql = "SELECT  courseTitle FROM coursetable WHERE courseID=:courseID";
      $query = $dbh->prepare($sql);
      $query->bindParam(':courseID', $courseID, PDO::PARAM_STR);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_OBJ);
      if($query->rowCount() > 0){
          $msg = "Oyaniyi Lawrence O.";//$results->courseTitle;
      }else {
        $msg="No Matching Record Found";
      }
      }catch(exception $e){
          $msg= $e->getMessage();
      }
      return($msg);
  }

function upload(){
  $fileName=$_FILES['questionFile']['name'];
  $programmetypeID=($_POST[trim('programmetypeID')]);
  $courseofstudyID=($_POST[trim('courseofstudyID')]);
  $sessionID=($_POST[trim('sessionID')]);
  $levelID=($_POST[trim('levelID')]);
  $courseID=($_POST[trim('courseID')]);
  $newfileName = $programmetypeID. $courseofstudyID.$sessionID.$levelID.$courseID.'.pdf';
  $destinationFolder="../../upload/";
  $temp=$_FILES['questionFile']['tmp_name'];
  $msg="";
  $response =checkfileExist($newfileName);

  if ($response=="No"){
      $move =  move_uploaded_file($temp,$destinationFolder. $newfileName);
      if($move){
        $msg=insertFile($newfileName);
      }
  }else if ($response=="Yes"){
      $msg="Question Already Exist";
  }else{
      $msg=$response;
  }
  echo($msg);
}

function checkfileExist($newfilename){
  include('../../essentials/config.php');
   $response ="No";
    try {
      $sql = "SELECT  questionfileName FROM questiontable  WHERE questionfileName = :questionfileName";
      $query = $dbh->prepare($sql);
      $query->bindParam(':questionfileName', $newfilename, PDO::PARAM_STR);
      $query->execute();
      if($query->rowCount() > 0){
          $response="Yes";
      }else{
          $response="No";
      }
    }catch (exception $e){
      $response= $e->getMessage();
    }
    return($response);
}

function insertFile($newfilename){
  include('../../essentials/config.php');
  $msg="";
  $programmetypeID=($_POST[trim('programmetypeID')]);
  $courseofstudyID=($_POST[trim('courseofstudyID')]);
  $sessionID=($_POST[trim('sessionID')]);
  $levelID=($_POST[trim('levelID')]);
  $courseID=($_POST[trim('courseID')]);
  try {
      $query = "INSERT INTO questiontable (programmetypeID, courseofstudyID,sessionID, levelID, courseID,	questionfileName)VALUES (:programmetypeID, :courseofstudyID, :sessionID, :levelID, :courseID, :questionfileName)" ;
      $stmt = $dbh->prepare($query);
      $stmt->bindParam(':programmetypeID',$programmetypeID,PDO::PARAM_STR);
      $stmt->bindParam(':courseofstudyID',$courseofstudyID,PDO::PARAM_STR);
      $stmt->bindParam(':sessionID',$sessionID,PDO::PARAM_STR);
      $stmt->bindParam(':levelID',$levelID,PDO::PARAM_STR);
      $stmt->bindParam(':courseID',$courseID,PDO::PARAM_STR);
      $stmt->bindParam(':questionfileName',$newfilename,PDO::PARAM_STR);
      $stmt->execute();
      $lastInsertId = $dbh->lastInsertId();
      if($lastInsertId)   {
        $msg="New Question Sucessfully Uploaded";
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

function retrieveAll(){

  try {
      include('../../essentials/config.php');
      $sql = "SELECT  questionID, questionfileName, coursetable.courseCode, coursetable.courseTitle,courseofstudytable.courseofStudy, leveltable.levelName, sessionName FROM questiontable JOIN coursetable ON coursetable.courseID=questiontable.courseID JOIN courseofStudytable ON courseofstudytable.courseofstudyID=questiontable.courseofstudyID JOIN leveltable ON leveltable.levelID = questiontable.levelID JOIN sessiontable ON sessiontable.sessionID=questiontable.sessionID Order by questionID DESC LIMIT 20";
      $query = $dbh->prepare($sql);
      $query->execute();
      $results=$query->fetchAll(PDO::FETCH_ASSOC);
      $response=array();
      $sn=1;
      if($query->rowCount() > 0){
          foreach($results as $key => $result){
              $response ['data'][]=array (  $sn,  $result['courseCode'],  $result['courseTitle'], $result['courseofStudy'], $result['levelName'],
              $result['sessionName'],
             // '<button type ="button" name ="download" id ="'.$result["questionfileName"].'" class="btn btn-danger btn-xs" > <i class="fas fa-trash">Download</button>'
              '<button class="btn btn-success btn-xs" ><a class ="btn-success" href="download.php?fid='. $result['questionfileName'].'&title='. $result['courseTitle'].'"> Download</a></button> '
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

?>

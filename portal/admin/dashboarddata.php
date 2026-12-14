<?php
require_once __DIR__ . '/../lib/auth.php';
require_role_json(ROLE_ADMIN);
?>
<?php

error_reporting(0);
include('../../essentials/config.php');
$action=$_POST['action'];
$data=array();
$response='';

if ($action=="school"){
  $response=getschool();
}else if ($action=="teacher"){
  $response=getTeacher();
}else if ($action=="parent"){
  $response=getParent();
}else if ($action=="student"){
  $response=getStudent();
}else if ($action=="userdata"){
  $response=getuserData();
}

echo $response;


function getSchool(){
  $msg="";
  include('../../essentials/config.php');
    try{
        $sql = "SELECT * FROM schooltable";
        $query = $dbh->prepare($sql);
        $query->execute();
        if ($query->rowCount()> 0) {
          $msg=$query->rowCount();
        }else{
          $msg= 0;
        }
    }catch (PDOException $e){
      $msg=("error: ".$e->getMessage());
    }
    return($msg);
}
function getTeacher(){
  include('../../essentials/config.php');
    try{
        $sql = "SELECT * FROM usertable WHERE categoryID = 3";
        $query = $dbh->prepare($sql);
        $query->execute();

        if ($query->rowCount()> 0) {
            return $query->rowCount();
        }else{
            return 0;
        }
    }catch (PDOException $e){
        return ("error: ".$e->getMessage());
    }
}

function getParent(){
  include('../../essentials/config.php');
    try{
        $sql = "SELECT * FROM usertable WHERE categoryID=4";
        $query = $dbh->prepare($sql);
        $query->execute();

        if ($query->rowCount()> 0) {
            return $query->rowCount();
        }else{
            return 0;
        }
    }catch (PDOException $e){
        return ("error: ".$e->getMessage());
    }
}
function getStudent(){
  include('../../essentials/config.php');
  try{
      $sql = "SELECT * FROM usertable WHERE categoryID=5";
      $query = $dbh->prepare($sql);
      $query->execute();

      if ($query->rowCount()> 0) {
          return $query->rowCount();
      }else{
          return 0;
      }
  }catch (PDOException $e){
      return ("error: ".$e->getMessage());
  }
}

function getuserData(){
  
  try{
      return($_SESSION['firstName'] . ' ' . $_SESSION['surName']);
	  
	  
  }catch (PDOException $e){
      return ("error: ".$e->getMessage());
  }
}
?>

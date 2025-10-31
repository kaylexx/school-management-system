<?php

function getAllRecord($tableName){
  include('../../essentials/config.php');
    try{
        $sql = "SELECT * FROM ";
        $sql.=$tableName;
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


?>

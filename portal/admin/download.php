<?php

/* function getOutput($file_path){
  header("Content-Disposition: attachment; filename=".$file_path['file']);
  header("Content-Type: application/octet-stream;");
  readfile("uploads/".$file_path['file']);
} */


if (isset($_REQUEST['fid'])) {
  $fileName=$_REQUEST['fid'];
  $newName=$_REQUEST['title'];
  $filePath="../../upload/";
  //echo('<script> alert("Oyaniyi")</script>');
  if (file_exists($filePath.$fileName)) {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename=' .$newName .".pdf");// basename($filePath.$fileName));
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filePath.$fileName));
	ob_clean();
	flush();
    readfile($filePath . $fileName);
    exit;
}


}
//$file_path='../../upload/'.$_REQUEST['fid'];
//getOutput($file_path)


?>

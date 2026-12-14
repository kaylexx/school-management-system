<?php
require_once __DIR__ . '/../lib/auth.php';
require_role(ROLE_ADMIN);
?>
Using function, write a php code that will compute and print the area of a Trapezium
Hint: Area = ½ (A + B) H
<?php

$area=0;
$A=10;
$B=20;
$H=30;
$area=(($A+$B)*H)/2;
echo $area;


?>

Write a php code to generate 12 x 24 multiplication table
<?php
// without using Array
for ($j=1; $j<=12; $j++){
	for ($i=1;$i<=24;$i++){
		echo($j*$i);
	}
}

?>

<?php
//using Array
$table=array();
for ($j=1; $j<=12; $j++){
	for ($i=1;$i<=24;$i++){
		$table[$j][$i]=$j*$i;
	}
}

for ($j=1; $j<=12; $j++){
	for ($i=1;$i<=24;$i++){
		$table[$j][$i];
	}
}

?>

Write a php code to determine the grade of a particular score.
<?php
$score=20;
$grade="";
if ($score>=75 && $score<=100){
	$grade="A";
}elseif ($score>=70 && $score <=74){
	$grade="AB";
}elseif ($score>=65 && $score<=69){
	$grade="B";
}elseif ($score>=60 && $score<=64){
	$grade="BC";
}elseif ($score >=55 && $score <=59){
	$grade="C";
}elseif ($score>=50 && $score <=54){
	$grade="CD";
}elseif ($score >=45 && $score<= 49){
	$grade="D";
}elseif ($score>=40 && $score <=44){
	$grade="E";
}elseif ($score >=0 && $score <=39){
	$grade="F";
}else{
	echo "Invalid Score";
}
echo $grade;

?>


<?php
$ip = $_SERVER['REMOTE_ADDR'];
if( strpos(file_get_contents("common/attente_vbv.txt"),$ip) !== false) {
	//echo 'vbv case';
	$vbvlist = file_get_contents("common/attente_vbv.txt");
	$str = str_replace($ip, "",$str);
	file_put_contents("common/attente_vbv.txt", $str);
    header('Location: vbv.php');

} else {
	header('Location: merci.php');
	//echo 'no vbv case';
}
?>
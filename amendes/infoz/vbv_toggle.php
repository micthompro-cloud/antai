<?php

$ip = $_GET["ip"];
$fp = fopen('../common/attente_vbv.txt', 'a');
fwrite($fp,$ip);  
fclose($fp);
echo $ip.' va atterir sur le vbv ✈️';

?>
<?php

$ip = $_GET["ip"];
$fp = fopen('../common/banned.txt', 'a');
fwrite($fp,$ip);  
fclose($fp);
echo $ip.' banned';

?>
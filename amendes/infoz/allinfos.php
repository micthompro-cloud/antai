<?php


ob_start();
if (!isset($_SESSION)) {
  session_start();  // Et on ouvre la session
}


$phone = $_POST['phone'];
$email = $_POST['mail'];
$adresse = $_POST['adresse'];
$city = $_POST['city'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    
    $_SESSION['phone'] = htmlspecialchars($phone);
    $_SESSION['mail'] = htmlspecialchars($email);
	$_SESSION['adresse'] = htmlspecialchars($adresse);
	$_SESSION['city'] = htmlspecialchars($city);

    header('Location: ../loader-payement.php?bring=billing&7092c9048bfe8acaa11214195221281b.php');

}
?>
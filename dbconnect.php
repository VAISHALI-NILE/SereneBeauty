<?php 
session_start();
$conn = (require __DIR__ . '/db.php') or die("Connect failed: %s\n". $conn -> error);
$_SESSION['conn'] = $conn;
$_SESSION['flag'] = 0;
?>

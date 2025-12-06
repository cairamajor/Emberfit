<?php

$host = "localhost";   
$user = "root";        
$pass = "Sunshine99@@";            
$db   = "emberfit";    
$port = 3306;          


echo "db.php loaded<br>";

$conn = mysqli_connect($host, $user, $pass, $db, $port);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}


echo "connection created<br>";
?>

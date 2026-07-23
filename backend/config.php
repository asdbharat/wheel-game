<?php
$host = 'localhost';
$user = 'root'; // Change if using a different user
$password = ''; // Change if using a different password
$dbname = 'lucky_wheel';

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(["error" => "Connection failed: " . $conn->connect_error]));
}
?>

<?php
$mysqli = new mysqli("localhost", "root", "", "class_scheduler");

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}
?>

<?php
include('db.php');
$id = $_GET['id'];
$stmt = $mysqli->prepare("DELETE FROM assign_teacher WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
header("Location: assign_teacher.php");
exit;

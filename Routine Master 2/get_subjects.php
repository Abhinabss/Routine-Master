<?php
include('db.php');

if (isset($_GET['semester'])) {
    $semester = (int) $_GET['semester'];
    $stmt = $mysqli->prepare("SELECT id, name FROM subjects WHERE semester = ?");
    $stmt->bind_param("i", $semester);
    $stmt->execute();
    $result = $stmt->get_result();

    $subjects = [];
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }

    header('Content-Type: application/json');
    echo json_encode($subjects);
    exit;
}
?>

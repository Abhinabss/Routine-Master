<?php
include('db.php');
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $stmt = $mysqli->prepare("DELETE FROM teacher_availability WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            header("Location: assign_teacher.php");
            exit;
        } else {
            echo "❌ Failed to delete. Error: " . $stmt->error;
        }
    } else {
        echo "❌ Failed to prepare statement. Error: " . $mysqli->error;
    }
} else {
    echo "❌ Invalid request.";
}

<?php
include('db.php');

if (isset($_GET['semester'])) {
    $semester = intval($_GET['semester']);
    
    // Query teachers assigned in that semester (avoid duplicates)
    $stmt = $mysqli->prepare("
        SELECT DISTINCT t.id, t.name 
        FROM assign_teacher at
        JOIN teachers t ON at.teacher_id = t.id
        WHERE at.semester = ?
        ORDER BY t.name
    ");
    $stmt->bind_param("i", $semester);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Return JSON
    header('Content-Type: application/json');
    echo json_encode($result);
}
?>

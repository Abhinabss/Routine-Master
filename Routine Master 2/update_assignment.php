<?php
include('db.php');
header('Content-Type: application/json');

// Get JSON POST data
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id'], $data['semester'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$id = intval($data['id']);
$semester = intval($data['semester']);

// Validate semester range
if ($semester < 1 || $semester > 8) {
    echo json_encode(['success' => false, 'message' => 'Invalid semester']);
    exit;
}

// Optional: Check for conflicting assignments
// Get subject_id of this assignment
$stmt = $mysqli->prepare("SELECT subject_id FROM assign_teacher WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed']);
    exit;
}
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($subject_id);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Assignment not found']);
    exit;
}
$stmt->close();

// Check if another assignment with same subject and semester exists, excluding current assignment
$stmt = $mysqli->prepare("SELECT id FROM assign_teacher WHERE subject_id = ? AND semester = ? AND id != ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed']);
    exit;
}
$stmt->bind_param("iii", $subject_id, $semester, $id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Another teacher is already assigned this subject in that semester']);
    $stmt->close();
    exit;
}
$stmt->close();

// Update semester
$stmt = $mysqli->prepare("UPDATE assign_teacher SET semester = ? WHERE id = ?");
if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'Prepare failed']);
    exit;
}
$stmt->bind_param("ii", $semester, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database update failed']);
}
$stmt->close();
?>

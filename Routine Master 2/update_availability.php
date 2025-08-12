<?php
include('db.php');

// Read JSON input
$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['id'], $data['start_time'], $data['end_time'], $data['day'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$id = intval($data['id']);
$start_time = $data['start_time'];
$end_time = $data['end_time'];
$day = $data['day'];

// Validate times server-side (same logic as isValidTimeRange)
function isValidTimeRange($start, $end) {
    $min_time = strtotime("06:45");
    $max_time = strtotime("12:45");
    $start_time = strtotime($start);
    $end_time = strtotime($end);

    $duration = ($end_time - $start_time) / 60;

    return (
        $start_time >= $min_time &&
        $end_time <= $max_time &&
        $start_time < $end_time &&
        $duration >= 60
    );
}

if (!isValidTimeRange($start_time, $end_time)) {
    echo json_encode(['success' => false, 'message' => 'Invalid time range']);
    exit;
}

$stmt = $mysqli->prepare("UPDATE teacher_availability SET day = ?, start_time = ?, end_time = ? WHERE id = ?");
$stmt->bind_param("sssi", $day, $start_time, $end_time, $id);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to update']);
}


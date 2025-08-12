<?php
include 'header.php';
$mysqli = new mysqli("localhost", "root", "", "class_scheduler");

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

$schedules = $mysqli->query("
    SELECT s.id, s.day, s.start_time, s.end_time, t.name as teacher, r.name as room, sub.name as subject
    FROM schedule s
    JOIN teachers t ON s.teacher_id = t.id
    JOIN rooms r ON s.room_id = r.id
    JOIN subjects sub ON s.subject_id = sub.id
");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $schedule_id = $_POST['schedule_id'];
    $new_day = $_POST['new_day'];
    $new_start_time = $_POST['new_start_time'];
    $new_end_time = $_POST['new_end_time'];

    $stmt = $mysqli->prepare("
        UPDATE schedule
        SET day = ?, start_time = ?, end_time = ?
        WHERE id = ?
    ");
    $stmt->bind_param("ssss", $new_day, $new_start_time, $new_end_time, $schedule_id);
    $stmt->execute();

    echo "Schedule updated successfully!";
}

$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Schedule</title>
</head>
<body>
    <h2>Edit Schedule</h2>
    <form method="POST">
        <label for="schedule_id">Schedule ID:</label>
        <input type="number" name="schedule_id" id="schedule_id" required>
        <br>

        <label for="new_day">New Day:</label>
        <input type="text" name="new_day" id="new_day" required>
        <br>

        <label for="new_start_time">New Start Time:</label>
        <input type="time" name="new_start_time" id="new_start_time" required>
        <br>

        <label for="new_end_time">New End Time:</label>
        <input type="time" name="new_end_time" id="new_end_time" required>
        <br>

        <button type="submit">Update Schedule</button>
    </form>
</body>
</html>

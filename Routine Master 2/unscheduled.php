<?php
$mysqli = new mysqli("localhost", "root", "", "class_scheduler");
include 'header.php';
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Fetch unscheduled subjects
$result = $mysqli->query("
    SELECT us.*, t.name AS teacher_name, c.name AS course_name, s.name AS subject_name
    FROM unscheduled_subjects us
    JOIN teachers t ON us.teacher_id = t.id
    JOIN courses c ON us.course_id = c.id
    JOIN subjects s ON us.subject_id = s.id
    ORDER BY us.timestamp DESC
");

$mysqli->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Unscheduled Subjects</title>
</head>
<body>
    <h2>Unscheduled Subjects</h2>
    <table border="1">
        <thead>
            <tr>
                <th>Teacher</th>
                <th>Course</th>
                <th>Semester</th>
                <th>Subject</th>
                <th>Reason</th>
                <th>Timestamp</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $row['teacher_name'] ?></td>
                <td><?= $row['course_name'] ?></td>
                <td><?= $row['semester'] ?></td>
                <td><?= $row['subject_name'] ?></td>
                <td><?= $row['reason'] ?></td>
                <td><?= $row['timestamp'] ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</body>
</html>

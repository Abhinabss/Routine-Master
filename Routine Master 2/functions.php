<?php
include 'header.php';
// functions.php - Helper functions for scheduling and teacher hours

// Get the total hours a teacher is assigned for a specific day
function get_teacher_hours($teacher_id, $day) {
    global $mysqli;
    $query = "SELECT SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time)) AS total_minutes
              FROM schedule 
              WHERE teacher_id = ? AND day = ?";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("is", $teacher_id, $day);
    $stmt->execute();
    if (!$stmt->execute()) {
    echo "Database error: " . $stmt->error;
    return false;
}

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    return $row['total_minutes'] / 60;  // Return total hours
}

// Function to assign a teacher to a subject, checking max hours per day
function assign_teacher_to_subject($teacher_id, $subject_id, $course_id, $semester, $day, $start_time, $end_time) {
    global $mysqli;
    
    // Get teacher's current hours for the selected day
    $current_hours = get_teacher_hours($teacher_id, $day);

    // Calculate the new hours to be added (difference between start_time and end_time)
    $new_hours = (strtotime($end_time) - strtotime($start_time)) / 3600;  // Convert to hours

    // Get the teacher's max hours per day
    $stmt = $mysqli->prepare("SELECT max_hours_per_day FROM teachers WHERE id = ?");
    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();
    if (!$stmt->execute()) {
    echo "Database error: " . $stmt->error;
    return false;
}

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $max_hours_per_day = $row['max_hours_per_day'];

    // Check if adding this subject will exceed max hours
    if (($current_hours + $new_hours) > $max_hours_per_day) {
        echo "Could not schedule subject_id $subject_id for teacher $teacher_id (max hours reached)<br>";
        return false;  // Return false if max hours are exceeded
    }

    // If hours are within the limit, proceed with scheduling
    $stmt = $mysqli->prepare("INSERT INTO schedule (teacher_id, subject_id, course_id, semester, day, start_time, end_time) 
                              VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iiissss", $teacher_id, $subject_id, $course_id, $semester, $day, $start_time, $end_time);
    $stmt->execute();
    if (!$stmt->execute()) {
    echo "Database error: " . $stmt->error;
    return false;
}


    echo "Scheduled: Teacher $teacher_id on $day at $start_time<br>";
    return true;  // Return true if scheduling was successful
}

// Function to add teacher availability
function add_teacher_availability($teacher_id, $day, $start_time, $end_time) {
    global $mysqli;
    
    // Check if the teacher is already available at the specified time
    $stmt = $mysqli->prepare("SELECT * FROM teacher_availability WHERE teacher_id = ? AND day = ? AND start_time = ? AND end_time = ?");
    $stmt->bind_param("isss", $teacher_id, $day, $start_time, $end_time);
    $stmt->execute();
    if (!$stmt->execute()) {
    echo "Database error: " . $stmt->error;
    return false;
}

    $result = $stmt->get_result();

    // If no record is found, insert new availability
    if ($result->num_rows === 0) {
        $stmt = $mysqli->prepare("INSERT INTO teacher_availability (teacher_id, day, start_time, end_time) 
                                  VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $teacher_id, $day, $start_time, $end_time);
        $stmt->execute();
        if (!$stmt->execute()) {
    echo "Database error: " . $stmt->error;
    return false;
}

        echo "Teacher availability added for $day from $start_time to $end_time.<br>";
    } else {
        echo "Teacher already has availability at this time.<br>";
    }
}
?>

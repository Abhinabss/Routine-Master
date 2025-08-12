<?php
// teacher_availability.php - Page for adding teacher availability

include('db.php');  // Include database connection
include('functions.php');  // Include functions for scheduling
include 'header.php';
// Example input (In reality, you would get these values dynamically from a form)
$teacher_id = 1;  // Teacher ID (hardcoded for now)
$day = 'Monday';   // Day (hardcoded for now)
$start_time = '08:00:00';  // Start time (hardcoded for now)
$end_time = '16:00:00';    // End time (hardcoded for now)

// Call function to add teacher availability
add_teacher_availability($teacher_id, $day, $start_time, $end_time);
?>

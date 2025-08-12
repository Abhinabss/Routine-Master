<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('db.php');
$semesters = range(1, 8);
$schedule_message = "";

// Helper function to merge adjacent or overlapping availability slots
function mergeAvailabilitySlots($availability) {
    if (empty($availability)) return [];

    // Sort by start_time
    usort($availability, function($a, $b) {
        return strtotime($a['start_time']) - strtotime($b['start_time']);
    });

    $merged = [];
    $current = $availability[0];

    for ($i = 1; $i < count($availability); $i++) {
        $next = $availability[$i];

        // Merge if overlapping or adjacent (end_time >= next start_time)
        if (strtotime($current['end_time']) >= strtotime($next['start_time'])) {
            if (strtotime($next['end_time']) > strtotime($current['end_time'])) {
                $current['end_time'] = $next['end_time'];
            }
        } else {
            $merged[] = $current;
            $current = $next;
        }
    }
    $merged[] = $current;
    return $merged;
}

// Helper: split a slot into multiple subslots of fixed duration (minutes)
function splitSlotIntoSubslots($start_time, $end_time, $duration_minutes) {
    $slots = [];
    $start = strtotime($start_time);
    $end = strtotime($end_time);

    while (($start + $duration_minutes * 60) <= $end) {
        $subslot_start = date('H:i:s', $start);
        $subslot_end = date('H:i:s', $start + $duration_minutes * 60);
        $slots[] = ['start_time' => $subslot_start, 'end_time' => $subslot_end];
        $start += $duration_minutes * 60; // move start to next subslot
    }
    return $slots;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['semester'])) {
    $semester = intval($_POST['semester']);

    // Clear existing schedule for the semester
    $delete_sql = "DELETE FROM schedule WHERE semester = ?";
    $delete_stmt = $mysqli->prepare($delete_sql);
    $delete_stmt->bind_param("i", $semester);
    $delete_stmt->execute();
    $delete_stmt->close();

    // Fetch assigned teachers and subjects
    $sql = "SELECT at.teacher_id, at.subject_id, t.name AS teacher_name, s.name AS subject_name
            FROM assign_teacher at
            JOIN teachers t ON at.teacher_id = t.id
            JOIN subjects s ON at.subject_id = s.id
            WHERE at.semester = ?";
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $semester);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        // Get availability raw data for assigned teachers
        $availability_sql = "SELECT teacher_id, day, start_time, end_time 
                             FROM teacher_availability
                             WHERE teacher_id IN (SELECT teacher_id FROM assign_teacher WHERE semester = ?)";
        $availability_stmt = $mysqli->prepare($availability_sql);
        $availability_stmt->bind_param("i", $semester);
        $availability_stmt->execute();
        $availability_result = $availability_stmt->get_result();
        $availability_stmt->close();

        // Build raw availability array
        $raw_teacher_availability = [];
        while ($row = $availability_result->fetch_assoc()) {
            $raw_teacher_availability[$row['teacher_id']][$row['day']][] = [
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time']
            ];
        }

        // Merge availability intervals per teacher per day
        $teacher_availability = [];
        foreach ($raw_teacher_availability as $teacher_id => $days) {
            foreach ($days as $day => $slots) {
                $teacher_availability[$teacher_id][$day] = mergeAvailabilitySlots($slots);
            }
        }

        $weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

        $subject_duration = 105; // 1 hour 45 minutes in minutes (adjust if needed)

        // Build subject list with all possible subslots matching subject duration
        $subjects_data = [];
        while ($row = $result->fetch_assoc()) {
            $teacher_id = $row['teacher_id'];
            $subject_id = $row['subject_id'];
            $subject_name = $row['subject_name'];

            $possible_slots = [];
            foreach ($weekdays as $day) {
                $available_times = $teacher_availability[$teacher_id][$day] ?? [];
                foreach ($available_times as $slot) {
                    // Split availability slot into subslots of subject duration length
                    $subslots = splitSlotIntoSubslots($slot['start_time'], $slot['end_time'], $subject_duration);
                    foreach ($subslots as $subslot) {
                        // Check conflict (should be none as schedule was cleared)
                        $conflict_sql = "SELECT 1 FROM schedule 
                                         WHERE semester = ? AND day = ? AND start_time = ? AND end_time = ?";
                        $conflict_stmt = $mysqli->prepare($conflict_sql);
                        $conflict_stmt->bind_param("isss", $semester, $day, $subslot['start_time'], $subslot['end_time']);
                        $conflict_stmt->execute();
                        $conflict_result = $conflict_stmt->get_result();
                        $conflict_stmt->close();

                        if ($conflict_result->num_rows === 0) {
                            $possible_slots[] = [
                                'day' => $day,
                                'start_time' => $subslot['start_time'],
                                'end_time' => $subslot['end_time'],
                                'teacher_id' => $teacher_id,
                                'subject_id' => $subject_id,
                                'subject_name' => $subject_name
                            ];
                        }
                    }
                }
            }

            $subjects_data[] = [
                'subject_id' => $subject_id,
                'teacher_id' => $teacher_id,
                'subject_name' => $subject_name,
                'possible_slots' => $possible_slots
            ];
        }

        // Backtracking function to assign subjects
        function assignSubjects(&$subjects, $index, &$final_schedule, $semester) {
            if ($index === count($subjects)) {
                return true; // All assigned
            }

            $subject = $subjects[$index];
            $assigned_days = [];

            return assignSlotsForSubject($subject, $assigned_days, 0, $subjects, $index, $final_schedule, $semester);
        }

        function assignSlotsForSubject($subject, &$assigned_days, $count, &$subjects, $index, &$final_schedule, $semester) {
            // Assign 3 days per subject max (adjust as needed)
            if ($count >= 3) {
                return assignSubjects($subjects, $index + 1, $final_schedule, $semester);
            }

            foreach ($subject['possible_slots'] as $slot) {
                if (in_array($slot['day'], $assigned_days)) continue; // Don't repeat same day
                if (hasConflict($final_schedule, $slot)) continue;     // Conflict with other subject

                $final_schedule[] = $slot;
                $assigned_days[] = $slot['day'];

                if (assignSlotsForSubject($subject, $assigned_days, $count + 1, $subjects, $index, $final_schedule, $semester)) {
                    return true;
                }

                // Backtrack
                array_pop($final_schedule);
                array_pop($assigned_days);
            }

            return false; // no slot found
        }

        function hasConflict($final_schedule, $slot) {
            foreach ($final_schedule as $assigned) {
                if ($assigned['day'] === $slot['day'] &&
                    $assigned['start_time'] === $slot['start_time'] &&
                    $assigned['end_time'] === $slot['end_time']) {
                    return true;
                }
            }
            return false;
        }

        // Run backtracking scheduling
        $final_schedule = [];
        if (assignSubjects($subjects_data, 0, $final_schedule, $semester)) {
            foreach ($final_schedule as $slot) {
                $insert_sql = "INSERT INTO schedule (day, start_time, end_time, teacher_id, subject_id, semester) 
                               VALUES (?, ?, ?, ?, ?, ?)";
                $insert_stmt = $mysqli->prepare($insert_sql);
                $insert_stmt->bind_param("sssiii", 
                    $slot['day'], 
                    $slot['start_time'], 
                    $slot['end_time'], 
                    $slot['teacher_id'], 
                    $slot['subject_id'], 
                    $semester
                );
                $insert_stmt->execute();
                $insert_stmt->close();
            }
            $schedule_message .= "✅ Schedule generated successfully using merged availability and subject duration chunks.<br>";
        } else {
            $schedule_message .= "❌ Could not generate a conflict-free schedule.<br>";
        }
    } else {
        $schedule_message .= "⚠️ No teacher-subject assignments found for Semester $semester.<br>";
    }
}

// Show schedule table, fetch schedule by semester and build display for Mon-Fri, even if empty
$show_semester = $_POST['semester'] ?? null;
$schedule_table_data = [];

if ($show_semester) {
    $weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    // Initialize empty schedule table structure for display
    foreach ($weekdays as $day) {
        $schedule_table_data[$day] = [];
    }

    // Fetch scheduled slots for selected semester
    $fetch_schedule_sql = "SELECT s.*, t.name as teacher_name, sub.name as subject_name 
                           FROM schedule s
                           JOIN teachers t ON s.teacher_id = t.id
                           JOIN subjects sub ON s.subject_id = sub.id
                           WHERE s.semester = ? ORDER BY FIELD(s.day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), s.start_time";
    $fetch_stmt = $mysqli->prepare($fetch_schedule_sql);
    $fetch_stmt->bind_param("i", $show_semester);
    $fetch_stmt->execute();
    $fetch_result = $fetch_stmt->get_result();

    while ($row = $fetch_result->fetch_assoc()) {
        $schedule_table_data[$row['day']][] = $row;
    }
    $fetch_stmt->close();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate Schedule - Routine Master</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="css/theme.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-black text-white min-h-screen">
<?php include('sidebar.php'); ?>
<div id="stars" class="fixed inset-0 pointer-events-none -z-10"></div>

<header class="bg-transparent py-6 text-center shadow-md">
    <h1 class="text-3xl font-bold">Generate Schedule</h1>
</header>

<main class="max-w-4xl mx-auto p-6 mt-10">

    <?php if (!empty($schedule_message)): ?>
        <div class="mb-6 px-4 py-3 rounded shadow <?= str_contains($schedule_message, '✅') ? 'bg-green-800' : 'bg-yellow-700' ?>">
            <?= $schedule_message ?>
        </div>
    <?php endif; ?>

    <div class="bg-transparent border border-gray-600 p-6 rounded-2xl shadow-xl mb-8">
        <form method="POST" class="space-y-6">
            <div>
                <label for="semester" class="block font-semibold mb-1">Select Semester:</label>
                <select name="semester" required class="w-full bg-gray-800 text-white border border-gray-700 rounded px-4 py-2">
                    <option value="">Select a Semester</option>
                    <?php foreach ($semesters as $sem): ?>
                        <option value="<?= $sem ?>" <?= ($show_semester == $sem) ? 'selected' : '' ?>><?= "Semester $sem" ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="w-full bg-white text-black font-bold py-2 rounded hover:bg-gray-300 transition">
                Generate Schedule
            </button>
        </form>
    </div>

    <?php if ($show_semester): ?>
        <section class="bg-transparent border border-gray-600 p-6 rounded-2xl shadow-xl">
            <h2 class="text-2xl font-semibold mb-4">Schedule for Semester <?= $show_semester ?></h2>
            <table class="w-full text-left border border-gray-700 rounded">
                <thead>
                    <tr class="bg-gray-800 text-white">
                        <th class="py-2 px-4">Day</th>
                        <th class="py-2 px-4">Start Time</th>
                        <th class="py-2 px-4">End Time</th>
                        <th class="py-2 px-4">Teacher</th>
                        <th class="py-2 px-4">Subject</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($weekdays as $day): ?>
                    <?php if (!empty($schedule_table_data[$day])): ?>
                        <?php foreach ($schedule_table_data[$day] as $slot): ?>
                            <tr class="border-b border-gray-700 hover:bg-gray-900">
                                <td class="py-2 px-4"><?= htmlspecialchars($day) ?></td>
                                <td class="py-2 px-4"><?= htmlspecialchars(substr($slot['start_time'], 0, 5)) ?></td>
                                <td class="py-2 px-4"><?= htmlspecialchars(substr($slot['end_time'], 0, 5)) ?></td>
                                <td class="py-2 px-4"><?= htmlspecialchars($slot['teacher_name']) ?></td>
                                <td class="py-2 px-4"><?= htmlspecialchars($slot['subject_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr class="border-b border-gray-700 hover:bg-gray-900">
                            <td class="py-2 px-4"><?= htmlspecialchars($day) ?></td>
                            <td class="py-2 px-4 italic text-gray-400" colspan="4">No classes scheduled</td>
                        </tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>

</main>

<script>
function createStars(targetId = 'stars', count = 200) {
    const starContainer = document.getElementById(targetId);
    if (!starContainer) return;
    starContainer.innerHTML = '';
    for (let i = 0; i < count; i++) {
        const star = document.createElement('div');
        star.className = 'star';
        star.style.position = 'absolute';
        star.style.top = `${Math.random() * 100}%`;
        star.style.left = `${Math.random() * 100}%`;
        star.style.width = '2px';
        star.style.height = '2px';
        star.style.background = 'white';
        star.style.borderRadius = '50%';
        star.style.opacity = Math.random();
        starContainer.appendChild(star);
    }
}
createStars('stars');
</script>
<script src="js/sidebar.js"></script>
</body>
</html>

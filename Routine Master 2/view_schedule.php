<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include('db.php');
$semesters = range(1, 8);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['semester'])) {
    $semester = $_POST['semester'];

    $sql = "SELECT schedule.day, schedule.start_time, schedule.end_time, teachers.name AS teacher_name, subjects.name AS subject_name 
            FROM schedule 
            JOIN teachers ON schedule.teacher_id = teachers.id 
            JOIN subjects ON schedule.subject_id = subjects.id
            WHERE schedule.semester = ? 
            ORDER BY FIELD(schedule.day, 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'), schedule.start_time";

    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $semester);
    $stmt->execute();
    $result = $stmt->get_result();

    $schedule_data = [
        'Monday' => [], 'Tuesday' => [], 'Wednesday' => [],
        'Thursday' => [], 'Friday' => []
    ];

    $all_slots = [];

    while ($row = $result->fetch_assoc()) {
        $day = $row['day'];
        $start = $row['start_time'];
        $end = $row['end_time'];

        $key = $start . '-' . $end;
        if (!in_array($key, $all_slots)) {
            $all_slots[] = $key;
        }

        $schedule_data[$day][] = [
            'start_time' => $start,
            'end_time' => $end,
            'subject_name' => $row['subject_name'],
            'teacher_name' => $row['teacher_name']
        ];
    }

    usort($all_slots, function ($a, $b) {
        return strtotime(explode('-', $a)[0]) - strtotime(explode('-', $b)[0]);
    });
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Schedule - Routine Master</title>
     <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="css/theme.css">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

</head>
<body class="bg-black text-white min-h-screen">
<?php include('sidebar.php'); ?>
<div id="stars" class="fixed inset-0 pointer-events-none -z-10"></div>
<header class="bg-transparent py-6 text-center shadow-md">
    <h1 class="text-3xl font-bold">View Schedule</h1>
</header>
<main class="max-w-6xl mx-auto p-6 mt-10">

    <!-- Semester Form -->
    <form method="POST" class="mb-6 flex justify-center items-center space-x-4">
        <label for="semester" class="text-lg font-semibold">Select Semester:</label>
        <select name="semester" required class="bg-gray-800 text-white border border-gray-700 rounded px-4 py-2">
            <option value="">Select a Semester</option>
            <?php foreach ($semesters as $sem): ?>
                <option value="<?= $sem ?>" <?= (isset($semester) && $semester == $sem) ? 'selected' : '' ?>><?= "Semester $sem" ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-white text-black font-semibold border border-white rounded px-4 py-2 hover:bg-transparent hover:text-white hover:border-white transition">View Schedule</button>
    </form>

    <?php if (isset($semester)): ?>
        <h3 class="text-xl font-semibold text-center mb-6">Schedule for Semester <?= $semester ?></h3>
        <div class="flex justify-center gap-4 mb-6">
  <button onclick="downloadPDF()" class="bg-white text-black font-semibold border border-white rounded px-4 py-2 hover:bg-transparent hover:text-white hover:border-white transition">
    Export as PDF
  </button>
  <button onclick="downloadCSV()" class="bg-white text-black font-semibold border border-white rounded px-4 py-2 hover:bg-transparent hover:text-white hover:border-white transition">
    Export as CSV
  </button>
</div>


        <?php if (!empty($schedule_data)): ?>
        <div class="overflow-x-auto bg-transparent border border-gray-600 rounded-xl shadow-lg">
                <table class="w-full border-collapse">
                    <thead class="bg-transparent">
                        <tr>
                            <th class="py-3 px-4 text-left text-lg font-semibold border-b border-gray-600">Day</th>
                            <?php foreach ($all_slots as $slot): ?>
                                <?php list($start, $end) = explode('-', $slot); ?>
                                <th class="py-3 px-4 text-left text-sm border-b border-gray-600">
                                    <?= date("h:i A", strtotime($start)) ?> - <?= date("h:i A", strtotime($end)) ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($schedule_data as $day => $classes): ?>
                            <tr class="hover:border-gray-700 transition">
                                <td class="py-4 px-4 font-medium text-white border-b border-gray-700"><?= $day ?></td>
                                <?php foreach ($all_slots as $slot): ?>
                                    <?php
                                    list($start, $end) = explode('-', $slot);
                                    $found = false;
                                    foreach ($classes as $class) {
                                        if ($class['start_time'] === $start && $class['end_time'] === $end) {
                                            echo "<td class='py-4 px-4 text-white bg-transparent rounded-md border-b border-gray-700'>
                                                    <div class='font-semibold'>{$class['subject_name']}</div>
                                                    <div class='text-sm text-gray-300'>{$class['teacher_name']}</div>
                                                  </td>";
                                            $found = true;
                                            break;
                                        }
                                    }
                                    if (!$found) {
                                        echo "<td class='py-4 px-4 text-center text-gray-500 italic border-b border-gray-700'>No Class</td>";
                                    }
                                    ?>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-center text-red-500">No schedule data found for Semester <?= $semester ?>.</p>
        <?php endif; ?>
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
<!-- jsPDF library -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

<script>
function downloadCSV() {
    let table = document.querySelector("table");
    let rows = Array.from(table.querySelectorAll("tr")).map(row =>
        Array.from(row.querySelectorAll("th, td")).map(cell =>
            `"${cell.textContent.trim()}"`
        ).join(",")
    ).join("\n");

    let blob = new Blob([rows], { type: 'text/csv' });
    let link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'schedule.csv';
    link.click();
}

async function downloadPDF() {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('landscape');

    doc.setFontSize(16);
    doc.text("Routine Schedule - BCA Semester <?= $semester ?? '' ?>", 14, 20);

    const table = document.querySelector("table");
    const rows = Array.from(table.querySelectorAll("tr")).map(tr =>
        Array.from(tr.querySelectorAll("th, td")).map(td => td.textContent.trim())
    );

    doc.autoTable({
        head: [rows[0]],
        body: rows.slice(1),
        startY: 30,
        theme: 'grid'
    });

    doc.save("schedule.pdf");
}
</script>

<!-- jsPDF AutoTable plugin -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

</body>
</html>

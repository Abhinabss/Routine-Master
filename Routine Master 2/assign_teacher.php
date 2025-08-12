<?php
include('db.php');

$message = "";

// Validate availability time range
function isValidTimeRange($start, $end) {
    $min_time = strtotime("06:45");
    $max_time = strtotime("12:45");
    $start_time = strtotime($start);
    $end_time = strtotime($end);

    $duration = ($end_time - $start_time) / 60; // duration in minutes

    return (
        $start_time >= $min_time &&
        $end_time <= $max_time &&
        $start_time < $end_time &&
        $duration >= 60
    );
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_teacher'])) {
        $teacher_name = trim($_POST['teacher_name']);
        $teacher_email = trim($_POST['teacher_email']);
        if ($teacher_name === '' || $teacher_email === '') {
            $message = "<span style='color:red;'>Please enter valid teacher name and email.</span>";
        } else {
            $stmt = $mysqli->prepare("INSERT INTO teachers (name, email) VALUES (?, ?)");
            $stmt->bind_param("ss", $teacher_name, $teacher_email);
            $stmt->execute();
            $stmt->close();
            $message = "✅ Teacher added successfully.";
        }
    } elseif (isset($_POST['add_availability'])) {
        $teacher_id = intval($_POST['teacher_id']);
        $day = $_POST['day'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];

        if (!isValidTimeRange($start_time, $end_time)) {
            $message = "<span style='color:red;'>Time must be between 06:45 and 12:45, end after start, and be at least 1 hour long.</span>";
        } else {
            // Check overlapping availability for same teacher/day
            $sqlOverlap = "SELECT 1 FROM teacher_availability WHERE teacher_id = ? AND day = ? AND NOT (end_time <= ? OR start_time >= ?)";
            $stmtOverlap = $mysqli->prepare($sqlOverlap);
            $stmtOverlap->bind_param("isss", $teacher_id, $day, $start_time, $end_time);
            $stmtOverlap->execute();
            $stmtOverlap->store_result();

            if ($stmtOverlap->num_rows > 0) {
                $message = "<span style='color:red;'>Availability overlaps with existing time for this teacher on $day.</span>";
            } else {
                $stmt = $mysqli->prepare("INSERT INTO teacher_availability (teacher_id, day, start_time, end_time) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("isss", $teacher_id, $day, $start_time, $end_time);
                $stmt->execute();
                $stmt->close();
                $message = "✅ Availability added successfully.";
            }
            $stmtOverlap->close();
        }
    } elseif (isset($_POST['assign_teacher'])) {
        $teacher_id = intval($_POST['teacher_id']);
        $subject_id = intval($_POST['subject_id']);
        $semester = intval($_POST['semester']);

        // Check duplicate teacher assignment for same subject+semester
        $checkTeacher = $mysqli->prepare("SELECT id FROM assign_teacher WHERE teacher_id = ? AND subject_id = ? AND semester = ?");
        $checkTeacher->bind_param("iii", $teacher_id, $subject_id, $semester);
        $checkTeacher->execute();
        $checkTeacher->store_result();

        if ($checkTeacher->num_rows > 0) {
            $message = "⚠️ This teacher is already assigned to that subject in Semester $semester.";
        } else {
            // Check if ANY teacher assigned to this subject in this semester
            $checkAnyTeacher = $mysqli->prepare("SELECT id FROM assign_teacher WHERE subject_id = ? AND semester = ?");
            $checkAnyTeacher->bind_param("ii", $subject_id, $semester);
            $checkAnyTeacher->execute();
            $checkAnyTeacher->store_result();

            if ($checkAnyTeacher->num_rows > 0) {
                $message = "⚠️ Another teacher is already assigned to this subject in Semester $semester.";
            } else {
                $stmt = $mysqli->prepare("INSERT INTO assign_teacher (semester, subject_id, teacher_id) VALUES (?, ?, ?)");
                $stmt->bind_param("iii", $semester, $subject_id, $teacher_id);
                $stmt->execute();
                $stmt->close();
                $message = "✅ Teacher assigned to subject for Semester $semester.";
            }
            $checkAnyTeacher->close();
        }
        $checkTeacher->close();
    }
}

// Fetch data
$teachers = $mysqli->query("SELECT * FROM teachers ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$subjects = $mysqli->query("SELECT * FROM subjects ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$availabilities = $mysqli->query("
    SELECT ta.*, t.name 
    FROM teacher_availability ta 
    JOIN teachers t ON ta.teacher_id = t.id
    ORDER BY t.name, FIELD(day, 'Monday','Tuesday','Wednesday','Thursday','Friday'), start_time
")->fetch_all(MYSQLI_ASSOC);
$assignments = $mysqli->query("
    SELECT at.id, t.name AS teacher_name, s.name AS subject_name, at.semester
    FROM assign_teacher at
    JOIN teachers t ON at.teacher_id = t.id
    JOIN subjects s ON at.subject_id = s.id
    ORDER BY t.name, at.semester
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Manage Teachers - Routine Master</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="css/theme.css" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet" />
</head>
<body class="bg-black text-white overflow-x-hidden relative">

<?php include('sidebar.php'); ?>

<!-- Background Stars -->
<div id="stars" class="fixed inset-0 pointer-events-none -z-10"></div>

<div class="max-w-4xl mx-auto px-4 py-6 space-y-6">

  <?php if (!empty($message)): ?>
    <div class="bg-green-700 border border-green-400 text-white px-4 py-3 rounded shadow">
        <?= $message ?>
    </div>
  <?php endif; ?>

  <!-- Add New Teacher -->
  <section class="bg-transparent border border-gray-900 rounded-xl p-4 shadow-md">
    <h2 class="text-3xl font-semibold mb-4">Add New Teacher</h2>
    <form method="POST" class="space-y-4">
      <input type="text" name="teacher_name" placeholder="Teacher Name" required
        class="w-full px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white" />
      <input type="email" name="teacher_email" placeholder="Teacher Email" required
        class="w-full px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white" />
      <button type="submit" name="add_teacher"
        class="bg-white text-black font-bold px-6 py-2 rounded hover:bg-gray-300 transition">Add Teacher</button>
    </form>
  </section>

  <!-- Add Teacher Availability -->
  <section class="bg-transparent border border-gray-900 rounded-xl p-4 shadow-md">
    <h2 class="text-3xl font-semibold mb-4">Add Teacher Availability</h2>
    <form method="POST" class="space-y-4">
      <select name="teacher_id" required
        class="w-full px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white">
        <option value="">Select Teacher</option>
        <?php foreach ($teachers as $teacher): ?>
          <option value="<?= $teacher['id'] ?>"><?= htmlspecialchars($teacher['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="day" required
        class="w-full px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white">
        <option>Monday</option>
        <option>Tuesday</option>
        <option>Wednesday</option>
        <option>Thursday</option>
        <option>Friday</option>
      </select>
      <div class="flex gap-4">
        <input type="time" name="start_time" required min="06:45" max="12:45"
          class="flex-1 px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white" />
        <input type="time" name="end_time" required min="06:45" max="12:45"
          class="flex-1 px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white" />
      </div>
      <button type="submit" name="add_availability"
        class="bg-white text-black font-bold px-6 py-2 rounded hover:bg-gray-300 transition">Add Availability</button>
    </form>
  </section>

  <!-- Assign Teacher to Subject -->
  <section class="bg-transparent border border-gray-900 rounded-xl p-4 shadow-md">
    <h2 class="text-3xl font-semibold mb-4">Assign Teacher to Subject</h2>
    <form method="POST" class="space-y-4" id="assignTeacherForm">
      <select name="teacher_id" required
        class="w-full px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white">
        <option value="">Select Teacher</option>
        <?php foreach ($teachers as $teacher): ?>
          <option value="<?= $teacher['id'] ?>"><?= htmlspecialchars($teacher['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="semester" id="semesterSelect" required
        class="w-full px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white">
        <option value="">Select Semester</option>
        <?php for ($i = 1; $i <= 8; $i++): ?>
          <option value="<?= $i ?>">Semester <?= $i ?></option>
        <?php endfor; ?>
      </select>
      <select name="subject_id" id="subjectSelect" required
        class="w-full px-4 py-2 bg-gray-800 rounded border border-gray-700 text-white">
        <option value="">Select Subject</option>
      </select>

      <button type="submit" name="assign_teacher"
        class="bg-white text-black font-bold px-6 py-2 rounded hover:bg-gray-300 transition">Assign Teacher</button>
    </form>
  </section>

  <!-- Teacher Availabilities Table -->
  <section class="bg-transparent border border-gray-900 rounded-xl p-4 shadow-md">
    <h2 class="text-3xl font-semibold mb-4">Teacher Availabilities</h2>
    <table class="w-full text-left">
      <thead>
        <tr class="bg-gray-800 text-white">
          <th class="py-3 px-4">Teacher</th>
          <th class="py-3 px-4">Day</th>
          <th class="py-3 px-4">Start</th>
          <th class="py-3 px-4">End</th>
          <th class="py-3 px-4">Action</th>
        </tr>
      </thead>
      <tbody id="availability-table-body">
        <?php foreach ($availabilities as $index => $a): ?>
          <tr class="border-b border-gray-700 hover:border-gray-400 <?= $index >= 5 ? 'hidden hidden-row' : '' ?>" data-id="<?= $a['id'] ?>">
            <td class="py-2 px-4 teacher-name"><?= htmlspecialchars($a['name']) ?></td>
            <td class="py-2 px-4 day"><?= htmlspecialchars($a['day']) ?></td>
            <td class="py-2 px-4 start-time"><?= htmlspecialchars(substr($a['start_time'], 0, 5)) ?></td>
            <td class="py-2 px-4 end-time"><?= htmlspecialchars(substr($a['end_time'], 0, 5)) ?></td>
            <td class="py-2 px-4">
              <button class="edit-btn text-blue-400 hover:underline cursor-pointer">Edit</button>
              <button class="save-btn text-green-400 hover:underline cursor-pointer hidden">Save</button>
              <button class="cancel-btn text-gray-400 hover:underline cursor-pointer hidden">Cancel</button>
              <a href="delete_availability.php?id=<?= $a['id'] ?>" class="text-red-400 hover:underline ml-2" onclick="return confirm('Delete this availability?')">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <button id="loadMoreBtn" class="mt-4 bg-gray-800 text-white px-4 py-2 rounded hover:bg-gray-700 transition">
      Load More
    </button>
  </section>

  <!-- Teacher Subject Assignments Table -->
  <section class="bg-transparent border border-gray-900 rounded-xl p-4 shadow-md">
    <h2 class="text-3xl font-semibold mb-4">Teacher Subject Assignments</h2>
    <table id="assignment-table" class="w-full text-left">
      <thead>
        <tr class="bg-gray-800 text-white">
          <th class="py-3 px-4">Teacher</th>
          <th class="py-3 px-4">Subject</th>
          <th class="py-3 px-4">Semester</th>
          <th class="py-3 px-4">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($assignments as $a): ?>
          <tr class="border-b border-gray-700 hover:border-gray-400" data-id="<?= $a['id'] ?>">
            <td class="py-2 px-4 teacher-name"><?= htmlspecialchars($a['teacher_name']) ?></td>
            <td class="py-2 px-4 subject-name"><?= htmlspecialchars($a['subject_name']) ?></td>
            <td class="py-2 px-4">Semester <?= htmlspecialchars($a['semester']) ?></td>
            <td class="py-2 px-4">
              <button class="edit-btn text-blue-400 hover:underline cursor-pointer">Edit</button>
              <button class="save-btn text-green-400 hover:underline cursor-pointer hidden">Save</button>
              <button class="cancel-btn text-gray-400 hover:underline cursor-pointer hidden">Cancel</button>
              <a href="delete_assignment.php?id=<?= $a['id'] ?>" class="text-red-400 hover:underline ml-2" onclick="return confirm('Delete this assignment?')">Delete</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>

<script>
// Create stars background (your existing code)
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

// Subjects data for dynamic dropdown filtering
const subjects = <?= json_encode($subjects) ?>;
const semesterSelect = document.getElementById('semesterSelect');
const subjectSelect = document.getElementById('subjectSelect');

semesterSelect.addEventListener('change', () => {
    const semester = parseInt(semesterSelect.value);
    subjectSelect.innerHTML = '<option value="">Select Subject</option>';

    if (!semester) return;

    // Filter subjects by semester if you have such a field
    // Assuming subjects have a semester field - if not, remove this filtering
    subjects.forEach(subj => {
        // Uncomment and adjust if subjects have a 'semester' field
        // if (parseInt(subj.semester) === semester) {
            const option = document.createElement('option');
            option.value = subj.id;
            option.textContent = subj.name;
            subjectSelect.appendChild(option);
        // }
    });
});

// Load More button for availabilities table
const loadMoreBtn = document.getElementById('loadMoreBtn');
const hiddenRows = document.querySelectorAll('#availability-table-body tr.hidden-row');
let rowsToShow = 5;

loadMoreBtn.addEventListener('click', () => {
    for (let i = 0; i < rowsToShow; i++) {
        if (hiddenRows[i]) {
            hiddenRows[i].classList.remove('hidden');
        }
    }
    // Disable button if no more rows hidden
    const stillHidden = Array.from(hiddenRows).some(r => r.classList.contains('hidden'));
    if (!stillHidden) {
        loadMoreBtn.disabled = true;
        loadMoreBtn.textContent = 'No More Rows';
    }
});
</script>

<script src="js/edit_availability.js"></script>
<script src="js/edit_tables.js"></script>
<script src="js/sidebar.js"></script>

</body>
</html>

<?php
include('db.php');

$id = $_GET['id'];
$assignment = $mysqli->query("SELECT * FROM assign_teacher WHERE id = $id")->fetch_assoc();
$teachers = $mysqli->query("SELECT * FROM teachers")->fetch_all(MYSQLI_ASSOC);
$subjects = $mysqli->query("SELECT * FROM subjects")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $teacher_id = $_POST['teacher_id'];
    $subject_id = $_POST['subject_id'];
    $semester = $_POST['semester'];
    $stmt = $mysqli->prepare("UPDATE assign_teacher SET teacher_id=?, subject_id=?, semester=? WHERE id=?");
    $stmt->bind_param("iiii", $teacher_id, $subject_id, $semester, $id);
    $stmt->execute();
    header("Location: manage_teachers.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head><title>Edit Assignment</title></head>
<body>
<h2>Edit Assignment</h2>
<form method="POST">
  <label>Teacher:</label>
  <select name="teacher_id" required>
    <?php foreach ($teachers as $t): ?>
      <option value="<?= $t['id'] ?>" <?= $assignment['teacher_id'] == $t['id'] ? 'selected' : '' ?>><?= $t['name'] ?></option>
    <?php endforeach; ?>
  </select>
  <br>
  <label>Subject:</label>
  <select name="subject_id" required>
    <?php foreach ($subjects as $s): ?>
      <option value="<?= $s['id'] ?>" <?= $assignment['subject_id'] == $s['id'] ? 'selected' : '' ?>><?= $s['name'] ?></option>
    <?php endforeach; ?>
  </select>
  <br>
  <label>Semester:</label>
  <select name="semester" required>
    <?php for ($i = 1; $i <= 8; $i++): ?>
      <option value="<?= $i ?>" <?= $assignment['semester'] == $i ? 'selected' : '' ?>>Semester <?= $i ?></option>
    <?php endfor; ?>
  </select>
  <br><br>
  <button type="submit">Update Assignment</button>
</form>
</body>
</html>

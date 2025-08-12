<?php
// Include database connection
include('db.php');
include 'header.php';
// Handle form submissions (adding/updating/deleting teachers)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_teacher'])) {
        // Add new teacher
        $teacher_name = $_POST['teacher_name'];
        $teacher_email = $_POST['teacher_email'];

        // Insert teacher into the database
        $stmt = $mysqli->prepare("INSERT INTO teachers (name, email) VALUES (?, ?)");
        $stmt->bind_param("ss", $teacher_name, $teacher_email);
        $stmt->execute();
    } elseif (isset($_POST['update_teacher'])) {
        // Update existing teacher
        $teacher_id = $_POST['teacher_id'];
        $teacher_name = $_POST['teacher_name'];
        $teacher_email = $_POST['teacher_email'];

        $stmt = $mysqli->prepare("UPDATE teachers SET name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $teacher_name, $teacher_email, $teacher_id);
        $stmt->execute();
    } elseif (isset($_POST['delete_teacher'])) {
        // Delete teacher
        $teacher_id = $_POST['teacher_id'];

        // Delete teacher from database
        $stmt = $mysqli->prepare("DELETE FROM teachers WHERE id = ?");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
    }
}

// Fetch updated list of teachers
$teachers_result = $mysqli->query("SELECT * FROM teachers");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Teacher Scheduling System</title>
    <style>
        /* Add some basic styling */
    </style>
</head>
<body>

<header>
    <h1>Teacher Scheduling System</h1>
</header>

<!-- Teacher Management -->
<h2>Manage Teachers</h2>
<form method="POST">
    <label for="teacher_name">Teacher Name:</label>
    <input type="text" name="teacher_name" required><br>
    <label for="teacher_email">Teacher Email:</label>
    <input type="email" name="teacher_email" required><br>
    <button type="submit" name="add_teacher">Add Teacher</button>
</form>

<h3>Teacher List</h3>
<table>
    <thead>
        <tr>
            <th>Teacher Name</th>
            <th>Email</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while ($teacher = $teachers_result->fetch_assoc()): ?>
            <tr>
                <td><?= $teacher['name'] ?></td>
                <td><?= $teacher['email'] ?></td>
                <td>
                    <!-- Update form -->
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="teacher_id" value="<?= $teacher['id'] ?>">
                        <input type="text" name="teacher_name" value="<?= $teacher['name'] ?>" required>
                        <input type="email" name="teacher_email" value="<?= $teacher['email'] ?>" required>
                        <button type="submit" name="update_teacher">Update</button>
                    </form>

                    <!-- Delete form -->
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="teacher_id" value="<?= $teacher['id'] ?>">
                        <button type="submit" name="delete_teacher">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>

<?php
require_once 'security.php';
require_once 'db.php';

app_session_start();
require_login();

$students = [];

$stmt = mysqli_prepare(
    $conn,
    'SELECT s.id, s.student_id, s.fullname, s.email, c.course_code, c.course_name
     FROM students s
     INNER JOIN courses c ON s.course_id = c.id
     ORDER BY s.id DESC'
);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($result)) {
    $students[] = $row;
}
mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">
<div class="card">
<h2>Student List</h2>

<div class="toolbar nav-links">
    <span class="muted">Welcome <?php echo e((string) $_SESSION['username']); ?></span>
    <a href="add_student.php">Add Student</a>
    <a href="logout.php">Logout</a>
</div>

<table>
<tr>
    <th>ID</th>
    <th>Student ID</th>
    <th>Full Name</th>
    <th>Email</th>
    <th>Course</th>
    <th>Action</th>
</tr>

<?php foreach ($students as $row): ?>
<tr>
    <td><?php echo e((string) $row['id']); ?></td>
    <td><?php echo e((string) $row['student_id']); ?></td>
    <td><?php echo e((string) $row['fullname']); ?></td>
    <td><?php echo e((string) $row['email']); ?></td>
    <td><?php echo e((string) $row['course_code'] . ' - ' . (string) $row['course_name']); ?></td>
    <td>
        <form method="POST" action="delete_student.php" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?php echo e(get_csrf_token()); ?>">
            <input type="hidden" name="id" value="<?php echo e((string) $row['id']); ?>">
            <button type="submit">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>

</table>
</div>
</div>

</body>
</html>
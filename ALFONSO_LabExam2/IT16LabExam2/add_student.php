<?php
require_once 'security.php';
require_once 'db.php';

app_session_start();
require_login();

$errors = [];
$old = [
    'student_id' => '',
    'fullname' => '',
    'email' => '',
    'course_id' => '',
];

$courses = [];
$courseStmt = mysqli_prepare($conn, 'SELECT id, course_code, course_name FROM courses ORDER BY course_code ASC');
mysqli_stmt_execute($courseStmt);
$courseResult = mysqli_stmt_get_result($courseStmt);
while ($course = mysqli_fetch_assoc($courseResult)) {
    $courses[] = $course;
}
mysqli_stmt_close($courseStmt);

$validCourseIds = array_map(static function (array $course): int {
    return (int) $course['id'];
}, $courses);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    $old['student_id'] = trim((string) ($_POST['student_id'] ?? ''));
    $old['fullname'] = trim((string) ($_POST['fullname'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['course_id'] = (string) ($_POST['course_id'] ?? '');

    if (!verify_csrf_token($csrfToken)) {
        $errors[] = 'Invalid request token. Please refresh and try again.';
    }

    if ($old['student_id'] === '' || !preg_match('/^[A-Za-z0-9-]{4,20}$/', $old['student_id'])) {
        $errors[] = 'Student ID must be 4 to 20 characters using letters, numbers, or hyphen.';
    }

    if ($old['fullname'] === '' || strlen($old['fullname']) < 3 || strlen($old['fullname']) > 100) {
        $errors[] = 'Full name is required and must be 3 to 100 characters.';
    }

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'A valid email address is required.';
    }

    $courseId = filter_var($old['course_id'], FILTER_VALIDATE_INT);
    if ($courseId === false || !in_array($courseId, $validCourseIds, true)) {
        $errors[] = 'Please select a valid course.';
    }

    if (!$errors) {
        try {
            $insertStmt = mysqli_prepare(
                $conn,
                'INSERT INTO students (student_id, fullname, email, course_id) VALUES (?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($insertStmt, 'sssi', $old['student_id'], $old['fullname'], $old['email'], $courseId);
            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
            header('Location: dashboard.php');
            exit;
        } catch (Throwable $e) {
            $errors[] = 'Unable to add student. Student ID or email may already exist.';
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Add Student</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="page">
<div class="card">
<h2>Add Student</h2>

<?php if (!$courses): ?>
    <p class="error-message">No courses found. Import the updated database schema first using infosec_lab.sql.</p>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="error-box">
        <p class="error-message">Please fix the following:</p>
        <ul class="error-list">
            <?php foreach ($errors as $error): ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo e(get_csrf_token()); ?>">

    Student ID:
    <input type="text" name="student_id" value="<?php echo e($old['student_id']); ?>" maxlength="20" minlength="4" pattern="[A-Za-z0-9-]{4,20}" required>
    <br>

    Full Name:
    <input type="text" name="fullname" value="<?php echo e($old['fullname']); ?>" maxlength="100" required>
    <br>

    Email:
    <input type="email" name="email" value="<?php echo e($old['email']); ?>" maxlength="100" required>
    <br>

    Course:
    <select name="course_id" required>
        <option value="">Select Course</option>
        <?php foreach ($courses as $course): ?>
            <option value="<?php echo e((string) $course['id']); ?>" <?php echo $old['course_id'] === (string) $course['id'] ? 'selected' : ''; ?>>
                <?php echo e((string) $course['course_code'] . ' - ' . (string) $course['course_name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <br>

    <button type="submit" name="add" <?php echo !$courses ? 'disabled' : ''; ?>>Add</button>
</form>

<p><a href="dashboard.php">Back to Dashboard</a></p>
</div>
</div>

</body>
</html>
<?php
require_once 'security.php';
require_once 'db.php';

app_session_start();
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
	header('Location: dashboard.php');
	exit;
}

$csrfToken = (string) ($_POST['csrf_token'] ?? '');
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!verify_csrf_token($csrfToken) || $id === false || $id <= 0) {
	header('Location: dashboard.php');
	exit;
}

$stmt = mysqli_prepare($conn, 'DELETE FROM students WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

header('Location: dashboard.php');
exit;
?>
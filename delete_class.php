<?php
include 'db.php';

$id = $_GET['id'] ?? null;
if (!$id) {
    die("Missing class session ID.");
}

$class_session_id = (int)$id;

$sqlEnroll = "UPDATE enrollment SET status = 'cancelled' WHERE class_session_id = ?";
$stmtEnroll = mysqli_prepare($conn, $sqlEnroll);
if (!$stmtEnroll) {
    die("Prepare failed (enroll): " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmtEnroll, "i", $class_session_id);
mysqli_stmt_execute($stmtEnroll);
mysqli_stmt_close($stmtEnroll);

$sqlWait = "DELETE FROM waitlist WHERE class_session_id = ?";
$stmtWait = mysqli_prepare($conn, $sqlWait);
if (!$stmtWait) {
    die("Prepare failed (waitlist): " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmtWait, "i", $class_session_id);
mysqli_stmt_execute($stmtWait);
mysqli_stmt_close($stmtWait);

$sqlClass = "UPDATE classsession SET is_active = 0 WHERE class_session_id = ?";
$stmtClass = mysqli_prepare($conn, $sqlClass);
if (!$stmtClass) {
    die("Prepare failed (class): " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmtClass, "i", $class_session_id);
mysqli_stmt_execute($stmtClass);
mysqli_stmt_close($stmtClass);

header("Location: index.php?msg=Class+deactivated#classes");
exit;

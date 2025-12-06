<?php
include 'db.php';

$member_id        = $_POST['member_id'] ?? null;
$class_session_id = $_POST['class_session_id'] ?? null;

if (!$member_id || !$class_session_id) {
    die("Member ID and Class Session ID are required.");
}

$member_id        = (int)$member_id;
$class_session_id = (int)$class_session_id;


$sql = "
    UPDATE enrollment
    SET status = 'cancelled'
    WHERE member_id = ? AND class_session_id = ?
";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}
mysqli_stmt_bind_param($stmt, "ii", $member_id, $class_session_id);
mysqli_stmt_execute($stmt);

$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected > 0) {
    $msg = "Member removed from class.";
} else {
    $msg = "No enrollment found for that member and class.";
}

header("Location: index.php?msg=" . urlencode($msg) . "#classes");
exit;

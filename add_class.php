<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = $_POST['title'] ?? '';
    $type    = $_POST['class_type'] ?? '';
    $start   = $_POST['start_at'] ?? '';
    $end     = $_POST['end_at'] ?? '';
    $instrId = $_POST['instructor_id'] !== '' ? (int)$_POST['instructor_id'] : null;
    $roomId  = $_POST['room_id'] !== '' ? (int)$_POST['room_id'] : null;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO classsession (title, class_type, start_at, end_at, instructor_id, room_id, is_active)
         VALUES (?, ?, ?, ?, ?, ?, 1)"
    );
    mysqli_stmt_bind_param($stmt, "ssssii", $title, $type, $start, $end, $instrId, $roomId);
    mysqli_stmt_execute($stmt);
}

header("Location: index.php?msg=Class+added#classes");
exit;
?>

<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   
    $id            = isset($_POST['class_session_id']) ? (int)$_POST['class_session_id'] : 0;
    $title         = trim($_POST['title'] ?? '');
    $class_type    = trim($_POST['class_type'] ?? '');
    $start_at      = trim($_POST['start_at'] ?? '');
    $end_at        = trim($_POST['end_at'] ?? '');
    $instructor_id = isset($_POST['instructor_id']) ? (int)$_POST['instructor_id'] : null;
    $room_id       = isset($_POST['room_id']) ? (int)$_POST['room_id'] : null;
    $is_active     = isset($_POST['is_active']) ? 1 : 0;

    if ($id <= 0) {
        die("Invalid class session ID.");
    }

    $sql = "UPDATE classsession
            SET title = ?,
                class_type = ?,
                start_at = ?,
                end_at = ?,
                instructor_id = ?,
                room_id = ?,
                is_active = ?
            WHERE class_session_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssssiiii",
        $title,
        $class_type,
        $start_at,
        $end_at,
        $instructor_id,
        $room_id,
        $is_active,
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Execute failed: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?msg=Class+updated#classes");
    exit;
} else {
    header("Location: index.php");
    exit;
}

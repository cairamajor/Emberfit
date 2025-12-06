<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = isset($_POST['instructor_id']) ? (int)$_POST['instructor_id'] : 0;
    $first     = trim($_POST['first_name'] ?? '');
    $last      = trim($_POST['last_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $specialty = trim($_POST['specialty'] ?? '');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($id <= 0) {
        die("Invalid instructor ID.");
    }

    $sql = "UPDATE instructor
            SET first_name = ?, 
                last_name = ?, 
                email = ?, 
                specialty = ?, 
                is_active = ?
            WHERE instructor_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "ssssii",
        $first, $last, $email, $specialty, $is_active, $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Execute failed: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?msg=Instructor+updated#instructors");
    exit;
} else {
    header("Location: index.php");
    exit;
}

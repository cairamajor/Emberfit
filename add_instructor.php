<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = $_POST['first_name'] ?? '';
    $last  = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $spec  = $_POST['specialty'] ?? '';

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO instructor (first_name, last_name, email, specialty, is_active)
         VALUES (?, ?, ?, ?, 1)"
    );
    mysqli_stmt_bind_param($stmt, "ssss", $first, $last, $email, $spec);
    mysqli_stmt_execute($stmt);
}

header("Location: index.php?msg=Instructor+added#trainers");
exit;
?>

<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $days  = trim($_POST['preferred_days'] ?? '');

   
    if ($first === '' || $last === '' || $email === '') {
        die("Missing required fields.");
    }

    $sql = "INSERT INTO member (first_name, last_name, email, phone, preferred_days, is_active)
            VALUES (?, ?, ?, ?, ?, 1)";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "sssss", $first, $last, $email, $phone, $days);

    if (!mysqli_stmt_execute($stmt)) {
        die("Execute failed: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?msg=Member+added#members");
    exit;
} else {
  
    header("Location: index.php");
    exit;
}

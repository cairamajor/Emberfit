<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = isset($_POST['member_id']) ? (int)$_POST['member_id'] : 0;
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    
    if (isset($_POST['preferred_days']) && is_array($_POST['preferred_days'])) {
        
        $days = implode(', ', $_POST['preferred_days']);
    } else {
        $days = '';  
    }

    if ($id <= 0) {
        die("Invalid member ID.");
    }

    $sql = "UPDATE member
            SET first_name = ?, 
                last_name = ?, 
                email = ?, 
                phone = ?, 
                preferred_days = ?
            WHERE member_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die("Prepare failed: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "sssssi",
        $first, $last, $email, $phone, $days, $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Execute failed: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?msg=Member+updated#members");
    exit;
} else {
    header("Location: index.php");
    exit;
}

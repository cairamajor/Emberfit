<?php
include 'db.php';

$id = $_GET['id'] ?? null;
if ($id) {
    $stmt = mysqli_prepare($conn, "DELETE FROM instructor WHERE instructor_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
}

header("Location: index.php?msg=Instructor+deleted#trainers");
exit;
?>

<?php
include 'db.php';

$member_id        = isset($_POST['member_id']) ? (int)$_POST['member_id'] : 0;
$class_session_id = isset($_POST['class_session_id']) ? (int)$_POST['class_session_id'] : 0;

if ($member_id <= 0 || $class_session_id <= 0) {
    die("Member ID and Class Session ID are required. <br><a href='index.php'>Back</a>");
}

$sqlCheckEnroll = "
    SELECT 1 
    FROM enrollment 
    WHERE member_id = ? 
      AND class_session_id = ?
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $sqlCheckEnroll);
mysqli_stmt_bind_param($stmt, "ii", $member_id, $class_session_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if (mysqli_fetch_assoc($result)) {
    mysqli_stmt_close($stmt);
    header("Location: index.php?msg=" . urlencode("Member is already enrolled in this class.") . "#classes");
    exit;
}
mysqli_stmt_close($stmt);

$sqlCheckWait = "
    SELECT 1
    FROM waitlist
    WHERE member_id = ?
      AND class_session_id = ?
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $sqlCheckWait);
mysqli_stmt_bind_param($stmt, "ii", $member_id, $class_session_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
if (mysqli_fetch_assoc($result)) {
    mysqli_stmt_close($stmt);
    header("Location: index.php?msg=" . urlencode("Member is already on the waitlist for this class.") . "#classes");
    exit;
}
mysqli_stmt_close($stmt);

$sqlCap = "
    SELECT remaining_spots
    FROM v_class_capacity_remaining
    WHERE class_session_id = ?
";
$stmt = mysqli_prepare($conn, $sqlCap);
mysqli_stmt_bind_param($stmt, "i", $class_session_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$remaining = 0;
if ($row = mysqli_fetch_assoc($result)) {
    $remaining = (int)$row['remaining_spots'];
}
mysqli_stmt_close($stmt);

if ($remaining > 0) {
   
    $sqlEnroll = "
        INSERT INTO enrollment (member_id, class_session_id, status, enrolled_at)
        VALUES (?, ?, 'enrolled', NOW())
    ";
    $stmt = mysqli_prepare($conn, $sqlEnroll);
    if (!$stmt) {
        die("Prepare failed (enroll): " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, "ii", $member_id, $class_session_id);

    if (!mysqli_stmt_execute($stmt)) {
        $errorMsg = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        header("Location: index.php?msg=" . urlencode("Could not enroll: $errorMsg") . "#classes");
        exit;
    }

    mysqli_stmt_close($stmt);
    header("Location: index.php?msg=" . urlencode("Member successfully enrolled in class.") . "#classes");
    exit;

} else {
  
    $sqlPos = "
        SELECT COALESCE(MAX(position), 0) + 1 AS next_pos
        FROM waitlist
        WHERE class_session_id = ?
    ";
    $stmt = mysqli_prepare($conn, $sqlPos);
    mysqli_stmt_bind_param($stmt, "i", $class_session_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $next_pos = 1;
    if ($row = mysqli_fetch_assoc($result)) {
        $next_pos = (int)$row['next_pos'];
    }
    mysqli_stmt_close($stmt);


    $sqlWait = "
        INSERT INTO waitlist (member_id, class_session_id, position, joined_at)
        VALUES (?, ?, ?, NOW())
    ";
    $stmt = mysqli_prepare($conn, $sqlWait);
    if (!$stmt) {
        die("Prepare failed (waitlist): " . mysqli_error($conn));
    }
    mysqli_stmt_bind_param($stmt, "iii", $member_id, $class_session_id, $next_pos);

    if (!mysqli_stmt_execute($stmt)) {
        $errorMsg = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        header("Location: index.php?msg=" . urlencode("Could not add to waitlist: $errorMsg") . "#classes");
        exit;
    }

    mysqli_stmt_close($stmt);
    header("Location: index.php?msg=" . urlencode("Class is full. Member added to waitlist at position $next_pos.") . "#classes");
    exit;
}
?>

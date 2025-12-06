<?php
include 'db.php';

$class_session_id = $_POST['class_session_id'] ?? null;
if (!$class_session_id) {
    die("Class Session ID is required. <br><a href='index.php#classes'>Back</a>");
}

// Check the remaining spots
$sqlView = "
    SELECT remaining_spots
    FROM v_class_capacity_remaining
    WHERE class_session_id = ?
";
$stmtView = mysqli_prepare($conn, $sqlView);
mysqli_stmt_bind_param($stmtView, "i", $class_session_id);
mysqli_stmt_execute($stmtView);
$resultView = mysqli_stmt_get_result($stmtView);
$remaining = 0;
if ($row = mysqli_fetch_assoc($resultView)) {
    $remaining = (int)$row['remaining_spots'];
}
mysqli_stmt_close($stmtView);

if ($remaining <= 0) {
    header("Location: index.php?msg=No+open+spots+for+class+$class_session_id#classes");
    exit;
}

// Get earliest waitlist records 
$sqlWait = "
    SELECT waitlist_id, member_id
    FROM waitlist
    WHERE class_session_id = ?
    ORDER BY position ASC, joined_at ASC
    LIMIT ?
";
$stmtWait = mysqli_prepare($conn, $sqlWait);
mysqli_stmt_bind_param($stmtWait, "ii", $class_session_id, $remaining);
mysqli_stmt_execute($stmtWait);
$resultWait = mysqli_stmt_get_result($stmtWait);

$promoted = 0;
while ($rowW = mysqli_fetch_assoc($resultWait)) {
    $waitlist_id = (int)$rowW['waitlist_id'];
    $member_id   = (int)$rowW['member_id'];

    //  Insert into enrollment as 'enrolled'
    $sqlEnroll = "
        INSERT INTO enrollment (member_id, class_session_id, status, enrolled_at)
        VALUES (?, ?, 'enrolled', NOW())
    ";
    $stmtEnroll = mysqli_prepare($conn, $sqlEnroll);
    mysqli_stmt_bind_param($stmtEnroll, "ii", $member_id, $class_session_id);
    if (mysqli_stmt_execute($stmtEnroll)) {
        $promoted++;
        // Remove from waitlist
        $sqlDel = "DELETE FROM waitlist WHERE waitlist_id = ?";
        $stmtDel = mysqli_prepare($conn, $sqlDel);
        mysqli_stmt_bind_param($stmtDel, "i", $waitlist_id);
        mysqli_stmt_execute($stmtDel);
        mysqli_stmt_close($stmtDel);
    }
    mysqli_stmt_close($stmtEnroll);
}
mysqli_stmt_close($stmtWait);

header("Location: index.php?msg=" . urlencode("Promoted $promoted member(s) from waitlist.") . "#classes");
exit;
?>

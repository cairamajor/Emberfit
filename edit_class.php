<?php
include 'db.php';


$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("No class session ID provided.");
}

$sql = "SELECT 
            title,
            class_type,
            start_at,
            end_at,
            instructor_id,
            room_id,
            is_active
        FROM classsession
        WHERE class_session_id = ?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    die("Class session not found.");
}

$class = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$is_active_checked = ($class['is_active'] ?? 0) ? 'checked' : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Class Session</title>
    <style>
        body {
            background-color: #02061a;
            color: white;
            font-family: Arial, sans-serif;
        }

        .container {
            width: 450px;
            margin: 40px auto;
            padding: 20px;
            background-color: #0d1436;
            border-radius: 8px;
        }

        h2 {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-top: 10px;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 8px;
            margin-top: 4px;
            border-radius: 4px;
            border: none;
        }

        .checkbox-row {
            margin-top: 10px;
        }

        button {
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #2c6cff;
            border: none;
            color: white;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background-color: #1f4fcc;
        }

        a.cancel {
            color: #7aa5ff;
            margin-left: 10px;
            text-decoration: none;
        }
        a.cancel:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Edit class session</h2>

    <form method="post" action="update_class.php">
        
        <input type="hidden" name="class_session_id" value="<?= $id ?>">

        <label>Title</label>
        <input class="form-control" type="text" name="title"
               value="<?= htmlspecialchars($class['title']) ?>">

        <label>Class Type</label>
        <input class="form-control" type="text" name="class_type"
               value="<?= htmlspecialchars($class['class_type']) ?>">

        <label>Start (YYYY-MM-DD HH:MM:SS)</label>
        <input class="form-control" type="text" name="start_at"
               value="<?= htmlspecialchars($class['start_at']) ?>">

        <label>End (YYYY-MM-DD HH:MM:SS)</label>
        <input class="form-control" type="text" name="end_at"
               value="<?= htmlspecialchars($class['end_at']) ?>">

        <label>Instructor ID</label>
        <input class="form-control" type="number" name="instructor_id"
               value="<?= htmlspecialchars($class['instructor_id']) ?>">

        <label>Room ID</label>
        <input class="form-control" type="number" name="room_id"
               value="<?= htmlspecialchars($class['room_id']) ?>">

        <div class="checkbox-row">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= $is_active_checked ?>> Active
            </label>
        </div>

        <button type="submit">Save changes</button>
        <a class="cancel" href="index.php">Cancel</a>
    </form>
</div>

</body>
</html>

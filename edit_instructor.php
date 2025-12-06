<?php
include 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("No instructor ID provided.");
}

$sql = "SELECT first_name, last_name, email, specialty, is_active
        FROM instructor
        WHERE instructor_id = ?";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    die("Instructor not found.");
}

$instructor = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);


$is_active_checked = ($instructor['is_active'] ?? 0) ? 'checked' : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Instructor</title>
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
    <h2>Edit instructor</h2>

    <form method="post" action="update_instructor.php">
        
        <input type="hidden" name="instructor_id" value="<?= $id ?>">

        <label>First name</label>
        <input class="form-control" type="text" name="first_name"
               value="<?= htmlspecialchars($instructor['first_name']) ?>">

        <label>Last name</label>
        <input class="form-control" type="text" name="last_name"
               value="<?= htmlspecialchars($instructor['last_name']) ?>">

        <label>Email</label>
        <input class="form-control" type="email" name="email"
               value="<?= htmlspecialchars($instructor['email']) ?>">

        <label>Specialty</label>
        <input class="form-control" type="text" name="specialty"
               value="<?= htmlspecialchars($instructor['specialty']) ?>">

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


<?php
include 'db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("No member ID provided.");
}

$sql = "SELECT first_name, last_name, email, phone, preferred_days 
        FROM member 
        WHERE member_id = ?";
$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    die("Prepare failed: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) === 0) {
    die("Member not found.");
}

$member = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

$selected_days = [];
if (!empty($member['preferred_days'])) {
    $selected_days = array_map('trim', explode(',', $member['preferred_days']));
}

function is_checked($day, $selected_days) {
    return in_array($day, $selected_days) ? 'checked' : '';
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Member</title>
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

        .checkbox-group {
            margin-top: 8px;
        }

        .checkbox-group label {
            display: block;
            margin-top: 4px;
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
    <h2>Edit Member</h2>

    <form method="post" action="update_member.php">
        <input type="hidden" name="member_id" value="<?= $id ?>">

        <label>First name</label>
        <input class="form-control" type="text" name="first_name" 
               value="<?= htmlspecialchars($member['first_name']) ?>">

        <label>Last name</label>
        <input class="form-control" type="text" name="last_name" 
               value="<?= htmlspecialchars($member['last_name']) ?>">

        <label>Email</label>
        <input class="form-control" type="email" name="email" 
               value="<?= htmlspecialchars($member['email']) ?>">

        <label>Phone</label>
        <input class="form-control" type="text" name="phone" 
               value="<?= htmlspecialchars($member['phone']) ?>">

        <label>Preferred Days:</label>

        <div class="checkbox-group">
            <label><input type="checkbox" name="preferred_days[]" value="Monday" <?= is_checked('Monday', $selected_days) ?>> Monday</label>
            <label><input type="checkbox" name="preferred_days[]" value="Tuesday" <?= is_checked('Tuesday', $selected_days) ?>> Tuesday</label>
            <label><input type="checkbox" name="preferred_days[]" value="Wednesday" <?= is_checked('Wednesday', $selected_days) ?>> Wednesday</label>
            <label><input type="checkbox" name="preferred_days[]" value="Thursday" <?= is_checked('Thursday', $selected_days) ?>> Thursday</label>
            <label><input type="checkbox" name="preferred_days[]" value="Friday" <?= is_checked('Friday', $selected_days) ?>> Friday</label>
            <label><input type="checkbox" name="preferred_days[]" value="Saturday" <?= is_checked('Saturday', $selected_days) ?>> Saturday</label>
            <label><input type="checkbox" name="preferred_days[]" value="Sunday" <?= is_checked('Sunday', $selected_days) ?>> Sunday</label>
        </div>

        <button type="submit">Save Changes</button>
        <a class="cancel" href="index.php">Cancel</a>
    </form>
</div>

</body>
</html>

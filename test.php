<?php
echo "before include<br>";

include 'db.php';

echo "after include<br>";

echo "<pre>";
var_dump($conn);
echo "</pre>";

if ($conn) {
    $result = mysqli_query($conn, "SELECT DATABASE() AS db_name");
    $row = mysqli_fetch_assoc($result);
    echo "<p>Connected to database: <strong>" . $row['db_name'] . "</strong></p>";

    $countResult = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM member");
    $countRow = mysqli_fetch_assoc($countResult);
    echo "<p>Rows in member table: <strong>" . $countRow['cnt'] . "</strong></p>";
}
?>

<?php
include 'db.php';

$result = $conn->query("SELECT member_id, first_name, last_name, email FROM member ORDER BY member_id DESC");
?>

<h2>All Members</h2>
<table border="1" cellpadding="5">
<tr>
  <th>ID</th>
  <th>Name</th>
  <th>Email</th>
</tr>
<?php while($row = $result->fetch_assoc()): ?>
<tr>
  <td><?= $row['member_id'] ?></td>
  <td><?= $row['first_name'] . " " . $row['last_name'] ?></td>
  <td><?= $row['email'] ?></td>
</tr>
<?php endwhile; ?>
</table>



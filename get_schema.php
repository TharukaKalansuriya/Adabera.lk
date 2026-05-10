<?php
include 'includes/db.php';
$result = $conn->query("SHOW COLUMNS FROM users");
$cols = [];
while($row = $result->fetch_assoc()) {
    $cols[] = $row;
}
file_put_contents('schema.json', json_encode($cols, JSON_PRETTY_PRINT));
echo "Done";

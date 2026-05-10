<?php
include 'includes/db.php';
$result = $conn->query("SHOW COLUMNS FROM users");
echo "USERS TABLE COLUMNS:\n";
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "\n";
}
$result = $conn->query("SHOW COLUMNS FROM ads");
echo "\nADS TABLE COLUMNS:\n";
while($row = $result->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "\n";
}
?>

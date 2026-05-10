<?php
include 'includes/db.php';

$result = $conn->query("SELECT id, title, category, status FROM ads");
echo "Ads in Database:\n";
while($row = $result->fetch_assoc()) {
    echo "ID: " . $row['id'] . " | Title: " . $row['title'] . " | Category: " . $row['category'] . " | Status: " . $row['status'] . "\n";
}
?>

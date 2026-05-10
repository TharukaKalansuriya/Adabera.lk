<?php
include 'includes/db.php';

$sql = "ALTER TABLE users ADD COLUMN ad_limit INT NOT NULL DEFAULT 5;";
if ($conn->query($sql) === TRUE) {
    echo "Column 'ad_limit' added successfully\n";
} else {
    // If the column already exists, it will throw an error, we catch it 
    if (strpos($conn->error, "Duplicate column name") !== false) {
        echo "Column 'ad_limit' already exists\n";
    } else {
        echo "Error updating table: " . $conn->error . "\n";
    }
}
$conn->close();
?>

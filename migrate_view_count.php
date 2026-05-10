<?php
include 'includes/db.php';

$sql = "ALTER TABLE ads ADD COLUMN view_count INT NOT NULL DEFAULT 0;";
if ($conn->query($sql) === TRUE) {
    echo "Column 'view_count' added successfully\n";
} else {
    // If the column already exists, it will throw an error, we catch it 
    if (strpos($conn->error, "Duplicate column name") !== false) {
        echo "Column 'view_count' already exists\n";
    } else {
        echo "Error updating table: " . $conn->error . "\n";
    }
}
$conn->close();
?>

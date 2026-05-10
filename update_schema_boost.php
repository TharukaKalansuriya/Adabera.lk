<?php
include 'includes/db.php';

function addColumnIfNotExists($conn, $table, $column, $definition) {
    $check = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    if ($check->num_rows == 0) {
        if ($conn->query("ALTER TABLE $table ADD COLUMN $column $definition")) {
            echo "Added column '$column' to '$table'.\n";
        } else {
            echo "Error adding column '$column': " . $conn->error . "\n";
        }
    } else {
        echo "Column '$column' already exists in '$table'.\n";
    }
}

echo "Updating Database Schema...\n";

addColumnIfNotExists($conn, 'ads', 'expires_at', 'DATETIME NULL');
addColumnIfNotExists($conn, 'ads', 'is_boosted', 'TINYINT(1) DEFAULT 0');
addColumnIfNotExists($conn, 'ads', 'is_homepage_featured', 'TINYINT(1) DEFAULT 0');

echo "Schema update complete.\n";
?>

<?php
include 'includes/db.php';

echo "<h2>Starting Subscription Schema Migration...</h2>";

// 1. Add package_name and payment_status to users table
echo "<h3>1. Adding columns to users table...</h3>";

$sql_alter_package = "ALTER TABLE users ADD COLUMN package_name VARCHAR(100) NULL AFTER account_type;";
$sql_alter_payment = "ALTER TABLE users ADD COLUMN payment_status ENUM('pending', 'completed') DEFAULT 'completed' AFTER package_name;";

if ($conn->query($sql_alter_package) !== FALSE) {
    echo "Added 'package_name' column to users table.<br>";
} else {
    echo "Error adding 'package_name' (may already exist): " . $conn->error . "<br>";
}

if ($conn->query($sql_alter_payment) !== FALSE) {
    echo "Added 'payment_status' column to users table.<br>";
} else {
    echo "Error adding 'payment_status' (may already exist): " . $conn->error . "<br>";
}

echo "<h2>Migration Complete.</h2>";
?>

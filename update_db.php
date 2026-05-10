<?php
include 'includes/db.php';

$queries = [
    "ALTER TABLE users ADD COLUMN account_type ENUM('personal', 'business') DEFAULT 'personal'",
    "ALTER TABLE users ADD COLUMN business_name VARCHAR(255) NULL",
    "ALTER TABLE users ADD COLUMN background_image VARCHAR(255) NULL"
];

foreach ($queries as $q) {
    if ($conn->query($q) === TRUE) {
        echo "Success: $q\n";
    } else {
        echo "Error running: $q - " . $conn->error . "\n";
    }
}
?>

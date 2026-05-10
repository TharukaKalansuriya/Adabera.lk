<?php
mysqli_report(MYSQLI_REPORT_OFF); // Disable exceptions

$host = 'localhost';
$user = 'root';
$pass = '1234';
$db_name = 'adabera';

$conn = new mysqli($host, $user, $pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check columns
$result = $conn->query("SHOW COLUMNS FROM users");
if ($result) {
    echo "Columns in users table:\n";
    while ($row = $result->fetch_assoc()) {
        echo $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "Error showing columns: " . $conn->error . "\n";
}

// Try to Add Role if missing
$conn->query("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user'");
if ($conn->error) {
    echo "Alter error (might exist): " . $conn->error . "\n";
} else {
    echo "Added role column successfully (or verified).\n";
}

$conn->close();
?>

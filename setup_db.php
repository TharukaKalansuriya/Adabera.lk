<?php
$host = 'localhost';
$user = 'root';
$pass = '1234';

// Connect without DB first
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create DB
$sql = "CREATE DATABASE IF NOT EXISTS adabera";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully\n";
} else {
    echo "Error creating database: " . $conn->error . "\n";
}

// Select DB
$conn->select_db('adabera');

// Create Table
$sql = file_get_contents('database.sql');
// Split and execute multi-query manually if needed, or use multi_query
if ($conn->multi_query($sql) === TRUE) {
     do {
        // Store first result set
        if ($result = $conn->store_result()) {
            $result->free();
        }
        // Check if there are more result sets
    } while ($conn->more_results() && $conn->next_result());
    echo "Tables created successfully\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}

$conn->close();
?>

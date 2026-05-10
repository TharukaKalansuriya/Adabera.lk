<?php
mysqli_report(MYSQLI_REPORT_OFF);

$host = 'localhost';
$user = 'root';
$pass = '1234';
$db_name = 'adabera';

$conn = new mysqli($host, $user, $pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$full_name = 'Admin User';
$email = 'admin@adaberan.com';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
$phone = '0000000000'; // Dummy phone
$address = 'Admin HQ'; // Dummy address
$district = 'Colombo'; // Dummy district
$city = 'Colombo 1';   // Dummy city
$role = 'admin';

// 1. Check if exists
$conn->query("DELETE FROM users WHERE email='$email'");

// 2. Insert with ALL required fields
$sql = "INSERT INTO users (full_name, email, password, phone, address, district, city, role) 
        VALUES ('$full_name', '$email', '$hash', '$phone', '$address', '$district', '$city', '$role')";

if ($conn->query($sql)) {
    echo "SUCCESS: Admin user created.\n";
    echo "Email: $email\n";
    echo "Password: $password\n";
} else {
    echo "ERROR: " . $conn->error . "\n";
}

$conn->close();
?>

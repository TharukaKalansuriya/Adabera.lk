<?php
include 'includes/db.php';

function columnExists($conn, $table, $column) {
    $result = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
    return $result->num_rows > 0;
}

// 1. Update Users Table for Role
if (!columnExists($conn, 'users', 'role')) {
    $conn->query("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user'");
    echo "Added 'role' column to users table.\n";
} else {
    echo "'role' column already exists in users table.\n";
}

// 2. Update Ads Table for Status
if (!columnExists($conn, 'ads', 'status')) {
    $conn->query("ALTER TABLE ads ADD COLUMN status ENUM('active', 'pending', 'banned') DEFAULT 'active'");
    echo "Added 'status' column to ads table.\n";
} else {
    echo "'status' column already exists in ads table.\n";
}

// 3. Create Admin User
$email = 'admin@adaberan.com';
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);
$full_name = 'Admin User';

// Check if admin exists
$check = $conn->query("SELECT id FROM users WHERE email='$email'");
if ($check->num_rows == 0) {
    $sql = "INSERT INTO users (full_name, email, password, role) VALUES ('$full_name', '$email', '$hashed_password', 'admin')";
    if ($conn->query($sql)) {
        echo "Admin user created (Email: $email, Password: $password)\n";
    } else {
        echo "Error creating admin user: " . $conn->error . "\n";
    }
} else {
    // Ensure role is admin
    $conn->query("UPDATE users SET role='admin' WHERE email='$email'");
    echo "Admin user already exists. Role ensured.\n";
}
?>

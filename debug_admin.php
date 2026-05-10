<?php
include 'includes/db.php';

$email = 'admin@adaberan.com';
$password = 'admin123';

echo "Checking for user: $email\n";

$sql = "SELECT * FROM users WHERE email='$email'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "User found! ID: " . $user['id'] . ", Role: " . $user['role'] . "\n";
    
    if (password_verify($password, $user['password'])) {
        echo "Password 'admin123' VERIFIED successfully.\n";
    } else {
        echo "Password 'admin123' FAILED verification.\n";
        
        // Resetting password
        $new_hash = password_hash($password, PASSWORD_DEFAULT);
        $conn->query("UPDATE users SET password='$new_hash' WHERE id=" . $user['id']);
        echo "Password has been RESET to 'admin123'. Please try again.\n";
    }
} else {
    echo "User NOT found.\n";
    
    // Create user
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = "INSERT INTO users (full_name, email, password, role) VALUES ('Admin User', '$email', '$hash', 'admin')";
    if ($conn->query($insert)) {
        echo "Admin user CREATED successfully.\n";
    } else {
        echo "Error creating user: " . $conn->error . "\n";
    }
}
?>

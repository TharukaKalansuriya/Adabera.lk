<?php
require 'includes/db.php';

$queries = [
    "CREATE TABLE IF NOT EXISTS subscription_packages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        type ENUM('personal', 'business') NOT NULL,
        price DECIMAL(10,2) NOT NULL,
        ad_capacity INT NOT NULL,
        pros TEXT NOT NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    "INSERT IGNORE INTO subscription_packages (id, name, type, price, ad_capacity, pros) VALUES
        (1, 'Pay Per Ad', 'personal', 0.00, 1, 'Pay for each ad individually, No monthly fee, Ideal for occasional sellers'),
        (2, 'Silver', 'business', 9.99, 10, 'Standard business profile, 10 Ads per month, Basic support'),
        (3, 'Gold', 'business', 19.99, 30, 'Verified business badge, 30 Ads per month, Priority support, Highlighted in search results'),
        (4, 'Platinum', 'business', 39.99, 100, 'Premium visibility, 100 Ads per month, Dedicated account manager, Top priority in search results, Advanced analytics')
    ",
    "ALTER TABLE users ADD COLUMN package_id INT DEFAULT 1"
];

foreach ($queries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "Query executed successfully.\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}
echo "Database setup complete.";
?>

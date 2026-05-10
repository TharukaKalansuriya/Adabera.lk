<?php
include 'includes/db.php';

// 1. Create categories table
$sql1 = "CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    icon VARCHAR(50) DEFAULT 'fa-tags',
    order_num INT DEFAULT 0
)";
if ($conn->query($sql1) === TRUE) {
    echo "Table 'categories' created successfully.<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

// 2. Create sub_categories table
$sql2 = "CREATE TABLE IF NOT EXISTS sub_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    order_num INT DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
)";
if ($conn->query($sql2) === TRUE) {
    echo "Table 'sub_categories' created successfully.<br>";
} else {
    echo "Error creating table: " . $conn->error . "<br>";
}

// 3. Alter ads table to add sub_category if it doesn't exist
$sql_check = "SHOW COLUMNS FROM ads LIKE 'sub_category'";
$result = $conn->query($sql_check);
if ($result->num_rows == 0) {
    $sql3 = "ALTER TABLE ads ADD sub_category VARCHAR(100) NULL AFTER category";
    if ($conn->query($sql3) === TRUE) {
        echo "Column 'sub_category' added to 'ads' table.<br>";
    } else {
        echo "Error altering table: " . $conn->error . "<br>";
    }
} else {
    echo "Column 'sub_category' already exists in 'ads' table.<br>";
}

// 4. Migrate existing data if the categories table is empty
$check_empty = $conn->query("SELECT COUNT(*) as count FROM categories");
$row = $check_empty->fetch_assoc();
if ($row['count'] == 0) {
    echo "Migrating initial categories...<br>";
    $categories = [
        'land' => ['icon' => 'fa-landmark', 'name' => 'Land'],
        'house' => ['icon' => 'fa-home', 'name' => 'House'],
        'rent' => ['icon' => 'fa-key', 'name' => 'Rent'],
        'vehicle' => ['icon' => 'fa-car', 'name' => 'Vehicle'],
        'services' => ['icon' => 'fa-concierge-bell', 'name' => 'Other Services'],
        'animals' => ['icon' => 'fa-paw', 'name' => 'Animals'],
        'professions' => ['icon' => 'fa-user-graduate', 'name' => 'Professions'],
        'gems' => ['icon' => 'fa-gem', 'name' => 'Gems'],
        'commercial' => ['icon' => 'fa-building', 'name' => 'Commercial Building'],
        'food' => ['icon' => 'fa-carrot', 'name' => 'Food'],
        'shopping' => ['icon' => 'fa-shopping-cart', 'name' => 'Shopping Mall'],
        'agriculture' => ['icon' => 'fa-seedling', 'name' => 'Agriculture'],
        'jobs' => ['icon' => 'fa-briefcase', 'name' => 'Jobs'],
        'beauty' => ['icon' => 'fa-spray-can', 'name' => 'Beauty Products'],
        'electronic' => ['icon' => 'fa-laptop', 'name' => 'Electronic'],
        'education' => ['icon' => 'fa-book-reader', 'name' => 'Education'],
        'health' => ['icon' => 'fa-heartbeat', 'name' => 'Health'],
        'hotels' => ['icon' => 'fa-hotel', 'name' => 'Hotels'],
        'financial' => ['icon' => 'fa-coins', 'name' => 'Financial Loan']
    ];
    
    $stmt = $conn->prepare("INSERT INTO categories (name, slug, icon, order_num) VALUES (?, ?, ?, ?)");
    $order = 1;
    foreach ($categories as $slug => $data) {
        $name = $data['name'];
        $icon = $data['icon'];
        $stmt->bind_param("sssi", $name, $slug, $icon, $order);
        if ($stmt->execute()) {
            echo "Inserted $name<br>";
        } else {
            echo "Error inserting $name: " . $stmt->error . "<br>";
        }
        $order++;
    }
}

echo "Database setup complete.";
?>

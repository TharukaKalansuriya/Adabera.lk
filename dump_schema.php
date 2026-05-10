<?php
$conn = new mysqli('localhost', 'root', '1234', 'adabera');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$tables = ['ads', 'categories', 'sub_categories'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW CREATE TABLE $table");
    if ($result) {
        $row = $result->fetch_assoc();
        echo $row['Create Table'] . ";\n\n";
    } else {
        echo "Error fetching $table: " . $conn->error . "\n";
    }
}
?>

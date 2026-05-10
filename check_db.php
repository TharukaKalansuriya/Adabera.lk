<?php
include 'includes/db.php';
$res = $conn->query("SELECT id, title, images FROM ads ORDER BY id DESC LIMIT 5");
while($r = $res->fetch_assoc()) {
    echo "AD ID: " . $r['id'] . "\nTitle: " . $r['title'] . "\nImages stored: " . $r['images'] . "\n\n";
}
?>

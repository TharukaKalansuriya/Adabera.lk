<?php
// Mock GET request
$_GET['id'] = 1; // Assuming ad ID 1 exists from previous steps

// Mock Session for header
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['user_name'] = 'Test User';
$_SESSION['lang'] = 'en';

// Buffer output to catch errors
ob_start();
include 'ad-details.php';
$output = ob_get_clean();

if (strpos($output, 'Ad not found') !== false) {
    echo "Result: Ad not found (Expected if ID 1 missing or pending)\n";
} elseif (strpos($output, 'Fatal error') !== false || strpos($output, 'Parse error') !== false) {
    echo "Result: ERROR\n$output\n";
} else {
    echo "Result: SUCCESS (Page rendered)\n";
    // Check for critical elements
    if (strpos($output, 'ad-details-grid') !== false) echo "Found: Grid Layout\n";
    if (strpos($output, 'ad-gallery') !== false) echo "Found: Gallery\n";
    if (strpos($output, 'seller-box') !== false) echo "Found: Seller Box\n";
}
?>

<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: profile.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$ad_id = intval($_GET['id']);

// Check Acc Type First
$user_query = $conn->query("SELECT account_type, ad_limit FROM users WHERE id='$user_id'");
$user_data = $user_query->fetch_assoc();
$account_type = $user_data['account_type'];

// Fetch the ad and ensure it belongs to the user and is expired
$ad_query = $conn->query("SELECT * FROM ads WHERE id='$ad_id' AND user_id='$user_id'");
if ($ad_query->num_rows === 0) {
    echo "<script>alert('Ad not found or unauthorized.'); window.location.href='profile.php';</script>";
    exit;
}
$ad = $ad_query->fetch_assoc();

if ($ad['status'] !== 'expired') {
    echo "<script>alert('Only expired ads can be reactivated.'); window.location.href='profile.php';</script>";
    exit;
}

// Check Ad Limit for Business
if ($account_type === 'business') {
    $user_limit = (int)($user_data['ad_limit'] ?? 0);
    
    if ($user_limit <= 0) {
        echo "<script>alert('You have reached your ad limit constraint. Please contact an administrator to increase it or subscribe to a higher pack.'); window.location.href='profile.php';</script>";
        exit;
    }

    // Deduct Limit Token
    $conn->query("UPDATE users SET ad_limit = ad_limit - 1 WHERE id='$user_id' AND ad_limit > 0");
    
    // Reactivate ad
    $conn->query("UPDATE ads SET status='pending', created_at=CURRENT_TIMESTAMP, expires_at=NULL WHERE id='$ad_id'");
    
    echo "<script>window.location.href='ad-success.php?ad_id=$ad_id';</script>";
    exit;
} else {
    // Pay per ad for Personal accounts
    $conn->query("UPDATE ads SET status='pending' WHERE id='$ad_id'"); // Temporarily pending until paid, though payment logic updates it anyway
    echo "<script>window.location.href='payment_instructions_ad.php?ad_id=$ad_id';</script>";
    exit;
}

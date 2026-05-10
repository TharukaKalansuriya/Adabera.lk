<?php


// We default to English as base language for Google Translate
$_SESSION['lang'] = 'en';
$lang = 'en';

$translations = [
    'en' => [
        'home' => 'Home',
        'login' => 'Login',
        'register' => 'Register',
        'post_ad' => 'Post your Ad',
        'search_placeholder' => 'What are you looking for?',
        'location_placeholder' => 'Select Location',
        'search_btn' => 'Search',
        'categories' => 'Browse Categories',
        'welcome' => 'Welcome to Adabera.lk',
        'login_title' => 'Login to your account',
        'register_title' => 'Create your free account',
        'email_placeholder' => 'Enter your email',
        'password_placeholder' => 'Enter your password',
        'confirm_password_placeholder' => 'Confirm your password',
        'full_name' => 'Full Name',
        'phone' => 'Phone',
        'address' => 'Address',
        'district' => 'District',
        'city' => 'City',
        'login_google' => 'Log in with Google',
        'signup_google' => 'Sign up with Google',
        'copyright' => 'Copyright © 2026 ETrack Biz (Pvt) Ltd. All Rights Reserved.',
        'all_ads' => 'All Ads',
        'my_account' => 'My Account',
        'logout' => 'Log Out'
    ],
    'si' => [
        'home' => 'මුල් පිටුව',
        'login' => 'ඇතුල් වන්න',
        'register' => 'ලියාපදිංචි වන්න',
        'post_ad' => 'ඔබේ දැන්වීම පළ කරන්න',
        'search_placeholder' => 'ඔබ සොයන්නේ කුමක්ද?',
        'location_placeholder' => 'ප්‍රදේශය තෝරන්න',
        'search_btn' => 'සොයන්න',
        'categories' => 'කාණ්ඩ',
        'welcome' => 'Adabera.lk වෙත සාදරයෙන් පිළිගනිමු',
        'login_title' => 'ඔබගේ ගිණුමට පිවිසෙන්න',
        'register_title' => 'නොමිලේ ගිණුමක් අරඹන්න',
        'email_placeholder' => 'ඔබගේ විද්‍යුත් තැපෑල',
        'password_placeholder' => 'මුරපදය',
        'confirm_password_placeholder' => 'මුරපදය තහවුරු කරන්න',
        'full_name' => 'සම්පූර්ණ නම',
        'phone' => 'දුරකථන අංකය',
        'address' => 'ලිපිනය',
        'district' => 'දිස්ත්‍රික්කය',
        'city' => 'නගරය',
        'login_google' => 'Google හරහා පිවිසෙන්න',
        'signup_google' => 'Google හරහා ලියාපදිංචි වන්න',
        'copyright' => 'ප්‍රකාශන හිමිකම © 2026 Adabera.lk. සියලුම හිමිකම් ඇවිරිණි.',
        'all_ads' => 'සියලුම දැන්වීම්',
        'my_account' => 'මගේ ගිණුම',
        'logout' => 'ඉවත් වන්න'
    ]
];

function __($key) {
    global $translations, $lang;
    return isset($translations[$lang][$key]) ? $translations[$lang][$key] : $key;
}

// Categories
$categories = [];
if (isset($conn)) {
    $cat_res = $conn->query("SELECT * FROM categories ORDER BY order_num ASC, name ASC");
    if ($cat_res) {
        while ($row = $cat_res->fetch_assoc()) {
            $categories[$row['slug']] = ['icon' => $row['icon'], 'name' => $row['name'], 'id' => $row['id']];
        }
    }
}

function get_category_name($key) {
    global $categories;
    return isset($categories[$key]) ? $categories[$key]['name'] : ucfirst($key);
}

// Function to get subcategories for a given category id
function get_subcategories($category_id) {
    global $conn;
    $subs = [];
    if (isset($conn)) {
        $stmt = $conn->prepare("SELECT * FROM sub_categories WHERE category_id = ? ORDER BY order_num ASC, name ASC");
        if($stmt) {
            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $res = $stmt->get_result();
            while($row = $res->fetch_assoc()){
                $subs[] = $row;
            }
        }
    }
    return $subs;
}
?>

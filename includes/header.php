<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($conn)) {
    include_once __DIR__ . '/db.php';
}
include_once __DIR__ . '/functions.php';

// Auto-expire and auto-trash logic
if (isset($conn)) {
    // 1. Move active ads to 'expired' if they have passed their expires_at date
    $conn->query("UPDATE ads SET status='expired' WHERE status='active' AND expires_at < NOW()");
    
    // 2. Move expired ads to 'trash' if they have been expired for 1 month
    // (We consider the expires_at date as the baseline)
    $conn->query("UPDATE ads SET status='trash' WHERE status='expired' AND expires_at < DATE_SUB(NOW(), INTERVAL 1 MONTH)");
    
    // 3. Delete ads that have been in trash for another 1 month (optional cleanup)
    $conn->query("DELETE FROM ads WHERE status='trash' AND expires_at < DATE_SUB(NOW(), INTERVAL 2 MONTH)");
}
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang']; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adabera.lk - Buy & Sell in Sri Lanka</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&family=Outfit:wght@500;600;700&display=swap" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=3">

</head>
<body>

<header class="main-header">
    <div class="container navbar">
        <a href="index.php" class="logo">
            <!-- Used placeholder text until image is properly linked, user said img/logo.png -->
            <img src="assets/img/logo.png" alt="Adabera.lk" onerror="this.src=''; this.innerHTML='<h2 style=\'color:var(--primary-color)\'>Adabera</h2>'">
        </a>

        <!-- Hamburger Button (mobile only) -->
        <button class="nav-toggle" id="nav-toggle" aria-label="Toggle navigation">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="nav-links" id="nav-links">
            <a href="index.php" class="nav-item"><i class="fas fa-home"></i> <?php echo __('home'); ?></a>
          
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <?php 
                // Count pending ads
                $pending_count = 0;
                if(isset($_SESSION['user_id'])){
                    $uid = $_SESSION['user_id'];
                    $p_sql = "SELECT COUNT(*) as count FROM ads WHERE user_id = '$uid' AND status = 'pending'";
                    $p_res = $conn->query($p_sql);
                    if($p_res){
                        $p_row = $p_res->fetch_assoc();
                        $pending_count = $p_row['count'];
                    }
                }
                ?>
                <a href="profile.php" class="nav-item user-profile" style="font-weight: 600; display:flex; align-items:center; gap:5px;">
                    <i class="fas fa-user-circle"></i> 
                    <?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : __('my_account'); ?>
                    <?php if($pending_count > 0): ?>
                        <span style="background:orange; color:white; padding:2px 6px; border-radius:10px; font-size:0.7rem;" title="Pending Ads"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="logout.php" class="nav-item" style="color: #dc3545;">
                    <i class="fas fa-sign-out-alt"></i> <?php echo __('logout'); ?>
                </a>
            <?php else: ?>
                <a href="login.php" class="nav-item"><?php echo __('login'); ?></a>
                <a href="register.php" class="nav-item"><?php echo __('register'); ?></a>
            <?php endif; ?>

            <a href="post-ad.php" class="btn-primary"><?php echo __('post_ad'); ?></a>

            <div class="custom-lang-switch">
                <button class="custom-lang-btn active" onclick="changeLanguage('en')" id="btn-lang-en">EN</button>
                <button class="custom-lang-btn" onclick="changeLanguage('si')" id="btn-lang-si">සිං</button>
            </div>
            <!-- Hidden Google Translate Element -->
            <div id="google_translate_element" style="display:none;"></div>
        </div>
    </div>
</header>

<style>
/* Hide the Google Translate defaults completely */
body {
    top: 0px !important; 
}
.VIpgJd-ZVi9od-ORHb-OEVmcd,
.skiptranslate > iframe.goog-te-banner-frame,
#google_translate_element {
    display: none !important;
}

/* Custom Modern Language Switch */
.custom-lang-switch {
    display: flex;
    align-items: center;
    background: #f3f4f6;
    border-radius: 20px;
    padding: 4px;
    margin-left: 15px;
    box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
}
.custom-lang-btn {
    background: transparent;
    border: none;
    padding: 6px 14px;
    border-radius: 16px;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 0.85rem;
    color: #6b7280;
    cursor: pointer;
    transition: all 0.3s ease;
    outline: none;
}
.custom-lang-btn:hover:not(.active) {
    color: #111827;
}
.custom-lang-btn.active {
    background: #ffffff;
    color: #111827;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
}
</style>

<script type="text/javascript">
function googleTranslateElementInit() {
    new google.translate.TranslateElement({
        pageLanguage: 'en',
        includedLanguages: 'en,si',
        autoDisplay: false
    }, 'google_translate_element');
}

function changeLanguage(langCode) {
    var selectField = document.querySelector(".goog-te-combo");
    if (selectField) {
        selectField.value = langCode;
        selectField.dispatchEvent(new Event('change'));
    }
    
    // Ensure translation happens by setting the cookie and checking
    document.cookie = "googtrans=/en/" + langCode + "; path=/;";
    // Some domains might need the specific hostname
    document.cookie = "googtrans=/en/" + langCode + "; domain=" + window.location.hostname + "; path=/;";
    
    setTimeout(function() {
        // Fallback: If page didn't successfully translate (e.g. goog script blocked), reload directly.
        if (langCode === 'si' && !document.documentElement.classList.contains('translated-ltr') && !document.body.classList.contains('translated-ltr')) {
            location.reload();
        } else if (langCode === 'en' && (document.documentElement.classList.contains('translated-ltr') || document.body.classList.contains('translated-ltr'))) {
            // Reverting to english
            var frame = document.querySelector('.goog-te-banner-frame');
            if(frame) frame.style.display = 'none';
            document.cookie = "googtrans=/en/en; path=/;";
            location.reload();
        }
    }, 400);
    
    // Update active button state
    document.getElementById('btn-lang-en').classList.remove('active');
    document.getElementById('btn-lang-si').classList.remove('active');
    document.getElementById('btn-lang-' + langCode).classList.add('active');
}

// Ensure the UI matches the active language on page load
window.addEventListener('load', function() {
    var match = document.cookie.match(/(^|;) ?googtrans=([^;]*)(;|$)/);
    var currentLang = 'en';
    if (match && match[2]) {
        var parts = match[2].split('/');
        if (parts.length > 2) {
            currentLang = parts[2]; // e.g., 'si'
        }
    }
    if (currentLang === 'si') {
        document.getElementById('btn-lang-en').classList.remove('active');
        document.getElementById('btn-lang-si').classList.add('active');
    }
});
</script>
<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>


<script>
    document.getElementById('nav-toggle').addEventListener('click', function() {
        var nav = document.getElementById('nav-links');
        nav.classList.toggle('open');
        this.classList.toggle('active');
    });
    // Close menu when a nav link is clicked (useful on mobile)
    document.querySelectorAll('#nav-links .nav-item').forEach(function(link) {
        link.addEventListener('click', function() {
            document.getElementById('nav-links').classList.remove('open');
            document.getElementById('nav-toggle').classList.remove('active');
        });
    });
</script>

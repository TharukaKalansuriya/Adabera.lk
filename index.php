<?php 
include 'includes/header.php'; 
include 'includes/db.php';
?>

<!-- Hero Section -->
<section class="hero-section" style="text-align:center; padding: 60px 0 50px; display:flex; flex-direction:column; align-items:center;">
    <div class="container" style="display:flex; flex-direction:column; align-items:center;">
        <img src="assets/img/logo.png" alt="Adabera" style="max-height: 120px; margin-bottom: 25px; animation: fadeInDown 0.8s ease-out; object-fit: contain;" onerror="this.src=''; this.outerHTML='<h1 style=\'font-size:3rem; color:var(--primary-color); margin-bottom:20px;\'>Adabera</h1>'">
        <h1 class="hero-title" style="font-size: 2.8rem; margin-bottom: 10px; animation: fadeInUp 0.8s ease-out 0.2s backwards;"><?php echo __('welcome'); ?></h1>
        <p style="margin-bottom: 40px; font-size: 1.2rem; opacity: 0.9; font-weight:300; animation: fadeInUp 0.8s ease-out 0.4s backwards;">The largest marketplace in Sri Lanka</p>
        
        <div style="display:flex; gap:15px; animation: fadeInUp 0.8s ease-out 0.6s backwards; flex-wrap:wrap; justify-content:center;">
            <a href="ads.php" class="btn-primary" style="padding:15px 35px; font-size:1.1rem; border-radius:30px; box-shadow:0 10px 20px rgba(0,0,0,0.15); display:inline-flex; align-items:center; gap:8px;">
                <i class="fas fa-search"></i> Browse Ads
            </a>
            <a href="post-ad.php" class="btn-primary" style="background:white; color:var(--primary-color); padding:15px 35px; font-size:1.1rem; border-radius:30px; box-shadow:0 10px 20px rgba(0,0,0,0.05); display:inline-flex; align-items:center; gap:8px;">
                <i class="fas fa-plus-circle"></i> Post an Ad
            </a>
        </div>
    </div>
</section>

<style>
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes fadeInDown {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}
@media (max-width: 420px) {
    .btn-primary { width: 100%; justify-content: center; }
}
</style>

<!-- Categories Section -->
<section class="categories-section">
    <div class="container">
        <h2 class="section-title"><?php echo __('categories'); ?></h2>
        
        <div class="category-grid">
            <?php
            foreach ($categories as $key => $cat) {
                 // Dynamic count
                 $count_sql = "SELECT COUNT(*) as c FROM ads WHERE category='$key' AND status='active'";
                 $count_result = $conn->query($count_sql);
                 $count = $count_result ? $count_result->fetch_assoc()['c'] : 0;

                echo '<a href="ads.php?category=' . $key . '" class="category-card" style="text-decoration:none; color:inherit;">';
                echo '<div class="category-icon"><i class="fas ' . $cat['icon'] . '"></i></div>';
                echo '<h3 class="category-title">' . $cat['name'] . '</h3>';
                echo '<p style="font-size: 0.8rem; color: #888; margin-top: 5px;">' . $count . ' Ads</p>';
                echo '</a>';
            }
            ?>
        </div>
    </div>
</section>

<!-- Top Hits Section -->
<section class="top-hits-section">
    <div class="container">
        <h2 class="section-title">Top Hits <i class="fas fa-fire" style="color: #ff4500;"></i></h2>
        <div class="ad-grid">
            <?php
            $top_hits_sql = "SELECT * FROM ads WHERE is_homepage_featured=1 AND status='active' ORDER BY created_at DESC LIMIT 8";
            $top_hits = $conn->query($top_hits_sql);

            if ($top_hits->num_rows > 0) {
                while($row = $top_hits->fetch_assoc()) {
                    $images = json_decode($row['images'], true);
                    $cover = !empty($images) ? "assets/img/ads/" . $images[0] : "assets/img/no-image.jpg";
                    
                    echo '<a href="ad-details.php?id=' . $row['id'] . '" class="ad-card top-hit-card">';
                    echo '<div class="badge-top-hit">Featured</div>';
                    echo '<div style="height:180px; background:#f5f5f5; overflow:hidden;">';
                    echo '<img src="' . $cover . '" style="width:100%; height:100%; object-fit:cover;" onerror="this.src=\'assets/img/no-image.jpg\'">';
                    echo '</div>';
                    echo '<div style="padding:15px;">';
                    echo '<h3 style="font-size:1.1rem; margin-bottom:5px;">' . htmlspecialchars($row['title']) . '</h3>';
                    $details = json_decode($row['details'], true) ?? [];
                    $unitStr = !empty($details['pricing_unit']) ? ' <span style="font-size:0.85rem; color:#64748b; font-weight:normal;">('.htmlspecialchars($details['pricing_unit']).')</span>' : '';
                    echo '<p style="color:#4f46e5; font-weight:bold; margin-bottom:5px;">LKR ' . number_format($row['price']) . $unitStr . '</p>';
                    echo '<div style="color:#666; font-size:0.9rem; display:flex; justify-content:space-between;">';
                    echo '<span><i class="fas fa-map-marker-alt"></i> ' . $row['city'] . '</span>';
                    echo '<span><i class="fas fa-eye"></i> ' . number_format($row['view_count']) . '</span>';
                    echo '</div>';
                    echo '</div>';
                    echo '</a>';
                }
            } else {
                echo '<p style="text-align:center; width:100%; color:#666;">No top hits available right now.</p>';
            }
            ?>
        </div>
    </div>
</section>

<!-- Floating Packages Notification Button -->
<style>
    .floating-packages-btn {
        position: fixed;
        bottom: 30px;
        right: 30px;
        background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%);
        color: white;
        padding: 15px 25px;
        border-radius: 50px;
        text-decoration: none;
        font-weight: 700;
        box-shadow: 0 10px 25px rgba(236, 72, 153, 0.4);
        display: flex;
        align-items: center;
        gap: 10px;
        z-index: 9999;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        animation: pulse-border 2s infinite;
    }
    .floating-packages-btn:hover {
        transform: translateY(-5px) scale(1.05);
        color: white;
        box-shadow: 0 15px 35px rgba(236, 72, 153, 0.6);
    }
    .floating-packages-btn i {
        font-size: 1.2rem;
        animation: shake 2.5s infinite ease-in-out;
    }
    @keyframes pulse-border {
        0% { box-shadow: 0 0 0 0 rgba(236, 72, 153, 0.7); }
        70% { box-shadow: 0 0 0 15px rgba(236, 72, 153, 0); }
        100% { box-shadow: 0 0 0 0 rgba(236, 72, 153, 0); }
    }
    @keyframes shake {
        0%, 100% { transform: rotate(0deg); }
        10%, 30%, 50%, 70%, 90% { transform: rotate(-10deg); }
        20%, 40%, 60%, 80% { transform: rotate(10deg); }
    }
    @media (max-width: 768px) {
        .floating-packages-btn {
            bottom: 20px;
            right: 20px;
            padding: 12px 20px;
            font-size: 0.9rem;
        }
        .floating-packages-btn i { font-size: 1rem; }
    }
</style>
<a href="packages.php" class="floating-packages-btn">
    <i class="fas fa-gem"></i> Unlock Premium Ads!
</a>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/dynamic-forms.js"></script>
<script>
(async function() {
    const heroDist = document.getElementById('hero-district');
    if (heroDist) {
        await loadLocationData();
        let allDistricts = Object.keys(locationData).sort();
        populateSelect(heroDist, allDistricts, "<?php echo __('location_placeholder'); ?>");
    }
})();
</script>

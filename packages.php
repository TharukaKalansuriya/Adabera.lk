<?php
include 'includes/db.php';
include 'includes/header.php';

// Fetch packages
$packages_result = $conn->query("SELECT * FROM subscription_packages WHERE is_active = 1 ORDER BY price ASC");
$personal_packages = [];
$business_packages = [];

if ($packages_result->num_rows > 0) {
    while($row = $packages_result->fetch_assoc()) {
        if ($row['type'] == 'personal') {
            $personal_packages[] = $row;
        } else {
            $business_packages[] = $row;
        }
    }
}
?>

<style>
    /* Modern Glassmorphism & Vibrant Base styling */
    :root {
        --bg-grad-1: #e0c3fc;
        --bg-grad-2: #8ec5fc;
        --glass-bg: rgba(255, 255, 255, 0.7);
        --glass-border: rgba(255, 255, 255, 0.4);
        --glass-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
    }
    
    body {
        background-image: linear-gradient(135deg, var(--bg-grad-1) 0%, var(--bg-grad-2) 100%);
        background-attachment: fixed;
    }
    
    .packages-container {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
        text-align: center;
    }
    
    .pricing-header {
        margin-bottom: 40px;
        color: #1f2937;
    }
    
    .pricing-header h1 {
        font-size: 2.8rem;
        font-weight: 800;
        margin-bottom: 15px;
        text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
    }
    
    .pricing-header p {
        font-size: 1.2rem;
        color: #4b5563;
        max-width: 600px;
        margin: 0 auto;
    }

    .section-title {
        font-size: 2rem;
        margin-top: 50px;
        margin-bottom: 30px;
        color: #111827;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin-bottom: 50px;
    }

    .pricing-card {
        background: var(--glass-bg);
        border-radius: 20px;
        padding: 40px 30px;
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1px solid var(--glass-border);
        box-shadow: var(--glass-shadow);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    
    .pricing-card:hover {
        transform: translateY(-10px);
        box-shadow: 0 15px 40px rgba(31, 38, 135, 0.25);
    }
    
    .pricing-card::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0; height: 5px;
        background: linear-gradient(90deg, #3b82f6, #8b5cf6, #ec4899);
    }

    .pkg-title {
        font-size: 1.8rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 10px;
    }
    
    .pkg-price {
        font-size: 3rem;
        font-weight: 800;
        color: #111827;
        margin: 20px 0;
        display: flex;
        justify-content: center;
        align-items: baseline;
    }
    
    .pkg-price span {
        font-size: 1.2rem;
        color: #6b7280;
        margin-left: 5px;
    }
    
    .pkg-capacity {
        background: rgba(59, 130, 246, 0.1);
        color: #2563eb;
        padding: 5px 15px;
        border-radius: 20px;
        font-weight: 600;
        display: inline-block;
        margin-bottom: 25px;
    }
    
    .pkg-pros {
        text-align: left;
        margin-bottom: 30px;
        list-style-type: none;
        padding: 0;
    }
    
    .pkg-pros li {
        margin-bottom: 12px;
        position: relative;
        padding-left: 25px;
        color: #4b5563;
        font-size: 1.05rem;
    }
    
    .pkg-pros li::before {
        content: "✓";
        position: absolute;
        left: 0;
        color: #10b981;
        font-weight: bold;
        font-size: 1.2rem;
    }
    
    .btn-upgrade {
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        color: white;
        border: none;
        padding: 15px 30px;
        font-size: 1.1rem;
        font-weight: 600;
        border-radius: 30px;
        cursor: pointer;
        transition: opacity 0.3s, transform 0.2s;
        width: 100%;
        text-decoration: none;
        display: inline-block;
    }
    
    .btn-upgrade:hover {
        opacity: 0.9;
        transform: scale(1.02);
        color: white;
    }
    
    /* Highlight for gold package (or middle package usually) */
    .card-highlight {
        border: 2px solid #a855f7;
        transform: scale(1.05);
    }
    .card-highlight:hover { transform: scale(1.05) translateY(-5px); }
    .card-highlight .btn-upgrade {
        background: linear-gradient(135deg, #ec4899 0%, #f43f5e 100%);
    }
    
    /* Mobile Responsiveness */
    @media (max-width: 768px) {
        .pricing-header h1 { font-size: 2.2rem; }
        .card-highlight { transform: none; }
        .card-highlight:hover { transform: translateY(-5px); }
    }
</style>

<div class="packages-container">
    <div class="pricing-header">
        <h1>Boost Your Ad Performance</h1>
        <p>Choose the perfect subscription package to reach more customers and maximize your sales.</p>
    </div>

    <!-- Personal Packages -->
    <?php if(!empty($personal_packages)): ?>
    <h2 class="section-title">Personal Accounts</h2>
    <div class="cards-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 400px)); justify-content: center;">
        <?php foreach($personal_packages as $pkg): ?>
        <div class="pricing-card">
            <div>
                <h3 class="pkg-title"><?php echo htmlspecialchars($pkg['name']); ?></h3>
                <div class="pkg-price">
                    <?php echo $pkg['price'] > 0 ? 'LKR ' . number_format($pkg['price'], 2) : 'Free'; ?>
                    <?php if($pkg['price'] == 0) echo '<span>/ ad</span>'; ?>
                </div>
                <div class="pkg-capacity"><i class="fas fa-boxes"></i> <?php echo $pkg['ad_capacity']; ?> Ad Capacity</div>
                <ul class="pkg-pros">
                    <?php 
                    $pros_list = explode(',', $pkg['pros']);
                    foreach($pros_list as $pro) {
                        if(trim($pro) != '') {
                            echo "<li>" . htmlspecialchars(trim($pro)) . "</li>";
                        }
                    }
                    ?>
                </ul>
            </div>
            <a href="post-ad.php" class="btn-upgrade">Start Posting</a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Business Packages -->
    <?php if(!empty($business_packages)): ?>
    <h2 class="section-title">Business Profiles</h2>
    <div class="cards-grid">
        <?php foreach($business_packages as $index => $pkg): 
            $is_middle = (count($business_packages) == 3 && $index == 1);
            $card_class = $is_middle ? 'pricing-card card-highlight' : 'pricing-card';
        ?>
        <div class="<?php echo $card_class; ?>">
            <div>
                <?php if($is_middle): ?>
                    <div style="position: absolute; top: 15px; right: -30px; background: #eab308; color: white; padding: 5px 30px; transform: rotate(45deg); font-weight: bold; font-size: 0.8rem; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">POPULAR</div>
                <?php endif; ?>
                <h3 class="pkg-title"><?php echo htmlspecialchars($pkg['name']); ?></h3>
                <div class="pkg-price">
                    LKR <?php echo number_format($pkg['price'], 2); ?>
                    <span>/ mo</span>
                </div>
                <div class="pkg-capacity"><i class="fas fa-bullhorn"></i> Up to <?php echo $pkg['ad_capacity']; ?> Ads</div>
                <ul class="pkg-pros">
                    <?php 
                    $pros_list = explode(',', $pkg['pros']);
                    foreach($pros_list as $pro) {
                        if(trim($pro) != '') {
                            echo "<li>" . htmlspecialchars(trim($pro)) . "</li>";
                        }
                    }
                    ?>
                </ul>
            </div>
            <a href="register.php?account_type=business&package=<?php echo urlencode($pkg['name']); ?>" class="btn-upgrade">Select Package</a>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</div>

<?php include 'includes/footer.php'; ?>

<?php 
include 'includes/header.php'; 
include 'includes/db.php';

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

$id = $conn->real_escape_string($_GET['id']);
$sql = "SELECT ads.*, users.full_name, users.phone, users.created_at as member_since, users.account_type, users.business_name 
        FROM ads 
        JOIN users ON ads.user_id = users.id 
        WHERE ads.id = '$id' AND ads.status = 'active'";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    // Increment view count
    $conn->query("UPDATE ads SET view_count = view_count + 1 WHERE id = '$id'");
}

if ($result->num_rows == 0) {
    echo "<div class='container' style='padding:50px;'><h2 class='text-center'>Ad not found or pending approval.</h2></div>";
    include 'includes/footer.php';
    exit;
}

$ad = $result->fetch_assoc();
$images = json_decode($ad['images'], true);
$details = json_decode($ad['details'], true);
?>

<div class="container" style="padding: 30px 0;">
    <!-- Breadcrumb -->
    <div style="margin-bottom: 20px; font-size: 0.9rem; color: #666;">
        <a href="index.php" style="color: #666; text-decoration: none;">Home</a> > 
        <a href="ads.php?category=<?php echo $ad['category']; ?>" style="color: #666; text-decoration: none;"><?php echo get_category_name($ad['category']); ?></a> > 
        <?php if (!empty($ad['sub_category'])): ?>
            <a href="ads.php?category=<?php echo $ad['category']; ?>&sub_category=<?php echo $ad['sub_category']; ?>" style="color: #666; text-decoration: none;"><?php echo htmlspecialchars(ucwords(str_replace('-', ' ', $ad['sub_category']))); ?></a> > 
        <?php endif; ?>
        <span style="color: #333;"><?php echo htmlspecialchars($ad['title']); ?></span>
    </div>

    <div class="ad-details-grid">
        <!-- Left Column: Images -->
        <div class="ad-gallery">
            <div class="main-image">
                <?php 
                $main_img = !empty($images) ? "assets/img/ads/" . $images[0] : "assets/img/no-image.jpg";
                ?>
                <img id="mainImg" src="<?php echo $main_img; ?>" alt="<?php echo htmlspecialchars($ad['title']); ?>">
            </div>
            <div class="thumbnail-list">
                <?php if (!empty($images)): ?>
                    <?php foreach ($images as $img): ?>
                        <img src="assets/img/ads/<?php echo $img; ?>" onclick="document.getElementById('mainImg').src=this.src" class="thumb-img">
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Description for Mobile (Visible below images usually, but we stick to standard layout) -->
            <div class="ad-description-box" style="margin-top: 30px;">
                <h3>Description</h3>
                <div style="line-height: 1.6; color: #444; white-space: pre-line;">
                    <?php echo htmlspecialchars($ad['description']); ?>
                </div>

                <?php if (!empty($details)): ?>
                    <h3 style="margin-top: 20px;">Details</h3>
                    <table class="details-table">
                        <?php foreach($details as $key => $val): ?>
                            <?php if($key === 'pricing_unit' || $key === 'house_features' || $key === 'negotiable') continue; ?>
                            <tr>
                                <th><?php echo ucfirst(str_replace('_', ' ', $key)); ?></th>
                                <td><?php echo htmlspecialchars($val); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if(!empty($details['house_features']) && is_array($details['house_features'])): ?>
                            <tr>
                                <th>Features</th>
                                <td><?php echo implode(', ', array_map('htmlspecialchars', $details['house_features'])); ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Info -->
        <div class="ad-sidebar">
            <div class="price-box">
                <div style="font-size:0.8rem; background:#f1f5f9; color:#475569; padding:2px 8px; border-radius:6px; font-weight:bold; display:inline-block; margin-bottom:5px;">#AD-<?php echo str_pad($ad['id'], 4, '0', STR_PAD_LEFT); ?></div>
                <h1 class="ad-title"><?php echo htmlspecialchars($ad['title']); ?></h1>
                <div style="display: flex; gap: 15px; color: #666; font-size: 0.9rem; margin-bottom: 15px;">
                    <span><i class="fas fa-map-marker-alt"></i> <?php echo $ad['city'] . ', ' . $ad['district']; ?></span>
                    <span><i class="fas fa-eye"></i> <?php echo number_format($ad['view_count']); ?> views</span>
                </div>
                <div class="ad-price">
                    <?php 
                    if ($ad['price'] == 0 || (isset($details['negotiable']) && $details['negotiable'])) {
                        echo "Negotiable";
                    } else {
                        echo "LKR " . number_format($ad['price']);
                        if (!empty($details['pricing_unit'])) {
                            echo '<span style="font-size:1rem; color:#64748b; font-weight:normal; margin-left:5px;"> (' . htmlspecialchars($details['pricing_unit']) . ')</span>';
                        }
                    }
                    ?>
                </div>
            </div>

            <div class="seller-box">
                <p style="font-size: 0.9rem; color: #666; margin-bottom: 10px;">For sale by</p>
                <div class="seller-profile">
                    <?php if ($ad['account_type'] === 'business'): ?>
                        <i class="fas fa-building" style="font-size: 3rem; color: var(--primary-color);"></i>
                        <div>
                            <span style="background:var(--primary-color); color:white; padding: 2px 6px; border-radius: 4px; font-size: 0.7rem; font-weight: bold; margin-bottom: 5px; display: inline-block;">Business</span>
                            <h4 style="margin: 0;"><?php echo htmlspecialchars($ad['business_name']); ?></h4>
                            <p style="margin: 0; font-size: 0.8rem; color: #888;">Contact: <?php echo htmlspecialchars($ad['full_name']); ?></p>
                            <p style="margin: 0; font-size: 0.8rem; color: #888;">Member since <?php echo date('M Y', strtotime($ad['member_since'])); ?></p>
                        </div>
                    <?php else: ?>
                        <i class="fas fa-user-circle" style="font-size: 3rem; color: #ccc;"></i>
                        <div>
                            <h4 style="margin: 0;"><?php echo htmlspecialchars($ad['full_name']); ?></h4>
                            <p style="margin: 0; font-size: 0.8rem; color: #888;">Member since <?php echo date('M Y', strtotime($ad['member_since'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="contact-actions">
                    <?php if ($ad['account_type'] === 'business'): ?>
                        <a href="business.php?id=<?php echo $ad['user_id']; ?>" class="btn-primary" style="display: block; text-align: center; margin-bottom: 10px; text-decoration: none; width: 100%; box-sizing: border-box;">
                            <i class="fas fa-store"></i> Visit Store
                        </a>
                    <?php endif; ?>
                    <div class="phone-display">
                        <i class="fas fa-phone-alt"></i> 
                        <span><?php echo htmlspecialchars($ad['phone']); ?></span>
                    </div>
                    <button class="btn-chat"><i class="fas fa-comment"></i> Chat with Seller</button>
                </div>
            </div>

            <div class="safety-tips">
                <h4><i class="fas fa-shield-alt"></i> Safety Tips</h4>
                <ul>
                    <li>Meet in a safe & public place.</li>
                    <li>Don't pay in advance.</li>
                    <li>Check the item before buying.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<style>
    .ad-details-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 30px;
    }
    
    .ad-gallery {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .main-image {
        width: 100%;
        height: 400px;
        background: #f5f5f5;
        border-radius: 5px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .main-image img {
        max-width: 100%;
        max-height: 100%;
    }
    
    .thumbnail-list {
        display: flex;
        gap: 10px;
        margin-top: 15px;
        overflow-x: auto;
    }
    
    .thumb-img {
        width: 80px;
        height: 80px;
        object-fit: cover;
        border-radius: 5px;
        cursor: pointer;
        opacity: 0.7;
        transition: 0.3s;
        border: 2px solid transparent;
    }
    
    .thumb-img:hover {
        opacity: 1;
        border-color: var(--primary-color);
    }
    
    .ad-sidebar {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }
    
    .price-box, .seller-box, .safety-tips {
        background: white;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .ad-title {
        font-size: 1.5rem;
        margin-bottom: 5px;
        color: #333;
    }
    
    .ad-location {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 15px;
    }
    
    .ad-price {
        font-size: 1.8rem;
        color: var(--primary-color);
        font-weight: bold;
    }
    
    .seller-profile {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
        padding-bottom: 15px;
        border-bottom: 1px solid #eee;
    }
    
    .phone-display {
        background: #eef2ff;
        color: var(--primary-color);
        padding: 15px;
        border-radius: 5px;
        font-weight: bold;
        text-align: center;
        margin-bottom: 10px;
        font-size: 1.1rem;
    }
    
    .btn-chat {
        background: #25d366;
        color: white;
        border: none;
        width: 100%;
        padding: 12px;
        border-radius: 5px;
        font-weight: bold;
        cursor: pointer;
        font-size: 1rem;
    }
    
    .safety-tips ul {
        list-style: disc;
        padding-left: 20px;
        margin-top: 10px;
        color: #666;
        font-size: 0.9rem;
    }
    
    .details-table {
        width: 100%;
        margin-top: 10px;
        border-collapse: collapse;
    }
    
    .details-table th, .details-table td {
        padding: 10px;
        border-bottom: 1px solid #eee;
        text-align: left;
    }
    
    .details-table th {
        width: 40%;
        color: #666;
        font-weight: normal;
    }

    @media (max-width: 768px) {
        .ad-details-grid {
            grid-template-columns: 1fr;
        }
        .main-image {
            height: 300px;
        }
        .ad-gallery, .price-box, .seller-box, .safety-tips {
            padding: 15px;
        }
    }
</style>

<?php include 'includes/footer.php'; ?>

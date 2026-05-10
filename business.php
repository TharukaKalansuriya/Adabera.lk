<?php 
include 'includes/header.php'; 
include 'includes/db.php';

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='index.php';</script>";
    exit;
}

$id = $conn->real_escape_string($_GET['id']);

// Fetch Business Profile
$user_sql = "SELECT full_name, phone, email, city, district, created_at, account_type, business_name, background_image, profile_image 
             FROM users WHERE id = '$id' AND account_type = 'business'";
$user_result = $conn->query($user_sql);

if ($user_result->num_rows == 0) {
    echo "<div class='container' style='padding:50px; text-align:center;'>
            <i class='fas fa-store-slash' style='font-size: 4rem; color: #ccc; margin-bottom: 20px;'></i>
            <h2>Business Not Found</h2>
            <p style='color: #666;'>The store you are looking for does not exist or is not a business account.</p>
            <a href='index.php' class='btn-primary' style='display:inline-block; margin-top: 20px;'>Go Back Home</a>
          </div>";
    include 'includes/footer.php';
    exit;
}

$business = $user_result->fetch_assoc();

// Pagination for Ads
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Fetch Business Ads
$ads_sql = "SELECT * FROM ads WHERE user_id = '$id' AND status = 'active' ORDER BY created_at DESC LIMIT $offset, $limit";
$ads_result = $conn->query($ads_sql);

// Count total ads for pagination
$count_query = "SELECT COUNT(*) as total FROM ads WHERE user_id = '$id' AND status = 'active'";
$count_result = $conn->query($count_query);
$total_ads = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_ads / $limit);
?>

<!-- Store Header / Cover -->
<div style="background: #f8f9fa; border-bottom: 1px solid #eee;">
    <div class="container" style="padding-top: 30px; padding-bottom: 30px;">
        <div style="position: relative; margin-bottom: 60px;">
            <div style="width: 100%; height: 300px; border-radius: 15px; overflow: hidden; position: relative; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                <?php 
                $bg_image = !empty($business['background_image']) ? 'assets/img/users/' . $business['background_image'] : 'https://via.placeholder.com/1200x300?text=No+Cover+Image';
                $profile_image = !empty($business['profile_image']) ? 'assets/img/users/' . $business['profile_image'] : 'assets/img/users/profile.png';
                ?>
                <img src="<?php echo htmlspecialchars($bg_image); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                
                <div style="position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); padding: 30px 30px 50px 220px;">
                    <span style="background:var(--primary-color); color:white; padding: 4px 10px; border-radius: 5px; font-size: 0.8rem; font-weight: bold; margin-bottom: 10px; display: inline-block;">Verified Business</span>
                    <h1 style="color: white; margin: 0; font-size: 2.5rem; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);"><?php echo htmlspecialchars($business['business_name']); ?></h1>
                </div>
            </div>

            <!-- Overlapping Profile Image -->
            <div style="position: absolute; bottom: -50px; left: 30px; width: 160px; height: 160px; border-radius: 50%; border: 5px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.2); overflow: hidden; background: white; z-index: 10;">
                <img src="<?php echo htmlspecialchars($profile_image); ?>" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
        </div>

        <!-- Store Info Bar -->
        <div class="glass" style="display: flex; flex-wrap: wrap; gap: 20px; justify-content: space-between; align-items: center; padding: 20px; border-radius: 15px;">
            <div style="display: flex; gap: 20px; flex-wrap: wrap;">
                <div style="display: flex; align-items: center; gap: 10px; color: #444;">
                    <i class="fas fa-map-marker-alt" style="color: var(--primary-color); font-size: 1.2rem;"></i>
                    <span><?php echo htmlspecialchars($business['city'] . ', ' . $business['district']); ?></span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; color: #444;">
                    <i class="fas fa-user" style="color: var(--primary-color); font-size: 1.2rem;"></i>
                    <span>Contact: <?php echo htmlspecialchars($business['full_name']); ?></span>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; color: #444;">
                    <i class="fas fa-calendar-alt" style="color: var(--primary-color); font-size: 1.2rem;"></i>
                    <span>Joined <?php echo date('M Y', strtotime($business['created_at'])); ?></span>
                </div>
            </div>

            <div style="display: flex; gap: 15px;">
                <button id="phoneBtn" onclick="revealPhone('<?php echo htmlspecialchars($business['phone']); ?>')" class="btn-primary" style="background: #28a745;">
                    <i class="fas fa-phone-alt"></i> Show Number
                </button>
                <button onclick="copyStoreLink()" class="btn-primary" style="background: #007bff;">
                    <i class="fas fa-link"></i> Copy Link
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function revealPhone(phone) {
    const btn = document.getElementById('phoneBtn');
    btn.innerHTML = `<i class="fas fa-phone-alt"></i> ${phone}`;
    // Optionally make it a clickable tel link after revealing
    btn.onclick = function() {
        window.location.href = 'tel:' + phone;
    };
}

function copyStoreLink() {
    const url = window.location.href;
    navigator.clipboard.writeText(url).then(() => {
        alert('Store link copied to clipboard!');
    }).catch(err => {
        console.error('Failed to copy text: ', err);
    });
}
</script>

<div class="container" style="padding: 40px 0;">
    <h3 style="margin-bottom: 20px; border-left: 4px solid var(--primary-color); padding-left: 10px;">Listings by <?php echo htmlspecialchars($business['business_name']); ?> (<?php echo $total_ads; ?>)</h3>
    
    <?php if ($ads_result->num_rows > 0): ?>
        <div class="ads-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
            <?php while($ad = $ads_result->fetch_assoc()): ?>
                <a href="ad-details.php?id=<?php echo $ad['id']; ?>" class="ad-card" style="text-decoration: none; color: inherit; display: block; border-radius: 10px; overflow: hidden; background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s;">
                    <div style="position: relative; height: 200px;">
                        <?php 
                        $images = json_decode($ad['images'], true); 
                        $cover = !empty($images) ? 'assets/img/ads/' . $images[0] : 'assets/img/no-image.jpg';
                        ?>
                        <img src="<?php echo htmlspecialchars($cover); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                        <div style="position: absolute; bottom: 10px; left: 10px; background: rgba(0,0,0,0.7); color: white; padding: 2px 8px; border-radius: 5px; font-size: 0.8rem;">
                            <?php echo ucfirst($ad['category']); ?>
                        </div>
                    </div>
                    <div style="padding: 15px;">
                        <h4 style="margin: 0 0 10px 0; font-size: 1.1rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($ad['title']); ?></h4>
                        <div style="color: var(--primary-color); font-weight: bold; font-size: 1.2rem; margin-bottom: 15px;">
                            LKR <?php echo number_format($ad['price']); ?>
                        </div>
                        <div style="color: #888; font-size: 0.85rem; display: flex; justify-content: space-between;">
                            <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($ad['city']); ?></span>
                            <span><i class="fas fa-eye"></i> <?php echo number_format($ad['view_count']); ?></span>
                        </div>
                        <div style="margin-top: 5px; color: #aaa; font-size: 0.8rem; text-align: right;">
                            <span><?php echo date('M d', strtotime($ad['created_at'])); ?></span>
                        </div>
                    </div>
                </a>
            <?php endwhile; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination" style="margin-top: 40px; text-align: center;">
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?id=<?php echo $id; ?>&page=<?php echo $i; ?>" 
                       style="display: inline-block; padding: 8px 15px; margin: 0 5px; background: <?php echo ($i == $page) ? 'var(--primary-color)' : 'white'; ?>; color: <?php echo ($i == $page) ? 'white' : '#333'; ?>; border: 1px solid #ddd; border-radius: 5px; text-decoration: none;">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="glass" style="padding: 40px; text-align: center; border-radius: 15px;">
            <i class="fas fa-box-open" style="font-size: 4rem; color: #ccc; margin-bottom: 20px;"></i>
            <h3>No Active Ads</h3>
            <p style="color: #666;">This business hasn't posted any ads currently available.</p>
        </div>
    <?php endif; ?>
</div>

<style>
.ad-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
</style>

<?php include 'includes/footer.php'; ?>

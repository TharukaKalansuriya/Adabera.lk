<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Get User Info
$sql = "SELECT * FROM users WHERE id='$user_id'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    session_destroy();
    header("Location: login.php");
    exit;
}
$user = $result->fetch_assoc();
$account_type = $user['account_type'] ?? 'personal'; // Default to personal if missing

// Handle Delete Ad
if (isset($_GET['delete'])) {
    $ad_id = $_GET['delete'];
    $conn->query("DELETE FROM ads WHERE id='$ad_id' AND user_id='$user_id'"); // Security check included
    header("Location: profile.php");
    exit;
}

include 'includes/header.php';

// Get User Ads
$ads_sql = "SELECT * FROM ads WHERE user_id='$user_id' ORDER BY created_at DESC";
$ads_result = $conn->query($ads_sql);
?>

<div class="container" style="padding: 50px 0;">
    <div style="display:flex; gap:30px; flex-wrap:wrap;">
        
        <!-- User Sidebar -->
        <div style="flex:1; min-width:300px;">
            <div class="glass" style="padding:30px; border-radius:20px; text-align:center;">
                <?php if ($account_type === 'business'): ?>
                    <div style="width: 100%; height: 150px; border-radius: 10px; overflow: hidden; margin-bottom: 15px; border: 4px solid white; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                        <img src="assets/img/users/<?php echo !empty($user['background_image']) ? htmlspecialchars($user['background_image']) : 'profile.png'; ?>" 
                             style="width: 100%; height: 100%; object-fit: cover;">
                    </div>
                    <span style="background:var(--primary-color); color:white; padding: 2px 8px; border-radius: 5px; font-size: 0.8rem; font-weight: bold; margin-bottom: 5px; display: inline-block;">Business Account</span>
                    <h3 style="margin-bottom:5px;"><?php echo htmlspecialchars($user['business_name'] ?? 'Unknown Business'); ?></h3>
                    <p style="color:#666; margin-bottom:5px;">Contact: <?php echo htmlspecialchars($user['full_name'] ?? 'Unknown'); ?></p>
                <?php else: ?>
                    <img src="assets/img/users/<?php echo !empty($user['profile_image']) ? htmlspecialchars($user['profile_image']) : 'profile.png'; ?>" 
                         onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['full_name'] ?? 'User'); ?>&background=random'" 
                         style="width:120px; height:120px; border-radius:50%; object-fit:cover; margin-bottom:15px; border:4px solid white; box-shadow:0 5px 15px rgba(0,0,0,0.1);">
                    
                    <h3 style="margin-bottom:5px;"><?php echo htmlspecialchars($user['full_name'] ?? 'Unknown'); ?></h3>
                <?php endif; ?>

                <p style="color:#666; margin-bottom:10px;"><?php echo htmlspecialchars($user['email'] ?? 'No Email'); ?></p>
                
                <?php if ($account_type === 'business'): ?>
                <div style="background:var(--primary-color); color:white; padding:10px; border-radius:10px; display:inline-block; font-weight:bold; width:100%; box-sizing:border-box;">
                    <i class="fas fa-bullhorn"></i> Ads Remaining: <?php echo (int)$user['ad_limit']; ?>
                </div>
                <?php else: ?>
                <div style="background:#e2e8f0; color:#475569; padding:10px; border-radius:10px; display:inline-block; font-weight:bold; width:100%; box-sizing:border-box;">
                    <i class="fas fa-coins"></i> Pay-Per-Ad Account
                </div>
                <?php endif; ?>
                
                <hr style="border:0; border-top:1px solid #eee; margin:20px 0;">
                
                <div style="text-align:left;">
                    <p style="margin-bottom:10px;"><i class="fas fa-phone" style="color:var(--primary-color); width:25px;"></i> <?php echo htmlspecialchars($user['phone'] ?? 'N/A'); ?></p>
                    <p style="margin-bottom:10px;"><i class="fas fa-map-marker-alt" style="color:var(--primary-color); width:25px;"></i> <?php echo htmlspecialchars(($user['city'] ?? '') . ', ' . ($user['district'] ?? '')); ?></p>
                </div>
                
                <?php if ($account_type === 'business'): ?>
                    <div style="margin-top: 20px; text-align: left;">
                        <script>
                        function copyMyStoreLink() {
                            const url = window.location.origin + '/adaberan/business.php?id=<?php echo $user_id; ?>';
                            navigator.clipboard.writeText(url).then(() => {
                                alert('Store link copied to clipboard!');
                            }).catch(err => {
                                console.error('Failed to copy text: ', err);
                            });
                        }
                        </script>
                        <a href="business.php?id=<?php echo $user_id; ?>" target="_blank" class="btn-primary" style="display:block; background:#28a745; color:white; margin-bottom:10px; width:100%; text-align: center;">
                            <i class="fas fa-store"></i> View My Public Store
                        </a>
                        <button onclick="copyMyStoreLink()" class="btn-primary" style="display:block; background:#007bff; color:white; width:100%; text-align: center; border:none; cursor:pointer;">
                            <i class="fas fa-link"></i> Copy Store Link
                        </button>
                    </div>
                <?php endif; ?>

                <a href="edit_profile.php" class="btn-primary" style="display:block; background:#6c757d; color:white; margin-top:20px; width:100%; text-align: center;">Edit Profile</a>
                <a href="logout.php" class="btn-primary" style="display:block; background:#dc3545; color:white; margin-top:10px; width:100%; text-align: center;">Logout</a>
            </div>
        </div>

        <!-- My Ads -->
        <div style="flex:3; min-width:300px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h2>My Listings</h2>
                <a href="post-ad.php" class="btn-primary"><i class="fas fa-plus"></i> Post New Ad</a>
            </div>

            <?php if ($ads_result->num_rows > 0): ?>
                <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap:20px;">
                    <?php while($ad = $ads_result->fetch_assoc()): ?>
                        <?php 
                            $images = json_decode($ad['images']); 
                            $cover = !empty($images) ? 'assets/img/ads/' . $images[0] : 'assets/img/no-image.jpg';
                        ?>
                        <div class="glass" style="border-radius:15px; overflow:hidden; transition:transform 0.3s;">
                            <div style="height:180px; overflow:hidden;">
                                <img src="<?php echo $cover; ?>" style="width:100%; height:100%; object-fit:cover;">
                            </div>
                            <div style="padding:15px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:5px;">
                                    <div style="font-size:0.8rem; color:var(--primary-color); font-weight:600; text-transform:uppercase;">
                                        <?php echo get_category_name($ad['category']); ?>
                                    </div>
                                    <span style="font-size:0.75rem; background:#f1f5f9; color:#475569; padding:2px 6px; border-radius:6px; font-weight:bold;">#AD-<?php echo str_pad($ad['id'], 4, '0', STR_PAD_LEFT); ?></span>
                                </div>
                                <h4 style="margin-bottom:10px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($ad['title']); ?></h4>
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <h5 style="color:var(--secondary-color); margin-bottom:15px;">LKR <?php echo number_format($ad['price']); ?></h5>
                                    <?php 
                                    $status_color = 'orange'; // default / pending
                                    if ($ad['status'] == 'active') $status_color = 'green';
                                    elseif ($ad['status'] == 'banned') $status_color = 'red';
                                    elseif ($ad['status'] == 'expired') $status_color = '#64748b'; // Slate
                                    elseif ($ad['status'] == 'trash') $status_color = '#94a3b8'; // Lighter Slate
                                    elseif ($ad['status'] == 'declined') $status_color = '#e11d48'; // Rose
                                    ?>
                                    <span style="color:<?php echo $status_color; ?>; font-size:0.8rem; font-weight:bold; border:1px solid <?php echo $status_color; ?>; padding:2px 8px; border-radius:10px; margin-bottom:10px;"><?php echo ucfirst($ad['status']); ?></span>
                                </div>
                                
                                <div style="display:flex; justify-content:space-between; align-items:center;">
                                    <span style="font-size:0.85rem; color:#888;"><i class="fas fa-map-marker-alt"></i> <?php echo $ad['city']; ?></span>
                                    <span style="font-size:0.85rem; color:#888;"><i class="fas fa-eye"></i> <?php echo number_format($ad['view_count']); ?></span>
                                </div>
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px; padding-top:15px; border-top:1px solid #eee;">
                                    <?php if ($ad['status'] == 'expired' || $ad['status'] == 'trash'): ?>
                                        <a href="reactivate-ad.php?id=<?php echo $ad['id']; ?>" onclick="return confirm('Reactivating will consume 1 ad limit or require payment. Proceed?')" style="color:#10b981; font-size:0.9rem; font-weight:600; text-decoration:none;"><i class="fas fa-redo"></i> Reactivate</a>
                                    <?php else: ?>
                                        <a href="edit-ad.php?id=<?php echo $ad['id']; ?>" style="color:#0ea5e9; font-size:0.9rem; font-weight:600; text-decoration:none;"><i class="fas fa-edit"></i> Edit</a>
                                    <?php endif; ?>
                                    <a href="profile.php?delete=<?php echo $ad['id']; ?>" onclick="return confirm('Are you sure you want to delete this ad?')" style="color:#ef4444; font-size:0.9rem; font-weight:600; text-decoration:none;"><i class="fas fa-trash"></i> Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="glass" style="padding:40px; text-align:center; border-radius:15px;">
                    <i class="fas fa-box-open" style="font-size:4rem; color:#ddd; margin-bottom:20px;"></i>
                    <h3>No Ads Posted Yet</h3>
                    <p style="color:#666; margin-bottom:20px;">You haven't listed any items for sale yet.</p>
                    <a href="post-ad.php" class="btn-primary">Post Your First Ad</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

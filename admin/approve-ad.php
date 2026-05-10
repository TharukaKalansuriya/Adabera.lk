<?php
include 'includes/header.php';

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='ads.php';</script>";
    exit;
}

$id = $_GET['id'];
$sql = "SELECT ads.*, users.full_name, users.email, users.phone, users.account_type FROM ads LEFT JOIN users ON ads.user_id = users.id WHERE ads.id = '$id'";
$result = $conn->query($sql);

if ($result->num_rows == 0) {
    echo "Ad not found.";
    exit;
}

$ad = $result->fetch_assoc();
$images = json_decode($ad['images'], true);

// Handle Approval
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['approve_ad'])) {
    $duration = $_POST['duration']; // in months
    $is_boosted = isset($_POST['is_boosted']) ? 1 : 0;
    $is_homepage_featured = isset($_POST['is_homepage_featured']) ? 1 : 0;
    $view_count = intval($_POST['view_count']);
    
    // Calculate Expiry
    $expires_at = date('Y-m-d H:i:s', strtotime("+$duration months"));
    
    $stmt = $conn->prepare("UPDATE ads SET status='active', expires_at=?, is_boosted=?, is_homepage_featured=?, view_count=? WHERE id=?");
    $stmt->bind_param("siiii", $expires_at, $is_boosted, $is_homepage_featured, $view_count, $id);
    
    if ($stmt->execute()) {
        echo "<script>alert('Ad Approved Successfully!'); window.location.href='ads.php';</script>";
        exit;
    } else {
        $error = "Error updating ad: " . $conn->error;
    }
}
?>

<div class="header">
    <h2>Manage Ad: <?php echo htmlspecialchars($ad['title']); ?></h2>
    <a href="ads.php" class="btn-primary" style="background:#6b7280; text-decoration:none; padding: 8px 15px; border-radius: 5px; display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-arrow-left"></i> Back to List</a>
</div>

<div style="display: flex; gap: 30px; flex-wrap: wrap;">
    <!-- Ad Details -->
    <div class="card" style="flex: 2; min-width: 300px;">
        <h3>Ad Details</h3>
        <table style="margin-top: 10px;">
            <tr><th width="150">Posted By</th><td><?php echo htmlspecialchars($ad['full_name']); ?> (<?php echo htmlspecialchars($ad['email']); ?>)</td></tr>
            <tr><th>Phone</th><td><?php echo htmlspecialchars($ad['phone']); ?></td></tr>
            <tr><th>Profile Type</th><td><strong><?php echo ucfirst(htmlspecialchars($ad['account_type'] ?? 'personal')); ?></strong></td></tr>
            <tr><th>Category</th><td><?php echo ucfirst($ad['category']); ?></td></tr>
            <tr><th>Location</th><td><?php echo $ad['city'] . ', ' . $ad['district']; ?></td></tr>
            <tr><th>Price</th><td>LKR <?php echo number_format($ad['price']); ?></td></tr>
            <tr><th>View Count</th><td><?php echo number_format($ad['view_count']); ?> views</td></tr>
            <tr><th>Description</th><td><?php echo nl2br(htmlspecialchars($ad['description'])); ?></td></tr>
            <tr><th>Posted On</th><td><?php echo date('M d, Y', strtotime($ad['created_at'])); ?></td></tr>
        </table>

        <!-- Images -->
        <h4 style="margin-top: 20px;">Images</h4>
        <div style="display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px;">
            <?php if (!empty($images)): ?>
                <?php foreach($images as $img): ?>
                    <a href="../assets/img/ads/<?php echo $img; ?>" target="_blank">
                        <img src="../assets/img/ads/<?php echo $img; ?>" style="width: 100px; height: 100px; object-fit: cover; border-radius: 5px; border: 1px solid #ddd;">
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No images uploaded.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Approval Form -->
    <div class="card" style="flex: 1; min-width: 300px; height: fit-content;">
        <h3>Approval Settings</h3>
        <form action="" method="POST" style="margin-top: 20px;">
            
            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Ad Duration</label>
                <select name="duration" class="form-control" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                    <option value="1">1 Month</option>
                    <option value="2">2 Months</option>
                    <option value="3">3 Months</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px; font-weight: bold;">Ad View Count</label>
                <input type="number" name="view_count" value="<?php echo intval($ad['view_count']); ?>" class="form-control" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;" min="0">
            </div>

            <div class="form-group" style="margin-bottom: 15px;">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="is_boosted" value="1" style="width: 20px; height: 20px;">
                    <div>
                        <span style="font-weight: bold; display: block;">Boost Ad</span>
                        <span style="font-size: 0.8rem; color: #666;">Show at the top of the category list.</span>
                    </div>
                </label>
            </div>

            <div class="form-group" style="margin-bottom: 30px;">
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                    <input type="checkbox" name="is_homepage_featured" value="1" style="width: 20px; height: 20px;">
                    <div>
                        <span style="font-weight: bold; display: block;">Boost to Homepage</span>
                        <span style="font-size: 0.8rem; color: #666;">Show in "Top Hits" section on homepage.</span>
                    </div>
                </label>
            </div>

            <button type="submit" name="approve_ad" class="btn-success" style="width: 100%; padding: 12px; font-size: 1rem; border: none; cursor: pointer; border-radius: 5px; display: flex; justify-content: center; align-items: center; gap: 10px;"><i class="fas fa-save"></i> Update Ad Settings</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

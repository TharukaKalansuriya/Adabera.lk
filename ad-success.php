<?php
include 'includes/header.php';

if (!isset($_GET['ad_id'])) {
   echo "<script>window.location.href='index.php';</script>";
   exit;
}

$ad_id = $_GET['ad_id'];
?>

<div class="container" style="padding: 50px 0; text-align: center;">
    <div class="card" style="max-width: 600px; margin: 0 auto; padding: 40px;">
        <div style="font-size: 3rem; color: #10b981; margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i>
        </div>
        <h2 style="margin-bottom: 20px;">Ad Submitted Successfully!</h2>
        <div style="background:#f1f5f9; padding:10px; border-radius:10px; margin:15px 0; font-weight:bold; color:#334155; font-size:1.2rem; display:inline-block; border:1px dashed #94a3b8;">
            Ad Reference: <span style="color:#ef4444;">#AD-<?php echo str_pad($ad_id, 4, '0', STR_PAD_LEFT); ?></span>
        </div>
        <p style="color: #666; font-size: 1.1rem; margin-bottom: 30px;">
            Your ad has been successfully posted. It may be pending review by moderation before actively appearing.
        </p>

        <div style="margin-top: 20px;">
            <a href="profile.php" class="btn-primary" style="padding:10px 20px; text-decoration: none;">Go to My Profile Dashboard</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

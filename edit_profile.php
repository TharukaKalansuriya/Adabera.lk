<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get User Info
$sql = "SELECT * FROM users WHERE id='$user_id'";
$result = $conn->query($sql);
$user = $result->fetch_assoc();

include 'includes/header.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 1. Update Basic Info
    if (isset($_POST['update_profile'])) {
        $full_name = $conn->real_escape_string($_POST['full_name']);
        $phone = $conn->real_escape_string($_POST['phone']);
        $address = $conn->real_escape_string($_POST['address']);
        $district = $conn->real_escape_string($_POST['district']);
        $city = $conn->real_escape_string($_POST['city']);
        
        $business_name_sql = "";
        if ($user['account_type'] === 'business') {
            $business_name = $conn->real_escape_string($_POST['business_name']);
            $business_name_sql = ", business_name='$business_name'";
        }

        // Handle Image Uploads
        $target_dir = "assets/img/users/";
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $image_sql = "";

        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed)) {
                $new_filename = uniqid() . '_profile.' . $file_ext;
                if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_dir . $new_filename)) {
                    $image_sql .= ", profile_image='$new_filename'";
                }
            }
        }

        if ($user['account_type'] === 'business' && isset($_FILES['background_image']) && $_FILES['background_image']['error'] == 0) {
            $file_ext = strtolower(pathinfo($_FILES["background_image"]["name"], PATHINFO_EXTENSION));
            if (in_array($file_ext, $allowed)) {
                $new_filename = uniqid() . '_bg.' . $file_ext;
                if (move_uploaded_file($_FILES["background_image"]["tmp_name"], $target_dir . $new_filename)) {
                    $image_sql .= ", background_image='$new_filename'";
                }
            }
        }

        $update_sql = "UPDATE users SET full_name='$full_name', phone='$phone', address='$address', district='$district', city='$city' $business_name_sql $image_sql WHERE id='$user_id'";
        
        if ($conn->query($update_sql) === TRUE) {
            $success = "Profile updated successfully!";
            // Refresh user data
            $result = $conn->query($sql);
            $user = $result->fetch_assoc();
            $_SESSION['user_name'] = $user['full_name'];
        } else {
            $error = "Error updating profile: " . $conn->error;
        }
    }

    // 2. Update Password
    if (isset($_POST['update_password'])) {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (password_verify($old_password, $user['password'])) {
            if ($new_password === $confirm_password) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $conn->query("UPDATE users SET password='$hashed_password' WHERE id='$user_id'");
                $success = "Password updated successfully!";
            } else {
                $error = "New passwords do not match!";
            }
        } else {
            // Google login users might not have a proper password hash if randomly generated and unknown
            $error = "Incorrect current password!";
        }
    }

    // 3. Delete Profile
    if (isset($_POST['delete_profile'])) {
        // Delete all user ads
        $conn->query("DELETE FROM ads WHERE user_id='$user_id'");
        // Clean up user from DB
        $conn->query("DELETE FROM users WHERE id='$user_id'");
        // Destroy session and redirect
        session_destroy();
        echo "<script>window.location.href='index.php?msg=account_deleted';</script>";
        exit;
    }
}
?>

<div class="container" style="padding: 50px 0; max-width: 800px;">
    <div class="glass" style="padding: 30px; border-radius: 15px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2>Edit Profile</h2>
            <a href="profile.php" class="btn-primary" style="background: #6c757d;">Back to Profile</a>
        </div>

        <?php if($error): ?>
            <div style="background: #ffebee; color: #c62828; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if($success): ?>
            <div style="background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <h4 style="margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">Basic Information</h4>
            
            <div class="form-group">
                <label>Account Type</label>
                <input type="text" class="form-control" value="<?php echo ucfirst($user['account_type']); ?> Account" readonly disabled style="background: #f8f9fa;">
            </div>

            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            </div>

            <?php if ($user['account_type'] === 'business'): ?>
                <div class="form-group">
                    <label>Business Name *</label>
                    <input type="text" name="business_name" class="form-control" value="<?php echo htmlspecialchars($user['business_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Store Logo (Profile Image) - Optional to leave unchanged</label>
                    <div style="margin-bottom: 10px;">
                        <?php $profile_img = !empty($user['profile_image']) ? $user['profile_image'] : 'profile.png'; ?>
                        <img src="assets/img/users/<?php echo $profile_img; ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd;">
                    </div>
                    <input type="file" name="profile_image" class="form-control" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label>Background Image (Optional to leave unchanged)</label>
                    <div style="margin-bottom: 10px;">
                        <?php if($user['background_image']): ?>
                            <img src="assets/img/users/<?php echo $user['background_image']; ?>" style="height: 100px; border-radius: 5px; object-fit: cover;">
                        <?php endif; ?>
                    </div>
                    <input type="file" name="background_image" class="form-control" accept="image/*">
                </div>
            <?php else: ?>
                <div class="form-group">
                    <label>Profile Image (Optional to leave unchanged)</label>
                    <div style="margin-bottom: 10px;">
                        <img src="assets/img/users/<?php echo $user['profile_image']; ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
                    </div>
                    <input type="file" name="profile_image" class="form-control" accept="image/*">
                </div>
            <?php endif; ?>

            <div class="form-group">
                <label>Phone *</label>
                <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
            </div>

            <div class="form-group">
                <label>Address *</label>
                <input type="text" name="address" class="form-control" value="<?php echo htmlspecialchars($user['address']); ?>" required>
            </div>

            <div class="form-group" style="display: flex; gap: 20px;">
                <div style="flex: 1;">
                    <label>District *</label>
                    <select name="district" class="form-control" required>
                        <?php 
                        $districts = ['Colombo', 'Gampaha', 'Kalutara', 'Kandy', 'Galle'];
                        foreach($districts as $d) {
                            $selected = ($user['district'] == $d) ? 'selected' : '';
                            echo "<option value='$d' $selected>$d</option>";
                        }
                        ?>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label>City *</label>
                    <select name="city" class="form-control" required>
                        <?php 
                        $cities = ['Colombo 1', 'Kandy City', 'Galle Fort'];
                        // Quick fix: Add current city if not in list
                        if(!in_array($user['city'], $cities)) $cities[] = $user['city'];
                        
                        foreach($cities as $c) {
                            $selected = ($user['city'] == $c) ? 'selected' : '';
                            echo "<option value='$c' $selected>$c</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <button type="submit" name="update_profile" class="btn-primary" style="margin-bottom: 30px;">Update Profile</button>
        </form>

        <form action="" method="POST">
            <h4 style="margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 10px;">Change Password</h4>
            
            <div class="form-group">
                <label>Current Password *</label>
                <input type="password" name="old_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>New Password *</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>
            
            <div class="form-group">
                <label>Confirm New Password *</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            
            <button type="submit" name="update_password" class="btn-primary" style="background: #28a745;">Change Password</button>
        </form>

        <form action="" method="POST" onsubmit="return confirm('WARNING: This will permanently delete your account, all your ads, and your data. Are you sure you want to proceed?');" style="margin-top: 50px; border-top: 1px solid #ffcdd2; padding-top: 20px;">
            <h4 style="color: #c62828; margin-bottom: 15px;">Danger Zone</h4>
            <p style="color: #666; margin-bottom: 15px; font-size: 0.9rem;">Once you delete your account, there is no going back. Please be certain.</p>
            <button type="submit" name="delete_profile" class="btn-primary" style="background: #dc3545;">Delete My Account</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

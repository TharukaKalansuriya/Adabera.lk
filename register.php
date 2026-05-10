<?php
include 'includes/header.php';
include 'includes/db.php';

$error = '';
$success = '';

// Capture from URL for initial form state
$get_account_type = isset($_GET['account_type']) ? htmlspecialchars($_GET['account_type']) : 'personal';
$get_package = isset($_GET['package']) ? htmlspecialchars($_GET['package']) : '';

// Fetch available packages for JS dynamic populating
$personal_packages = [];
$business_packages = [];
$pkg_res = $conn->query("SELECT * FROM subscription_packages WHERE is_active=1 ORDER BY price ASC");
if ($pkg_res) {
    while($r = $pkg_res->fetch_assoc()) {
        if ($r['type'] == 'personal') $personal_packages[] = $r;
        else $business_packages[] = $r;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $email = $conn->real_escape_string($_POST['email']);
    $address = $conn->real_escape_string($_POST['address']);
    $district = $conn->real_escape_string($_POST['district']);
    $city = $conn->real_escape_string($_POST['city']);
    $account_type = isset($_POST['account_type']) ? $conn->real_escape_string($_POST['account_type']) : 'personal';
    $business_name = isset($_POST['business_name']) ? $conn->real_escape_string($_POST['business_name']) : NULL;
    $package_name = isset($_POST['package']) ? $conn->real_escape_string($_POST['package']) : 'Free';
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    // Validation
    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        // Check if phone or email already exists
        $check = $conn->query("SELECT id FROM users WHERE phone='$phone' OR (email='$email' AND email IS NOT NULL AND email != '')");
        if ($check->num_rows > 0) {
            $error = "Phone number or Email already registered!";
        } else {
            // Profile & Background Image Upload
            $profile_image = 'profile.png';
            $background_image = NULL;
            $target_dir = "assets/img/users/"; // Ensure this directory exists
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            // Handle Profile Image (for personal)
            if ($account_type === 'personal' && isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] == 0) {
                $file_ext = strtolower(pathinfo($_FILES["profile_image"]["name"], PATHINFO_EXTENSION));
                if (in_array($file_ext, $allowed)) {
                    $new_filename = uniqid() . '_profile.' . $file_ext;
                    if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_dir . $new_filename)) {
                        $profile_image = $new_filename;
                    }
                }
            }

            // Handle Background Image (for business)
            if ($account_type === 'business' && isset($_FILES['background_image']) && $_FILES['background_image']['error'] == 0) {
                $file_ext = strtolower(pathinfo($_FILES["background_image"]["name"], PATHINFO_EXTENSION));
                if (in_array($file_ext, $allowed)) {
                    $new_filename = uniqid() . '_bg.' . $file_ext;
                    if (move_uploaded_file($_FILES["background_image"]["tmp_name"], $target_dir . $new_filename)) {
                        $background_image = $new_filename;
                        $profile_image = 'profile.png'; // No profile image for business as requested
                    }
                }
            }

            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Determine package constraints
            $ad_limit = 5;
            $payment_status = 'completed';
            
            if ($account_type === 'personal') {
                $package_name = 'Free';
                $free_pkg_query = $conn->query("SELECT ad_capacity FROM subscription_packages WHERE type='personal' LIMIT 1");
                if ($free_pkg_query && $free_pkg_query->num_rows > 0) {
                    $ad_limit = (int)$free_pkg_query->fetch_assoc()['ad_capacity'];
                } else {
                    $ad_limit = 1; // absolute fallback
                }
            } else {
                // Business Account Look-up
                $b_pkg_query = $conn->query("SELECT price, ad_capacity FROM subscription_packages WHERE name='$package_name' LIMIT 1");
                if ($b_pkg_query && $b_pkg_query->num_rows > 0) {
                    $pkg_data = $b_pkg_query->fetch_assoc();
                    $ad_limit = (int)$pkg_data['ad_capacity'];
                    if (floatval($pkg_data['price']) > 0) {
                        $payment_status = 'pending';
                    }
                }
            }

            $sql = "INSERT INTO users (full_name, phone, email, address, district, city, password, profile_image, account_type, business_name, background_image, package_name, payment_status, ad_limit) 
                    VALUES ('$full_name', '$phone', '$email', '$address', '$district', '$city', '$hashed_password', '$profile_image', '$account_type', " . ($business_name ? "'$business_name'" : "NULL") . ", " . ($background_image ? "'$background_image'" : "NULL") . ", '$package_name', '$payment_status', '$ad_limit')";

            if ($conn->query($sql) === TRUE) {
                $last_id = $conn->insert_id;
                // Auto-login the user
                $_SESSION['user_id'] = $last_id;
                $_SESSION['user_name'] = $full_name;
                $_SESSION['user_role'] = 'user';
                
                if ($account_type === 'business' && $payment_status === 'pending') {
                    echo "<script>window.location.href='payment_instructions.php';</script>";
                } else {
                    echo "<script>alert('Registration Successful!'); window.location.href='index.php';</script>";
                }
                exit;
            } else {
                $error = "Error: " . $conn->error;
            }
        }
    }
}
?>

<div class="container">
    <div class="auth-container glass">
        <div class="auth-header">
            <h2><?php echo __('register_title'); ?></h2>
            <p>Join the largest marketplace in Sri Lanka.</p>
        </div>

        <?php if($error): ?>
            <div style="background: #ffebee; color: #c62828; padding: 10px; border-radius: 5px; margin-bottom: 20px; text-align: center;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label><?php echo __('full_name'); ?> *</label>
                <input type="text" name="full_name" class="form-control" placeholder="Enter Your Full Name" required>
            </div>

            <div class="form-group">
                <label><?php echo __('phone'); ?> *</label>
                <input type="text" name="phone" class="form-control" placeholder="Enter Your Phone Number (ex - 07...)" required>
            </div>

            <div class="form-group">
                <label>Email (Optional)</label>
                <input type="email" name="email" class="form-control" placeholder="Enter Your Email (Optional)">
            </div>

            <div class="form-group">
                <label><?php echo __('address'); ?> *</label>
                <input type="text" name="address" class="form-control" placeholder="Enter Your Address" required>
            </div>

            <div class="form-group" style="display: flex; gap: 20px;">
                <div style="flex: 1;">
                    <label><?php echo __('district'); ?> *</label>
                    <select name="district" class="form-control" required>
                        <option value="">Select District</option>
                        <option value="Colombo">Colombo</option>
                        <option value="Gampaha">Gampaha</option>
                        <option value="Kalutara">Kalutara</option>
                        <option value="Kandy">Kandy</option>
                        <option value="Galle">Galle</option>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label><?php echo __('city'); ?> *</label>
                    <select name="city" class="form-control" required>
                        <option value="">Select City</option>
                        <option value="Colombo 1">Colombo 1</option>
                        <option value="Kandy City">Kandy City</option>
                        <option value="Galle Fort">Galle Fort</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Password *</label>
                <input type="password" name="password" class="form-control" placeholder="Enter Your Password" required>
            </div>

            <div class="form-group">
                <label>Confirm Password *</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="Enter Confirm Password" required>
            </div>

            <div class="form-group">
                <label>Account Type *</label>
                <select name="account_type" id="account_type" class="form-control" required onchange="toggleAccountFields()">
                    <option value="personal" <?php echo ($get_account_type == 'personal') ? 'selected' : ''; ?>>Personal Account</option>
                    <option value="business" <?php echo ($get_account_type == 'business') ? 'selected' : ''; ?>>Business Account</option>
                </select>
            </div>

            <div class="form-group" id="package_group">
                <label>Select Subscription Package *</label>
                <select name="package" id="package" class="form-control" required style="border-color:#0ea5e9; background:#f0f9ff;">
                    <!-- Options populated via JS -->
                </select>
            </div>

            <div class="form-group" id="business_name_group" style="display: none;">
                <label>Business Name *</label>
                <input type="text" name="business_name" id="business_name" class="form-control" placeholder="Enter Your Business Name">
            </div>

            <div class="form-group" id="profile_img_group">
                <label>Profile Image (Optional)</label>
                <input type="file" name="profile_image" id="profile_image" class="form-control" accept="image/*">
            </div>

            <div class="form-group" id="bg_img_group" style="display: none;">
                <label>Background Image (Optional)</label>
                <input type="file" name="background_image" id="background_image" class="form-control" accept="image/*">
                <small style="color:#666; display:block; margin-top:5px;">Business accounts use a background cover image instead of a profile picture.</small>
            </div>

            <script>
            const personalPkgs = <?php echo json_encode($personal_packages); ?>;
            const businessPkgs = <?php echo json_encode($business_packages); ?>;
            const preSelectPackage = "<?php echo $get_package; ?>";

            function toggleAccountFields() {
                const type = document.getElementById('account_type').value;
                const bizNameGroup = document.getElementById('business_name_group');
                const bizNameInput = document.getElementById('business_name');
                const profileGroup = document.getElementById('profile_img_group');
                const bgGroup = document.getElementById('bg_img_group');
                const packageSelect = document.getElementById('package');
                
                packageSelect.innerHTML = ''; // Clear dropdown
                
                if (type === 'business') {
                    bizNameGroup.style.display = 'block';
                    bizNameInput.required = true;
                    bgGroup.style.display = 'block';
                    profileGroup.style.display = 'none';
                    
                    // Populate business packages
                    businessPkgs.forEach(pkg => {
                        let selected = (pkg.name === preSelectPackage) ? 'selected' : '';
                        let priceText = parseFloat(pkg.price) > 0 ? ` (LKR ${pkg.price}/mo)` : ' (Free)';
                        packageSelect.innerHTML += `<option value="${pkg.name}" ${selected}>${pkg.name}${priceText} - Up to ${pkg.ad_capacity} Ads</option>`;
                    });
                } else {
                    bizNameGroup.style.display = 'none';
                    bizNameInput.required = false;
                    bgGroup.style.display = 'none';
                    profileGroup.style.display = 'block';
                    
                    // Populate personal packages
                    personalPkgs.forEach(pkg => {
                        let selected = (pkg.name === preSelectPackage) ? 'selected' : '';
                        let priceText = parseFloat(pkg.price) > 0 ? ` (LKR ${pkg.price})` : ' (Free/ad)';
                        packageSelect.innerHTML += `<option value="${pkg.name}" ${selected}>${pkg.name}${priceText} - ${pkg.ad_capacity} Ad Capacity</option>`;
                    });
                }
            }
            // Initialize on load
            window.onload = toggleAccountFields;
            </script>

            <button type="submit" class="btn-primary btn-block">Register</button>
            
             <a href="google-login.php" class="btn-google">
                <svg width="20" height="20" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                    <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                    <path fill="none" d="M0 0h48v48H0z"/>
                </svg>
                <?php echo __('login_google'); ?>
            </a>

            <div class="form-footer">
                <p>Already have an account? <a href="login.php"><?php echo __('login'); ?></a></p>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

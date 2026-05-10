<?php
include 'includes/header.php';
include 'includes/db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo "<script>window.location.href='login.php';</script>";
    exit;
}

if (!isset($_GET['id'])) {
    echo "<script>window.location.href='profile.php';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$ad_id = intval($_GET['id']);

// Fetch ad strictly belonging to this user
$ad_query = $conn->query("SELECT * FROM ads WHERE id='$ad_id' AND user_id='$user_id'");
if ($ad_query->num_rows == 0) {
    echo "<script>alert('Ad not found or permission denied.'); window.location.href='profile.php';</script>";
    exit;
}

$ad = $ad_query->fetch_assoc();
$category = $ad['category'];
$details = json_decode($ad['details'], true) ?? [];
$existing_images = json_decode($ad['images'], true) ?? [];

// Function to handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_ad'])) {
    
    $sub_category = isset($_POST['sub_category']) ? $conn->real_escape_string($_POST['sub_category']) : null;
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $price = empty($_POST['price']) ? 0 : $_POST['price'];
    $district = $_POST['district'];
    $city = $_POST['city'];
    
    // Details JSON
    $new_details = [];
    foreach ($_POST as $key => $value) {
        if (!in_array($key, ['update_ad', 'sub_category', 'title', 'description', 'price', 'district', 'city'])) {
            $new_details[$key] = $value;
        }
    }
    $details_json = json_encode($new_details);

    // Image Upload Logic (Overwrite if new files provided)
    $images_json = $ad['images']; // default keep old
    $new_images_uploaded = false;
    $new_images = [];
    
    if (isset($_FILES['images'])) {
        $files = $_FILES['images'];
        $count = count($files['name']);
        
        $target_dir = "assets/img/ads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] == 0) {
                $new_images_uploaded = true;
                $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $new_name = uniqid() . "_$i." . $ext;
                    if (move_uploaded_file($files['tmp_name'][$i], $target_dir . $new_name)) {
                        $new_images[] = $new_name;
                    }
                }
            }
        }
        
        if ($new_images_uploaded && count($new_images) > 0) {
            $images_json = json_encode($new_images);
            // Delete old image files from server to save space
            foreach($existing_images as $old_img) {
                $old_path = "assets/img/ads/" . $old_img;
                if(file_exists($old_path)) @unlink($old_path);
            }
        }
    }

    $sub_cat_val = ($sub_category !== null && $sub_category !== '') ? "'$sub_category'" : "NULL";
    
    $sql = "UPDATE ads SET 
            sub_category = $sub_cat_val,
            title = '$title',
            description = '$description',
            price = '$price',
            district = '$district',
            city = '$city',
            images = '$images_json',
            details = '$details_json'
            WHERE id = '$ad_id' AND user_id = '$user_id'";

    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Ad updated successfully!'); window.location.href='ad-details.php?id=$ad_id';</script>";
        exit;
    } else {
        echo "Error: " . $conn->error;
    }
}
?>

<div class="container" style="padding: 40px 0;">
    <div class="auth-container glass" style="max-width: 800px; margin: 0 auto;">
        <div class="auth-header">
            <h2>Edit Ad: <span style="color:var(--primary-color)"><?php echo htmlspecialchars($ad['title']); ?></span></h2>
            <a href="profile.php" style="font-size:0.9rem; color:#666;">&larr; Back to Profile</a>
        </div>

        <form action="" method="POST" enctype="multipart/form-data">
            
            <h4 style="margin-bottom:15px; border-bottom:1px solid #eee; padding-bottom:5px;">Common Details</h4>
            
            <?php 
            $cat_id = isset($categories[$category]['id']) ? $categories[$category]['id'] : 0;
            $sub_cats = get_subcategories($cat_id);
            if (!empty($sub_cats)): 
            ?>
            <div class="form-group" style="background:#f9f9f9; padding:15px; border-radius:8px; border:1px solid #e2e8f0; margin-bottom:20px;">
                <label style="color:#0f172a; font-weight:600;"><i class="fas fa-sitemap" style="color:#3b82f6;"></i> Sub Category *</label>
                <select name="sub_category" id="sub-category" class="form-control" required style="border-color:#cbd5e1; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                    <option value="">-- Select Sub Category --</option>
                    <?php foreach($sub_cats as $sub): ?>
                        <option value="<?php echo htmlspecialchars($sub['slug']); ?>" <?php if($ad['sub_category'] == $sub['slug']) echo 'selected'; ?>><?php echo htmlspecialchars($sub['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label>Ad Title *</label>
                <div style="display:flex; gap:10px;">
                    <input type="text" id="ad-title" name="title" class="form-control" value="<?php echo htmlspecialchars($ad['title']); ?>" required style="flex:1;">
                    <?php if (in_array($category, ['vehicle', 'motorbike', 'motorcycle'])): ?>
                        <button type="button" class="btn-primary" id="btn-auto-title" style="padding: 10px 15px; border-radius: 5px; white-space:nowrap;"><i class="fas fa-magic"></i> Auto Gen</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label>Description *</label>
                <textarea name="description" class="form-control" rows="5" required><?php echo htmlspecialchars($ad['description']); ?></textarea>
            </div>

            <div class="form-group">
                <label>Price (LKR)</label>
                <div style="display:flex; gap:10px; align-items:center;">
                    <?php $isNeg = ($ad['price'] == 0 || (isset($details['negotiable']) && $details['negotiable'])); ?>
                    <input type="number" id="ad-price" name="price" class="form-control" value="<?php echo $isNeg ? '' : htmlspecialchars($ad['price']); ?>" style="flex:2;" placeholder="Leave empty if Negotiable" <?php echo $isNeg ? 'disabled' : ''; ?>>
                    <label style="display:flex; align-items:center; gap:5px; white-space:nowrap; cursor:pointer; color:#475569; font-weight:bold;">
                        <input type="checkbox" name="negotiable" id="price-negotiable" value="1" <?php echo $isNeg ? 'checked' : ''; ?>> Negotiable
                    </label>
                    <?php if ($category == 'land'): ?>
                        <select name="pricing_unit" id="pricing-unit" class="form-control" required style="flex:1;">
                            <option value="">Select Unit</option>
                        </select>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Dynamic Fields based on Category -->
            <?php if (in_array($category, ['vehicle', 'motorbike', 'motorcycle'])): ?>
                <h4 style="margin:20px 0 15px; border-bottom:1px solid #eee; padding-bottom:5px;"><?php echo in_array($category, ['motorbike','motorcycle']) ? 'Motorbike' : 'Vehicle'; ?> Details</h4>
                <div style="display:flex; gap:20px;">
                    <div class="form-group" style="flex:1;">
                        <label>Make</label>
                        <select name="brand" id="car-brand" class="form-control" required><option value="">Select Brand</option></select>
                        <input type="text" id="brand-custom" class="form-control" style="display:none; margin-top:8px;" placeholder="Type brand name...">
                    </div>
                    <div class="form-group" style="flex:1;">
                        <label>Model</label>
                        <select name="model" id="car-model" class="form-control" required disabled><option value="">Select Model</option></select>
                        <input type="text" id="model-custom" class="form-control" style="display:none; margin-top:8px;" placeholder="Type model name...">
                    </div>
                </div>
                <div style="display:flex; gap:20px;">
                    <div class="form-group" style="flex:1;"><label>Year</label><input type="number" id="car-year" name="year" class="form-control" value="<?php echo htmlspecialchars($details['year'] ?? ''); ?>"></div>
                    <div class="form-group" style="flex:1;"><label>Mileage (km)</label><input type="number" name="mileage" class="form-control" value="<?php echo htmlspecialchars($details['mileage'] ?? ''); ?>"></div>
                </div>
                <?php if ($category === 'vehicle'): ?>
                <div style="display:flex; gap:20px;">
                    <div class="form-group" style="flex:1;"><label>Engine Capacity (cc)</label><input type="number" name="engine_capacity" class="form-control" value="<?php echo htmlspecialchars($details['engine_capacity'] ?? ''); ?>"></div>
                    <div class="form-group" style="flex:1;">
                        <label>Transmission</label>
                        <select name="transmission" class="form-control">
                            <option value="">Select</option>
                            <option value="Automatic" <?php echo (isset($details['transmission']) && $details['transmission']=='Automatic') ? 'selected' : ''; ?>>Automatic</option>
                            <option value="Manual" <?php echo (isset($details['transmission']) && $details['transmission']=='Manual') ? 'selected' : ''; ?>>Manual</option>
                            <option value="Tiptronic" <?php echo (isset($details['transmission']) && $details['transmission']=='Tiptronic') ? 'selected' : ''; ?>>Tiptronic</option>
                            <option value="CVT" <?php echo (isset($details['transmission']) && $details['transmission']=='CVT') ? 'selected' : ''; ?>>CVT</option>
                        </select>
                    </div>
                </div>
                <?php endif; ?>
                <div class="form-group" style="margin-top:10px;"><label>Fuel Type *</label><select name="fuel_type" id="fuel-type" class="form-control" required><option value="">Select Fuel Type</option></select></div>
            
            <?php elseif (in_array($category, ['land', 'house', 'rent', 'commercial'])): ?>
                <h4 style="margin:20px 0 15px; border-bottom:1px solid #eee; padding-bottom:5px;">Property Details</h4>
                <div style="display:flex; gap:20px;">
                    <div class="form-group" style="flex:1;">
                        <label>Land Size</label><input type="number" step="any" name="size" class="form-control" value="<?php echo htmlspecialchars($details['size'] ?? ''); ?>">
                    </div>
                </div>
                <?php if ($category != 'land'): ?>
                    <div style="display:flex; gap:20px;">
                        <div class="form-group" style="flex:1;"><label>Bedrooms</label><input type="number" name="bedrooms" class="form-control" value="<?php echo htmlspecialchars($details['bedrooms'] ?? ''); ?>"></div>
                        <div class="form-group" style="flex:1;"><label>Bathrooms</label><input type="number" name="bathrooms" class="form-control" value="<?php echo htmlspecialchars($details['bathrooms'] ?? ''); ?>"></div>
                        <div class="form-group" style="flex:1;"><label>Square Feet</label><input type="number" name="sqft" class="form-control" value="<?php echo htmlspecialchars($details['sqft'] ?? ''); ?>"></div>
                    </div>
                    <div class="form-group" style="margin-top:10px;">
                        <label>Additional Features</label>
                        <div class="checkbox-group" id="house-features-container" style="display:flex; flex-wrap:wrap; gap:15px; margin-top:5px;">
                            <!-- Checkboxes via JS -->
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif ($category == 'electronic'): ?>
                <h4 style="margin:20px 0 15px; border-bottom:1px solid #eee; padding-bottom:5px;">Device Details</h4>
                <div class="form-group"><label>Brand</label><input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($details['brand'] ?? ''); ?>"></div>
                <div class="form-group"><label>Model</label><input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($details['model'] ?? ''); ?>"></div>
            <?php endif; ?>

            <h4 style="margin:20px 0 15px; border-bottom:1px solid #eee; padding-bottom:5px;">Location & Images</h4>
            
            <div style="display:flex; gap:20px;">
                <div class="form-group" style="flex:1;">
                    <label>District *</label>
                    <select name="district" id="district" class="form-control" required>
                         <option value="">-- Select District --</option>
                    </select>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>City *</label>
                    <select name="city" id="city" class="form-control" required disabled>
                        <option value="">-- Select City --</option>
                    </select>
                </div>
            </div>

            <div class="form-group" style="background:#f8fafc; padding:20px; border-radius:10px; border:1px solid #e2e8f0;">
                <label style="font-weight:bold; color:#1e293b; font-size:1.1rem; border-bottom:2px solid #cbd5e1; padding-bottom:5px; margin-bottom:15px; display:block;">
                    <i class="fas fa-camera"></i> Photos (Up to 5)
                </label>
                
                <?php if(!empty($existing_images)): ?>
                <div style="margin-bottom:15px; display:flex; gap:10px; flex-wrap:wrap;">
                    <?php foreach($existing_images as $img): ?>
                        <div style="width:60px; height:60px; overflow:hidden; border-radius:5px; border:1px solid #ccc;">
                            <img src="assets/img/ads/<?php echo htmlspecialchars($img); ?>" style="width:100%; height:100%; object-fit:cover;">
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <div style="background:#fff3cd; color:#856404; padding:10px; border-radius:5px; margin-bottom:15px; font-size:0.9rem;">
                    <strong>Note:</strong> Leave the slots empty to keep your existing photos. Uploading new photos will completely overwrite the existing ones.
                </div>

                <div style="display:flex; flex-direction:column; gap:10px;">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <span style="font-weight:bold; width:20px;">1.</span>
                        <input type="file" name="images[]" class="form-control" accept="image/*" style="padding:8px;">
                        <span style="color:#0ea5e9; font-size:0.85rem; font-weight:bold;">(Cover Photo)</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;"><span style="font-weight:bold; width:20px;">2.</span><input type="file" name="images[]" class="form-control" accept="image/*" style="padding:8px;"></div>
                    <div style="display:flex; align-items:center; gap:10px;"><span style="font-weight:bold; width:20px;">3.</span><input type="file" name="images[]" class="form-control" accept="image/*" style="padding:8px;"></div>
                    <div style="display:flex; align-items:center; gap:10px;"><span style="font-weight:bold; width:20px;">4.</span><input type="file" name="images[]" class="form-control" accept="image/*" style="padding:8px;"></div>
                    <div style="display:flex; align-items:center; gap:10px;"><span style="font-weight:bold; width:20px;">5.</span><input type="file" name="images[]" class="form-control" accept="image/*" style="padding:8px;"></div>
                </div>
            </div>

            <button type="submit" name="update_ad" class="btn-primary btn-block" style="margin-top:20px;">Update Ad</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script src="assets/js/dynamic-forms.js"></script>
<script>
(async function() {
    const pageCategory = "<?php echo $category; ?>";
    const isMoto = (pageCategory === 'motorbike' || pageCategory === 'motorcycle');

    // Existing values from PHP
    const currentDistrict = "<?php echo htmlspecialchars($ad['district']); ?>";
    const currentCity = "<?php echo htmlspecialchars($ad['city']); ?>";
    const currentBrand = "<?php echo htmlspecialchars($details['brand'] ?? ''); ?>";
    const currentModel = "<?php echo htmlspecialchars($details['model'] ?? ''); ?>";
    const currentFuel = "<?php echo htmlspecialchars($details['fuel_type'] ?? ''); ?>";
    const currentUnit = "<?php echo htmlspecialchars($details['pricing_unit'] ?? ''); ?>";
    const currentFeatures = <?php echo isset($details['house_features']) ? json_encode($details['house_features']) : '[]'; ?>;

    // Elements
    const dSel = document.getElementById('district'), 
          cSel = document.getElementById('city');
    const bSel = document.getElementById('car-brand'),
          bCustom = document.getElementById('brand-custom'),
          mSel = document.getElementById('car-model'),
          mCustom = document.getElementById('model-custom'),
          fSel = document.getElementById('fuel-type');
    const puSel = document.getElementById('pricing-unit');
    const funcCont = document.getElementById('house-features-container');
    const subCatSel = document.getElementById('sub-category');

    // 1. Locations
    if(dSel && cSel) {
        await loadLocationData();
        populateSelect(dSel, Object.keys(locationData).sort(), "-- Select District --", currentDistrict);

        if (currentDistrict && locationData[currentDistrict]) {
            populateSelect(cSel, locationData[currentDistrict], "-- Select City --", currentCity);
            cSel.disabled = false;
        }

        dSel.addEventListener('change', function() {
            let d = this.value;
            cSel.innerHTML = '<option value="">-- Select City --</option>';
            if (d && locationData[d]) {
                populateSelect(cSel, locationData[d], "-- Select City --");
                cSel.disabled = false;
            } else { cSel.disabled = true; }
        });
    }

    // 2. Vehicles / Motorbikes
    if(bSel && mSel && fSel) {
        async function updateBrandModels(resetValues = false) {
            let motoMode = isMoto;
            if (subCatSel) {
                const sc = subCatSel.value;
                if (sc === 'motor-bike' || sc === 'scooter' || sc === 'electric-bike' || sc === 'electric-scooter') {
                    motoMode = true;
                }
            }

            let vehicleData;
            if (motoMode) {
                await loadMotoData();
                vehicleData = motoData;
            } else {
                await loadCarData();
                vehicleData = carData;
            }
            
            let brands = Object.keys(vehicleData).sort();
            populateSelectWithCustom(bSel, brands, "-- Select Brand --", bCustom, resetValues ? "" : currentBrand);
            
            if (!resetValues && currentBrand && vehicleData[currentBrand]) {
                populateSelectWithCustom(mSel, vehicleData[currentBrand].sort(), "-- Select Model --", mCustom, currentModel);
                mSel.disabled = false;
            } else if (resetValues) {
                mSel.innerHTML = '<option value="">-- Select Model --</option>';
                mSel.disabled = true;
                mCustom.style.display = 'none'; mCustom.name = ''; mCustom.value = '';
            }

            bSel.onchange = function() {
                let b = this.value;
                mSel.innerHTML = '<option value="">-- Select Model --</option>';
                mCustom.style.display = 'none'; mCustom.name = ''; mCustom.value = '';
                if(b && vehicleData[b]) {
                    mSel.name = 'model';
                    populateSelectWithCustom(mSel, vehicleData[b].sort(), "-- Select Model --", mCustom);
                    mSel.disabled = false;
                } else { mSel.disabled = true; }
            };
        }

        populateSelect(fSel, fuelTypes, "-- Select Fuel Type --", currentFuel);
        await updateBrandModels(false);

        if (subCatSel) {
            subCatSel.addEventListener('change', function() {
                updateBrandModels(true);
            });
        }
    }

    // 3. Properties
    if(puSel) populateSelect(puSel, landPricingUnits, "-- Select Unit --", currentUnit);
    if(funcCont) {
        houseFeatures.forEach(f => {
            const isChecked = currentFeatures.includes(f) ? "checked" : "";
            funcCont.innerHTML += `<label style="display:flex; gap:5px; align-items:center; cursor:pointer;"><input type="checkbox" name="house_features[]" value="${f}" ${isChecked}> ${f}</label>`;
        });
    }

    // Negotiable logic
    const priceCb = document.getElementById('price-negotiable');
    const priceEl = document.getElementById('ad-price');
    if (priceCb && priceEl) {
        priceCb.addEventListener('change', function() {
            if (this.checked) {
                priceEl.value = '';
                priceEl.disabled = true;
            } else {
                priceEl.disabled = false;
            }
        });
        priceEl.addEventListener('input', function() {
            if (this.value === '') priceCb.checked = true;
            else priceCb.checked = false;
        });
    }

    // Auto title logic
    const titleBtn = document.getElementById('btn-auto-title');
    if (titleBtn) {
        titleBtn.addEventListener('click', function() {
            const yr = document.getElementById('car-year') ? document.getElementById('car-year').value : '';
            const br = getSelectOrCustomValue(bSel, bCustom);
            const md = getSelectOrCustomValue(mSel, mCustom);
            let parts = [];
            if (br && br !== '') parts.push(br);
            if (md && md !== '') parts.push(md);
            if (yr && yr !== '') parts.push(yr);
            
            if (parts.length > 0) {
                document.getElementById('ad-title').value = parts.join(' ');
            } else {
                alert("Please select Brand and Model first.");
            }
        });
    }
})();
</script>



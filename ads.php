<?php include 'includes/header.php'; ?>
<?php include 'includes/db.php'; ?>

<?php
$category = isset($_GET['category']) ? $_GET['category'] : '';
$sub_category = isset($_GET['sub_category']) ? $_GET['sub_category'] : '';
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$district = isset($_GET['district']) ? $conn->real_escape_string($_GET['district']) : '';
$city = isset($_GET['city']) ? $conn->real_escape_string($_GET['city']) : '';
$brand = isset($_GET['brand']) ? $conn->real_escape_string($_GET['brand']) : '';
$model = isset($_GET['model']) ? $conn->real_escape_string($_GET['model']) : '';
$min_price = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? intval($_GET['min_price']) : null;
$max_price = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? intval($_GET['max_price']) : null;

$where_clauses = ["status='active'"];
if ($category) $where_clauses[] = "category='$category'";
if ($sub_category) $where_clauses[] = "sub_category='$sub_category'";
if ($search) $where_clauses[] = "(title LIKE '%$search%' OR description LIKE '%$search%')";
if ($district) $where_clauses[] = "district='$district'";
if ($city) $where_clauses[] = "city='$city'";
if ($brand) $where_clauses[] = "JSON_EXTRACT(details, '$.brand') = '\"$brand\"'";
if ($model) $where_clauses[] = "JSON_EXTRACT(details, '$.model') = '\"$model\"'";
if ($min_price !== null) $where_clauses[] = "price >= $min_price";
if ($max_price !== null) $where_clauses[] = "price <= $max_price";

$where_sql = implode(' AND ', $where_clauses);
$sql = "SELECT * FROM ads WHERE $where_sql ORDER BY is_boosted DESC, created_at DESC";
$result = $conn->query($sql);
?>

<style>
.filter-pill {
    padding: 8px 18px;
    border-radius: 20px;
    background: #f1f5f9;
    color: #475569;
    font-size: 0.95rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s;
    display: inline-block;
    border: 1px solid transparent;
}
.filter-pill:hover { background: #e2e8f0; color: #1e293b; }
.filter-pill.active { background: var(--primary-color, #0ea5e9); color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.15); }

.sub-filter-pill {
    padding: 6px 16px;
    border-radius: 16px;
    border: 1px solid #cbd5e1;
    background: white;
    color: #64748b;
    font-size: 0.85rem;
    text-decoration: none;
    transition: all 0.2s;
    display: inline-block;
}
.sub-filter-pill:hover { border-color: #94a3b8; color: #334155; }
.sub-filter-pill.active { background: #475569; color: white; border-color: #475569; }

/* Hide scrollbar for clean look on mobile */
.horizontal-scroll-bar::-webkit-scrollbar { display: none; }
.horizontal-scroll-bar { -ms-overflow-style: none; scrollbar-width: none; }
</style>

<!-- Main Categories Filter Bar -->
<div class="horizontal-scroll-bar bg-white shadow-sm" style="border-bottom: 1px solid #eee; padding: 12px 0; overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch;">
    <div class="container" style="display: flex; gap: 10px; align-items: center;">
        <a href="ads.php" class="filter-pill <?php echo !$category ? 'active' : ''; ?>">All Ads</a>
        <?php
        foreach ($categories as $slug => $cat) {
            $activeClass = ($category == $slug) ? 'active' : '';
            echo '<a href="ads.php?category='.$slug.'" class="filter-pill '.$activeClass.'"><i class="fas '.$cat['icon'].'" style="margin-right: 5px;"></i>'.$cat['name'].'</a>';
        }
        ?>
    </div>
</div>

<?php 
// Sub-Category Context Bar (Only show if a parent category is selected)
if ($category) {
    $cat_id = $categories[$category]['id'] ?? 0;
    $subs = get_subcategories($cat_id);
    if (!empty($subs)) {
        ?>
        <div class="horizontal-scroll-bar" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 10px 0; overflow-x: auto; white-space: nowrap; -webkit-overflow-scrolling: touch;">
            <div class="container" style="display: flex; gap: 8px; align-items: center;">
                <a href="ads.php?category=<?php echo $category; ?>" class="sub-filter-pill <?php echo !$sub_category ? 'active' : ''; ?>">All in <?php echo get_category_name($category); ?></a>
                
                <?php foreach($subs as $sub) { 
                    $activeClass = ($sub_category == $sub['slug']) ? 'active' : '';
                    echo '<a href="ads.php?category='.$category.'&sub_category='.$sub['slug'].'" class="sub-filter-pill '.$activeClass.'">'.htmlspecialchars($sub['name']).'</a>';
                } ?>
            </div>
        </div>
        <?php
    }
}
?>

<div class="container" style="padding: 40px 0;">
    <!-- Search & Filter Bar -->
    <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px;">
        <form action="ads.php" method="GET" style="display:flex; flex-wrap:wrap; gap:15px; align-items:flex-end;">
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">Search</label>
                <div style="display:flex; align-items:center; border:1px solid #cbd5e1; border-radius:5px; padding:8px 12px; background:#f8fafc;">
                    <i class="fas fa-search" style="color:#94a3b8; margin-right:10px;"></i>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="What are you looking for?" style="border:none; outline:none; background:transparent; width:100%; font-size:1rem;">
                </div>
            </div>
            <?php 
            $filter_subs = [];
            if ($category) {
                $cat_id = $categories[$category]['id'] ?? 0;
                $filter_subs = get_subcategories($cat_id);
            }
            if (!empty($filter_subs)): 
            ?>
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">Sub Category</label>
                <select name="sub_category" id="filter-sub-category" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:5px; outline:none; background:#fff;">
                    <option value="">All Sub Categories</option>
                    <?php foreach($filter_subs as $f_sub): ?>
                        <option value="<?php echo htmlspecialchars($f_sub['slug']); ?>" <?php if($sub_category == $f_sub['slug']) echo 'selected'; ?>><?php echo htmlspecialchars($f_sub['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php else: ?>
                <?php if($sub_category): ?><input type="hidden" name="sub_category" value="<?php echo $sub_category; ?>"><?php endif; ?>
            <?php endif; ?>
            
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">District</label>
                <select name="district" id="filter-district" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:5px; outline:none; background:#fff;">
                    <option value="">All Districts</option>
                </select>
            </div>

            <div style="flex: 1; min-width: 200px;">
                <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">City</label>
                <select name="city" id="filter-city" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:5px; outline:none; background:#fff;" disabled>
                    <option value="">All Cities</option>
                </select>
            </div>

            <?php if (in_array($category, ['vehicle', 'motorbike', 'motorcycle'])): ?>
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">Make</label>
                <select name="brand" id="filter-brand" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:5px; outline:none; background:#fff;">
                    <option value="">All Makes</option>
                </select>
            </div>
            <div style="flex: 1; min-width: 200px;">
                <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">Model</label>
                <select name="model" id="filter-model" style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:5px; outline:none; background:#fff;" disabled>
                    <option value="">All Models</option>
                </select>
            </div>
            <?php endif; ?>

            <div style="flex: 1; min-width: 200px; display:flex; gap:10px;">
                <div style="flex:1;">
                    <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">Min Price</label>
                    <input type="number" name="min_price" value="<?php echo htmlspecialchars($_GET['min_price'] ?? ''); ?>" style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px; outline:none; background:#fff;">
                </div>
                <div style="flex:1;">
                    <label style="font-size:0.9rem; font-weight:bold; color:#475569; margin-bottom:5px; display:block;">Max Price</label>
                    <input type="number" name="max_price" value="<?php echo htmlspecialchars($_GET['max_price'] ?? ''); ?>" style="width:100%; padding:9px; border:1px solid #cbd5e1; border-radius:5px; outline:none; background:#fff;">
                </div>
            </div>

            <?php if($category): ?><input type="hidden" name="category" value="<?php echo $category; ?>"><?php endif; ?>

            <button type="submit" class="btn-primary" style="padding: 10px 25px;"><i class="fas fa-filter"></i> Filter</button>
            <?php if($search || $district || $city || $brand || $model || isset($_GET['min_price']) || isset($_GET['max_price'])): ?>
                <a href="ads.php<?php echo $category ? '?category='.$category : ''; ?>" style="padding: 10px 15px; color:#64748b; text-decoration:none;"><i class="fas fa-times"></i> Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <h2 class="section-title">
        <?php 
        $title_prefix = "";
        if ($city) $title_prefix = $city . " - ";
        elseif ($district) $title_prefix = $district . " - ";

        if ($category) echo $title_prefix . ucfirst(get_category_name($category));
        elseif ($search) echo "Results for '$search'";
        else echo $title_prefix . "All Ads";
        ?>
    </h2>

    <div class="ad-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
        <?php
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $images = json_decode($row['images'], true);
                $cover = !empty($images) ? "assets/img/ads/" . $images[0] : "assets/img/no-image.jpg";
                
                echo '<a href="ad-details.php?id=' . $row['id'] . '" class="ad-card" style="text-decoration:none; color:inherit; border:1px solid #eee; border-radius:10px; overflow:hidden; display:block; transition:0.3s;">';
                echo '<div style="height:180px; background:#f5f5f5; overflow:hidden;">';
                echo '<img src="' . $cover . '" style="width:100%; height:100%; object-fit:cover;" onerror="this.src=\'assets/img/no-image.jpg\'">';
                echo '</div>';
                echo '<div style="padding:15px;">';
                echo '<h3 style="font-size:1.1rem; margin-bottom:5px;">' . htmlspecialchars($row['title']) . '</h3>';
                
                $details = json_decode($row['details'], true) ?? [];
                if ($row['price'] == 0 || (isset($details['negotiable']) && $details['negotiable'])) {
                    $priceStr = "Negotiable";
                } else {
                    $unitStr = !empty($details['pricing_unit']) ? ' <span style="font-size:0.85rem; color:#64748b; font-weight:normal;">('.htmlspecialchars($details['pricing_unit']).')</span>' : '';
                    $priceStr = 'LKR ' . number_format($row['price']) . $unitStr;
                }
                echo '<p style="color:#4f46e5; font-weight:bold; margin-bottom:5px;">' . $priceStr . '</p>';
                echo '<div style="color:#666; font-size:0.9rem; display:flex; justify-content:space-between;">';
                echo '<span><i class="fas fa-map-marker-alt"></i> ' . $row['city'] . '</span>';
                echo '<span><i class="fas fa-eye"></i> ' . number_format($row['view_count']) . '</span>';
                echo '</div>';
                echo '<p style="color:#888; font-size:0.8rem; margin-top:10px;">' . date('M d, Y', strtotime($row['created_at'])) . '</p>';
                echo '</div>';
                echo '</a>';
            }
        } else {
            echo '<p>No ads found.</p>';
        }
        ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script src="assets/js/dynamic-forms.js"></script>
<script>
(async function() {
    const fDist = document.getElementById('filter-district');
    const fCity = document.getElementById('filter-city');
    const fBrand = document.getElementById('filter-brand');
    const fModel = document.getElementById('filter-model');
    
    // Existing DB variables bound by PHP
    const currentDist = "<?php echo htmlspecialchars($district); ?>";
    const currentCity = "<?php echo htmlspecialchars($city); ?>";
    const currentBrand = "<?php echo htmlspecialchars($brand); ?>";
    const currentModel = "<?php echo htmlspecialchars($model); ?>";

    if (fDist && fCity) {
        await loadLocationData();
        let allDistricts = Object.keys(locationData).sort();

        populateSelect(fDist, allDistricts, "All Districts", currentDist);

        if (currentDist && locationData[currentDist]) {
            populateSelect(fCity, locationData[currentDist], "All Cities", currentCity);
            fCity.disabled = false;
        }

        fDist.addEventListener('change', function() {
            let selectedDist = this.value;
            fCity.innerHTML = '<option value="">All Cities</option>';
            if (selectedDist && locationData[selectedDist]) {
                populateSelect(fCity, locationData[selectedDist], "All Cities");
                fCity.disabled = false;
            } else {
                fCity.disabled = true;
            }
        });
    }

    if (fBrand && fModel) {
        const subCatSel = document.getElementById('filter-sub-category');
        
        async function updateFilterBrandModels(resetValues = false) {
            let isMoto = false;
            const pageCategory = "<?php echo $category; ?>";
            if (pageCategory === 'motorbike' || pageCategory === 'motorcycle') {
                isMoto = true;
            } else if (subCatSel) {
                const sc = subCatSel.value;
                if (sc === 'motor-bike' || sc === 'scooter' || sc === 'electric-bike' || sc === 'electric-scooter') {
                    isMoto = true;
                }
            }

            let vehicleData;
            if (isMoto) {
                await loadMotoData();
                vehicleData = motoData;
            } else {
                await loadCarData();
                vehicleData = carData;
            }
            
            let brands = Object.keys(vehicleData).sort();
            populateSelect(fBrand, brands, "All Makes", resetValues ? "" : currentBrand);

            if (!resetValues && currentBrand && vehicleData[currentBrand]) {
                populateSelect(fModel, vehicleData[currentBrand].sort(), "All Models", currentModel);
                fModel.disabled = false;
            } else if (resetValues) {
                fModel.innerHTML = '<option value="">All Models</option>';
                fModel.disabled = true;
            }

            fBrand.onchange = function() {
                let selectedBrand = this.value;
                fModel.innerHTML = '<option value="">All Models</option>';
                if (selectedBrand && vehicleData[selectedBrand]) {
                    populateSelect(fModel, vehicleData[selectedBrand].sort(), "All Models");
                    fModel.disabled = false;
                } else {
                    fModel.disabled = true;
                }
            };
        }

        await updateFilterBrandModels(false);

        if (subCatSel) {
            subCatSel.addEventListener('change', function() {
                updateFilterBrandModels(true);
            });
        }
    }
})();
</script>

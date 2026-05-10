<?php include 'includes/header.php'; ?>

<?php
$messages = [];
$errors = [];

// Handle Subcategory Addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_sub_category'])) {
    $cat_id = intval($_POST['category_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $order = intval($_POST['order_num']);
    
    // Check if slug exists
    $check = $conn->query("SELECT id FROM sub_categories WHERE slug='$slug'");
    if ($check->num_rows > 0) {
        $slug = $slug . "-" . time();
    }
    
    $sql = "INSERT INTO sub_categories (category_id, name, slug, order_num) VALUES ('$cat_id', '$name', '$slug', '$order')";
    if ($conn->query($sql) === TRUE) {
        $messages[] = "Subcategory '$name' added successfully.";
    } else {
        $errors[] = "Error adding subcategory: " . $conn->error;
    }
}

// Handle Category Addition
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $icon = $conn->real_escape_string($_POST['icon']);
    $order = intval($_POST['order_num']);
    
    // Check if slug exists
    $check = $conn->query("SELECT id FROM categories WHERE slug='$slug'");
    if ($check->num_rows > 0) {
        $slug = $slug . "-" . time();
    }
    
    $sql = "INSERT INTO categories (name, slug, icon, order_num) VALUES ('$name', '$slug', '$icon', '$order')";
    if ($conn->query($sql) === TRUE) {
        $messages[] = "Category '$name' added successfully.";
    } else {
        $errors[] = "Error adding category: " . $conn->error;
    }
}

// Handle Category Deletion
if (isset($_GET['delete_cat'])) {
    $del_id = intval($_GET['delete_cat']);
    $conn->query("DELETE FROM categories WHERE id=$del_id");
    $messages[] = "Category deleted.";
}

// Handle Subcategory Deletion
if (isset($_GET['delete_sub'])) {
    $del_id = intval($_GET['delete_sub']);
    $conn->query("DELETE FROM sub_categories WHERE id=$del_id");
    $messages[] = "Subcategory deleted.";
}

$categories_result = $conn->query("SELECT * FROM categories ORDER BY order_num ASC, name ASC");
?>

<div class="header">
    <h2>Manage Categories and Subcategories</h2>
</div>

<?php if(!empty($messages)) { foreach($messages as $msg) { echo "<div style='color:#10b981; margin-bottom: 20px; font-weight: bold;'>$msg</div>"; } } ?>
<?php if(!empty($errors)) { foreach($errors as $err) { echo "<div style='color:#e11d48; margin-bottom: 20px; font-weight: bold;'>$err</div>"; } } ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
    <!-- Add Main Category Form -->
    <div class="card">
        <h3>Add Main Category</h3>
        <form method="POST" action="" style="margin-top: 15px;">
            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px;">Category Name</label>
                <input type="text" name="name" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px;">FontAwesome Icon Class (e.g. fa-car)</label>
                <input type="text" name="icon" value="fa-tags" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px;">Order Number</label>
                <input type="number" name="order_num" value="0" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
            </div>
            <button type="submit" name="add_category" class="btn-primary" style="padding:10px 20px;">Add Category</button>
        </form>
    </div>

    <!-- Add Subcategory Form -->
    <div class="card">
        <h3>Add Subcategory</h3>
        <form method="POST" action="" style="margin-top: 15px;">
            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px;">Parent Category</label>
                <select name="category_id" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
                    <option value="">Select Category</option>
                    <?php 
                    $cat_opts = $conn->query("SELECT * FROM categories ORDER BY name ASC");
                    while($co = $cat_opts->fetch_assoc()): 
                    ?>
                        <option value="<?php echo $co['id']; ?>"><?php echo htmlspecialchars($co['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px;">Subcategory Name</label>
                <input type="text" name="name" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
            </div>
            <div style="margin-bottom: 15px;">
                <label style="display:block; margin-bottom:5px;">Order Number</label>
                <input type="number" name="order_num" value="0" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px;">
            </div>
            <button type="submit" name="add_sub_category" class="btn-primary" style="padding:10px 20px; background:#10b981;">Add Subcategory</button>
        </form>
    </div>
</div>

<!-- List of Categories and Subcategories -->
<div class="card">
    <h3>Existing Categories</h3>
    <table style="width: 100%; margin-top: 15px;">
        <thead>
            <tr>
                <th>Icon</th>
                <th>Category Name</th>
                <th>Subcategories</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($categories_result->num_rows > 0) {
                while($row = $categories_result->fetch_assoc()) {
                    $cat_id = $row['id'];
                    $subs_result = $conn->query("SELECT * FROM sub_categories WHERE category_id=$cat_id ORDER BY order_num ASC, name ASC");
                    $subs = [];
                    while($sub = $subs_result->fetch_assoc()) {
                        $subs[] = $sub;
                    }
                    ?>
                    <tr>
                        <td><i class="fas <?php echo htmlspecialchars($row['icon']); ?>"></i></td>
                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong> (Order: <?php echo $row['order_num']; ?>)</td>
                        <td>
                            <?php if(empty($subs)): ?>
                                <span style="color:#999; font-size:0.85rem;">None</span>
                            <?php else: ?>
                                <ul style="list-style-type:none; padding:0; margin:0;">
                                    <?php foreach($subs as $sub): ?>
                                    <li style="margin-bottom:5px; padding-bottom:5px; border-bottom:1px solid #f1f5f9; display:flex; justify-content:space-between; align-items:center;">
                                        <span><?php echo htmlspecialchars($sub['name']); ?></span>
                                        <a href="?delete_sub=<?php echo $sub['id']; ?>" class="btn-danger" style="padding: 2px 6px; font-size:0.7rem;" onclick="return confirm('Delete subcategory?');">Del</a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td style="vertical-align:top;">
                            <a href="?delete_cat=<?php echo $row['id']; ?>" class="btn-danger" onclick="return confirm('Are you sure? This will delete all attached subcategories too.');">Delete</a>
                        </td>
                    </tr>
                    <?php
                }
            } else {
                echo "<tr><td colspan='4'>No categories found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>

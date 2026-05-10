<?php include 'includes/header.php'; ?>

<?php
$messages = [];
$errors = [];

// Handle form submission to update packages
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_package'])) {
    $id = intval($_POST['package_id']);
    $price = floatval($_POST['price']);
    $ad_capacity = intval($_POST['ad_capacity']);
    $pros = $conn->real_escape_string($_POST['pros']);
    
    $update_query = "UPDATE subscription_packages SET price = '$price', ad_capacity = '$ad_capacity', pros = '$pros' WHERE id = $id";
    if ($conn->query($update_query) === TRUE) {
        $messages[] = "Package successfully updated.";
    } else {
        $errors[] = "Error updating package: " . $conn->error;
    }
}

// Fetch all packages
$packages_result = $conn->query("SELECT * FROM subscription_packages ORDER BY id ASC");
?>

<div class="header">
    <h2>Manage Subscription Packages</h2>
</div>

<?php if(!empty($messages)) { foreach($messages as $msg) { echo "<div style='color:green; margin-bottom: 20px; font-weight: bold;'>$msg</div>"; } } ?>
<?php if(!empty($errors)) { foreach($errors as $err) { echo "<div style='color:red; margin-bottom: 20px; font-weight: bold;'>$err</div>"; } } ?>

<div class="card" style="margin-bottom: 30px;">
    <h3>Active Packages</h3>
    <table style="width: 100%; margin-top: 15px;">
        <thead>
            <tr>
                <th>Package Name</th>
                <th>Type</th>
                <th>Price (LKR)</th>
                <th>Ad Capacity</th>
                <th>Pros / Features</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($packages_result->num_rows > 0) {
                while($row = $packages_result->fetch_assoc()) {
                    ?>
                    <tr>
                        <form method="POST" action="">
                            <input type="hidden" name="package_id" value="<?php echo $row['id']; ?>">
                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                            <td><?php echo ucfirst($row['type']); ?></td>
                            <td><input type="number" step="0.01" name="price" value="<?php echo $row['price']; ?>" style="width: 80px; padding: 5px;"></td>
                            <td><input type="number" name="ad_capacity" value="<?php echo $row['ad_capacity']; ?>" style="width: 80px; padding: 5px;"></td>
                            <td><textarea name="pros" rows="2" style="width: 100%; padding: 5px;"><?php echo htmlspecialchars($row['pros']); ?></textarea></td>
                            <td>
                                <button type="submit" name="update_package" class="btn-primary" style="padding: 6px 12px; font-size: 0.85rem;"><i class="fas fa-save"></i> Save</button>
                            </td>
                        </form>
                    </tr>
                    <?php
                }
            } else {
                echo "<tr><td colspan='6'>No packages found.</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>

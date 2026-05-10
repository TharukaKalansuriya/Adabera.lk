<?php include 'includes/header.php'; ?>

<?php
// Get Counts
$user_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role='user'")->fetch_assoc()['count'];
$ad_count = $conn->query("SELECT COUNT(*) as count FROM ads")->fetch_assoc()['count'];
$pending_ads = $conn->query("SELECT COUNT(*) as count FROM ads WHERE status='pending'")->fetch_assoc()['count'];
?>

<div class="header">
    <h2>Dashboard</h2>
    <div class="user-info">
        Welcome, <?php echo $_SESSION['user_name']; ?>
    </div>
</div>

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
    <div class="card" style="border-left: 4px solid #4f46e5;">
        <h3 style="color: #6b7280; font-size: 0.9rem;">Total Users</h3>
        <p style="font-size: 2rem; font-weight: bold; margin-top: 5px;"><?php echo $user_count; ?></p>
    </div>
    <div class="card" style="border-left: 4px solid #10b981;">
        <h3 style="color: #6b7280; font-size: 0.9rem;">Total Ads</h3>
        <p style="font-size: 2rem; font-weight: bold; margin-top: 5px;"><?php echo $ad_count; ?></p>
    </div>
    <div class="card" style="border-left: 4px solid #f59e0b;">
        <h3 style="color: #6b7280; font-size: 0.9rem;">Pending Reviews</h3>
        <p style="font-size: 2rem; font-weight: bold; margin-top: 5px;"><?php echo $pending_ads; ?></p>
    </div>
</div>

<div class="card" style="margin-top: 30px;">
    <h3>Recent Ads</h3>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Price</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT * FROM ads ORDER BY created_at DESC LIMIT 5";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $status_color = $row['status'] == 'active' ? 'green' : ($row['status'] == 'banned' ? 'red' : 'orange');
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                    echo "<td>" . ucfirst($row['category']) . "</td>";
                    echo "<td>LKR " . number_format($row['price']) . "</td>";
                    echo "<td style='color:$status_color; font-weight:bold;'>" . ucfirst($row['status']) . "</td>";
                    echo "<td>" . date('M d, Y', strtotime($row['created_at'])) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5'>No ads found</td></tr>";
            }
            ?>
        </tbody>
    </table>
</div>

<?php include 'includes/footer.php'; ?>

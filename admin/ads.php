<?php include 'includes/header.php'; ?>

<?php
// Handle Status Change
if (isset($_GET['id']) && isset($_GET['status'])) {
    $id = $_GET['id'];
    $status = $_GET['status'];
    $stmt = $conn->prepare("UPDATE ads SET status=? WHERE id=?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    echo "<script>window.location.href='ads.php';</script>";
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM ads WHERE id='$id'");
    echo "<script>window.location.href='ads.php';</script>";
}

// Filter and Search Logic
$cat_filter = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : '';
$search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$status_filter = isset($_GET['status_filter']) ? $conn->real_escape_string($_GET['status_filter']) : '';

$where_clauses = [];
if ($cat_filter) {
    $where_clauses[] = "ads.category = '$cat_filter'";
}
if ($search_query) {
    $where_clauses[] = "(ads.title LIKE '%$search_query%' OR ads.description LIKE '%$search_query%' OR users.full_name LIKE '%$search_query%')";
}
if ($status_filter) {
    $where_clauses[] = "ads.status = '$status_filter'";
}

$where_clause = !empty($where_clauses) ? " WHERE " . implode(" AND ", $where_clauses) : "";

// Status counts
$count_all = $conn->query("SELECT COUNT(*) as c FROM ads")->fetch_assoc()['c'];
$count_pending = $conn->query("SELECT COUNT(*) as c FROM ads WHERE status='pending'")->fetch_assoc()['c'];
$count_active = $conn->query("SELECT COUNT(*) as c FROM ads WHERE status='active'")->fetch_assoc()['c'];
$count_banned = $conn->query("SELECT COUNT(*) as c FROM ads WHERE status='banned'")->fetch_assoc()['c'];
$count_declined = $conn->query("SELECT COUNT(*) as c FROM ads WHERE status='declined'")->fetch_assoc()['c'];
$count_expired = $conn->query("SELECT COUNT(*) as c FROM ads WHERE status='expired'")->fetch_assoc()['c'];
$count_trash = $conn->query("SELECT COUNT(*) as c FROM ads WHERE status='trash'")->fetch_assoc()['c'];

// Dynamic categories from DB
$cat_options = $conn->query("SELECT * FROM categories ORDER BY order_num ASC, name ASC");
$db_categories = [];
while ($c = $cat_options->fetch_assoc()) {
    $db_categories[] = $c;
}
?>

<div class="header">
    <h2><i class="fas fa-ad" style="color:var(--primary-color); margin-right:8px;"></i> Ad Management</h2>
</div>

<!-- Status Tabs -->
<div class="admin-tabs">
    <a href="ads.php?<?php echo http_build_query(array_diff_key($_GET, ['status_filter'=>''])); ?>" class="admin-tab <?php echo !$status_filter ? 'active' : ''; ?>">
        <i class="fas fa-border-all"></i> All
        <span class="tab-badge"><?php echo $count_all; ?></span>
    </a>
    <a href="ads.php?<?php echo http_build_query(array_merge($_GET, ['status_filter' => 'pending'])); ?>" class="admin-tab <?php echo ($status_filter=='pending') ? 'active' : ''; ?>">
        <i class="fas fa-clock"></i> Pending
        <span class="tab-badge" style="<?php echo $count_pending > 0 ? 'background:#f59e0b;' : ''; ?>"><?php echo $count_pending; ?></span>
    </a>
    <a href="ads.php?<?php echo http_build_query(array_merge($_GET, ['status_filter' => 'active'])); ?>" class="admin-tab <?php echo ($status_filter=='active') ? 'active' : ''; ?>">
        <i class="fas fa-check-circle"></i> Approved
        <span class="tab-badge" style="<?php echo $count_active > 0 ? 'background:#10b981;' : ''; ?>"><?php echo $count_active; ?></span>
    </a>
    <a href="ads.php?<?php echo http_build_query(array_merge($_GET, ['status_filter' => 'declined'])); ?>" class="admin-tab <?php echo ($status_filter=='declined') ? 'active' : ''; ?>">
        <i class="fas fa-times-circle"></i> Declined
        <span class="tab-badge" style="<?php echo $count_declined > 0 ? 'background:#ec4899;' : ''; ?>"><?php echo $count_declined; ?></span>
    </a>
    <a href="ads.php?<?php echo http_build_query(array_merge($_GET, ['status_filter' => 'banned'])); ?>" class="admin-tab <?php echo ($status_filter=='banned') ? 'active' : ''; ?>">
        <i class="fas fa-ban"></i> Banned
        <span class="tab-badge" style="<?php echo $count_banned > 0 ? 'background:#e11d48;' : ''; ?>"><?php echo $count_banned; ?></span>
    <a href="ads.php?<?php echo http_build_query(array_merge($_GET, ['status_filter' => 'expired'])); ?>" class="admin-tab <?php echo ($status_filter=='expired') ? 'active' : ''; ?>">
        <i class="fas fa-hourglass-end"></i> Expired
        <span class="tab-badge" style="<?php echo $count_expired > 0 ? 'background:#64748b;' : ''; ?>"><?php echo $count_expired; ?></span>
    </a>
    <a href="ads.php?<?php echo http_build_query(array_merge($_GET, ['status_filter' => 'trash'])); ?>" class="admin-tab <?php echo ($status_filter=='trash') ? 'active' : ''; ?>">
        <i class="fas fa-trash-alt"></i> Trash
        <span class="tab-badge" style="<?php echo $count_trash > 0 ? 'background:#94a3b8;' : ''; ?>"><?php echo $count_trash; ?></span>
    </a>
</div>

<!-- Search & Category Filter -->
<div class="card" style="margin-bottom: 20px;">
    <form action="" method="GET" class="admin-search-form" style="display:flex; gap:12px; align-items:center; flex-wrap: wrap;">
        
        <div style="flex: 1; min-width: 220px; display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #f8fafc;">
            <i class="fas fa-search" style="padding: 10px 12px; color: #94a3b8;"></i>
            <input type="text" name="search" placeholder="Search by title, description, or user..." value="<?php echo htmlspecialchars($search_query); ?>" style="width: 100%; border: none; padding: 10px; outline: none; background: transparent; font-size: 0.9rem;">
        </div>

        <div style="display:flex; align-items:center; gap: 8px;">
            <label style="font-weight: 500; color: #64748b; font-size: 0.9rem; white-space:nowrap;"><i class="fas fa-tag"></i> Category:</label>
            <select name="category" style="padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 8px; outline:none; background: #f8fafc; font-size: 0.9rem; min-width: 140px;">
                <option value="">All Categories</option>
                <?php foreach ($db_categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat['slug']); ?>" <?php if($cat_filter==$cat['slug']) echo 'selected'; ?>><?php echo htmlspecialchars($cat['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <?php if($status_filter): ?>
            <input type="hidden" name="status_filter" value="<?php echo htmlspecialchars($status_filter); ?>">
        <?php endif; ?>

        <button type="submit" class="btn-primary" style="padding: 10px 18px; border-radius: 8px; display:flex; align-items:center; gap: 6px;"><i class="fas fa-filter"></i> Apply</button>
        <?php if($search_query || $cat_filter || $status_filter): ?>
            <a href="ads.php" style="color: #64748b; text-decoration: none; font-size: 0.85rem; padding: 8px;"><i class="fas fa-times"></i> Clear All</a>
        <?php endif; ?>
    </form>
</div>

<!-- Ads Table -->
<div class="card">
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>Ad Details</th>
                <th>Category</th>
                <th>User</th>
                <th>Price</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT ads.*, users.full_name, users.account_type FROM ads LEFT JOIN users ON ads.user_id = users.id $where_clause ORDER BY ads.created_at DESC";
            $result = $conn->query($sql);
            
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Status badge
                    $status = $row['status'];
                    $status_class = 'status-' . $status;
                    $status_icon = 'fa-circle';
                    if ($status == 'pending') $status_icon = 'fa-clock';
                    elseif ($status == 'active') $status_icon = 'fa-check-circle';
                    elseif ($status == 'banned') $status_icon = 'fa-ban';
                    elseif ($status == 'declined') $status_icon = 'fa-times-circle';
                    elseif ($status == 'expired') $status_icon = 'fa-hourglass-end';
                    elseif ($status == 'trash') $status_icon = 'fa-trash-alt';
                    
                    echo "<tr>";
                    echo "<td>
                            <div style='font-size:0.75rem; color:#0ea5e9; font-weight:bold; margin-bottom:2px;'>#AD-" . str_pad($row['id'], 4, '0', STR_PAD_LEFT) . "</div>
                            <div style='font-weight:600; color:#1e293b;'>" . htmlspecialchars($row['title']) . "</div>
                            <div style='font-size:0.8rem; color:#94a3b8; margin-top:2px;'>" . htmlspecialchars(substr($row['description'], 0, 50)) . "...</div>
                          </td>";
                    
                    $sub_text = $row['sub_category'] ? "<br><small style='color:#64748b;'>&rarr; " . htmlspecialchars(ucwords(str_replace('-', ' ', $row['sub_category']))) . "</small>" : "";
                    echo "<td><strong>" . get_category_name($row['category']) . "</strong>" . $sub_text . "</td>";
                    
                    // User with account type badge
                    $u_acc = $row['account_type'] ?? 'personal';
                    $u_badge = $u_acc == 'business' ? "<span class='account-badge account-business' style='font-size:0.7rem; margin-left:5px;'>Biz</span>" : "";
                    echo "<td>" . htmlspecialchars($row['full_name']) . $u_badge . "</td>";
                    
                    echo "<td style='font-weight:600;'>LKR " . number_format($row['price']) . "</td>";
                    echo "<td><span class='status-badge $status_class'><i class='fas $status_icon'></i> " . ucfirst($status) . "</span></td>";
                    
                    echo "<td>
                            <div class='actions-cell' style='display:flex; gap:6px; flex-wrap:wrap;'>";
                    
                    // Manage button
                    echo "<a href='approve-ad.php?id=" . $row['id'] . "' class='btn-primary' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' title='Manage / Boost'><i class='fas fa-edit'></i> <span class='btn-text'>Manage</span></a>";
                    
                    // Decline button (for pending ads)
                    if ($status == 'pending') {
                        echo "<a href='ads.php?id=" . $row['id'] . "&status=declined' class='btn-warning' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem; background:#ec4899; color:#fff;' onclick='return confirm(\"Decline this ad?\")' title='Decline'><i class='fas fa-times-circle'></i> <span class='btn-text'>Decline</span></a>";
                    }

                    // Suspend button
                    if ($status != 'banned' && $status != 'declined') {
                        echo "<a href='ads.php?id=" . $row['id'] . "&status=banned' class='btn-warning' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem; color: #fff;' title='Suspend'><i class='fas fa-ban'></i> <span class='btn-text'>Suspend</span></a>";
                    }
                    
                    // Re-activate button (for declined/banned)
                    if ($status == 'declined' || $status == 'banned') {
                        echo "<a href='ads.php?id=" . $row['id'] . "&status=pending' class='btn-success' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm(\"Move back to pending?\")' title='Restore to Pending'><i class='fas fa-undo'></i> <span class='btn-text'>Restore</span></a>";
                    }
                    
                    echo "<a href='ads.php?delete=" . $row['id'] . "' class='btn-danger' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm(\"Are you sure you want to delete this ad?\")' title='Delete'><i class='fas fa-trash-alt'></i> <span class='btn-text'>Delete</span></a>";
                    
                    echo "</div></td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6' style='text-align:center; padding:40px; color:#94a3b8;'>
                        <i class='fas fa-inbox' style='font-size:2.5rem; display:block; margin-bottom:10px;'></i>
                        <span style='font-size:1rem;'>No ads found</span>";
                if ($status_filter || $cat_filter || $search_query) {
                    echo "<br><a href='ads.php' style='color:var(--primary-color); margin-top:8px; display:inline-block;'>Clear all filters</a>";
                }
                echo "</td></tr>";
            }
            ?>
        </tbody>
    </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

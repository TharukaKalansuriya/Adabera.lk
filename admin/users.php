<?php include 'includes/header.php'; ?>

<?php
// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM users WHERE id='$id' AND role!='admin'");
    echo "<script>window.location.href='users.php';</script>";
}

// Handle Make Admin/User
if (isset($_GET['role']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $new_role = $_GET['role'];
    $conn->query("UPDATE users SET role='$new_role' WHERE id='$id'");
    echo "<script>window.location.href='users.php';</script>";
}

// Handle Verify Payment
if (isset($_GET['verify_payment'])) {
    $id = intval($_GET['verify_payment']);
    $conn->query("UPDATE users SET payment_status='completed' WHERE id='$id'");
    echo "<script>window.location.href='users.php';</script>";
}

// Handle Update Ad Limit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_limit'])) {
    $uid = $conn->real_escape_string($_POST['user_id']);
    $new_limit = (int)$_POST['new_limit'];
    $conn->query("UPDATE users SET ad_limit='$new_limit' WHERE id='$uid'");
    echo "<script>window.location.href='users.php?" . http_build_query(array_intersect_key($_GET, array_flip(['type','search']))) . "';</script>";
}

// Tab filter
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
$search_query = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';

$where_clauses = ["role != 'admin'"];
if ($type_filter == 'personal') {
    $where_clauses[] = "(account_type = 'personal' OR account_type IS NULL)";
} elseif ($type_filter == 'business') {
    $where_clauses[] = "account_type = 'business'";
}
if ($search_query) {
    $where_clauses[] = "(full_name LIKE '%$search_query%' OR email LIKE '%$search_query%')";
}
$where_clause = "WHERE " . implode(" AND ", $where_clauses);

// Counts for tabs
$total_users = $conn->query("SELECT COUNT(*) as c FROM users WHERE role != 'admin'")->fetch_assoc()['c'];
$personal_count = $conn->query("SELECT COUNT(*) as c FROM users WHERE role != 'admin' AND (account_type = 'personal' OR account_type IS NULL)")->fetch_assoc()['c'];
$business_count = $conn->query("SELECT COUNT(*) as c FROM users WHERE role != 'admin' AND account_type = 'business'")->fetch_assoc()['c'];
?>

<div class="header">
    <h2><i class="fas fa-users" style="color:var(--primary-color); margin-right:8px;"></i> User Management</h2>
</div>

<!-- Tabs -->
<div class="admin-tabs">
    <a href="users.php<?php echo $search_query ? '?search='.urlencode($search_query) : ''; ?>" class="admin-tab <?php echo !$type_filter ? 'active' : ''; ?>">
        <i class="fas fa-users"></i> All
        <span class="tab-badge"><?php echo $total_users; ?></span>
    </a>
    <a href="users.php?type=personal<?php echo $search_query ? '&search='.urlencode($search_query) : ''; ?>" class="admin-tab <?php echo $type_filter == 'personal' ? 'active' : ''; ?>">
        <i class="fas fa-user"></i> Personal
        <span class="tab-badge"><?php echo $personal_count; ?></span>
    </a>
    <a href="users.php?type=business<?php echo $search_query ? '&search='.urlencode($search_query) : ''; ?>" class="admin-tab <?php echo $type_filter == 'business' ? 'active' : ''; ?>">
        <i class="fas fa-briefcase"></i> Business
        <span class="tab-badge"><?php echo $business_count; ?></span>
    </a>
</div>

<!-- Search -->
<div class="card" style="margin-bottom: 20px;">
    <form action="" method="GET" class="admin-search-form" style="display:flex; gap:10px; align-items:center; flex-wrap: wrap;">
        <?php if($type_filter): ?>
            <input type="hidden" name="type" value="<?php echo htmlspecialchars($type_filter); ?>">
        <?php endif; ?>
        <div style="flex: 1; min-width: 220px; display: flex; align-items: center; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #f8fafc;">
            <i class="fas fa-search" style="padding: 10px 12px; color: #94a3b8;"></i>
            <input type="text" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search_query); ?>" style="width: 100%; border: none; padding: 10px; outline: none; background: transparent; font-size: 0.9rem;">
        </div>
        <button type="submit" class="btn-primary" style="padding: 10px 18px; border-radius: 8px; display:flex; align-items:center; gap: 6px;"><i class="fas fa-search"></i> Search</button>
        <?php if($search_query): ?>
            <a href="users.php<?php echo $type_filter ? '?type='.$type_filter : ''; ?>" style="color: #64748b; text-decoration: none; font-size: 0.85rem; padding: 8px;"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>

<?php
// ===== BUSINESS TAB: Group by package =====
if ($type_filter == 'business') {
    // Get all packages
    $pkgs = $conn->query("SELECT * FROM subscription_packages ORDER BY id ASC");
    $package_list = [];
    while ($p = $pkgs->fetch_assoc()) {
        $package_list[] = $p;
    }
    
    // Also include "No Package" group
    $groups = [];
    $groups['none'] = ['name' => 'No Package', 'users' => []];
    foreach ($package_list as $pkg) {
        $groups[$pkg['name']] = ['name' => $pkg['name'], 'users' => []];
    }
    
    $sql = "SELECT * FROM users $where_clause ORDER BY id DESC";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $pname = $row['package_name'] ?? '';
        if ($pname && isset($groups[$pname])) {
            $groups[$pname]['users'][] = $row;
        } else {
            $groups['none']['users'][] = $row;
        }
    }
    
    foreach ($groups as $key => $group):
        if (empty($group['users'])) continue;
        
        $badge_class = 'pkg-personal';
        $name_lower = strtolower($group['name']);
        if (strpos($name_lower, 'silver') !== false) $badge_class = 'pkg-silver';
        elseif (strpos($name_lower, 'gold') !== false) $badge_class = 'pkg-gold';
        elseif (strpos($name_lower, 'platinum') !== false) $badge_class = 'pkg-platinum';
?>
    <div class="section-pkg-header">
        <span class="pkg-badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($group['name']); ?></span>
        <span class="count"><?php echo count($group['users']); ?> user<?php echo count($group['users']) != 1 ? 's' : ''; ?></span>
    </div>
    <div class="card" style="margin-bottom: 15px;">
        <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Business Name</th>
                    <th>Ad Limit</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($group['users'] as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['full_name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td>
                        <?php echo htmlspecialchars($row['business_name'] ?? '—'); ?>
                    </td>
                    <td>
                        <form action='users.php?type=business<?php echo $search_query ? "&search=".urlencode($search_query) : ""; ?>' method='POST' style='display:flex; gap:5px; align-items:center; margin:0;'>
                            <input type='hidden' name='user_id' value='<?php echo $row['id']; ?>'>
                            <input type='number' name='new_limit' value='<?php echo (int)($row['ad_limit'] ?? 5); ?>' style='width:60px; padding:5px; border: 1px solid #e2e8f0; border-radius: 5px;' min='0'>
                            <button type='submit' name='update_limit' class='btn-success' style='padding:5px 10px; border-radius:5px; font-size:12px; margin:0; border:none; cursor:pointer;' title='Save Limit'><i class='fas fa-save'></i></button>
                        </form>
                    </td>
                    <td>
                        <div class="actions-cell" style='display:flex; gap:6px; flex-wrap:wrap;'>
                            <?php if (isset($row['payment_status']) && $row['payment_status'] == 'pending'): ?>
                                <a href='users.php?type=business&verify_payment=<?php echo $row['id']; ?>' class='btn-success' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm("Verify this payment?")' title='Verify Payment'><i class='fas fa-check-circle'></i> <span class="btn-text">Verify</span></a>
                            <?php endif; ?>
                            <?php if ($row['role'] == 'user'): ?>
                                <a href='users.php?type=business&id=<?php echo $row['id']; ?>&role=admin' class='btn-primary' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm("Make this user an admin?")' title='Promote to Admin'><i class='fas fa-level-up-alt'></i> <span class="btn-text">Promote</span></a>
                            <?php else: ?>
                                <a href='users.php?type=business&id=<?php echo $row['id']; ?>&role=user' class='btn-warning' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm("Demote this admin?")' title='Demote to User'><i class='fas fa-level-down-alt'></i> <span class="btn-text">Demote</span></a>
                            <?php endif; ?>
                            <a href='users.php?type=business&delete=<?php echo $row['id']; ?>' class='btn-danger' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm("Are you sure you want to delete this user?")' title='Delete User'><i class='fas fa-trash-alt'></i> <span class="btn-text">Delete</span></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
<?php
    endforeach;
    
} else {
// ===== ALL / PERSONAL TAB: Standard table =====
?>
<div class="card">
    <div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Type & Package</th>
                <th>Ad Limit</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $sql = "SELECT * FROM users $where_clause ORDER BY id DESC";
            $result = $conn->query($sql);
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    $acc_type = $row['account_type'] ?? 'personal';
                    $acc_badge_class = $acc_type == 'business' ? 'account-business' : 'account-personal';
                    
                    $pkg_html = '';
                    if ($acc_type == 'business' && !empty($row['package_name'])) {
                        $pkg_name_lower = strtolower($row['package_name']);
                        $pkg_class = 'pkg-personal';
                        if (strpos($pkg_name_lower, 'silver') !== false) $pkg_class = 'pkg-silver';
                        elseif (strpos($pkg_name_lower, 'gold') !== false) $pkg_class = 'pkg-gold';
                        elseif (strpos($pkg_name_lower, 'platinum') !== false) $pkg_class = 'pkg-platinum';
                        $pkg_html = " <span class='pkg-badge $pkg_class'>" . htmlspecialchars($row['package_name']) . "</span>";
                    }
                    
                    echo "<tr>";
                    echo "<td>" . $row['id'] . "</td>";
                    echo "<td><strong>" . htmlspecialchars($row['full_name']) . "</strong></td>";
                    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                    echo "<td><span class='account-badge $acc_badge_class'>" . ucfirst($acc_type) . "</span>" . $pkg_html . "</td>";
                    echo "<td>
                            <form action='users.php?" . http_build_query(array_intersect_key($_GET, array_flip(['type','search']))) . "' method='POST' style='display:flex; gap:5px; align-items:center; margin:0;'>
                                <input type='hidden' name='user_id' value='" . $row['id'] . "'>
                                <input type='number' name='new_limit' value='" . (int)($row['ad_limit'] ?? 5) . "' style='width:60px; padding:5px; border: 1px solid #e2e8f0; border-radius: 5px;' min='0'>
                                <button type='submit' name='update_limit' class='btn-success' style='padding:5px 10px; border-radius:5px; font-size:12px; margin:0; border:none; cursor:pointer;' title='Save Limit'><i class='fas fa-save'></i></button>
                            </form>
                          </td>";
                    
                    $query_base = http_build_query(array_intersect_key($_GET, array_flip(['type','search'])));
                    $sep = $query_base ? '&' : '';
                    
                    echo "<td>
                            <div class='actions-cell' style='display:flex; gap:6px; flex-wrap:wrap;'>";
                    
                    if (isset($row['payment_status']) && $row['payment_status'] == 'pending') {
                        echo "<a href='users.php?{$query_base}{$sep}verify_payment=" . $row['id'] . "' class='btn-success' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm(\"Verify this payment?\")' title='Verify Payment'><i class='fas fa-check-circle'></i> <span class='btn-text'>Verify</span></a>";
                    }
                    
                    if ($row['role'] == 'user') {
                        echo "<a href='users.php?{$query_base}{$sep}id=" . $row['id'] . "&role=admin' class='btn-primary' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm(\"Make this user an admin?\")' title='Promote to Admin'><i class='fas fa-level-up-alt'></i> <span class='btn-text'>Promote</span></a>";
                    } else {
                        echo "<a href='users.php?{$query_base}{$sep}id=" . $row['id'] . "&role=user' class='btn-warning' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm(\"Demote this admin?\")' title='Demote to User'><i class='fas fa-level-down-alt'></i> <span class='btn-text'>Demote</span></a>";
                    }
                    
                    echo "<a href='users.php?{$query_base}{$sep}delete=" . $row['id'] . "' class='btn-danger' style='text-decoration:none; padding: 6px 10px; border-radius: 5px; font-size: 0.85rem;' onclick='return confirm(\"Are you sure you want to delete this user?\")' title='Delete User'><i class='fas fa-trash-alt'></i> <span class='btn-text'>Delete</span></a>
                            </div>
                          </td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='6' style='text-align:center; padding:30px; color:#94a3b8;'><i class='fas fa-user-slash' style='font-size:2rem; display:block; margin-bottom:10px;'></i>No users found</td></tr>";
            }
            ?>
        </tbody>
    </table>
    </div>
</div>
<?php } ?>

<?php include 'includes/footer.php'; ?>

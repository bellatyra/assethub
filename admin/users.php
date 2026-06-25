<?php
require_once '../config/config.php';
requireAdmin();

$page_title = "Manage Users";

// Handle Add User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $username = clean($_POST['username']);
    $password = clean($_POST['password']);
    $full_name = clean($_POST['full_name']);
    $email = clean($_POST['email']);
    $mobile = clean($_POST['mobile']);
    $job_title = clean($_POST['job_title']);
    $department = clean($_POST['department']);
    $building = clean($_POST['building']);
    $role = clean($_POST['role']);
    
    $errors = [];
    
    if (empty($username) || empty($password) || empty($full_name) || empty($email)) {
        $errors[] = "Required fields missing";
    }
    
    $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = '$username'");
    if ($check->fetch_assoc()['count'] > 0) {
        $errors[] = "Username already exists";
    }
    
    $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE email = '$email'");
    if ($check->fetch_assoc()['count'] > 0) {
        $errors[] = "Email already exists";
    }
    
    if (empty($errors)) {
        $sql = "INSERT INTO users (username, password, full_name, email, mobile, job_title, department, building, role, status) 
                VALUES ('$username', '$password', '$full_name', '$email', '$mobile', '$job_title', '$department', '$building', '$role', 'active')";
        
        if ($conn->query($sql)) {
            $success_msg = "User added successfully!";
        } else {
            $error_msg = "Error: " . $conn->error;
        }
    } else {
        $error_msg = implode(", ", $errors);
    }
}

// Handle Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $user_id = clean($_POST['user_id']);
    $username = clean($_POST['username']);
    $full_name = clean($_POST['full_name']);
    $email = clean($_POST['email']);
    $mobile = clean($_POST['mobile']);
    $job_title = clean($_POST['job_title']);
    $department = clean($_POST['department']);
    $building = clean($_POST['building']);
    $role = clean($_POST['role']);
    $status = clean($_POST['status']);
    $new_password = isset($_POST['new_password']) ? clean($_POST['new_password']) : '';
    
    $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = '$username' AND user_id != '$user_id'");
    if ($check->fetch_assoc()['count'] > 0) {
        $error_msg = "Username already exists";
    } else {
        $sql = "UPDATE users SET 
                username = '$username',
                full_name = '$full_name',
                email = '$email',
                mobile = '$mobile',
                job_title = '$job_title',
                department = '$department',
                building = '$building',
                role = '$role',
                status = '$status'";
        
        if (!empty($new_password)) {
            $sql .= ", password = '$new_password'";
        }
        
        $sql .= " WHERE user_id = '$user_id'";
        
        if ($conn->query($sql)) {
            $success_msg = "User updated successfully!";
        } else {
            $error_msg = "Error: " . $conn->error;
        }
    }
}

// Handle Delete User
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $user_id = clean($_GET['delete']);
    
    $check = $conn->query("SELECT COUNT(*) as count FROM loans WHERE user_id = '$user_id' AND loan_status = 'active'");
    $result = $check->fetch_assoc();
    
    if ($result['count'] > 0) {
        $error_msg = "Cannot delete user - they have active loans!";
    } else {
        $sql = "UPDATE users SET status = 'inactive' WHERE user_id = '$user_id'";
        if ($conn->query($sql)) {
            $success_msg = "User deactivated successfully!";
        } else {
            $error_msg = "Error: " . $conn->error;
        }
    }
}

// Get filter parameters
$role_filter = isset($_GET['role']) ? clean($_GET['role']) : '';
$status_filter = isset($_GET['status']) ? clean($_GET['status']) : '';
$search = isset($_GET['search']) ? clean($_GET['search']) : '';

// Build query
$sql = "SELECT u.*, 
        (SELECT COUNT(*) FROM loans WHERE user_id = u.user_id) as total_loans,
        (SELECT COUNT(*) FROM loans WHERE user_id = u.user_id AND loan_status = 'active') as active_loans
        FROM users u
        WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE '%$search%' OR u.username LIKE '%$search%' OR u.email LIKE '%$search%' OR u.department LIKE '%$search%')";
}

if (!empty($role_filter)) {
    $sql .= " AND u.role = '$role_filter'";
}

if (!empty($status_filter)) {
    $sql .= " AND u.status = '$status_filter'";
}

$sql .= " ORDER BY u.created_at DESC";

$users_result = $conn->query($sql);

// Get statistics
$total_users = $conn->query("SELECT COUNT(*) as total FROM users")->fetch_assoc()['total'];
$active_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'")->fetch_assoc()['total'];
$admin_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'admin'")->fetch_assoc()['total'];
$regular_users = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user'")->fetch_assoc()['total'];

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-users"></i> Manage Users</h1>
            <p>Manage system users and permissions</p>
        </div>
        <button class="btn btn-primary" onclick="openAddModal()">
            <i class="fas fa-user-plus"></i> Add New User
        </button>
    </div>

    <?php if (isset($success_msg)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
        </div>
    <?php endif; ?>

    <?php if (isset($error_msg)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div class="stats-grid-4">
        <div class="stat-card stat-primary">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-details">
                <h3><?php echo $total_users; ?></h3>
                <p>Total Users</p>
            </div>
        </div>
        <div class="stat-card stat-success">
            <div class="stat-icon"><i class="fas fa-user-check"></i></div>
            <div class="stat-details">
                <h3><?php echo $active_users; ?></h3>
                <p>Active Users</p>
            </div>
        </div>
        <div class="stat-card stat-warning">
            <div class="stat-icon"><i class="fas fa-user-shield"></i></div>
            <div class="stat-details">
                <h3><?php echo $admin_users; ?></h3>
                <p>Admins</p>
            </div>
        </div>
        <div class="stat-card stat-info">
            <div class="stat-icon"><i class="fas fa-user"></i></div>
            <div class="stat-details">
                <h3><?php echo $regular_users; ?></h3>
                <p>Regular Users</p>
            </div>
        </div>
    </div>

    <!-- Search & Filter -->
    <div class="search-filter-container">
        <form method="GET" action="" class="search-form">
            <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" name="search" class="search-input" 
                       placeholder="Search by name, username, email, or department..." 
                       value="<?php echo htmlspecialchars($search); ?>">
                <?php if (!empty($search)): ?>
                    <a href="users.php" class="clear-search" title="Clear search">
                        <i class="fas fa-times"></i>
                    </a>
                <?php endif; ?>
            </div>
            
            <div class="filter-group">
                <label for="role-filter"><i class="fas fa-user-tag"></i> Role</label>
                <select name="role" id="role-filter" class="filter-select">
                    <option value="">All Roles</option>
                    <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="user" <?php echo $role_filter == 'user' ? 'selected' : ''; ?>>User</option>
                </select>
            </div>

            <div class="filter-group">
                <label for="status-filter"><i class="fas fa-toggle-on"></i> Status</label>
                <select name="status" id="status-filter" class="filter-select">
                    <option value="">All Status</option>
                    <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>

            <div class="search-actions">
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i> Search
                </button>
                <?php if (!empty($search) || !empty($role_filter) || !empty($status_filter)): ?>
                    <a href="users.php" class="btn-reset">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (!empty($search) || !empty($role_filter) || !empty($status_filter)): ?>
            <div class="active-filters">
                <span class="filter-label"><i class="fas fa-filter"></i> Active Filters:</span>
                <?php if (!empty($search)): ?>
                    <span class="filter-tag">
                        Search: "<?php echo htmlspecialchars($search); ?>"
                        <a href="users.php<?php echo (!empty($role_filter) ? '?role=' . $role_filter : '') . (!empty($status_filter) ? ((!empty($role_filter) ? '&' : '?') . 'status=' . $status_filter) : ''); ?>" class="remove-filter"><i class="fas fa-times"></i></a>
                    </span>
                <?php endif; ?>
                <?php if (!empty($role_filter)): ?>
                    <span class="filter-tag">
                        Role: <?php echo ucfirst($role_filter); ?>
                        <a href="users.php<?php echo (!empty($search) ? '?search=' . urlencode($search) : '') . (!empty($status_filter) ? ((!empty($search) ? '&' : '?') . 'status=' . $status_filter) : ''); ?>" class="remove-filter"><i class="fas fa-times"></i></a>
                    </span>
                <?php endif; ?>
                <?php if (!empty($status_filter)): ?>
                    <span class="filter-tag">
                        Status: <?php echo ucfirst($status_filter); ?>
                        <a href="users.php<?php echo (!empty($search) ? '?search=' . urlencode($search) : '') . (!empty($role_filter) ? ((!empty($search) ? '&' : '?') . 'role=' . $role_filter) : ''); ?>" class="remove-filter"><i class="fas fa-times"></i></a>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Users Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Users List</h2>
        </div>
        <div class="card-body">
            <?php if ($users_result && $users_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User Details</th>
                                <th>Contact</th>
                                <th>Department</th>
                                <th>Role</th>
                                <th>Loans</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($user = $users_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="user-detail-cell">
                                        <?php if (!empty($user['profile_picture']) && file_exists(__DIR__ . '/../' . $user['profile_picture'])): ?>
                                            <img src="<?php echo SITE_URL . '/' . $user['profile_picture']; ?>" alt="Profile" class="table-avatar">
                                        <?php else: ?>
                                            <div class="table-avatar-placeholder">
                                                <i class="fas fa-user"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <strong class="user-detail-name"><?php echo $user['full_name']; ?></strong>
                                            <span class="user-detail-username">@<?php echo $user['username']; ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="contact-cell">
                                        <span><i class="fas fa-envelope"></i> <?php echo $user['email']; ?></span>
                                        <?php if (!empty($user['mobile'])): ?>
                                            <span><i class="fas fa-phone"></i> <?php echo $user['mobile']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="department-cell">
                                        <span class="dept-title"><?php echo $user['job_title'] ?? 'N/A'; ?></span>
                                        <span class="dept-name"><?php echo $user['department'] ?? 'N/A'; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['role'] == 'admin'): ?>
                                        <span class="badge badge-warning"><i class="fas fa-user-shield"></i> Admin</span>
                                    <?php elseif ($user['role'] == 'super_admin'): ?>
                                        <span class="badge badge-danger"><i class="fas fa-crown"></i> Super Admin</span>
                                    <?php else: ?>
                                        <span class="badge badge-info"><i class="fas fa-user"></i> User</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="loans-cell">
                                        <span class="loan-count">
                                            <i class="fas fa-check-circle"></i> <?php echo $user['total_loans']; ?>
                                        </span>
                                        <?php if ($user['active_loans'] > 0): ?>
                                            <span class="badge badge-warning"><?php echo $user['active_loans']; ?> active</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($user['status'] == 'active'): ?>
                                        <span class="status-badge status-active">Active</span>
                                    <?php else: ?>
                                        <span class="status-badge status-inactive">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="action-buttons">
                                    <button class="btn-action btn-action-edit" 
                                            onclick='openEditModal(<?php echo json_encode($user); ?>)' 
                                            title="Edit User">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?delete=<?php echo $user['user_id']; ?>" 
                                       class="btn-action btn-action-delete" 
                                       title="Deactivate User"
                                       onclick="return confirm('Are you sure you want to deactivate this user?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No users found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header modal-header-green">
            <h2><i class="fas fa-user-plus"></i> Add New User</h2>
            <button class="modal-close-btn" onclick="closeAddModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username <span class="required">*</span></label>
                        <input type="text" name="username" class="form-control" required placeholder="e.g., ja2044">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-lock"></i> Password <span class="required">*</span></label>
                        <input type="text" name="password" class="form-control" required placeholder="Enter password">
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Full Name <span class="required">*</span></label>
                        <input type="text" name="full_name" class="form-control" required placeholder="John Anderson">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" required placeholder="john.anderson@seb.com">
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Mobile Number</label>
                        <input type="text" name="mobile" class="form-control" placeholder="012-3456789">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Job Title</label>
                        <input type="text" name="job_title" class="form-control" placeholder="IT Executive">
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Department</label>
                        <input type="text" name="department" class="form-control" placeholder="Information and Communication Technology">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Building/Location</label>
                        <input type="text" name="building" class="form-control" placeholder="Menara (HQ)">
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> Role <span class="required">*</span></label>
                        <select name="role" class="form-control" required>
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAddModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit User Modal (matches Edit Admin template) -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header modal-header-green">
            <h2><i class="fas fa-edit"></i> Edit User</h2>
            <button class="modal-close-btn" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="user_id" id="edit_user_id">
            <div class="modal-body">
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Username <span class="required">*</span></label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-toggle-on"></i> Status <span class="required">*</span></label>
                        <select name="status" id="edit_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-id-card"></i> Full Name <span class="required">*</span></label>
                        <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-phone"></i> Mobile Number</label>
                        <input type="text" name="mobile" id="edit_mobile" class="form-control">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-briefcase"></i> Job Title</label>
                        <input type="text" name="job_title" id="edit_job_title" class="form-control">
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-building"></i> Department</label>
                        <input type="text" name="department" id="edit_department" class="form-control">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> Building/Location</label>
                        <input type="text" name="building" id="edit_building" class="form-control">
                    </div>
                </div>
                <div class="form-row-2">
                    <div class="form-group">
                        <label><i class="fas fa-user-tag"></i> Role</label>
                        <select name="role" id="edit_role" class="form-control">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>

                <!-- Password Reset Section (built into edit modal like manage-admins) -->
                <div class="form-group">
                    <label><i class="fas fa-key"></i> New Password</label>
                    <input type="text" name="new_password" class="form-control" placeholder="Leave blank to keep current password">
                    <small class="form-hint">
                        <i class="fas fa-info-circle"></i> Only fill this if you want to change the password
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update User
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* Stats Grid */
.stats-grid-4 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

/* ============================================
   SEARCH & FILTER
   ============================================ */
.search-filter-container {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    padding: 30px;
    margin-bottom: 30px;
}

.search-form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto;
    gap: 20px;
    align-items: end;
}

.search-box {
    position: relative;
    display: flex;
    align-items: center;
}

.search-icon {
    position: absolute;
    left: 18px;
    color: var(--text-light);
    font-size: 1.1rem;
    pointer-events: none;
}

.search-input {
    width: 100%;
    padding: 16px 50px 16px 50px;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    font-size: 1rem;
    transition: all 0.3s;
    background: #f8f9fa;
}

.search-input:focus {
    outline: none;
    border-color: var(--primary-color);
    background: white;
    box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
}

.clear-search {
    position: absolute;
    right: 15px;
    width: 28px;
    height: 28px;
    background: var(--text-light);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    transition: all 0.3s;
    font-size: 0.85rem;
}

.clear-search:hover {
    background: var(--danger-color);
    transform: scale(1.1);
}

.filter-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.filter-group label {
    font-weight: 600;
    font-size: 0.9rem;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 6px;
}

.filter-group label i {
    color: var(--primary-color);
}

.filter-select {
    padding: 16px 18px;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    font-size: 1rem;
    background: #f8f9fa;
    cursor: pointer;
    transition: all 0.3s;
}

.filter-select:focus {
    outline: none;
    border-color: var(--primary-color);
    background: white;
    box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
}

.search-actions {
    display: flex;
    gap: 10px;
    align-items: end;
}

.btn-search {
    padding: 16px 30px;
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
    border: none;
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    white-space: nowrap;
}

.btn-search:hover {
    background: linear-gradient(135deg, #27ae60, #229954);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(46, 204, 113, 0.4);
}

.btn-reset {
    padding: 16px 24px;
    background: white;
    color: var(--text-dark);
    border: 2px solid var(--border-color);
    border-radius: 12px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    white-space: nowrap;
}

.btn-reset:hover {
    background: var(--light-bg);
    border-color: var(--text-light);
}

.active-filters {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 2px solid var(--border-color);
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

.filter-label {
    font-weight: 600;
    color: var(--text-light);
    font-size: 0.9rem;
    display: flex;
    align-items: center;
    gap: 6px;
}

.filter-tag {
    background: linear-gradient(135deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.1));
    color: var(--primary-color);
    padding: 8px 12px;
    border-radius: 20px;
    font-size: 0.9rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 1px solid rgba(46, 204, 113, 0.3);
}

.remove-filter {
    width: 18px;
    height: 18px;
    background: var(--primary-color);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    font-size: 0.7rem;
    transition: all 0.3s;
}

.remove-filter:hover {
    background: var(--danger-color);
    transform: scale(1.15);
}

/* ============================================
   TABLE CELLS (Manage-Admins Template)
   ============================================ */
.user-detail-cell {
    display: flex;
    align-items: center;
    gap: 12px;
}

.table-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid #e9ecef;
    flex-shrink: 0;
}

.table-avatar-placeholder {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1rem;
    flex-shrink: 0;
}

.user-detail-name {
    display: block;
    font-size: 0.95rem;
    color: var(--text-dark);
}

.user-detail-username {
    display: block;
    font-size: 0.8rem;
    color: var(--text-light);
}

.contact-cell {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 0.85rem;
}

.contact-cell i {
    color: var(--primary-color);
    width: 16px;
    text-align: center;
    margin-right: 6px;
    font-size: 0.8rem;
}

.department-cell {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.dept-title {
    font-size: 0.9rem;
    color: var(--text-dark);
    font-weight: 500;
}

.dept-name {
    font-size: 0.8rem;
    color: var(--text-light);
}

.loans-cell {
    display: flex;
    flex-direction: column;
    gap: 4px;
    align-items: flex-start;
}

.loan-count {
    font-size: 0.9rem;
    color: var(--text-dark);
}

.loan-count i {
    color: var(--primary-color);
    margin-right: 4px;
}

.status-badge {
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    display: inline-block;
}

.status-active {
    background: #e8f8f0;
    color: #27ae60;
}

.status-inactive {
    background: #fde8e8;
    color: #e74c3c;
}

/* ============================================
   ACTION BUTTONS - Compact Icon Squares
   ============================================ */
.action-buttons {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    flex-wrap: nowrap !important;
}

.btn-action {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 40px !important;
    height: 40px !important;
    min-width: 40px !important;
    max-width: 40px !important;
    padding: 0 !important;
    border: none !important;
    border-radius: 10px !important;
    cursor: pointer !important;
    font-size: 0.95rem !important;
    transition: all 0.3s ease !important;
    text-decoration: none !important;
    color: white !important;
    line-height: 1 !important;
    box-sizing: border-box !important;
}

.btn-action i {
    font-size: 0.9rem !important;
    line-height: 1 !important;
    pointer-events: none !important;
}

.btn-action-edit {
    background: linear-gradient(135deg, #2ecc71, #27ae60) !important;
    box-shadow: 0 2px 8px rgba(46, 204, 113, 0.35) !important;
}

.btn-action-edit:hover {
    background: linear-gradient(135deg, #27ae60, #229954) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 5px 15px rgba(46, 204, 113, 0.5) !important;
}

.btn-action-delete {
    background: linear-gradient(135deg, #e74c3c, #c0392b) !important;
    box-shadow: 0 2px 8px rgba(231, 76, 60, 0.35) !important;
}

.btn-action-delete:hover {
    background: linear-gradient(135deg, #c0392b, #a93226) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.5) !important;
}

/* ============================================
   MODAL (Manage-Admins Green Header Template)
   ============================================ */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    overflow: auto;
    animation: fadeIn 0.3s;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: white;
    margin: 40px auto;
    width: 90%;
    max-width: 650px;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.25);
    animation: slideDown 0.3s;
    overflow: hidden;
}

@keyframes slideDown {
    from { transform: translateY(-50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.modal-header-green {
    padding: 22px 28px;
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header-green h2 {
    margin: 0;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 10px;
    color: white;
}

.modal-close-btn {
    font-size: 1.8rem;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    cursor: pointer;
    color: white;
    line-height: 1;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.modal-close-btn:hover {
    background: rgba(255, 255, 255, 0.35);
    transform: rotate(90deg);
}

.modal-body {
    padding: 28px;
    max-height: calc(100vh - 280px);
    overflow-y: auto;
}

.modal-footer {
    padding: 18px 28px;
    border-top: 2px solid var(--border-color);
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    background: #f8f9fa;
    border-radius: 0 0 16px 16px;
}

/* Form Styles */
.form-row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
    margin-bottom: 5px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--text-dark);
    font-size: 0.9rem;
}

.form-group label i {
    color: var(--primary-color);
    font-size: 0.9rem;
}

.required {
    color: #e74c3c;
    font-size: 1rem;
}

.form-control {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid var(--border-color);
    border-radius: 10px;
    font-size: 0.95rem;
    transition: all 0.3s;
    background: #f8f9fa;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
    background: white;
    box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
}

.form-hint {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 6px;
    font-size: 0.82rem;
    color: var(--text-light);
}

.form-hint i {
    font-size: 0.82rem;
    color: #3498db;
}

/* Buttons */
.btn {
    padding: 12px 24px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 0.95rem;
    cursor: pointer;
    transition: all 0.3s;
    border: none;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #27ae60, #229954);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
}

.btn-secondary {
    background: white;
    color: var(--text-dark);
    border: 2px solid var(--border-color);
}

.btn-secondary:hover {
    background: var(--light-bg);
    border-color: var(--text-light);
}

/* Responsive */
@media (max-width: 968px) {
    .search-form {
        grid-template-columns: 1fr;
    }
    
    .search-actions {
        width: 100%;
    }
    
    .btn-search,
    .btn-reset {
        flex: 1;
        justify-content: center;
    }
    
    .form-row-2 {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .search-filter-container {
        padding: 20px;
    }
    
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .modal-content {
        margin: 20px;
        width: calc(100% - 40px);
    }
    
    .modal-body {
        padding: 20px;
    }
}
</style>

<script>
function openAddModal() {
    document.getElementById('addModal').style.display = 'block';
}

function closeAddModal() {
    document.getElementById('addModal').style.display = 'none';
}

function openEditModal(user) {
    document.getElementById('edit_user_id').value = user.user_id;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_full_name').value = user.full_name;
    document.getElementById('edit_email').value = user.email;
    document.getElementById('edit_mobile').value = user.mobile || '';
    document.getElementById('edit_job_title').value = user.job_title || '';
    document.getElementById('edit_department').value = user.department || '';
    document.getElementById('edit_building').value = user.building || '';
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_status').value = user.status;
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

window.onclick = function(event) {
    const addModal = document.getElementById('addModal');
    const editModal = document.getElementById('editModal');
    if (event.target == addModal) closeAddModal();
    if (event.target == editModal) closeEditModal();
}
</script>

<?php include '../includes/footer.php'; ?>
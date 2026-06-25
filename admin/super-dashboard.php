<?php
require_once '../config/config.php';
requireSuperAdmin(); // Only super admin can access

$page_title = "Super Admin Dashboard";

// Get system statistics
$stats = [];

// Total users by role
$role_stats = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
while ($row = $role_stats->fetch_assoc()) {
    $stats['users'][$row['role']] = $row['count'];
}

// Total assets by status
$asset_stats = $conn->query("SELECT status, COUNT(*) as count FROM assets GROUP BY status");
while ($row = $asset_stats->fetch_assoc()) {
    $stats['assets'][$row['status']] = $row['count'];
}

// Total loans by status
$loan_stats = $conn->query("SELECT loan_status, COUNT(*) as count FROM loans GROUP BY loan_status");
while ($row = $loan_stats->fetch_assoc()) {
    $stats['loans'][$row['loan_status']] = $row['count'];
}

// Pending approvals by category
$pending_approvals = [];
$pending_sql = "SELECT ac.category_name, ac.category_id, u.full_name as handler_name,
                COUNT(l.loan_id) as pending_count
                FROM loans l
                JOIN assets a ON l.asset_id = a.asset_id
                JOIN asset_categories ac ON a.category_id = ac.category_id
                LEFT JOIN users u ON ac.assigned_handler = u.user_id
                WHERE l.approval_status = 'pending'
                GROUP BY ac.category_id
                ORDER BY pending_count DESC";
$pending_result = $conn->query($pending_sql);
if ($pending_result) {
    while ($row = $pending_result->fetch_assoc()) {
        $pending_approvals[] = $row;
    }
}

// Admin performance
$admin_performance = [];
$admin_perf_sql = "SELECT u.user_id, u.full_name, u.email,
                   (SELECT COUNT(*) FROM asset_categories WHERE assigned_handler = u.user_id) as assigned_categories,
                   (SELECT COUNT(*) FROM loans WHERE approved_by = u.user_id AND approval_status = 'approved') as total_approvals,
                   (SELECT COUNT(*) FROM loans WHERE approved_by = u.user_id AND approval_status = 'rejected') as total_rejections
                   FROM users u
                   WHERE u.role = 'admin' AND u.status = 'active'
                   ORDER BY total_approvals DESC";
$admin_perf_result = $conn->query($admin_perf_sql);
if ($admin_perf_result) {
    while ($row = $admin_perf_result->fetch_assoc()) {
        $admin_performance[] = $row;
    }
}

// Unassigned categories that require approval
$unassigned_categories = [];
$unassigned_sql = "SELECT category_id, category_name, 
                   (SELECT COUNT(*) FROM assets WHERE category_id = asset_categories.category_id) as asset_count
                   FROM asset_categories 
                   WHERE assigned_handler IS NULL AND requires_approval = 1";
$unassigned_result = $conn->query($unassigned_sql);
if ($unassigned_result) {
    while ($row = $unassigned_result->fetch_assoc()) {
        $unassigned_categories[] = $row;
    }
}

// Recent activities
$recent_activities = [];
$activities_sql = "SELECT 'loan_request' as activity_type, l.loan_id as ref_id, 
                   u.full_name as user_name, a.asset_tag, l.request_date as activity_date,
                   'requested' as action, ac.category_name
                   FROM loans l
                   JOIN users u ON l.user_id = u.user_id
                   JOIN assets a ON l.asset_id = a.asset_id
                   JOIN asset_categories ac ON a.category_id = ac.category_id
                   WHERE l.approval_status = 'pending'
                   ORDER BY l.request_date DESC
                   LIMIT 10";
$activities_result = $conn->query($activities_sql);
if ($activities_result) {
    while ($row = $activities_result->fetch_assoc()) {
        $recent_activities[] = $row;
    }
}

// Category distribution
$category_distribution = [];
$cat_dist_sql = "SELECT ac.category_name, COUNT(a.asset_id) as asset_count,
                 SUM(CASE WHEN a.status = 'available' THEN 1 ELSE 0 END) as available_count,
                 SUM(CASE WHEN a.status = 'borrowed' THEN 1 ELSE 0 END) as borrowed_count
                 FROM asset_categories ac
                 LEFT JOIN assets a ON ac.category_id = a.category_id
                 GROUP BY ac.category_id
                 ORDER BY asset_count DESC";
$cat_dist_result = $conn->query($cat_dist_sql);
if ($cat_dist_result) {
    while ($row = $cat_dist_result->fetch_assoc()) {
        $category_distribution[] = $row;
    }
}

// System health indicators
$total_assets = $conn->query("SELECT COUNT(*) as count FROM assets")->fetch_assoc()['count'];
$total_categories = $conn->query("SELECT COUNT(*) as count FROM asset_categories")->fetch_assoc()['count'];
$total_active_loans = $conn->query("SELECT COUNT(*) as count FROM loans WHERE loan_status = 'active'")->fetch_assoc()['count'];
$total_overdue = $conn->query("SELECT COUNT(*) as count FROM loans WHERE loan_status = 'overdue'")->fetch_assoc()['count'];

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-crown"></i> Super Admin Dashboard</h1>
            <p>System-wide overview and management</p>
        </div>
        <div class="header-actions">
            <a href="manage-admins.php" class="btn btn-primary">
                <i class="fas fa-user-shield"></i> Manage Admins
            </a>
            <a href="assign-categories.php" class="btn btn-outline">
                <i class="fas fa-sitemap"></i> Assign Categories
            </a>
        </div>
    </div>

    <!-- System Health Warning -->
    <?php if (!empty($unassigned_categories)): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <div>
                <strong>Action Required!</strong> 
                <?php echo count($unassigned_categories); ?> categories requiring approval have no assigned handler.
                <a href="assign-categories.php" style="color: #d35400; font-weight: 600; text-decoration: underline;">
                    Assign handlers now →
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($total_overdue > 0): ?>
        <div class="alert alert-danger">
            <i class="fas fa-clock"></i>
            <strong>Alert!</strong> <?php echo $total_overdue; ?> loans are overdue. 
            <a href="loans.php?filter=overdue" style="color: #c0392b; font-weight: 600; text-decoration: underline;">
                View overdue loans →
            </a>
        </div>
    <?php endif; ?>

    <!-- Main Stats Grid -->
    <div class="stats-grid-main">
        <!-- Users Stats -->
        <div class="stat-card-large">
            <div class="stat-header">
                <h3><i class="fas fa-users"></i> User Management</h3>
            </div>
            <div class="stat-content">
                <div class="stat-row">
                    <div class="stat-item">
                        <div class="stat-number" style="color: #9b59b6;"><?php echo $stats['users']['super_admin'] ?? 0; ?></div>
                        <div class="stat-label">Super Admins</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number" style="color: #3498db;"><?php echo $stats['users']['admin'] ?? 0; ?></div>
                        <div class="stat-label">Admins</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number" style="color: #2ecc71;"><?php echo $stats['users']['user'] ?? 0; ?></div>
                        <div class="stat-label">Regular Users</div>
                    </div>
                </div>
                <a href="users.php" class="stat-link">View all users →</a>
            </div>
        </div>

        <!-- Assets Stats -->
        <div class="stat-card-large">
            <div class="stat-header">
                <h3><i class="fas fa-box"></i> Asset Overview</h3>
            </div>
            <div class="stat-content">
                <div class="stat-big-number"><?php echo $total_assets; ?></div>
                <div class="stat-breakdown">
                    <span class="badge-stat badge-success">
                        <?php echo $stats['assets']['available'] ?? 0; ?> Available
                    </span>
                    <span class="badge-stat badge-warning">
                        <?php echo $stats['assets']['borrowed'] ?? 0; ?> Borrowed
                    </span>
                    <span class="badge-stat badge-danger">
                        <?php echo ($stats['assets']['damaged'] ?? 0) + ($stats['assets']['maintenance'] ?? 0); ?> Issues
                    </span>
                </div>
                <a href="assets.php" class="stat-link">Manage assets →</a>
            </div>
        </div>

        <!-- Loans Stats -->
        <div class="stat-card-large">
            <div class="stat-header">
                <h3><i class="fas fa-exchange-alt"></i> Loan Activity</h3>
            </div>
            <div class="stat-content">
                <div class="stat-big-number"><?php echo $total_active_loans; ?></div>
                <div class="stat-breakdown">
                    <span class="badge-stat badge-info">
                        <?php echo $stats['loans']['active'] ?? 0; ?> Active
                    </span>
                    <span class="badge-stat badge-danger">
                        <?php echo $stats['loans']['overdue'] ?? 0; ?> Overdue
                    </span>
                    <span class="badge-stat badge-success">
                        <?php echo $stats['loans']['returned'] ?? 0; ?> Returned
                    </span>
                </div>
                <a href="loans.php" class="stat-link">View all loans →</a>
            </div>
        </div>

        <!-- Categories Stats -->
        <div class="stat-card-large">
            <div class="stat-header">
                <h3><i class="fas fa-tags"></i> Categories</h3>
            </div>
            <div class="stat-content">
                <div class="stat-big-number"><?php echo $total_categories; ?></div>
                <div class="stat-breakdown">
                    <span class="badge-stat badge-warning">
                        <?php echo count($unassigned_categories); ?> Unassigned
                    </span>
                    <span class="badge-stat badge-success">
                        <?php echo $total_categories - count($unassigned_categories); ?> Assigned
                    </span>
                </div>
                <a href="categories.php" class="stat-link">Manage categories →</a>
            </div>
        </div>
    </div>

    <!-- Pending Approvals by Category -->
    <?php if (!empty($pending_approvals)): ?>
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-clock"></i> Pending Approvals by Category</h2>
        </div>
        <div class="card-body">
            <div class="approval-grid">
                <?php foreach ($pending_approvals as $pa): ?>
                    <div class="approval-card">
                        <div class="approval-category">
                            <i class="fas fa-tag"></i>
                            <strong><?php echo $pa['category_name']; ?></strong>
                        </div>
                        <div class="approval-count">
                            <span class="count-badge"><?php echo $pa['pending_count']; ?></span>
                            <small>pending</small>
                        </div>
                        <div class="approval-handler">
                            <?php if ($pa['handler_name']): ?>
                                <i class="fas fa-user"></i> <?php echo $pa['handler_name']; ?>
                            <?php else: ?>
                                <span class="text-danger">
                                    <i class="fas fa-exclamation-triangle"></i> No handler
                                </span>
                            <?php endif; ?>
                        </div>
                        <a href="approvals.php?category=<?php echo $pa['category_id']; ?>" class="approval-link">
                            View approvals →
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="two-column-layout">
        <!-- Admin Performance -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2><i class="fas fa-chart-line"></i> Admin Performance</h2>
            </div>
            <div class="card-body">
                <?php if (empty($admin_performance)): ?>
                    <div class="empty-state-small">
                        <p>No active admins found</p>
                        <a href="manage-admins.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-user-plus"></i> Add Admin
                        </a>
                    </div>
                <?php else: ?>
                    <table class="data-table-compact">
                        <thead>
                            <tr>
                                <th>Admin</th>
                                <th>Categories</th>
                                <th>Approved</th>
                                <th>Rejected</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admin_performance as $admin): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $admin['full_name']; ?></strong>
                                    <small class="text-muted d-block"><?php echo $admin['email']; ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-info">
                                        <?php echo $admin['assigned_categories']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-success">
                                        <?php echo $admin['total_approvals']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-danger">
                                        <?php echo $admin['total_rejections']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Category Distribution -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2><i class="fas fa-chart-pie"></i> Category Distribution</h2>
            </div>
            <div class="card-body">
                <?php if (empty($category_distribution)): ?>
                    <div class="empty-state-small">
                        <p>No categories found</p>
                    </div>
                <?php else: ?>
                    <div class="category-bars">
                        <?php foreach ($category_distribution as $cat): ?>
                            <div class="category-bar-item">
                                <div class="category-bar-header">
                                    <strong><?php echo $cat['category_name']; ?></strong>
                                    <span class="category-count"><?php echo $cat['asset_count']; ?> assets</span>
                                </div>
                                <div class="category-bar-progress">
                                    <?php 
                                    $available_percent = $cat['asset_count'] > 0 ? ($cat['available_count'] / $cat['asset_count']) * 100 : 0;
                                    $borrowed_percent = $cat['asset_count'] > 0 ? ($cat['borrowed_count'] / $cat['asset_count']) * 100 : 0;
                                    ?>
                                    <div class="progress-bar">
                                        <div class="progress-fill progress-available" style="width: <?php echo $available_percent; ?>%"></div>
                                        <div class="progress-fill progress-borrowed" style="width: <?php echo $borrowed_percent; ?>%"></div>
                                    </div>
                                </div>
                                <div class="category-bar-legend">
                                    <span class="legend-item">
                                        <span class="legend-color" style="background: #2ecc71;"></span>
                                        <?php echo $cat['available_count']; ?> Available
                                    </span>
                                    <span class="legend-item">
                                        <span class="legend-color" style="background: #f39c12;"></span>
                                        <?php echo $cat['borrowed_count']; ?> Borrowed
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-history"></i> Recent Pending Requests</h2>
        </div>
        <div class="card-body">
            <?php if (empty($recent_activities)): ?>
                <div class="empty-state-small">
                    <p>No pending requests</p>
                </div>
            <?php else: ?>
                <div class="activity-timeline">
                    <?php foreach ($recent_activities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-header">
                                    <strong><?php echo $activity['user_name']; ?></strong> 
                                    requested 
                                    <span class="highlight"><?php echo $activity['asset_tag']; ?></span>
                                </div>
                                <div class="activity-meta">
                                    <span class="badge badge-info"><?php echo $activity['category_name']; ?></span>
                                    <span class="text-muted">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('M d, Y g:i A', strtotime($activity['activity_date'])); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <h2><i class="fas fa-bolt"></i> Quick Actions</h2>
        <div class="action-buttons-grid">
            <a href="manage-admins.php" class="action-btn">
                <div class="action-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="action-text">
                    <strong>Add Admin</strong>
                    <small>Create new admin account</small>
                </div>
            </a>

            <a href="categories.php" class="action-btn">
                <div class="action-icon" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">
                    <i class="fas fa-plus-circle"></i>
                </div>
                <div class="action-text">
                    <strong>Add Category</strong>
                    <small>Create asset category</small>
                </div>
            </a>

            <a href="assign-categories.php" class="action-btn">
                <div class="action-icon" style="background: linear-gradient(135deg, #e67e22, #d35400);">
                    <i class="fas fa-sitemap"></i>
                </div>
                <div class="action-text">
                    <strong>Assign Categories</strong>
                    <small>Set admin responsibilities</small>
                </div>
            </a>

            <a href="reports.php" class="action-btn">
                <div class="action-icon" style="background: linear-gradient(135deg, #2ecc71, #27ae60);">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="action-text">
                    <strong>View Reports</strong>
                    <small>System analytics</small>
                </div>
            </a>

            <a href="users.php" class="action-btn">
                <div class="action-icon" style="background: linear-gradient(135deg, #1abc9c, #16a085);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="action-text">
                    <strong>Manage Users</strong>
                    <small>View all users</small>
                </div>
            </a>

            <a href="assets.php" class="action-btn">
                <div class="action-icon" style="background: linear-gradient(135deg, #34495e, #2c3e50);">
                    <i class="fas fa-box"></i>
                </div>
                <div class="action-text">
                    <strong>Manage Assets</strong>
                    <small>Add/edit equipment</small>
                </div>
            </a>
        </div>
    </div>
</div>

<style>
.header-actions {
    display: flex;
    gap: 12px;
}

.btn-outline {
    background: white;
    border: 2px solid var(--primary-color);
    color: var(--primary-color);
}

.btn-outline:hover {
    background: var(--primary-color);
    color: white;
}

.stats-grid-main {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card-large {
    background: white;
    border-radius: 16px;
    padding: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s;
}

.stat-card-large:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

.stat-header h3 {
    margin: 0 0 20px 0;
    font-size: 1.1rem;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.stat-header h3 i {
    color: var(--primary-color);
}

.stat-row {
    display: flex;
    justify-content: space-around;
    margin-bottom: 15px;
}

.stat-item {
    text-align: center;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 5px;
}

.stat-label {
    font-size: 0.85rem;
    color: var(--text-light);
}

.stat-big-number {
    font-size: 3rem;
    font-weight: 700;
    color: var(--primary-color);
    text-align: center;
    margin-bottom: 15px;
}

.stat-breakdown {
    display: flex;
    justify-content: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 15px;
}

.badge-stat {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
}

.badge-success { background: rgba(46, 204, 113, 0.2); color: #27ae60; }
.badge-warning { background: rgba(243, 156, 18, 0.2); color: #e67e22; }
.badge-danger { background: rgba(231, 76, 60, 0.2); color: #c0392b; }
.badge-info { background: rgba(52, 152, 219, 0.2); color: #2980b9; }

.stat-link {
    display: block;
    text-align: center;
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
}

.stat-link:hover {
    text-decoration: underline;
}

.approval-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 20px;
}

.approval-card {
    background: white;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    padding: 20px;
    transition: all 0.3s;
}

.approval-card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.approval-category {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 1.1rem;
    margin-bottom: 15px;
}

.approval-category i {
    color: var(--primary-color);
}

.approval-count {
    text-align: center;
    margin: 20px 0;
}

.count-badge {
    display: inline-block;
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
    font-size: 2rem;
    font-weight: 700;
    padding: 10px 25px;
    border-radius: 12px;
    margin-bottom: 5px;
}

.approval-handler {
    text-align: center;
    font-size: 0.9rem;
    color: var(--text-dark);
    margin-bottom: 15px;
}

.approval-link {
    display: block;
    text-align: center;
    background: var(--light-bg);
    padding: 10px;
    border-radius: 8px;
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
}

.approval-link:hover {
    background: var(--primary-color);
    color: white;
}

.two-column-layout {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.data-table-compact {
    width: 100%;
    font-size: 0.9rem;
}

.data-table-compact th {
    padding: 10px;
}

.data-table-compact td {
    padding: 12px 10px;
}

.d-block {
    display: block;
}

.category-bars {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.category-bar-item {
    padding: 15px;
    background: var(--light-bg);
    border-radius: 12px;
}

.category-bar-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
}

.category-count {
    color: var(--text-light);
    font-size: 0.9rem;
}

.progress-bar {
    height: 20px;
    background: #ecf0f1;
    border-radius: 10px;
    overflow: hidden;
    display: flex;
}

.progress-fill {
    height: 100%;
    transition: width 0.3s;
}

.progress-available {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
}

.progress-borrowed {
    background: linear-gradient(135deg, #f39c12, #e67e22);
}

.category-bar-legend {
    display: flex;
    gap: 15px;
    margin-top: 10px;
    font-size: 0.85rem;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
}

.legend-color {
    width: 12px;
    height: 12px;
    border-radius: 3px;
}

.activity-timeline {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.activity-item {
    display: flex;
    gap: 15px;
    padding: 15px;
    background: var(--light-bg);
    border-radius: 12px;
    border-left: 4px solid var(--primary-color);
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, #f39c12, #e67e22);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-header {
    margin-bottom: 8px;
    color: var(--text-dark);
}

.highlight {
    color: var(--primary-color);
    font-weight: 600;
}

.activity-meta {
    display: flex;
    gap: 15px;
    align-items: center;
    font-size: 0.85rem;
}

.quick-actions {
    margin-top: 30px;
}

.quick-actions h2 {
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.action-buttons-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 15px;
}

.action-btn {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 20px;
    background: white;
    border: 2px solid var(--border-color);
    border-radius: 12px;
    text-decoration: none;
    transition: all 0.3s;
}

.action-btn:hover {
    border-color: var(--primary-color);
    transform: translateY(-3px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

.action-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.action-text strong {
    display: block;
    color: var(--text-dark);
    margin-bottom: 4px;
}

.action-text small {
    display: block;
    color: var(--text-light);
    font-size: 0.85rem;
}

.empty-state-small {
    text-align: center;
    padding: 40px 20px;
    color: var(--text-light);
}

@media (max-width: 1024px) {
    .two-column-layout {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 768px) {
    .stats-grid-main {
        grid-template-columns: 1fr;
    }
    
    .approval-grid {
        grid-template-columns: 1fr;
    }
    
    .action-buttons-grid {
        grid-template-columns: 1fr;
    }
    
    .header-actions {
        flex-direction: column;
        width: 100%;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
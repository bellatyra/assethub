<?php
require_once '../config/config.php';
requireAdmin(); // Only admins can access

$page_title = "Admin Dashboard";

// Get statistics
$stats = [];

// Total Assets
$result = $conn->query("SELECT COUNT(*) as total FROM assets");
$stats['total_assets'] = $result->fetch_assoc()['total'];

// Available Assets
$result = $conn->query("SELECT COUNT(*) as total FROM assets WHERE status = 'available'");
$stats['available_assets'] = $result->fetch_assoc()['total'];

// Active Loans
$result = $conn->query("SELECT COUNT(*) as total FROM loans WHERE loan_status = 'active'");
$stats['active_loans'] = $result->fetch_assoc()['total'];

// Overdue Loans
$result = $conn->query("SELECT COUNT(*) as total FROM loans WHERE loan_status = 'overdue'");
$stats['overdue_loans'] = $result->fetch_assoc()['total'];

// Pending Approvals
$result = $conn->query("SELECT COUNT(*) as total FROM loans WHERE approval_status = 'pending'");
$stats['pending_approvals'] = $result->fetch_assoc()['total'];

// Total Users
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'user' AND status = 'active'");
$stats['total_users'] = $result->fetch_assoc()['total'];

// Recent Loan Requests (last 5)
$recent_loans = [];
$sql = "SELECT l.*, u.full_name, u.department, a.asset_tag, a.model, ac.category_name 
        FROM loans l
        JOIN users u ON l.user_id = u.user_id
        JOIN assets a ON l.asset_id = a.asset_id
        JOIN asset_categories ac ON a.category_id = ac.category_id
        WHERE l.approval_status = 'pending'
        ORDER BY l.request_date DESC
        LIMIT 5";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_loans[] = $row;
    }
}

// Overdue Items
$overdue_items = [];
$sql = "SELECT l.*, u.full_name, u.email, u.mobile, a.asset_tag, a.model, ac.category_name,
        DATEDIFF(CURDATE(), l.expected_return_date) as days_overdue
        FROM loans l
        JOIN users u ON l.user_id = u.user_id
        JOIN assets a ON l.asset_id = a.asset_id
        JOIN asset_categories ac ON a.category_id = ac.category_id
        WHERE l.loan_status = 'overdue'
        ORDER BY days_overdue DESC
        LIMIT 5";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $overdue_items[] = $row;
    }
}

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <h1><i class="fas fa-dashboard"></i> Admin Dashboard</h1>
        <p>Welcome back, <?php echo $current_user['full_name']; ?>!</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card stat-primary">
            <div class="stat-icon">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $stats['total_assets']; ?></h3>
                <p>Total Assets</p>
            </div>
        </div>

        <div class="stat-card stat-success">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $stats['available_assets']; ?></h3>
                <p>Available Assets</p>
            </div>
        </div>

        <div class="stat-card stat-info">
            <div class="stat-icon">
                <i class="fas fa-handshake"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $stats['active_loans']; ?></h3>
                <p>Active Loans</p>
            </div>
        </div>

        <div class="stat-card stat-danger">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $stats['overdue_loans']; ?></h3>
                <p>Overdue Items</p>
            </div>
        </div>

        <div class="stat-card stat-warning">
            <div class="stat-icon">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $stats['pending_approvals']; ?></h3>
                <p>Pending Approvals</p>
            </div>
        </div>

        <div class="stat-card stat-secondary">
            <div class="stat-icon">
                <i class="fas fa-users"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $stats['total_users']; ?></h3>
                <p>Active Users</p>
            </div>
        </div>
    </div>

    <!-- Two Column Layout -->
    <div class="dashboard-grid">
        <!-- Pending Approvals -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2><i class="fas fa-clock"></i> Pending Loan Approvals</h2>
                <a href="approvals.php" class="btn-view-all">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($recent_loans)): ?>
                    <div class="empty-state">
                        <i class="fas fa-check-circle"></i>
                        <p>No pending approvals</p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Asset</th>
                                <th>Category</th>
                                <th>Return Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_loans as $loan): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $loan['full_name']; ?></strong><br>
                                    <small><?php echo $loan['department']; ?></small>
                                </td>
                                <td><?php echo $loan['asset_tag'] . ' - ' . $loan['model']; ?></td>
                                <td><span class="badge badge-info"><?php echo $loan['category_name']; ?></span></td>
                                <td><?php echo formatDate($loan['expected_return_date']); ?></td>
                                <td>
                                    <a href="approvals.php?loan_id=<?php echo $loan['loan_id']; ?>" class="btn-action btn-approve">
                                        <i class="fas fa-eye"></i> Review
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- Overdue Items -->
        <div class="dashboard-card">
            <div class="card-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Overdue Items</h2>
                <a href="loans.php?filter=overdue" class="btn-view-all">View All</a>
            </div>
            <div class="card-body">
                <?php if (empty($overdue_items)): ?>
                    <div class="empty-state">
                        <i class="fas fa-smile"></i>
                        <p>No overdue items</p>
                    </div>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Asset</th>
                                <th>Days Overdue</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($overdue_items as $item): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $item['full_name']; ?></strong>
                                </td>
                                <td><?php echo $item['asset_tag'] . ' - ' . $item['model']; ?></td>
                                <td>
                                    <span class="badge badge-danger">
                                        <?php echo $item['days_overdue']; ?> days
                                    </span>
                                </td>
                                <td>
                                    <a href="mailto:<?php echo $item['email']; ?>" class="btn-action">
                                        <i class="fas fa-envelope"></i>
                                    </a>
                                    <a href="tel:<?php echo $item['mobile']; ?>" class="btn-action">
                                        <i class="fas fa-phone"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
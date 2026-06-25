<?php
require_once '../config/config.php';
requireAdmin(); // Only admins can access

$page_title = "Manage Assets";

// Handle Delete Asset
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $asset_id = clean($_GET['delete']);
    
    // Check if asset is currently on loan
    $check = $conn->query("SELECT COUNT(*) as count FROM loans WHERE asset_id = '$asset_id' AND loan_status = 'active'");
    $result = $check->fetch_assoc();
    
    if ($result['count'] > 0) {
        $error_msg = "Cannot delete asset - it's currently on loan!";
    } else {
        $delete_sql = "DELETE FROM assets WHERE asset_id = '$asset_id'";
        if ($conn->query($delete_sql)) {
            $success_msg = "Asset deleted successfully!";
        } else {
            $error_msg = "Error deleting asset: " . $conn->error;
        }
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? clean($_GET['category']) : '';
$status_filter = isset($_GET['status']) ? clean($_GET['status']) : '';

// Build query
$sql = "SELECT a.*, ac.category_name, ac.requires_approval 
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.category_id
        WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (a.asset_tag LIKE '%$search%' OR a.model LIKE '%$search%' OR a.brand LIKE '%$search%' OR a.serial_number LIKE '%$search%')";
}

if (!empty($category_filter)) {
    $sql .= " AND a.category_id = '$category_filter'";
}

if (!empty($status_filter)) {
    $sql .= " AND a.status = '$status_filter'";
}

$sql .= " ORDER BY a.created_at DESC";

$assets_result = $conn->query($sql);

// Get all categories for filter dropdown
$categories = [];
$cat_result = $conn->query("SELECT * FROM asset_categories ORDER BY category_name");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Get statistics
$total_assets = $conn->query("SELECT COUNT(*) as total FROM assets")->fetch_assoc()['total'];
$available_assets = $conn->query("SELECT COUNT(*) as total FROM assets WHERE status = 'available'")->fetch_assoc()['total'];
$borrowed_assets = $conn->query("SELECT COUNT(*) as total FROM assets WHERE status = 'borrowed'")->fetch_assoc()['total'];
$maintenance_assets = $conn->query("SELECT COUNT(*) as total FROM assets WHERE status = 'maintenance'")->fetch_assoc()['total'];

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-laptop"></i> Manage Assets</h1>
            <p>Add, edit, and manage all IT assets</p>
        </div>
        <a href="add-asset.php" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Asset
        </a>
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
            <div class="stat-icon">
                <i class="fas fa-box"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $total_assets; ?></h3>
                <p>Total Assets</p>
            </div>
        </div>

        <div class="stat-card stat-success">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $available_assets; ?></h3>
                <p>Available</p>
            </div>
        </div>

        <div class="stat-card stat-warning">
            <div class="stat-icon">
                <i class="fas fa-handshake"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $borrowed_assets; ?></h3>
                <p>On Loan</p>
            </div>
        </div>

        <div class="stat-card stat-danger">
            <div class="stat-icon">
                <i class="fas fa-wrench"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $maintenance_assets; ?></h3>
                <p>Maintenance</p>
            </div>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="filter-section">
        <form method="GET" action="" class="filter-form">
            <div class="filter-group">
                <input type="text" name="search" placeholder="Search by tag, model, brand, serial..." 
                       value="<?php echo $search; ?>" class="form-control">
            </div>

            <div class="filter-group">
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['category_id']; ?>" 
                                <?php echo $category_filter == $cat['category_id'] ? 'selected' : ''; ?>>
                            <?php echo $cat['category_name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="available" <?php echo $status_filter == 'available' ? 'selected' : ''; ?>>Available</option>
                    <option value="borrowed" <?php echo $status_filter == 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                    <option value="maintenance" <?php echo $status_filter == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                    <option value="damaged" <?php echo $status_filter == 'damaged' ? 'selected' : ''; ?>>Damaged</option>
                    <option value="retired" <?php echo $status_filter == 'retired' ? 'selected' : ''; ?>>Retired</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Filter
            </button>

            <a href="assets.php" class="btn btn-secondary">
                <i class="fas fa-redo"></i> Reset
            </a>
        </form>
    </div>

    <!-- Assets Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Assets List</h2>
        </div>
        <div class="card-body">
            <?php if ($assets_result && $assets_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Asset Tag</th>
                                <th>Category</th>
                                <th>Brand/Model</th>
                                <th>Serial Number</th>
                                <th>Status</th>
                                <th>Condition</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($asset = $assets_result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?php echo $asset['asset_tag']; ?></strong>
                                    <?php if ($asset['requires_approval']): ?>
                                        <br><span class="badge badge-warning" style="font-size: 0.7rem;">Requires Approval</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-info">
                                        <?php echo $asset['category_name'] ?? 'N/A'; ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo $asset['brand']; ?></strong><br>
                                    <small><?php echo $asset['model']; ?></small>
                                </td>
                                <td>
                                    <small class="text-muted"><?php echo $asset['serial_number'] ?? 'N/A'; ?></small>
                                </td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    switch($asset['status']) {
                                        case 'available':
                                            $status_class = 'badge-success';
                                            break;
                                        case 'borrowed':
                                            $status_class = 'badge-warning';
                                            break;
                                        case 'maintenance':
                                        case 'damaged':
                                            $status_class = 'badge-danger';
                                            break;
                                        case 'retired':
                                            $status_class = 'badge-secondary';
                                            break;
                                        default:
                                            $status_class = 'badge-info';
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo ucfirst($asset['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $condition_class = '';
                                    switch($asset['condition_status']) {
                                        case 'excellent':
                                            $condition_class = 'text-success';
                                            break;
                                        case 'good':
                                            $condition_class = 'text-info';
                                            break;
                                        case 'fair':
                                            $condition_class = 'text-warning';
                                            break;
                                        case 'poor':
                                            $condition_class = 'text-danger';
                                            break;
                                    }
                                    ?>
                                    <span class="<?php echo $condition_class; ?>">
                                        <?php echo ucfirst($asset['condition_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view-asset.php?id=<?php echo $asset['asset_id']; ?>" 
                                           class="btn-icon btn-info" title="View Details">
                                            <i class="fas fa-eye
"></i>
                                        </a>    
                                        <a href="edit-asset.php?id=<?php echo $asset['asset_id']; ?>" 
                                           class="btn-icon btn-primary" title="Edit Asset">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="assets.php?delete=<?php echo $asset['asset_id']; ?>" 
                                           class="btn-icon btn-danger" 
                                           title="Delete Asset" 
                                           onclick="return confirm('Are you sure you want to delete this asset?');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </div>
                                </td>
                                
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No assets found</p>
                    <a href="add-asset.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Your First Asset
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.btn {
    padding: 12px 24px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    border: none;
    cursor: pointer;
}

.btn-primary {
    background: var(--primary-color);
    color: white;
}

.btn-primary:hover {
    background: var(--primary-dark);
    transform: translateY(-2px);
}

.btn-secondary {
    background: #95a5a6;
    color: white;
}

.btn-secondary:hover {
    background: #7f8c8d;
}

.stats-grid-4 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.filter-section {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr auto auto;
    gap: 15px;
    align-items: center;
}

.form-control {
    padding: 12px 15px;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 0.95rem;
    transition: border-color 0.3s;
    width: 100%;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
}

.table-responsive {
    overflow-x: auto;
}

.action-buttons {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.btn-icon {
    padding: 8px 12px;
    border-radius: 6px;
    color: white;
    text-decoration: none;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: none;
    cursor: pointer;
}

.btn-icon i {
    font-size: 0.9rem;
}

.btn-icon.btn-info {
    background: #3498db;
}

.btn-icon.btn-info:hover {
    background: #2980b9;
}

.btn-icon.btn-primary {
    background: var(--primary-color);
}

.btn-icon.btn-primary:hover {
    background: var(--primary-dark);
}

.btn-icon.btn-success {
    background: #27ae60;
}

.btn-icon.btn-success:hover {
    background: #229954;
}

.btn-icon.btn-secondary {
    background: #95a5a6;
}

.btn-icon.btn-secondary:hover {
    background: #7f8c8d;
}

.btn-icon.btn-danger {
    background: #e74c3c;
}

.btn-icon.btn-danger:hover {
    background: #c0392b;
}

.text-muted {
    color: var(--text-light);
}

.text-success {
    color: #27ae60;
    font-weight: 600;
}

.text-info {
    color: #3498db;
    font-weight: 600;
}

.text-warning {
    color: #f39c12;
    font-weight: 600;
}

.text-danger {
    color: #e74c3c;
    font-weight: 600;
}

.alert {
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.alert-success {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.alert-danger {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

@media (max-width: 968px) {
    .filter-form {
        grid-template-columns: 1fr;
    }
    
    .page-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }
    
    .stats-grid-4 {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>

<?php include '../includes/footer.php'; ?>
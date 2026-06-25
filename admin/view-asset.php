<?php
require_once '../config/config.php';
requireAdmin();

$page_title = "View Asset Details";

// Get asset ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('admin/assets.php');
}

$asset_id = clean($_GET['id']);

// Get asset details
$sql = "SELECT a.*, ac.category_name, ac.requires_approval 
        FROM assets a
        LEFT JOIN asset_categories ac ON a.category_id = ac.category_id
        WHERE a.asset_id = '$asset_id'
        LIMIT 1";
$result = $conn->query($sql);

if (!$result || $result->num_rows === 0) {
    $_SESSION['error_msg'] = "Asset not found";
    redirect('admin/assets.php');
}

$asset = $result->fetch_assoc();

// Get loan history
$loan_history = [];
$loan_sql = "SELECT l.*, u.full_name, u.department, u.email
             FROM loans l
             JOIN users u ON l.user_id = u.user_id
             WHERE l.asset_id = '$asset_id'
             ORDER BY l.request_date DESC
             LIMIT 10";
$loan_result = $conn->query($loan_sql);
if ($loan_result) {
    while ($row = $loan_result->fetch_assoc()) {
        $loan_history[] = $row;
    }
}

// Get maintenance history
$maintenance_history = [];
$maint_sql = "SELECT * FROM maintenance_records 
              WHERE asset_id = '$asset_id'
              ORDER BY maintenance_date DESC
              LIMIT 5";
$maint_result = $conn->query($maint_sql);
if ($maint_result) {
    while ($row = $maint_result->fetch_assoc()) {
        $maintenance_history[] = $row;
    }
}

// Get current loan if any
$current_loan = null;
$current_sql = "SELECT l.*, u.full_name, u.department, u.email, u.mobile
                FROM loans l
                JOIN users u ON l.user_id = u.user_id
                WHERE l.asset_id = '$asset_id' AND l.loan_status = 'active'
                LIMIT 1";
$current_result = $conn->query($current_sql);
if ($current_result && $current_result->num_rows > 0) {
    $current_loan = $current_result->fetch_assoc();
}

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-laptop"></i> Asset Details</h1>
            <p>Complete information about this asset</p>
        </div>
        <div class="header-actions">
            <a href="edit-asset.php?id=<?php echo $asset_id; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Edit Asset
            </a>
            <a href="assets.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Assets
            </a>
        </div>
    </div>

    <!-- Asset Overview -->
    <div class="asset-overview">
        <div class="overview-card asset-info">
            <div class="card-header">
                <h2><i class="fas fa-info-circle"></i> Asset Information</h2>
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
                <span class="badge <?php echo $status_class; ?> badge-large">
                    <?php echo ucfirst($asset['status']); ?>
                </span>
            </div>
            <div class="card-body">
                <div class="info-grid">
                    <div class="info-item">
                        <label>Asset Tag</label>
                        <strong class="asset-tag-display"><?php echo $asset['asset_tag']; ?></strong>
                    </div>
                    <div class="info-item">
                        <label>Category</label>
                        <span class="badge badge-info">
                            <?php echo $asset['category_name']; ?>
                        </span>
                        <?php if ($asset['requires_approval']): ?>
                            <br><small class="text-muted">Requires Approval</small>
                        <?php endif; ?>
                    </div>
                    <div class="info-item">
                        <label>Brand</label>
                        <strong><?php echo $asset['brand']; ?></strong>
                    </div>
                    <div class="info-item">
                        <label>Model</label>
                        <strong><?php echo $asset['model']; ?></strong>
                    </div>
                    <div class="info-item">
                        <label>Serial Number</label>
                        <span><?php echo $asset['serial_number'] ?? 'N/A'; ?></span>
                    </div>
                    <div class="info-item">
                        <label>Condition</label>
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
                        <strong class="<?php echo $condition_class; ?>">
                            <?php echo ucfirst($asset['condition_status']); ?>
                        </strong>
                    </div>
                    <div class="info-item">
                        <label>Purchase Date</label>
                        <span><?php echo $asset['purchase_date'] ? formatDate($asset['purchase_date']) : 'N/A'; ?></span>
                    </div>
                    <div class="info-item">
                        <label>Purchase Price</label>
                        <span><?php echo $asset['purchase_price'] ? 'RM ' . number_format($asset['purchase_price'], 2) : 'N/A'; ?></span>
                    </div>
                </div>
                
                <?php if (!empty($asset['notes'])): ?>
                    <div class="notes-section">
                        <label>Notes</label>
                        <p><?php echo nl2br($asset['notes']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="overview-card qr-section">
            <div class="card-header">
                <h2><i class="fas fa-qrcode"></i> QR Code</h2>
            </div>
            <div class="card-body text-center">
                <?php if ($asset['qr_code_path']): ?>
                    <div class="qr-code-container">
                        <img src="<?php echo SITE_URL . '/' . $asset['qr_code_path']; ?>" 
                             alt="QR Code" class="qr-code-image">
                        <p class="qr-code-label"><?php echo $asset['asset_tag']; ?></p>
                        <a href="<?php echo SITE_URL . '/' . $asset['qr_code_path']; ?>" 
                           class="btn btn-primary" download>
                            <i class="fas fa-download"></i> Download QR
                        </a>
                    </div>
                <?php else: ?>
                    <div class="qr-placeholder">
                        <i class="fas fa-qrcode"></i>
                        <p>No QR Code Generated</p>
                        <a href="../api/generate-qr.php?asset_id=<?php echo $asset_id; ?>" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Generate QR Code
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Current Loan Status -->
    <?php if ($current_loan): ?>
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-user-clock"></i> Currently Borrowed By</h2>
            <span class="badge badge-warning">Active Loan</span>
        </div>
        <div class="card-body">
            <div class="current-loan-info">
                <div class="borrower-info">
                    <h3><?php echo $current_loan['full_name']; ?></h3>
                    <p><i class="fas fa-building"></i> <?php echo $current_loan['department']; ?></p>
                    <p><i class="fas fa-envelope"></i> <?php echo $current_loan['email']; ?></p>
                    <p><i class="fas fa-phone"></i> <?php echo $current_loan['mobile']; ?></p>
                </div>
                <div class="loan-details">
                    <div class="detail-item">
                        <label>Loan Date</label>
                        <span><?php echo formatDate($current_loan['loan_date'] ?? $current_loan['request_date']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Expected Return</label>
                        <span><?php echo formatDate($current_loan['expected_return_date']); ?></span>
                    </div>
                    <div class="detail-item">
                        <label>Purpose</label>
                        <span><?php echo $current_loan['purpose'] ?? 'N/A'; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Loan History -->
     <br>
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-history"></i> Loan History</h2>
        </div>
        <div class="card-body">
            <?php if (empty($loan_history)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No loan history for this asset</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Borrower</th>
                            <th>Department</th>
                            <th>Loan Date</th>
                            <th>Return Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loan_history as $loan): ?>
                        <tr>
                            <td><strong><?php echo $loan['full_name']; ?></strong></td>
                            <td><?php echo $loan['department']; ?></td>
                            <td><?php echo formatDate($loan['loan_date'] ?? $loan['request_date']); ?></td>
                            <td>
                                <?php 
                                if ($loan['actual_return_date']) {
                                    echo formatDate($loan['actual_return_date']);
                                } else {
                                    echo formatDate($loan['expected_return_date']) . ' (Expected)';
                                }
                                ?>
                            </td>
                            <td>
                                <?php
                                $loan_status_class = '';
                                switch($loan['loan_status']) {
                                    case 'active':
                                        $loan_status_class = 'badge-warning';
                                        break;
                                    case 'returned':
                                        $loan_status_class = 'badge-success';
                                        break;
                                    case 'overdue':
                                        $loan_status_class = 'badge-danger';
                                        break;
                                    default:
                                        $loan_status_class = 'badge-secondary';
                                }
                                ?>
                                <span class="badge <?php echo $loan_status_class; ?>">
                                    <?php echo ucfirst($loan['loan_status']); ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- Maintenance History -->
    <?php if (!empty($maintenance_history)): ?>
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-wrench"></i> Maintenance History</h2>
        </div>
        <div class="card-body">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Performed By</th>
                        <th>Cost</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($maintenance_history as $maint): ?>
                    <tr>
                        <td>
                            <span class="badge badge-info">
                                <?php echo ucfirst($maint['maintenance_type']); ?>
                            </span>
                        </td>
                        <td><?php echo formatDate($maint['maintenance_date']); ?></td>
                        <td><?php echo $maint['description'] ?? 'N/A'; ?></td>
                        <td><?php echo $maint['performed_by'] ?? 'N/A'; ?></td>
                        <td><?php echo $maint['cost'] ? 'RM ' . number_format($maint['cost'], 2) : 'N/A'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.btn-secondary {
    background: linear-gradient(135deg, #34495e, #2c3e50) !important;
    color: white !important;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #2c3e50, #1a252f) !important;
}
.btn-primary {
    background: linear-gradient(135deg, #1abc9c, #16a085) !important;
    color: white !important;
}

.btn-primary:hover {
    background: linear-gradient(135deg, #16a085, #138d75) !important;
}


.header-actions {
    display: flex;
    gap: 10px;
}

.asset-overview {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 20px;
    margin-bottom: 30px;
}

.overview-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
}

.badge-large {
    font-size: 1rem;
    padding: 8px 16px;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.info-item {
    display: flex;
    flex-direction: column;
}

.info-item label {
    font-size: 0.85rem;
    color: var(--text-light);
    margin-bottom: 5px;
}

.asset-tag-display {
    font-size: 1.5rem;
    color: var(--primary-color);
}

.notes-section {
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid var(--border-color);
}

.notes-section label {
    font-weight: 600;
    margin-bottom: 10px;
    display: block;
}

.qr-section .card-body {
    padding: 30px;
}

.qr-code-container {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 15px;
}

.qr-code-image {
    width: 200px;
    height: 200px;
    border: 3px solid var(--border-color);
    border-radius: 8px;
    padding: 10px;
}

.qr-code-label {
    font-weight: 600;
    font-size: 1.1rem;
    color: var(--text-dark);
}

.qr-placeholder {
    padding: 40px 20px;
    color: var(--text-light);
}

.qr-placeholder i {
    font-size: 4rem;
    margin-bottom: 15px;
    opacity: 0.3;
}

.current-loan-info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.borrower-info h3 {
    margin-bottom: 15px;
    color: var(--text-dark);
}

.borrower-info p {
    margin: 8px 0;
    color: var(--text-light);
    display: flex;
    align-items: center;
    gap: 10px;
}

.loan-details {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.detail-item {
    display: flex;
    flex-direction: column;
}

.detail-item label {
    font-size: 0.85rem;
    color: var(--text-light);
    margin-bottom: 5px;
}

@media (max-width: 968px) {
    .asset-overview {
        grid-template-columns: 1fr;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .current-loan-info {
        grid-template-columns: 1fr;
    }
    
    .header-actions {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
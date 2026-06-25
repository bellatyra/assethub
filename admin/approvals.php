<?php
require_once '../config/config.php';
requireAdmin(); // Both admin and super admin can access

$page_title = "Loan Approvals";

$current_user = getCurrentUser();
$is_super_admin = isSuperAdmin();

// Handle Approve Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve') {
    $loan_id = clean($_POST['loan_id']);
    
    // Approve the loan
    if (approveLoan($loan_id, $current_user['user_id'])) {
        $success_msg = "Loan approved successfully!";
        // TODO: Send approval email to user
    } else {
        $error_msg = "Failed to approve loan";
    }
}

// Handle Reject Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reject') {
    $loan_id = clean($_POST['loan_id']);
    $reason = clean($_POST['rejection_reason']);
    
    if (empty($reason)) {
        $error_msg = "Please provide a reason for rejection";
    } else {
        // Reject the loan
        if (rejectLoan($loan_id, $current_user['user_id'], $reason)) {
            $success_msg = "Loan request rejected";
            // TODO: Send rejection email to user
        } else {
            $error_msg = "Failed to reject loan";
        }
    }
}

// Get pending approvals
if ($is_super_admin) {
    // Super admin sees all pending approvals
    $pending_loans = getPendingApprovals();
} else {
    // Regular admin sees only their assigned categories
    $pending_loans = getPendingApprovals($current_user['user_id']);
}

// Get statistics
$total_pending = count($pending_loans);
$urgent_count = 0; // Requests older than 2 days
$today_count = 0;

$two_days_ago = date('Y-m-d H:i:s', strtotime('-2 days'));
$today = date('Y-m-d');

foreach ($pending_loans as $loan) {
    if ($loan['request_date'] < $two_days_ago) {
        $urgent_count++;
    }
    if (date('Y-m-d', strtotime($loan['request_date'])) == $today) {
        $today_count++;
    }
}

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-check-circle"></i> Loan Approvals</h1>
            <p>Review and approve pending loan requests</p>
        </div>
        <div class="header-actions">
            <a href="loans.php" class="btn btn-outline">
                <i class="fas fa-list"></i> All Loans
            </a>
        </div>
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
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $total_pending; ?></h3>
                <p>Pending Approvals</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $urgent_count; ?></h3>
                <p>Urgent (>2 Days)</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $today_count; ?></h3>
                <p>Requested Today</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="stat-info">
                <h3><?php echo $is_super_admin ? 'All' : 'Assigned'; ?></h3>
                <p>Categories</p>
            </div>
        </div>
    </div>

    <!-- Pending Approvals List -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Pending Approval Requests</h2>
            <?php if (!$is_super_admin): ?>
                <span class="badge badge-info">
                    <i class="fas fa-info-circle"></i> Showing only categories assigned to you
                </span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($pending_loans)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-double"></i>
                    <h3>All Caught Up!</h3>
                    <p>No pending approvals at the moment</p>
                    <a href="loans.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> View All Loans
                    </a>
                </div>
            <?php else: ?>
                <div class="approvals-list">
                    <?php foreach ($pending_loans as $loan): ?>
                        <?php
                        $days_pending = floor((time() - strtotime($loan['request_date'])) / 86400);
                        $is_urgent = $days_pending >= 2;
                        ?>
                        <div class="approval-card <?php echo $is_urgent ? 'urgent' : ''; ?>">
                            <!-- Header -->
                            <div class="approval-header">
                                <div class="approval-badge">
                                    <?php if ($is_urgent): ?>
                                        <span class="badge badge-danger">
                                            <i class="fas fa-exclamation-triangle"></i> URGENT
                                        </span>
                                    <?php endif; ?>
                                    <span class="badge badge-warning">
                                        <i class="fas fa-clock"></i> <?php echo $days_pending; ?> day<?php echo $days_pending != 1 ? 's' : ''; ?> ago
                                    </span>
                                </div>
                                <div class="request-id">
                                    Request #<?php echo $loan['loan_id']; ?>
                                </div>
                            </div>

                            <!-- User Info -->
                            <div class="approval-user">
                                <div class="user-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="user-details">
                                    <h3><?php echo $loan['user_name']; ?></h3>
                                    <div class="user-meta">
                                        <span><i class="fas fa-envelope"></i> <?php echo $loan['email']; ?></span>
                                        <span><i class="fas fa-building"></i> <?php echo $loan['department']; ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Asset Info -->
                            <div class="approval-asset">
                                <div class="asset-icon">
                                    <i class="fas fa-laptop"></i>
                                </div>
                                <div class="asset-details">
                                    <h4><?php echo $loan['asset_tag']; ?></h4>
                                    <p class="asset-name"><?php echo $loan['brand'] . ' ' . $loan['model']; ?></p>
                                    <span class="category-badge">
                                        <i class="fas fa-tag"></i> <?php echo $loan['category_name']; ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Loan Details -->
                            <div class="approval-details">
                                <div class="detail-row">
                                    <span class="detail-label">
                                        <i class="fas fa-calendar-plus"></i> Requested:
                                    </span>
                                    <span class="detail-value">
                                        <?php echo displayDateTime($loan['request_date']); ?>
                                    </span>
                                </div>
                                <div class="detail-row">
                                    <span class="detail-label">
                                        <i class="fas fa-calendar-check"></i> Expected Return:
                                    </span>
                                    <span class="detail-value">
                                        <?php echo displayDate($loan['expected_return_date']); ?>
                                    </span>
                                </div>
                                <?php if (!empty($loan['purpose'])): ?>
                                    <div class="detail-row">
                                        <span class="detail-label">
                                            <i class="fas fa-comment-dots"></i> Purpose:
                                        </span>
                                        <span class="detail-value">
                                            <?php echo $loan['purpose']; ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Action Buttons -->
                            <div class="approval-actions">
                                <button class="btn btn-success" onclick="openApproveModal(<?php echo $loan['loan_id']; ?>, '<?php echo addslashes($loan['user_name']); ?>', '<?php echo addslashes($loan['asset_tag']); ?>')">
                                    <i class="fas fa-check"></i> Approve
                                </button>
                                <button class="btn btn-danger" onclick="openRejectModal(<?php echo $loan['loan_id']; ?>, '<?php echo addslashes($loan['user_name']); ?>', '<?php echo addslashes($loan['asset_tag']); ?>')">
                                    <i class="fas fa-times"></i> Reject
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Approve Confirmation Modal -->
<div id="approveModal" class="modal">
    <div class="modal-content modal-small">
        <div class="modal-header" style="background: linear-gradient(135deg, #2ecc71, #27ae60);">
            <h2><i class="fas fa-check-circle"></i> Approve Loan Request</h2>
            <button class="modal-close" onclick="closeApproveModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="approve">
            <input type="hidden" name="loan_id" id="approve_loan_id">
            <div class="modal-body">
                <div class="confirmation-message">
                    <div class="confirmation-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h3>Confirm Approval</h3>
                    <p>Are you sure you want to approve this loan request?</p>
                    <div class="confirmation-details">
                        <strong>User:</strong> <span id="approve_user_name"></span><br>
                        <strong>Asset:</strong> <span id="approve_asset_tag"></span>
                    </div>
                    <div class="confirmation-note">
                        <i class="fas fa-info-circle"></i>
                        The user will be notified via email and can collect the asset.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeApproveModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Approve Request
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" class="modal">
    <div class="modal-content modal-small">
        <div class="modal-header" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
            <h2><i class="fas fa-times-circle"></i> Reject Loan Request</h2>
            <button class="modal-close" onclick="closeRejectModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="loan_id" id="reject_loan_id">
            <div class="modal-body">
                <div class="confirmation-message">
                    <div class="confirmation-icon danger">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h3>Reject Loan Request</h3>
                    <p>Please provide a reason for rejecting this request:</p>
                    <div class="confirmation-details">
                        <strong>User:</strong> <span id="reject_user_name"></span><br>
                        <strong>Asset:</strong> <span id="reject_asset_tag"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="rejection_reason">
                        <i class="fas fa-comment"></i> Rejection Reason <span class="required">*</span>
                    </label>
                    <textarea id="rejection_reason" 
                              name="rejection_reason" 
                              class="form-control" 
                              rows="4" 
                              placeholder="E.g., Asset is currently under maintenance, Not available for the requested period..."
                              required></textarea>
                    <small class="form-text">
                        <i class="fas fa-info-circle"></i> This reason will be sent to the user
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeRejectModal()">
                    <i class="fas fa-arrow-left"></i> Cancel
                </button>
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-times"></i> Reject Request
                </button>
            </div>
        </form>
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

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    gap: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: all 0.3s;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

.stat-icon {
    width: 70px;
    height: 70px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    color: white;
    flex-shrink: 0;
}

.stat-info h3 {
    font-size: 2rem;
    margin: 0 0 5px 0;
    color: var(--text-dark);
}

.stat-info p {
    margin: 0;
    color: var(--text-light);
    font-size: 0.9rem;
}

.badge-info {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    padding: 8px 15px;
    border-radius: 8px;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.empty-state {
    text-align: center;
    padding: 80px 20px;
}

.empty-state i {
    font-size: 5rem;
    color: var(--primary-color);
    margin-bottom: 20px;
    opacity: 0.3;
}

.empty-state h3 {
    font-size: 1.5rem;
    color: var(--text-dark);
    margin-bottom: 10px;
}

.empty-state p {
    font-size: 1.1rem;
    color: var(--text-light);
    margin-bottom: 25px;
}

.approvals-list {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.approval-card {
    background: white;
    border: 2px solid var(--border-color);
    border-radius: 16px;
    padding: 25px;
    transition: all 0.3s;
}

.approval-card:hover {
    border-color: var(--primary-color);
    box-shadow: 0 4px 20px rgba(46, 204, 113, 0.15);
    transform: translateY(-2px);
}

.approval-card.urgent {
    border-left: 6px solid #e74c3c;
    background: linear-gradient(to right, rgba(231, 76, 60, 0.05), white);
}

.approval-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--border-color);
}

.approval-badge {
    display: flex;
    gap: 10px;
}

.request-id {
    font-weight: 600;
    color: var(--text-light);
    font-size: 0.9rem;
}

.approval-user {
    display: flex;
    gap: 20px;
    align-items: center;
    margin-bottom: 20px;
    padding: 15px;
    background: var(--light-bg);
    border-radius: 12px;
}

.user-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.user-details h3 {
    margin: 0 0 8px 0;
    font-size: 1.2rem;
    color: var(--text-dark);
}

.user-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    font-size: 0.85rem;
    color: var(--text-light);
}

.user-meta span {
    display: flex;
    align-items: center;
    gap: 5px;
}

.approval-asset {
    display: flex;
    gap: 15px;
    align-items: center;
    padding: 20px;
    background: linear-gradient(135deg, rgba(46, 204, 113, 0.05), rgba(39, 174, 96, 0.05));
    border-radius: 12px;
    margin-bottom: 20px;
}

.asset-icon {
    width: 50px;
    height: 50px;
    border-radius: 12px;
    background: var(--primary-color);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.asset-details h4 {
    margin: 0 0 5px 0;
    font-size: 1.1rem;
    color: var(--text-dark);
}

.asset-name {
    margin: 0 0 8px 0;
    color: var(--text-light);
    font-size: 0.9rem;
}

.category-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    background: white;
    padding: 5px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    color: var(--primary-color);
    font-weight: 600;
}

.approval-details {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 20px;
    padding: 15px;
    background: var(--light-bg);
    border-radius: 10px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: start;
    font-size: 0.95rem;
}

.detail-label {
    color: var(--text-light);
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}

.detail-label i {
    color: var(--primary-color);
}

.detail-value {
    color: var(--text-dark);
    font-weight: 600;
    text-align: right;
}

.approval-actions {
    display: flex;
    gap: 12px;
    padding-top: 15px;
    border-top: 2px solid var(--border-color);
}

.approval-actions .btn {
    flex: 1;
    justify-content: center;
    padding: 14px 20px;
    font-size: 1rem;
    font-weight: 600;
}

.btn-success {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
    border: none;
}

.btn-success:hover {
    background: linear-gradient(135deg, #27ae60, #229954);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
}

.btn-danger {
    background: linear-gradient(135deg, #e74c3c, #c0392b);
    color: white;
    border: none;
}

.btn-danger:hover {
    background: linear-gradient(135deg, #c0392b, #a93226);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
}

/* Modal Styles */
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

.modal-small {
    max-width: 500px;
}

.modal-content {
    background-color: white;
    margin: 80px auto;
    width: 90%;
    max-width: 600px;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    animation: slideDown 0.3s;
}

@keyframes slideDown {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    padding: 25px 30px;
    color: white;
    border-radius: 16px 16px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 12px;
    color: white;
}

.modal-close {
    font-size: 2rem;
    background: rgba(255, 255, 255, 0.2);
    border: none;
    cursor: pointer;
    color: white;
    line-height: 1;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s;
}

.modal-close:hover {
    background: rgba(255, 255, 255, 0.3);
    transform: rotate(90deg);
}

.modal-body {
    padding: 30px;
}

.confirmation-message {
    text-align: center;
}

.confirmation-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
    margin: 0 auto 20px auto;
}

.confirmation-icon.success {
    background: rgba(46, 204, 113, 0.1);
    color: var(--primary-color);
}

.confirmation-icon.danger {
    background: rgba(231, 76, 60, 0.1);
    color: #e74c3c;
}

.confirmation-message h3 {
    font-size: 1.4rem;
    margin-bottom: 10px;
    color: var(--text-dark);
}

.confirmation-message p {
    color: var(--text-light);
    margin-bottom: 20px;
    font-size: 1rem;
}

.confirmation-details {
    background: var(--light-bg);
    padding: 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    text-align: left;
    font-size: 0.95rem;
    line-height: 1.8;
}

.confirmation-note {
    background: rgba(52, 152, 219, 0.1);
    padding: 12px;
    border-radius: 8px;
    font-size: 0.85rem;
    color: #2980b9;
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-group {
    margin-top: 20px;
    text-align: left;
}

.form-group label {
    display: block;
    font-weight: 600;
    margin-bottom: 10px;
    color: var(--text-dark);
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.required {
    color: #e74c3c;
}

.form-control {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid var(--border-color);
    border-radius: 10px;
    font-size: 1rem;
    transition: all 0.3s;
    background: #f8f9fa;
    font-family: inherit;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
    background: white;
    box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
}

.form-text {
    display: block;
    margin-top: 8px;
    font-size: 0.85rem;
    color: var(--text-light);
    display: flex;
    align-items: center;
    gap: 5px;
}

.modal-footer {
    padding: 20px 30px;
    border-top: 2px solid var(--border-color);
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    background: #f8f9fa;
    border-radius: 0 0 16px 16px;
}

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

.btn-secondary {
    background: white;
    color: var(--text-dark);
    border: 2px solid var(--border-color);
}

.btn-secondary:hover {
    background: var(--light-bg);
    border-color: var(--text-light);
}

@media (max-width: 768px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .approval-user {
        flex-direction: column;
        text-align: center;
    }
    
    .approval-asset {
        flex-direction: column;
        text-align: center;
    }
    
    .detail-row {
        flex-direction: column;
        gap: 5px;
    }
    
    .detail-value {
        text-align: left;
    }
    
    .approval-actions {
        flex-direction: column;
    }
    
    .modal-content {
        margin: 20px;
        width: calc(100% - 40px);
    }
}
</style>

<script>
function openApproveModal(loanId, userName, assetTag) {
    document.getElementById('approve_loan_id').value = loanId;
    document.getElementById('approve_user_name').textContent = userName;
    document.getElementById('approve_asset_tag').textContent = assetTag;
    document.getElementById('approveModal').style.display = 'block';
}

function closeApproveModal() {
    document.getElementById('approveModal').style.display = 'none';
}

function openRejectModal(loanId, userName, assetTag) {
    document.getElementById('reject_loan_id').value = loanId;
    document.getElementById('reject_user_name').textContent = userName;
    document.getElementById('reject_asset_tag').textContent = assetTag;
    document.getElementById('rejection_reason').value = '';
    document.getElementById('rejectModal').style.display = 'block';
}

function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const approveModal = document.getElementById('approveModal');
    const rejectModal = document.getElementById('rejectModal');
    if (event.target == approveModal) {
        closeApproveModal();
    }
    if (event.target == rejectModal) {
        closeRejectModal();
    }
}
</script>

<?php include '../includes/footer.php'; ?>
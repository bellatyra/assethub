<?php
require_once '../config/config.php';
requireAdmin();

$page_title = "All Loans";

// Get filter parameters
$status_filter = isset($_GET['filter']) ? clean($_GET['filter']) : '';
$search = isset($_GET['search']) ? clean($_GET['search']) : '';

// Build query
$sql = "SELECT l.*, 
        u.full_name, u.email, u.mobile, u.department,
        a.asset_tag, a.brand, a.model,
        ac.category_name,
        DATEDIFF(CURDATE(), l.expected_return_date) as days_overdue,
        DATEDIFF(l.expected_return_date, CURDATE()) as days_remaining
        FROM loans l
        JOIN users u ON l.user_id = u.user_id
        JOIN assets a ON l.asset_id = a.asset_id
        JOIN asset_categories ac ON a.category_id = ac.category_id
        WHERE 1=1";

if (!empty($search)) {
    $sql .= " AND (u.full_name LIKE '%$search%' OR a.asset_tag LIKE '%$search%' OR a.model LIKE '%$search%')";
}

if (!empty($status_filter)) {
    $sql .= " AND l.loan_status = '$status_filter'";
}

$sql .= " ORDER BY l.request_date DESC";

$loans_result = $conn->query($sql);

// Get statistics
$total_loans = $conn->query("SELECT COUNT(*) as total FROM loans")->fetch_assoc()['total'];
$active_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE loan_status = 'active'")->fetch_assoc()['total'];
$returned_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE loan_status = 'returned'")->fetch_assoc()['total'];
$overdue_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE loan_status = 'overdue'")->fetch_assoc()['total'];

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-handshake"></i> All Loans</h1>
            <p>View and manage all loan transactions</p>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid-4">
        <div class="stat-card stat-primary">
            <div class="stat-icon">
                <i class="fas fa-list"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $total_loans; ?></h3>
                <p>Total Loans</p>
            </div>
        </div>

        <div class="stat-card stat-warning">
            <div class="stat-icon">
                <i class="fas fa-handshake"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $active_loans; ?></h3>
                <p>Active</p>
            </div>
        </div>

        <div class="stat-card stat-success">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $returned_loans; ?></h3>
                <p>Returned</p>
            </div>
        </div>

        <div class="stat-card stat-danger">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo $overdue_loans; ?></h3>
                <p>Overdue</p>
            </div>
        </div>
    </div>

    <!-- Enhanced Filter Section -->
    <div class="search-filter-container">
        <div class="search-section">
            <form method="GET" action="" class="search-form">
                <div class="search-box">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" 
                           name="search" 
                           class="search-input" 
                           placeholder="Search by user name, asset tag, or model..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <?php if (!empty($search)): ?>
                        <a href="loans.php" class="clear-search" title="Clear search">
                            <i class="fas fa-times"></i>
                        </a>
                    <?php endif; ?>
                </div>
                
                <div class="filter-group">
                    <label for="status-filter">
                        <i class="fas fa-filter"></i> Status
                    </label>
                    <select name="filter" id="status-filter" class="filter-select">
                        <option value="">All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="returned" <?php echo $status_filter == 'returned' ? 'selected' : ''; ?>>Returned</option>
                        <option value="overdue" <?php echo $status_filter == 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                        <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>

                <div class="search-actions">
                    <button type="submit" class="btn-search">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($status_filter)): ?>
                        <a href="loans.php" class="btn-reset">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <?php if (!empty($search) || !empty($status_filter)): ?>
            <div class="active-filters">
                <span class="filter-label">
                    <i class="fas fa-filter"></i> Active Filters:
                </span>
                <?php if (!empty($search)): ?>
                    <span class="filter-tag">
                        Search: "<?php echo htmlspecialchars($search); ?>"
                        <a href="loans.php<?php echo !empty($status_filter) ? '?filter=' . $status_filter : ''; ?>" class="remove-filter">
                            <i class="fas fa-times"></i>
                        </a>
                    </span>
                <?php endif; ?>
                <?php if (!empty($status_filter)): ?>
                    <span class="filter-tag">
                        Status: <?php echo ucfirst($status_filter); ?>
                        <a href="loans.php<?php echo !empty($search) ? '?search=' . urlencode($search) : ''; ?>" class="remove-filter">
                            <i class="fas fa-times"></i>
                        </a>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Loans Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Loans List</h2>
        </div>
        <div class="card-body">
            <?php if ($loans_result && $loans_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Loan ID</th>
                                <th>User</th>
                                <th>Asset</th>
                                <th>Category</th>
                                <th>Loan Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($loan = $loans_result->fetch_assoc()): ?>
                            <tr>
                                <td><strong>#<?php echo $loan['loan_id']; ?></strong></td>
                                <td>
                                    <strong><?php echo $loan['full_name']; ?></strong><br>
                                    <small class="text-muted"><?php echo $loan['department']; ?></small>
                                </td>
                                <td>
                                    <strong><?php echo $loan['asset_tag']; ?></strong><br>
                                    <small><?php echo $loan['brand'] . ' ' . $loan['model']; ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?php echo $loan['category_name']; ?></span>
                                </td>
                                <td><?php echo formatDate($loan['loan_date'] ?? $loan['request_date']); ?></td>
                                <td>
                                    <?php if ($loan['actual_return_date']): ?>
                                        <?php echo formatDate($loan['actual_return_date']); ?>
                                    <?php else: ?>
                                        <?php echo formatDate($loan['expected_return_date']); ?>
                                        <?php if ($loan['loan_status'] == 'active'): ?>
                                            <br>
                                            <?php if ($loan['days_remaining'] < 0): ?>
                                                <small class="text-danger">
                                                    <i class="fas fa-exclamation-circle"></i> 
                                                    <?php echo abs($loan['days_remaining']); ?> days overdue
                                                </small>
                                            <?php elseif ($loan['days_remaining'] <= 2): ?>
                                                <small class="text-warning">
                                                    <i class="fas fa-clock"></i> 
                                                    <?php echo $loan['days_remaining']; ?> days left
                                                </small>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    switch($loan['loan_status']) {
                                        case 'active':
                                            $status_class = 'badge-warning';
                                            break;
                                        case 'returned':
                                            $status_class = 'badge-success';
                                            break;
                                        case 'overdue':
                                            $status_class = 'badge-danger';
                                            break;
                                        case 'cancelled':
                                            $status_class = 'badge-secondary';
                                            break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $status_class; ?>">
                                        <?php echo ucfirst($loan['loan_status']); ?>
                                    </span>
                                </td>
                              <td>
                    <div class="action-group">
                        <button class="action-card blue"
                                onclick='viewLoanDetails(<?php echo json_encode($loan); ?>)'
                                title="View Details">
                            <i class="fas fa-eye"></i>
                        </button>
                        <?php if ($loan['loan_status'] == 'overdue' || $loan['loan_status'] == 'active'): ?>

                            <a href="mailto:<?php echo $loan['email']; ?>"
                            class="action-card gray"
                            title="Email User">
                                <i class="fas fa-envelope"></i>
                            </a>
                            <a href="tel:<?php echo $loan['mobile']; ?>"
                            class="action-card green"
                            title="Call User">
                                <i class="fas fa-phone"></i>
                            </a>
                         <?php endif; ?>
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
                    <p>No loans found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Loan Details Modal -->
<div id="loanModal" class="modal">
    <div class="modal-content modal-large">
        <div class="modal-header">
            <h2><i class="fas fa-info-circle"></i> Loan Details</h2>
            <button class="modal-close" onclick="closeLoanModal()">&times;</button>
        </div>
        <div class="modal-body" id="loanDetailsContent">
            <!-- Content will be populated by JavaScript -->
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeLoanModal()">Close</button>
        </div>
    </div>
</div>

<style>

    .action-buttons {
    text-align: center;
}

.action-group {
    display: flex;
    justify-content: center;
    gap: 15px;
}

.action-card {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 14px;
    color: white;
    border: none;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.25s ease;
    box-shadow: 0 8px 20px rgba(0,0,0,0.15);
}

/* Blue button (View) */
.action-card.blue {
    background: linear-gradient(135deg, #3b82f6, #2563eb);
}

/* Gray button */
.action-card.gray {
    background: linear-gradient(135deg, #9ca3af, #6b7280);
}

/* Green button */
.action-card.green {
    background: linear-gradient(135deg, #10b981, #059669);
}

/* Hover Effect */
.action-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 25px rgba(0,0,0,0.25);
}

.btn-secondary {
    background: linear-gradient(135deg, #34495e, #2c3e50) !important;
    color: white !important;
}

.btn-secondary:hover {
    background: linear-gradient(135deg, #2c3e50, #1a252f) !important;
}

.stats-grid-4 {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

/* Enhanced Search & Filter Container */
.search-filter-container {
    background: white;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
    padding: 30px;
    margin-bottom: 30px;
}

.search-section {
    margin-bottom: 0;
}

.search-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: 20px;
    align-items: end;
}

/* Search Box */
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

/* Filter Group */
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

/* Search Actions */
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

/* Active Filters */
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
}

@media (max-width: 768px) {
    .search-filter-container {
        padding: 20px;
    }
}

/* Rest of existing styles */
.filter-section {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    margin-bottom: 30px;
}

.filter-form {
    display: grid;
    grid-template-columns: 2fr 1fr auto auto;
    gap: 15px;
    align-items: center;
}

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
}

.modal-content {
    background-color: white;
    margin: 50px auto;
    width: 90%;
    max-width: 600px;
    border-radius: 12px;
    box-shadow: 0 5px 30px rgba(0, 0, 0, 0.3);
}

.modal-large {
    max-width: 800px;
}

.modal-header {
    padding: 20px 25px;
    border-bottom: 2px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    font-size: 1.3rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-close {
    font-size: 2rem;
    background: none;
    border: none;
    cursor: pointer;
    color: var(--text-light);
    line-height: 1;
}

.modal-close:hover {
    color: var(--text-dark);
}

.modal-body {
    padding: 25px;
}

.modal-footer {
    padding: 20px 25px;
    border-top: 1px solid var(--border-color);
    display: flex;
    justify-content: flex-end;
    gap: 10px;
}

.detail-row {
    display: grid;
    grid-template-columns: 150px 1fr;
    padding: 12px 0;
    border-bottom: 1px solid var(--border-color);
}

.detail-label {
    font-weight: 600;
    color: var(--text-light);
}

.detail-value {
    color: var(--text-dark);
}

@media (max-width: 968px) {
    .filter-form {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
function viewLoanDetails(loan) {
    const modal = document.getElementById('loanModal');
    const content = document.getElementById('loanDetailsContent');
    
    let statusClass = '';
    switch(loan.loan_status) {
        case 'active': statusClass = 'badge-warning'; break;
        case 'returned': statusClass = 'badge-success'; break;
        case 'overdue': statusClass = 'badge-danger'; break;
        case 'cancelled': statusClass = 'badge-secondary'; break;
    }
    
    content.innerHTML = `
        <div class="detail-row">
            <div class="detail-label">Loan ID</div>
            <div class="detail-value"><strong>#${loan.loan_id}</strong></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Status</div>
            <div class="detail-value">
                <span class="badge ${statusClass}">${loan.loan_status.toUpperCase()}</span>
            </div>
        </div>
        <div class="detail-row">
            <div class="detail-label">User</div>
            <div class="detail-value">
                <strong>${loan.full_name}</strong><br>
                <small>${loan.department}</small>
            </div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Contact</div>
            <div class="detail-value">
                <i class="fas fa-envelope"></i> ${loan.email}<br>
                <i class="fas fa-phone"></i> ${loan.mobile}
            </div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Asset</div>
            <div class="detail-value">
                <strong>${loan.asset_tag}</strong><br>
                ${loan.brand} ${loan.model}
            </div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Category</div>
            <div class="detail-value">
                <span class="badge badge-info">${loan.category_name}</span>
            </div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Request Date</div>
            <div class="detail-value">${loan.request_date}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Loan Date</div>
            <div class="detail-value">${loan.loan_date || 'Not collected yet'}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Expected Return</div>
            <div class="detail-value">${loan.expected_return_date}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Actual Return</div>
            <div class="detail-value">${loan.actual_return_date || 'Not returned yet'}</div>
        </div>
        ${loan.purpose ? `
        <div class="detail-row">
            <div class="detail-label">Purpose</div>
            <div class="detail-value">${loan.purpose}</div>
        </div>
        ` : ''}
        ${loan.notes ? `
        <div class="detail-row">
            <div class="detail-label">Notes</div>
            <div class="detail-value">${loan.notes}</div>
        </div>
        ` : ''}
    `;
    
    modal.style.display = 'block';
}

function closeLoanModal() {
    document.getElementById('loanModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('loanModal');
    if (event.target == modal) {
        closeLoanModal();
    }
}
</script>

<?php include '../includes/footer.php'; ?>
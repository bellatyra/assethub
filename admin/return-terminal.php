<?php
/**
 * Desktop Return Terminal
 * Simple, fast interface for IT counter staff
 * No QR codes, no phones - just type or click!
 */

require_once '../config/config.php';
requireAdmin();

$page_title = "Return Terminal";

// Process return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['process_return'])) {
    $loan_id = clean($_POST['loan_id']);
    $return_condition = clean($_POST['return_condition']);
    $notes = clean($_POST['notes']);
    
    // Get loan details
    $loan = getLoanDetails($loan_id);
    
    if ($loan) {
        // Update loan
        $sql = "UPDATE loans SET 
                loan_status = 'returned',
                actual_return_date = NOW(),
                return_condition = '$return_condition',
                return_notes = '$notes'
                WHERE loan_id = '$loan_id'";
        
        if ($conn->query($sql)) {
            // Update asset status
            if ($return_condition === 'damaged' || $return_condition === 'faulty') {
                updateAssetStatus($loan['asset_id'], 'maintenance');
                
                // Create faulty report
                $fault_sql = "INSERT INTO faulty_assets (
                    asset_id, reported_by, reported_date, fault_description, status
                ) VALUES (
                    '{$loan['asset_id']}', '{$loan['user_id']}', NOW(), '$notes', 'reported'
                )";
                $conn->query($fault_sql);
            } else {
                updateAssetStatus($loan['asset_id'], 'available');
            }
            
            logActivity($current_user['user_id'], 'asset_returned', "Returned {$loan['asset_tag']}");
            $success_msg = "✅ {$loan['asset_tag']} returned successfully!";
        } else {
            $error_msg = "Error: " . $conn->error;
        }
    }
}

// Get all active loans
$active_loans = [];
$loans_sql = "SELECT l.*, a.asset_tag, a.brand, a.model, a.serial_number,
              u.full_name, u.email, u.department, ac.category_name,
              DATEDIFF(NOW(), l.expected_return_date) as days_overdue
              FROM loans l
              JOIN assets a ON l.asset_id = a.asset_id
              JOIN users u ON l.user_id = u.user_id
              JOIN asset_categories ac ON a.category_id = ac.category_id
              WHERE l.loan_status IN ('active', 'overdue')
              ORDER BY 
                CASE WHEN l.loan_status = 'overdue' THEN 0 ELSE 1 END,
                l.loan_date DESC";
$result = $conn->query($loans_sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $active_loans[] = $row;
    }
}

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-desktop"></i> Return Terminal</h1>
            <p>Click asset to process return</p>
        </div>
        <div class="terminal-stats">
            <div class="stat-badge">
                <i class="fas fa-hourglass-half"></i>
                <?php echo count($active_loans); ?> Active Loans
            </div>
            <div class="stat-badge overdue">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo count(array_filter($active_loans, fn($l) => $l['loan_status'] === 'overdue')); ?> Overdue
            </div>
        </div>
    </div>

    <?php if (isset($success_msg)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
        </div>
        <script>
            setTimeout(() => {
                document.querySelector('.alert-success')?.remove();
                document.getElementById('search-input')?.focus();
            }, 3000);
        </script>
    <?php endif; ?>

    <?php if (isset($error_msg)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?>
        </div>
    <?php endif; ?>

    <!-- Quick Search -->
    <div class="search-bar">
        <i class="fas fa-search"></i>
        <input type="text" 
               id="search-input" 
               placeholder="Search by asset tag, user name, or department..." 
               autofocus>
    </div>

    <!-- Active Loans Grid -->
    <div class="loans-grid" id="loans-grid">
        <?php if (empty($active_loans)): ?>
            <div class="empty-state">
                <i class="fas fa-check-double"></i>
                <h3>All Caught Up!</h3>
                <p>No active loans at the moment</p>
            </div>
        <?php else: ?>
            <?php foreach ($active_loans as $loan): ?>
                <div class="loan-card" 
                     data-search="<?php echo strtolower($loan['asset_tag'] . ' ' . $loan['brand'] . ' ' . $loan['model'] . ' ' . $loan['full_name'] . ' ' . $loan['department']); ?>"
                     onclick="selectLoan(<?php echo htmlspecialchars(json_encode($loan)); ?>)">
                    
                    <!-- Overdue Badge -->
                    <?php if ($loan['loan_status'] === 'overdue'): ?>
                        <div class="overdue-ribbon">
                            OVERDUE <?php echo abs($loan['days_overdue']); ?> DAYS
                        </div>
                    <?php endif; ?>

                    <!-- Asset Tag (Large) -->
                    <div class="loan-asset-tag">
                        <?php echo $loan['asset_tag']; ?>
                    </div>

                    <!-- Asset Details -->
                    <div class="loan-details">
                        <div class="loan-category">
                            <i class="fas fa-tag"></i> <?php echo $loan['category_name']; ?>
                        </div>
                        <div class="loan-description">
                            <?php echo $loan['brand'] . ' ' . $loan['model']; ?>
                        </div>
                    </div>

                    <!-- User Info -->
                    <div class="loan-user">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($loan['full_name'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <strong><?php echo $loan['full_name']; ?></strong>
                            <span><?php echo $loan['department']; ?></span>
                        </div>
                    </div>

                    <!-- Dates -->
                    <div class="loan-dates">
                        <div class="date-item">
                            <i class="fas fa-calendar-check"></i>
                            Borrowed: <?php echo displayDate($loan['loan_date']); ?>
                        </div>
                        <div class="date-item <?php echo $loan['loan_status'] === 'overdue' ? 'overdue' : ''; ?>">
                            <i class="fas fa-calendar-times"></i>
                            Due: <?php echo displayDate($loan['expected_return_date']); ?>
                        </div>
                    </div>

                    <!-- Click to Return Button -->
                    <div class="loan-action">
                        <i class="fas fa-hand-pointer"></i> Click to Return
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Return Modal -->
<div id="returnModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-undo"></i> Process Return</h2>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        
        <form method="POST" id="returnForm">
            <input type="hidden" name="process_return" value="1">
            <input type="hidden" name="loan_id" id="modal_loan_id">
            
            <div class="modal-body">
                <!-- Asset Summary -->
                <div class="return-summary" id="return-summary"></div>

                <!-- Condition Selection -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-clipboard-check"></i> Asset Condition:
                    </label>
                    <div class="condition-grid">
                        <label class="condition-box">
                            <input type="radio" name="return_condition" value="good" checked required>
                            <div class="condition-visual good">
                                <i class="fas fa-check-circle"></i>
                                <span>Good</span>
                                <small>No issues</small>
                            </div>
                        </label>
                        
                        <label class="condition-box">
                            <input type="radio" name="return_condition" value="damaged" required>
                            <div class="condition-visual damaged">
                                <i class="fas fa-exclamation-triangle"></i>
                                <span>Damaged</span>
                                <small>Physical damage</small>
                            </div>
                        </label>
                        
                        <label class="condition-box">
                            <input type="radio" name="return_condition" value="faulty" required>
                            <div class="condition-visual faulty">
                                <i class="fas fa-tools"></i>
                                <span>Faulty</span>
                                <small>Not working</small>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Notes -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-comment"></i> Notes (Optional):
                    </label>
                    <textarea name="notes" class="form-control" rows="3" 
                              placeholder="Any issues, feedback, or comments..."></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check-double"></i> Confirm Return
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.terminal-stats {
    display: flex;
    gap: 15px;
}

.stat-badge {
    background: white;
    padding: 12px 20px;
    border-radius: 10px;
    border: 2px solid var(--border-color);
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 600;
    color: var(--text-dark);
}

.stat-badge i {
    color: var(--primary-color);
}

.stat-badge.overdue {
    border-color: #e74c3c;
    background: rgba(231, 76, 60, 0.1);
}

.stat-badge.overdue i {
    color: #e74c3c;
}

.search-bar {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 15px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.search-bar i {
    font-size: 1.5rem;
    color: var(--primary-color);
}

#search-input {
    flex: 1;
    border: none;
    font-size: 1.2rem;
    padding: 10px;
    outline: none;
}

.loans-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 20px;
}

.loan-card {
    background: white;
    border: 3px solid var(--border-color);
    border-radius: 16px;
    padding: 25px;
    cursor: pointer;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
}

.loan-card:hover {
    border-color: var(--primary-color);
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(46, 204, 113, 0.3);
}

.overdue-ribbon {
    position: absolute;
    top: 15px;
    right: -35px;
    background: #e74c3c;
    color: white;
    padding: 5px 40px;
    transform: rotate(45deg);
    font-weight: 700;
    font-size: 0.75rem;
    box-shadow: 0 2px 5px rgba(0,0,0,0.2);
}

.loan-asset-tag {
    font-size: 2.5rem;
    font-weight: 900;
    color: var(--primary-color);
    margin-bottom: 15px;
    letter-spacing: 2px;
}

.loan-details {
    margin-bottom: 15px;
}

.loan-category {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: var(--light-bg);
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 0.85rem;
    color: var(--text-dark);
    font-weight: 600;
    margin-bottom: 8px;
}

.loan-description {
    font-size: 1.1rem;
    color: var(--text-dark);
    font-weight: 600;
}

.loan-user {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px;
    background: var(--light-bg);
    border-radius: 10px;
    margin-bottom: 15px;
}

.user-avatar {
    width: 45px;
    height: 45px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    font-weight: 700;
    flex-shrink: 0;
}

.user-info {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.user-info strong {
    color: var(--text-dark);
    font-size: 1rem;
}

.user-info span {
    color: var(--text-light);
    font-size: 0.85rem;
}

.loan-dates {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 15px;
}

.date-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: var(--text-light);
}

.date-item i {
    color: var(--primary-color);
    width: 20px;
}

.date-item.overdue {
    color: #e74c3c;
    font-weight: 700;
}

.date-item.overdue i {
    color: #e74c3c;
}

.loan-action {
    text-align: center;
    padding: 15px;
    background: linear-gradient(135deg, rgba(46, 204, 113, 0.1), rgba(39, 174, 96, 0.1));
    border-radius: 10px;
    color: var(--primary-color);
    font-weight: 700;
    font-size: 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.empty-state {
    grid-column: 1 / -1;
    text-align: center;
    padding: 80px 20px;
}

.empty-state i {
    font-size: 5rem;
    color: var(--primary-color);
    opacity: 0.3;
    margin-bottom: 20px;
}

.empty-state h3 {
    font-size: 1.8rem;
    color: var(--text-dark);
    margin-bottom: 10px;
}

.empty-state p {
    color: var(--text-light);
    font-size: 1.1rem;
}

/* Modal */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    overflow: auto;
}

.modal-content {
    background: white;
    margin: 50px auto;
    max-width: 600px;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    animation: slideDown 0.3s;
}

@keyframes slideDown {
    from { transform: translateY(-50px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}

.modal-header {
    padding: 25px 30px;
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
    border-radius: 16px 16px 0 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-header h2 {
    margin: 0;
    font-size: 1.4rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.modal-close {
    background: rgba(255, 255, 255, 0.2);
    border: none;
    color: white;
    font-size: 2rem;
    width: 35px;
    height: 35px;
    border-radius: 50%;
    cursor: pointer;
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

.return-summary {
    background: var(--light-bg);
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    border-left: 5px solid var(--primary-color);
}

.form-group {
    margin-bottom: 25px;
}

.form-label {
    display: block;
    font-weight: 600;
    margin-bottom: 12px;
    color: var(--text-dark);
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

.condition-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 12px;
}

.condition-box {
    cursor: pointer;
}

.condition-box input {
    display: none;
}

.condition-visual {
    border: 2px solid var(--border-color);
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    transition: all 0.3s;
    background: white;
}

.condition-visual i {
    font-size: 2.5rem;
    display: block;
    margin-bottom: 10px;
}

.condition-visual span {
    display: block;
    font-weight: 700;
    margin-bottom: 5px;
}

.condition-visual small {
    color: var(--text-light);
    font-size: 0.85rem;
}

.condition-visual.good i { color: var(--primary-color); }
.condition-visual.damaged i { color: #f39c12; }
.condition-visual.faulty i { color: #e74c3c; }

.condition-box input:checked + .condition-visual {
    border-color: var(--primary-color);
    background: rgba(46, 204, 113, 0.1);
}

.form-control {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid var(--border-color);
    border-radius: 10px;
    font-size: 1rem;
    font-family: inherit;
    resize: vertical;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
}

.modal-footer {
    padding: 20px 30px;
    background: var(--light-bg);
    border-radius: 0 0 16px 16px;
    display: flex;
    justify-content: flex-end;
    gap: 12px;
}

.btn {
    padding: 14px 28px;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    border: none;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
}

.btn-secondary {
    background: white;
    color: var(--text-dark);
    border: 2px solid var(--border-color);
}

.btn-secondary:hover {
    background: var(--light-bg);
}

.btn-success {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
}

.btn-success:hover {
    background: linear-gradient(135deg, #27ae60, #229954);
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(46, 204, 113, 0.4);
}

@media (max-width: 768px) {
    .loans-grid {
        grid-template-columns: 1fr;
    }
    
    .condition-grid {
        grid-template-columns: 1fr;
    }
    
    .terminal-stats {
        flex-direction: column;
    }
}
</style>

<script>
// Search functionality
document.getElementById('search-input').addEventListener('input', function() {
    const search = this.value.toLowerCase();
    const cards = document.querySelectorAll('.loan-card');
    
    cards.forEach(card => {
        const searchData = card.getAttribute('data-search');
        if (searchData.includes(search)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
});

// Select loan for return
function selectLoan(loan) {
    // Populate modal
    document.getElementById('modal_loan_id').value = loan.loan_id;
    
    const overdue = loan.loan_status === 'overdue';
    const overdueHtml = overdue ? `<span style="color: #e74c3c; font-weight: 700;"> (OVERDUE ${Math.abs(loan.days_overdue)} days)</span>` : '';
    
    document.getElementById('return-summary').innerHTML = `
        <h3 style="margin: 0 0 15px 0; color: var(--primary-color);">
            ${loan.asset_tag}
        </h3>
        <p style="margin: 5px 0;"><strong>Description:</strong> ${loan.brand} ${loan.model}</p>
        <p style="margin: 5px 0;"><strong>Category:</strong> ${loan.category_name}</p>
        <p style="margin: 5px 0;"><strong>Serial:</strong> ${loan.serial_number || 'N/A'}</p>
        <hr style="margin: 15px 0; border: none; border-top: 1px solid var(--border-color);">
        <p style="margin: 5px 0;"><strong>Borrowed by:</strong> ${loan.full_name}</p>
        <p style="margin: 5px 0;"><strong>Department:</strong> ${loan.department}</p>
        <p style="margin: 5px 0;"><strong>Borrowed:</strong> ${loan.loan_date}</p>
        <p style="margin: 5px 0;"><strong>Due:</strong> ${loan.expected_return_date}${overdueHtml}</p>
    `;
    
    // Show modal
    document.getElementById('returnModal').style.display = 'block';
}

// Close modal
function closeModal() {
    document.getElementById('returnModal').style.display = 'none';
    document.getElementById('returnForm').reset();
}

// Close on outside click
window.onclick = function(event) {
    const modal = document.getElementById('returnModal');
    if (event.target == modal) {
        closeModal();
    }
}

// Auto-focus search on load
window.addEventListener('load', () => {
    document.getElementById('search-input')?.focus();
});
</script>

<?php include '../includes/footer.php'; ?>
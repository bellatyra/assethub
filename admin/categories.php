<?php
require_once '../config/config.php';
requireAdmin();

$page_title = "Manage Categories";

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $category_name = clean($_POST['category_name']);
    $description = clean($_POST['description']);
    $requires_approval = isset($_POST['requires_approval']) ? 1 : 0;
    $assigned_handler = clean($_POST['assigned_handler']);
    
    if (!empty($category_name)) {
        $sql = "INSERT INTO asset_categories (category_name, description, requires_approval, assigned_handler) 
                VALUES ('$category_name', '$description', '$requires_approval', " . 
                ($assigned_handler ? "'$assigned_handler'" : "NULL") . ")";
        
        if ($conn->query($sql)) {
            $success_msg = "Category added successfully!";
        } else {
            $error_msg = "Error: " . $conn->error;
        }
    } else {
        $error_msg = "Category name is required";
    }
}

// Handle Edit Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $category_id = clean($_POST['category_id']);
    $category_name = clean($_POST['category_name']);
    $description = clean($_POST['description']);
    $requires_approval = isset($_POST['requires_approval']) ? 1 : 0;
    $assigned_handler = clean($_POST['assigned_handler']);
    
    if (!empty($category_name)) {
        $sql = "UPDATE asset_categories SET 
                category_name = '$category_name',
                description = '$description',
                requires_approval = '$requires_approval',
                assigned_handler = " . ($assigned_handler ? "'$assigned_handler'" : "NULL") . "
                WHERE category_id = '$category_id'";
        
        if ($conn->query($sql)) {
            $success_msg = "Category updated successfully!";
        } else {
            $error_msg = "Error: " . $conn->error;
        }
    }
}

// Handle Delete Category
if (isset($_GET['delete']) && !empty($_GET['delete'])) {
    $category_id = clean($_GET['delete']);
    
    // Check if category has assets
    $check = $conn->query("SELECT COUNT(*) as count FROM assets WHERE category_id = '$category_id'");
    $result = $check->fetch_assoc();
    
    if ($result['count'] > 0) {
        $error_msg = "Cannot delete category - it has assets assigned to it!";
    } else {
        $delete_sql = "DELETE FROM asset_categories WHERE category_id = '$category_id'";
        if ($conn->query($delete_sql)) {
            $success_msg = "Category deleted successfully!";
        } else {
            $error_msg = "Error: " . $conn->error;
        }
    }
}

// Get all categories
$categories = [];
$cat_sql = "SELECT ac.*, u.full_name as handler_name,
            (SELECT COUNT(*) FROM assets WHERE category_id = ac.category_id) as asset_count
            FROM asset_categories ac
            LEFT JOIN users u ON ac.assigned_handler = u.user_id
            ORDER BY ac.category_name";
$cat_result = $conn->query($cat_sql);
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Get all admin users for handler dropdown
$admins = [];
$admin_sql = "SELECT user_id, full_name FROM users WHERE role = 'admin' AND status = 'active' ORDER BY full_name";
$admin_result = $conn->query($admin_sql);
if ($admin_result) {
    while ($row = $admin_result->fetch_assoc()) {
        $admins[] = $row;
    }
}

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-tags"></i> Manage Categories</h1>
            <p>Asset categories and approval settings</p>
        </div>
        <button class="btn btn-primary" onclick="openAddModal()">
            <i class="fas fa-plus"></i> Add Category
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

    <!-- Categories Table -->
    <div class="dashboard-card">
        <div class="card-header">
            <h2><i class="fas fa-list"></i> Categories List</h2>
        </div>
        <div class="card-body">
            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No categories found</p>
                    <button class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Add Your First Category
                    </button>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Requires Approval</th>
                            <th>Assigned Handler</th>
                            <th>Assets Count</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong><?php echo $cat['category_name']; ?></strong></td>
                            <td><?php echo $cat['description'] ?? 'N/A'; ?></td>
                            <td>
                                <?php if ($cat['requires_approval']): ?>
                                    <span class="badge badge-warning">Yes</span>
                                <?php else: ?>
                                    <span class="badge badge-success">No (Auto)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($cat['handler_name']): ?>
                                    <i class="fas fa-user"></i> <?php echo $cat['handler_name']; ?>
                                <?php else: ?>
                                    <span class="text-muted">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge badge-info"><?php echo $cat['asset_count']; ?> assets</span>
                            </td>
                            <td>
                                <button class="btn-icon btn-primary" 
                                        onclick='openEditModal(<?php echo json_encode($cat); ?>)' 
                                        title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?delete=<?php echo $cat['category_id']; ?>" 
                                   class="btn-icon btn-danger" 
                                   title="Delete"
                                   onclick="return confirm('Are you sure you want to delete this category?')">
                                    <i class="fas fa-trash"></i>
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

<!-- Add Category Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-plus-circle"></i> Add New Category</h2>
            <button class="modal-close" onclick="closeAddModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="add">
            <div class="modal-body">
                <div class="form-group">
                    <label for="category_name">
                        <i class="fas fa-tag"></i> Category Name <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="category_name" 
                           name="category_name" 
                           class="form-control" 
                           placeholder="e.g., Laptop, Monitor, Mouse" 
                           required
                           autofocus>
                </div>

                <div class="form-group">
                    <label for="description">
                        <i class="fas fa-align-left"></i> Description
                    </label>
                    <textarea id="description" 
                              name="description" 
                              class="form-control" 
                              rows="3" 
                              placeholder="Brief description of this category (optional)"></textarea>
                </div>

                <div class="form-group">
                    <div class="approval-section">
                        <div class="approval-header">
                            <i class="fas fa-shield-alt"></i> Approval Settings
                        </div>
                        <label class="checkbox-container">
                            <input type="checkbox" name="requires_approval" id="requires_approval_add" value="1">
                            <span class="checkmark"></span>
                            <div class="checkbox-text">
                                <strong>Requires Admin Approval</strong>
                                <small>Loan requests for this category must be approved by admin before collection</small>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="assigned_handler">
                        <i class="fas fa-user-tie"></i> Assigned Handler (Admin)
                    </label>
                    <select id="assigned_handler" name="assigned_handler" class="form-control">
                        <option value="">-- Select Admin (Optional) --</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?php echo $admin['user_id']; ?>">
                                <?php echo $admin['full_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text">
                        <i class="fas fa-info-circle"></i> Admin who will handle loan approvals for this category
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeAddModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Add Category
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Category Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Edit Category</h2>
            <button class="modal-close" onclick="closeEditModal()">&times;</button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="category_id" id="edit_category_id">
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_category_name">
                        <i class="fas fa-tag"></i> Category Name <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="edit_category_name" 
                           name="category_name" 
                           class="form-control" 
                           required>
                </div>

                <div class="form-group">
                    <label for="edit_description">
                        <i class="fas fa-align-left"></i> Description
                    </label>
                    <textarea id="edit_description" 
                              name="description" 
                              class="form-control" 
                              rows="3"></textarea>
                </div>

                <div class="form-group">
                    <div class="approval-section">
                        <div class="approval-header">
                            <i class="fas fa-shield-alt"></i> Approval Settings
                        </div>
                        <label class="checkbox-container">
                            <input type="checkbox" name="requires_approval" id="edit_requires_approval" value="1">
                            <span class="checkmark"></span>
                            <div class="checkbox-text">
                                <strong>Requires Admin Approval</strong>
                                <small>Loan requests for this category must be approved by admin before collection</small>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_assigned_handler">
                        <i class="fas fa-user-tie"></i> Assigned Handler (Admin)
                    </label>
                    <select id="edit_assigned_handler" name="assigned_handler" class="form-control">
                        <option value="">-- Select Admin (Optional) --</option>
                        <?php foreach ($admins as $admin): ?>
                            <option value="<?php echo $admin['user_id']; ?>">
                                <?php echo $admin['full_name']; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text">
                        <i class="fas fa-info-circle"></i> Admin who will handle loan approvals for this category
                    </small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeEditModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Category
                </button>
            </div>
        </form>
    </div>
</div>

<style>

.empty-state {
    display: flex;
    flex-direction: column;
    justify-content: center;   
    align-items: center;    
    text-align: center;
    min-height: 300px;      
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
    animation: fadeIn 0.3s;
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-content {
    background-color: white;
    margin: 50px auto;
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
    max-height: calc(100vh - 300px);
    overflow-y: auto;
}

.form-group {
    margin-bottom: 25px;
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

.form-group label i {
    color: var(--primary-color);
    font-size: 1rem;
}

.required {
    color: #e74c3c;
    font-size: 1.1rem;
}

.form-control {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid var(--border-color);
    border-radius: 10px;
    font-size: 1rem;
    transition: all 0.3s;
    background: #f8f9fa;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
    background: white;
    box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
}

textarea.form-control {
    resize: vertical;
    font-family: inherit;
    min-height: 80px;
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

.form-text i {
    font-size: 0.9rem;
}

/* Approval Section */
.approval-section {
    background: linear-gradient(135deg, rgba(46, 204, 113, 0.05), rgba(39, 174, 96, 0.05));
    border: 2px solid rgba(46, 204, 113, 0.2);
    border-radius: 12px;
    padding: 20px;
}

.approval-header {
    font-weight: 700;
    color: var(--primary-color);
    margin-bottom: 15px;
    font-size: 1rem;
    display: flex;
    align-items: center;
    gap: 8px;
}

/* Custom Checkbox Container */
.checkbox-container {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    cursor: pointer;
    position: relative;
    padding-left: 0;
}

.checkbox-container input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    cursor: pointer;
    height: 0;
    width: 0;
}

.checkmark {
    position: relative;
    height: 24px;
    width: 24px;
    background-color: white;
    border: 2px solid var(--border-color);
    border-radius: 6px;
    transition: all 0.3s;
    flex-shrink: 0;
    margin-top: 2px;
}

.checkbox-container:hover .checkmark {
    border-color: var(--primary-color);
    background-color: rgba(46, 204, 113, 0.1);
}

.checkbox-container input:checked ~ .checkmark {
    background-color: var(--primary-color);
    border-color: var(--primary-color);
}

.checkmark:after {
    content: "";
    position: absolute;
    display: none;
    left: 7px;
    top: 3px;
    width: 6px;
    height: 11px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.checkbox-container input:checked ~ .checkmark:after {
    display: block;
}

.checkbox-text {
    flex: 1;
}

.checkbox-text strong {
    display: block;
    color: var(--text-dark);
    margin-bottom: 4px;
    font-size: 0.95rem;
}

.checkbox-text small {
    display: block;
    color: var(--text-light);
    font-size: 0.85rem;
    line-height: 1.4;
}

/* Modal Footer */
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
@media (max-width: 768px) {
    .modal-content {
        margin: 20px;
        width: calc(100% - 40px);
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-header {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 15px 20px;
        flex-direction: column;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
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

function openEditModal(category) {
    document.getElementById('edit_category_id').value = category.category_id;
    document.getElementById('edit_category_name').value = category.category_name;
    document.getElementById('edit_description').value = category.description || '';
    document.getElementById('edit_requires_approval').checked = category.requires_approval == 1;
    document.getElementById('edit_assigned_handler').value = category.assigned_handler || '';
    document.getElementById('editModal').style.display = 'block';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const addModal = document.getElementById('addModal');
    const editModal = document.getElementById('editModal');
    if (event.target == addModal) {
        closeAddModal();
    }
    if (event.target == editModal) {
        closeEditModal();
    }
}
</script>

<?php include '../includes/footer.php'; ?>
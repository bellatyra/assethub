<?php
require_once '../config/config.php';
requireAdmin();

$page_title = "Edit Asset";

// Get asset ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('admin/assets.php');
}

$asset_id = clean($_GET['id']);

// Get asset details
$sql = "SELECT a.*, ac.category_name 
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

// Get all categories
$categories = [];
$cat_result = $conn->query("SELECT * FROM asset_categories ORDER BY category_name");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $asset_tag = clean($_POST['asset_tag']);
    $category_id = clean($_POST['category_id']);
    $brand = clean($_POST['brand']);
    $model = clean($_POST['model']);
    $serial_number = clean($_POST['serial_number']);
    $purchase_date = clean($_POST['purchase_date']);
    $purchase_price = clean($_POST['purchase_price']);
    $status = clean($_POST['status']);
    $condition_status = clean($_POST['condition_status']);
    $notes = clean($_POST['notes']);
    
    // Validation
    $errors = [];
    
    if (empty($asset_tag)) {
        $errors[] = "Asset tag is required";
    } else {
        // Check if asset tag already exists (excluding current asset)
        $check = $conn->query("SELECT COUNT(*) as count FROM assets WHERE asset_tag = '$asset_tag' AND asset_id != '$asset_id'");
        if ($check->fetch_assoc()['count'] > 0) {
            $errors[] = "Asset tag already exists";
        }
    }
    
    if (empty($category_id)) {
        $errors[] = "Category is required";
    }
    
    if (empty($brand)) {
        $errors[] = "Brand is required";
    }
    
    if (empty($model)) {
        $errors[] = "Model is required";
    }
    
    // If no errors, update database
    if (empty($errors)) {
        $sql = "UPDATE assets SET 
                asset_tag = '$asset_tag',
                category_id = '$category_id',
                brand = '$brand',
                model = '$model',
                serial_number = '$serial_number',
                purchase_date = " . ($purchase_date ? "'$purchase_date'" : "NULL") . ",
                purchase_price = " . ($purchase_price ? "'$purchase_price'" : "NULL") . ",
                status = '$status',
                condition_status = '$condition_status',
                notes = '$notes'
                WHERE asset_id = '$asset_id'";
        
        if ($conn->query($sql)) {
            $_SESSION['success_msg'] = "Asset updated successfully!";
            redirect('admin/assets.php');
        } else {
            $errors[] = "Error updating asset: " . $conn->error;
        }
    }
} else {
    // Pre-fill form with existing data
    $_POST = $asset;
}

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-edit"></i> Edit Asset</h1>
            <p>Update asset information</p>
        </div>
        <div class="header-actions">
            <a href="view-asset.php?id=<?php echo $asset_id; ?>" class="btn btn-info">
                <i class="fas fa-eye"></i> View Details
            </a>
            <a href="assets.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Assets
            </a>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <div>
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="form-container">
        <form method="POST" action="" class="asset-form">
            <div class="form-section">
                <h3><i class="fas fa-info-circle"></i> Basic Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="asset_tag">Asset Tag <span class="required">*</span></label>
                        <input type="text" id="asset_tag" name="asset_tag" class="form-control" 
                               placeholder="e.g., LAP-001" required
                               value="<?php echo $_POST['asset_tag']; ?>">
                        <small class="form-text">Unique identifier for this asset</small>
                    </div>

                    <div class="form-group">
                        <label for="category_id">Category <span class="required">*</span></label>
                        <select id="category_id" name="category_id" class="form-control" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['category_id']; ?>"
                                        <?php echo ($_POST['category_id'] == $cat['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo $cat['category_name']; ?>
                                    <?php echo $cat['requires_approval'] ? ' (Requires Approval)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="brand">Brand <span class="required">*</span></label>
                        <input type="text" id="brand" name="brand" class="form-control" 
                               placeholder="e.g., Dell, HP, Logitech" required
                               value="<?php echo $_POST['brand']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="model">Model <span class="required">*</span></label>
                        <input type="text" id="model" name="model" class="form-control" 
                               placeholder="e.g., Latitude 5420" required
                               value="<?php echo $_POST['model']; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="serial_number">Serial Number</label>
                        <input type="text" id="serial_number" name="serial_number" class="form-control" 
                               placeholder="e.g., SN123456789"
                               value="<?php echo $_POST['serial_number'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="available" <?php echo ($_POST['status'] == 'available') ? 'selected' : ''; ?>>Available</option>
                            <option value="borrowed" <?php echo ($_POST['status'] == 'borrowed') ? 'selected' : ''; ?>>Borrowed</option>
                            <option value="maintenance" <?php echo ($_POST['status'] == 'maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                            <option value="damaged" <?php echo ($_POST['status'] == 'damaged') ? 'selected' : ''; ?>>Damaged</option>
                            <option value="retired" <?php echo ($_POST['status'] == 'retired') ? 'selected' : ''; ?>>Retired</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="condition_status">Condition</label>
                        <select id="condition_status" name="condition_status" class="form-control">
                            <option value="excellent" <?php echo ($_POST['condition_status'] == 'excellent') ? 'selected' : ''; ?>>Excellent</option>
                            <option value="good" <?php echo ($_POST['condition_status'] == 'good') ? 'selected' : ''; ?>>Good</option>
                            <option value="fair" <?php echo ($_POST['condition_status'] == 'fair') ? 'selected' : ''; ?>>Fair</option>
                            <option value="poor" <?php echo ($_POST['condition_status'] == 'poor') ? 'selected' : ''; ?>>Poor</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <!-- Empty for grid alignment -->
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3><i class="fas fa-dollar-sign"></i> Purchase Information</h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="purchase_date">Purchase Date</label>
                        <input type="date" id="purchase_date" name="purchase_date" class="form-control"
                               value="<?php echo $_POST['purchase_date'] ?? ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="purchase_price">Purchase Price (RM)</label>
                        <input type="number" id="purchase_price" name="purchase_price" class="form-control" 
                               placeholder="e.g., 3500.00" step="0.01" min="0"
                               value="<?php echo $_POST['purchase_price'] ?? ''; ?>">
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3><i class="fas fa-sticky-note"></i> Additional Notes</h3>
                
                <div class="form-group">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" class="form-control" rows="4" 
                              placeholder="Any additional information about this asset..."><?php echo $_POST['notes'] ?? ''; ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update Asset
                </button>
                <a href="assets.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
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

.btn-info {
    background: #3498db;
    color: white;
}

.btn-info:hover {
    background: #2980b9;
}

.form-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    padding: 30px;
}

.asset-form {
    max-width: 900px;
}

.form-section {
    margin-bottom: 35px;
    padding-bottom: 30px;
    border-bottom: 2px solid var(--border-color);
}

.form-section:last-of-type {
    border-bottom: none;
}

.form-section h3 {
    color: var(--text-dark);
    margin-bottom: 20px;
    font-size: 1.2rem;
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--text-dark);
    font-size: 0.95rem;
}

.required {
    color: #e74c3c;
}

.form-control {
    padding: 12px 15px;
    border: 2px solid var(--border-color);
    border-radius: 8px;
    font-size: 0.95rem;
    transition: border-color 0.3s;
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-color);
}

.form-text {
    font-size: 0.85rem;
    color: var(--text-light);
    margin-top: 5px;
}

textarea.form-control {
    resize: vertical;
    font-family: inherit;
}

.form-actions {
    display: flex;
    gap: 15px;
    padding-top: 20px;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .header-actions {
        flex-direction: column;
    }
}
</style>

<?php include '../includes/footer.php'; ?>
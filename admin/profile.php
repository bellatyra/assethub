<?php
require_once '../config/config.php';
requireLogin();

$page_title = "My Profile";

$user_id = $_SESSION['user_id'];

// Get current user data
$user = getCurrentUser();

// Handle remove profile picture
if (isset($_GET['action']) && $_GET['action'] === 'remove_picture') {
    if (!empty($user['profile_picture'])) {
        $old_file = '../' . $user['profile_picture'];
        if (file_exists($old_file)) {
            unlink($old_file);
        }
        
        $update_sql = "UPDATE users SET profile_picture = NULL WHERE user_id = '$user_id'";
        if ($conn->query($update_sql)) {
            $success_msg = "Profile picture removed successfully!";
            $user = getCurrentUser();
            header("Location: profile.php");
            exit();
        }
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_picture') {
    $errors = [];
    
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['profile_picture']['tmp_name'];
        $file_name = $_FILES['profile_picture']['name'];
        $file_size = $_FILES['profile_picture']['size'];
        $file_type = $_FILES['profile_picture']['type'];
        
        // Get file extension
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Allowed extensions
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        
        // Validate file extension
        if (!in_array($file_ext, $allowed)) {
            $errors[] = "Only JPG, JPEG, PNG, and GIF files are allowed";
        }
        
        // Validate file size (5MB max)
        if ($file_size > 5242880) {
            $errors[] = "File size must not exceed 5MB";
        }
        
        // If no errors, proceed with upload
        if (empty($errors)) {
            // Create upload directory if it doesn't exist
            $upload_dir = '../assets/uploads/profiles/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $new_filename = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            // Delete old profile picture if exists
            if (!empty($user['profile_picture'])) {
                $old_file = '../' . $user['profile_picture'];
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $upload_path)) {
                // Save to database
                $db_path = 'assets/uploads/profiles/' . $new_filename;
                $update_sql = "UPDATE users SET profile_picture = '$db_path' WHERE user_id = '$user_id'";
                
                if ($conn->query($update_sql)) {
                    $success_msg = "Profile picture updated successfully!";
                    $user = getCurrentUser(); // Refresh user data
                } else {
                    $error_msg = "Error updating database: " . $conn->error;
                }
            } else {
                $error_msg = "Failed to upload file";
            }
        } else {
            $error_msg = implode(", ", $errors);
        }
    } else {
        $error_msg = "Please select an image file";
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $full_name = clean($_POST['full_name']);
    $email = clean($_POST['email']);
    $mobile = clean($_POST['mobile']);
    $job_title = clean($_POST['job_title']);
    $department = clean($_POST['department']);
    $building = clean($_POST['building']);
    
    $errors = [];
    
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($email)) {
        $errors[] = "Email is required";
    } else {
        // Check if email exists for other users
        $check = $conn->query("SELECT COUNT(*) as count FROM users WHERE email = '$email' AND user_id != '$user_id'");
        if ($check->fetch_assoc()['count'] > 0) {
            $errors[] = "Email already exists";
        }
    }
    
    if (empty($errors)) {
        $sql = "UPDATE users SET 
                full_name = '$full_name',
                email = '$email',
                mobile = '$mobile',
                job_title = '$job_title',
                department = '$department',
                building = '$building'
                WHERE user_id = '$user_id'";
        
        if ($conn->query($sql)) {
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            $success_msg = "Profile updated successfully!";
            $user = getCurrentUser(); // Refresh user data
        } else {
            $error_msg = "Error updating profile: " . $conn->error;
        }
    } else {
        $error_msg = implode(", ", $errors);
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'];
    $new_password = clean($_POST['new_password']);
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Check current password
    $check_sql = "SELECT password FROM users WHERE user_id = '$user_id' LIMIT 1";
    $check_result = $conn->query($check_sql);
    $check_user = $check_result->fetch_assoc();
    
    if ($check_user['password'] !== $current_password) {
        $errors[] = "Current password is incorrect";
    }
    
    if (empty($new_password)) {
        $errors[] = "New password is required";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (strlen($new_password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if (empty($errors)) {
        $sql = "UPDATE users SET password = '$new_password' WHERE user_id = '$user_id'";
        
        if ($conn->query($sql)) {
            $success_msg = "Password changed successfully!";
        } else {
            $error_msg = "Error changing password: " . $conn->error;
        }
    } else {
        $error_msg = implode(", ", $errors);
    }
}

// Get user statistics
$total_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE user_id = '$user_id'")->fetch_assoc()['total'];
$active_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE user_id = '$user_id' AND loan_status = 'active'")->fetch_assoc()['total'];
$returned_loans = $conn->query("SELECT COUNT(*) as total FROM loans WHERE user_id = '$user_id' AND loan_status = 'returned'")->fetch_assoc()['total'];

include '../includes/header.php';
?>

<div class="dashboard-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-user"></i> My Profile</h1>
            <p>Manage your personal information and settings</p>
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

    <div class="profile-container">
        <!-- Left Column - Profile Info & Stats -->
        <div class="profile-sidebar">
            <!-- Profile Card -->
            <div class="profile-card">
                <div class="profile-avatar">
                    <div class="avatar-circle">
                        <?php 
                        $profile_pic_path = '../' . $user['profile_picture'];
                        if (!empty($user['profile_picture']) && file_exists($profile_pic_path)): 
                        ?>
                            <img src="<?php echo SITE_URL . '/' . $user['profile_picture']; ?>" 
                                 alt="Profile Picture" 
                                 class="profile-image">
                        <?php else: ?>
                            <i class="fas fa-user"></i>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Upload Form -->
                    <form method="POST" action="" enctype="multipart/form-data" id="uploadPictureForm">
                        <input type="hidden" name="action" value="upload_picture">
                        <input type="file" 
                               id="profilePictureInput" 
                               name="profile_picture" 
                               accept="image/jpeg,image/jpg,image/png,image/gif"
                               style="display: none;"
                               onchange="previewAndSubmit(this)">
                    </form>
                    
                    <button type="button" class="change-picture-btn" onclick="document.getElementById('profilePictureInput').click()">
                        <i class="fas fa-camera"></i> Change Photo
                    </button>
                    
                    <?php if (!empty($user['profile_picture'])): ?>
                        <button type="button" class="remove-picture-btn" onclick="removePicture()">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    <?php endif; ?>
                </div>
                
                <h2><?php echo $user['full_name']; ?></h2>
                <p class="profile-username">@<?php echo $user['username']; ?></p>
                <div class="profile-role">
                    <span class="badge badge-info">
                        <i class="fas fa-user"></i> <?php echo ucfirst($user['role']); ?>
                    </span>
                </div>
            </div>

            <!-- Stats Card -->
            <div class="stats-card">
                <h3><i class="fas fa-chart-bar"></i> My Statistics</h3>
                <div class="stat-item">
                    <span class="stat-label">Total Loans</span>
                    <span class="stat-value"><?php echo $total_loans; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Active Loans</span>
                    <span class="stat-value stat-warning"><?php echo $active_loans; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Returned</span>
                    <span class="stat-value stat-success"><?php echo $returned_loans; ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-label">Member Since</span>
                    <span class="stat-value"><?php echo date('M Y', strtotime($user['created_at'])); ?></span>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="quick-links-card">
                <h3><i class="fas fa-link"></i> Quick Links</h3>
                <a href="browse.php" class="quick-link">
                    <i class="fas fa-search"></i> Browse Assets
                </a>
                <a href="my-loans.php" class="quick-link">
                    <i class="fas fa-history"></i> My Loans
                </a>
                <a href="dashboard.php" class="quick-link">
                    <i class="fas fa-dashboard"></i> Dashboard
                </a>
            </div>
        </div>

        <!-- Right Column - Edit Forms -->
        <div class="profile-content">
            <!-- Personal Information -->
            <div class="content-card">
                <div class="card-header-custom">
                    <h3><i class="fas fa-user-edit"></i> Personal Information</h3>
                    <button class="btn-edit" onclick="toggleEdit('profile')">
                        <i class="fas fa-edit"></i> Edit
                    </button>
                </div>
                <div class="card-body-custom">
                    <!-- View Mode -->
                    <div id="profile-view" class="view-mode">
                        <div class="info-row">
                            <label>Full Name</label>
                            <span><?php echo $user['full_name']; ?></span>
                        </div>
                        <div class="info-row">
                            <label>Username</label>
                            <span><?php echo $user['username']; ?></span>
                        </div>
                        <div class="info-row">
                            <label>Email</label>
                            <span><?php echo $user['email']; ?></span>
                        </div>
                        <div class="info-row">
                            <label>Mobile</label>
                            <span><?php echo $user['mobile'] ?? 'Not set'; ?></span>
                        </div>
                        <div class="info-row">
                            <label>Job Title</label>
                            <span><?php echo $user['job_title'] ?? 'Not set'; ?></span>
                        </div>
                        <div class="info-row">
                            <label>Department</label>
                            <span><?php echo $user['department'] ?? 'Not set'; ?></span>
                        </div>
                        <div class="info-row">
                            <label>Building</label>
                            <span><?php echo $user['building'] ?? 'Not set'; ?></span>
                        </div>
                    </div>

                    <!-- Edit Mode -->
                    <form method="POST" action="" id="profile-edit" class="edit-mode" style="display: none;">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label>Full Name <span class="required">*</span></label>
                            <input type="text" name="full_name" class="form-control" 
                                   value="<?php echo $user['full_name']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Username</label>
                            <input type="text" class="form-control" 
                                   value="<?php echo $user['username']; ?>" disabled>
                            <small class="form-text">Username cannot be changed</small>
                        </div>

                        <div class="form-group">
                            <label>Email <span class="required">*</span></label>
                            <input type="email" name="email" class="form-control" 
                                   value="<?php echo $user['email']; ?>" required>
                        </div>

                        <div class="form-group">
                            <label>Mobile</label>
                            <input type="text" name="mobile" class="form-control" 
                                   value="<?php echo $user['mobile'] ?? ''; ?>" 
                                   placeholder="012-3456789">
                        </div>

                        <div class="form-group">
                            <label>Job Title</label>
                            <input type="text" name="job_title" class="form-control" 
                                   value="<?php echo $user['job_title'] ?? ''; ?>" 
                                   placeholder="e.g., IT Executive">
                        </div>

                        <div class="form-group">
                            <label>Department</label>
                            <input type="text" name="department" class="form-control" 
                                   value="<?php echo $user['department'] ?? ''; ?>" 
                                   placeholder="e.g., Information and Communication Technology">
                        </div>

                        <div class="form-group">
                            <label>Building</label>
                            <input type="text" name="building" class="form-control" 
                                   value="<?php echo $user['building'] ?? ''; ?>" 
                                   placeholder="e.g., Menara (HQ)">
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="toggleEdit('profile')">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Change Password -->
            <div class="content-card">
                <div class="card-header-custom">
                    <h3><i class="fas fa-key"></i> Change Password</h3>
                    <button class="btn-edit" onclick="toggleEdit('password')">
                        <i class="fas fa-edit"></i> Change
                    </button>
                </div>
                <div class="card-body-custom">
                    <!-- View Mode -->
                    <div id="password-view" class="view-mode">
                        <div class="info-row">
                            <label>Password</label>
                            <span>••••••••</span>
                        </div>
                        <div class="info-row">
                            <label>Last Changed</label>
                            <span><?php echo formatDate($user['created_at']); ?></span>
                        </div>
                    </div>

                    <!-- Edit Mode -->
                    <form method="POST" action="" id="password-edit" class="edit-mode" style="display: none;">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label>Current Password <span class="required">*</span></label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label>New Password <span class="required">*</span></label>
                            <input type="password" name="new_password" class="form-control" 
                                   required minlength="6">
                            <small class="form-text">Minimum 6 characters</small>
                        </div>

                        <div class="form-group">
                            <label>Confirm New Password <span class="required">*</span></label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Change Password
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="toggleEdit('password')">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Account Information (Read-only) -->
            <div class="content-card">
                <div class="card-header-custom">
                    <h3><i class="fas fa-info-circle"></i> Account Information</h3>
                </div>
                <div class="card-body-custom">
                    <div class="info-row">
                        <label>Account Status</label>
                        <span>
                            <?php if ($user['status'] == 'active'): ?>
                                <span class="badge badge-success">Active</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Inactive</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="info-row">
                        <label>Role</label>
                        <span><?php echo ucfirst($user['role']); ?></span>
                    </div>
                    <div class="info-row">
                        <label>Account Created</label>
                        <span><?php echo formatDate($user['created_at']); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.profile-container {
    display: grid;
    grid-template-columns: 350px 1fr;
    gap: 25px;
}

/* Left Sidebar */
.profile-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.profile-card,
.stats-card,
.quick-links-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    padding: 30px;
}

.profile-card {
    text-align: center;
}

.profile-avatar {
    margin-bottom: 20px;
}

.avatar-circle {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, var(--primary-light), var(--primary-color));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    box-shadow: 0 5px 20px rgba(39, 174, 96, 0.3);
}

.avatar-circle i {
    font-size: 3.5rem;
    color: white;
}

.profile-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
}

.change-picture-btn {
    margin-top: 15px;
    padding: 8px 20px;
    background: white;
    color: var(--primary-color);
    border: 2px solid var(--primary-color);
    border-radius: 20px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
}

.change-picture-btn:hover {
    background: var(--primary-color);
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 3px 10px rgba(39, 174, 96, 0.3);
}

.remove-picture-btn {
    margin-top: 8px;
    padding: 6px 16px;
    background: white;
    color: #e74c3c;
    border: 2px solid #e74c3c;
    border-radius: 20px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.85rem;
}

.remove-picture-btn:hover {
    background: #e74c3c;
    color: white;
    transform: translateY(-2px);
    box-shadow: 0 3px 10px rgba(231, 76, 60, 0.3);
}

.profile-card h2 {
    font-size: 1.5rem;
    margin-bottom: 5px;
    color: var(--text-dark);
}

.profile-username {
    color: var(--text-light);
    margin-bottom: 15px;
}

.profile-role {
    margin-top: 15px;
}

/* Stats Card */
.stats-card h3,
.quick-links-card h3 {
    font-size: 1.1rem;
    margin-bottom: 20px;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 15px;
    border-bottom: 2px solid var(--border-color);
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid var(--border-color);
}

.stat-item:last-child {
    border-bottom: none;
}

.stat-label {
    color: var(--text-light);
    font-size: 0.9rem;
}

.stat-value {
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--text-dark);
}

.stat-warning {
    color: #f39c12;
}

.stat-success {
    color: #27ae60;
}

/* Quick Links */
.quick-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 15px;
    margin-bottom: 8px;
    background: var(--light-bg);
    border-radius: 8px;
    text-decoration: none;
    color: var(--text-dark);
    transition: all 0.3s;
}

.quick-link:hover {
    background: var(--primary-color);
    color: white;
    transform: translateX(5px);
}

/* Right Content */
.profile-content {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.content-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

.card-header-custom {
    padding: 20px 25px;
    background: var(--light-bg);
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid var(--border-color);
}

.card-header-custom h3 {
    margin: 0;
    font-size: 1.2rem;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-edit {
    padding: 8px 15px;
    background: var(--primary-color);
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 8px;
}

.btn-edit:hover {
    background: var(--primary-dark);
}

.card-body-custom {
    padding: 25px;
}

/* View Mode */
.info-row {
    display: grid;
    grid-template-columns: 200px 1fr;
    padding: 15px 0;
    border-bottom: 1px solid var(--border-color);
}

.info-row:last-child {
    border-bottom: none;
}

.info-row label {
    font-weight: 600;
    color: var(--text-light);
}

.info-row span {
    color: var(--text-dark);
}

/* Form Styles */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    font-weight: 600;
    margin-bottom: 8px;
    display: block;
    color: var(--text-dark);
}

.required {
    color: #e74c3c;
}

.form-control {
    width: 100%;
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

.form-control:disabled {
    background: var(--light-bg);
    cursor: not-allowed;
}

.form-text {
    font-size: 0.85rem;
    color: var(--text-light);
    margin-top: 5px;
    display: block;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 25px;
    padding-top: 20px;
    border-top: 1px solid var(--border-color);
}

@media (max-width: 968px) {
    .profile-container {
        grid-template-columns: 1fr;
    }
    
    .info-row {
        grid-template-columns: 1fr;
        gap: 5px;
    }
}
</style>

<script>
function toggleEdit(section) {
    const viewMode = document.getElementById(section + '-view');
    const editMode = document.getElementById(section + '-edit');
    
    if (viewMode.style.display === 'none') {
        viewMode.style.display = 'block';
        editMode.style.display = 'none';
    } else {
        viewMode.style.display = 'none';
        editMode.style.display = 'block';
    }
}

function previewAndSubmit(input) {
    if (input.files && input.files[0]) {
        const file = input.files[0];
        const fileSize = file.size;
        const fileType = file.type;
        
        // Validate file type
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!allowedTypes.includes(fileType)) {
            alert('Only JPG, PNG, and GIF images are allowed');
            input.value = '';
            return;
        }
        
        // Validate file size (5MB)
        if (fileSize > 5242880) {
            alert('File size must not exceed 5MB');
            input.value = '';
            return;
        }
        
        // Show loading indicator
        const avatarCircle = document.querySelector('.avatar-circle');
        const originalContent = avatarCircle.innerHTML;
        avatarCircle.innerHTML = '<i class="fas fa-spinner fa-spin" style="font-size: 3rem; color: white;"></i>';
        
        // Submit form
        document.getElementById('uploadPictureForm').submit();
    }
}

function removePicture() {
    if (confirm('Are you sure you want to remove your profile picture?')) {
        window.location.href = '?action=remove_picture';
    }
}
</script>

<?php include '../includes/footer.php'; ?>
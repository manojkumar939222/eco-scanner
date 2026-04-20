<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get user data
$query = "SELECT name, email, created_at FROM users WHERE id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        
        if (empty($name) || empty($email)) {
            setFlashMessage('danger', 'Please fill in all fields');
        } elseif (!validateEmail($email)) {
            setFlashMessage('danger', 'Invalid email format');
        } else {
            $updateQuery = "UPDATE users SET name = :name, email = :email WHERE id = :id";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bindParam(':name', $name);
            $updateStmt->bindParam(':email', $email);
            $updateStmt->bindParam(':id', $_SESSION['user_id']);
            
            if ($updateStmt->execute()) {
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                setFlashMessage('success', 'Profile updated successfully');
                redirect('profile.php');
                exit();
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Verify current password
        $passQuery = "SELECT password_hash FROM users WHERE id = :id";
        $passStmt = $conn->prepare($passQuery);
        $passStmt->bindParam(':id', $_SESSION['user_id']);
        $passStmt->execute();
        $userData = $passStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($current_password, $userData['password_hash'])) {
            setFlashMessage('danger', 'Current password is incorrect');
        } elseif (strlen($new_password) < 6) {
            setFlashMessage('danger', 'New password must be at least 6 characters');
        } elseif ($new_password !== $confirm_password) {
            setFlashMessage('danger', 'New passwords do not match');
        } else {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $updateQuery = "UPDATE users SET password_hash = :password_hash WHERE id = :id";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bindParam(':password_hash', $password_hash);
            $updateStmt->bindParam(':id', $_SESSION['user_id']);
            
            if ($updateStmt->execute()) {
                setFlashMessage('success', 'Password changed successfully');
                redirect('profile.php');
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Product Sustainability Scanner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .sidebar a {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            display: block;
            transition: all 0.3s;
        }
        .sidebar a:hover {
            background: rgba(255,255,255,0.1);
            padding-left: 30px;
        }
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        .avatar {
            width: 100px;
            height: 100px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .avatar i {
            font-size: 50px;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0">
                <div class="sidebar">
                    <div class="text-center py-4">
                        <i class="fas fa-leaf fa-3x text-white"></i>
                        <h5 class="text-white mt-2">EcoScanner</h5>
                    </div>
                    <hr class="bg-white">
                    <a href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="profile.php" class="active">
                        <i class="fas fa-user"></i> Profile
                    </a>
                    <a href="saved-products.php">
                        <i class="fas fa-heart"></i> Saved Products
                    </a>
                    <a href="../scanner/scan-product.php">
                        <i class="fas fa-camera"></i> Scan Product
                    </a>
                    <a href="../products/get-products.php">
                        <i class="fas fa-box"></i> Browse Products
                    </a>
                    <hr class="bg-white">
                    <a href="../auth/logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="profile-header text-center">
                    <div class="avatar">
                        <i class="fas fa-user-circle"></i>
                    </div>
                    <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                    <p class="mb-0">Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                </div>
                
                <?php displayFlashMessage(); ?>
                
                <div class="row">
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-edit"></i> Edit Profile</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" name="name" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" name="email" class="form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                    </div>
                                    <button type="submit" name="update_profile" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Update Profile
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0"><i class="fas fa-key"></i> Change Password</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" name="new_password" class="form-control" required>
                                        <small class="text-muted">Minimum 6 characters</small>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                    <button type="submit" name="change_password" class="btn btn-warning">
                                        <i class="fas fa-key"></i> Change Password
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
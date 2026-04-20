<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$scanned_product = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['barcode'])) {
    $barcode = sanitizeInput($_POST['barcode']);
    
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT p.*, s.overall_score, s.carbon_footprint, s.water_usage, 
                     s.recyclability, s.renewable_materials, s.ethical_score
              FROM products p
              LEFT JOIN sustainability_scores s ON p.id = s.product_id
              WHERE p.barcode = :barcode";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':barcode', $barcode);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $scanned_product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Auto-save to user's history
        $checkSaved = "SELECT id FROM saved_products WHERE user_id = :user_id AND product_id = :product_id";
        $checkStmt = $conn->prepare($checkSaved);
        $checkStmt->bindParam(':user_id', $_SESSION['user_id']);
        $checkStmt->bindParam(':product_id', $scanned_product['id']);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() == 0) {
            $insertQuery = "INSERT INTO saved_products (user_id, product_id) VALUES (:user_id, :product_id)";
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bindParam(':user_id', $_SESSION['user_id']);
            $insertStmt->bindParam(':product_id', $scanned_product['id']);
            $insertStmt->execute();
        }
    } else {
        $error = "Product with barcode '$barcode' not found in our database.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Product - Product Sustainability Scanner</title>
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
        .scanner-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            color: white;
        }
        .barcode-input {
            font-size: 1.2rem;
            text-align: center;
            letter-spacing: 2px;
        }
        .result-card {
            border-radius: 15px;
            overflow: hidden;
            margin-top: 30px;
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
                    <a href="../dashboard/dashboard.php">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="../dashboard/profile.php">
                        <i class="fas fa-user"></i> Profile
                    </a>
                    <a href="../dashboard/saved-products.php">
                        <i class="fas fa-heart"></i> Saved Products
                    </a>
                    <a href="scan-product.php" class="active">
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
                <h2><i class="fas fa-camera"></i> Scan Product Barcode</h2>
                
                <?php displayFlashMessage(); ?>
                
                <div class="scanner-box mb-4">
                    <i class="fas fa-qrcode fa-4x mb-3"></i>
                    <h3>Scan Barcode</h3>
                    <p>Use your camera or enter the barcode number manually</p>
                    
                    <form method="POST" action="" class="mt-4">
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <input type="text" name="barcode" class="form-control barcode-input" 
                                           placeholder="Enter or scan barcode number" required>
                                    <button type="submit" class="btn btn-light">
                                        <i class="fas fa-search"></i> Scan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($scanned_product): ?>
                    <div class="result-card card">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-check-circle"></i> Product Found!</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <img src="<?php echo $scanned_product['image_url'] ?: 'https://via.placeholder.com/300x300?text=Product'; ?>" 
                                         class="img-fluid rounded" alt="<?php echo $scanned_product['name']; ?>">
                                </div>
                                <div class="col-md-8">
                                    <h3><?php echo htmlspecialchars($scanned_product['name']); ?></h3>
                                    <p class="text-muted">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($scanned_product['brand']); ?>
                                        <span class="mx-2">•</span>
                                        <span class="badge bg-secondary"><?php echo htmlspecialchars($scanned_product['category']); ?></span>
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-barcode"></i> <?php echo $scanned_product['barcode']; ?>
                                    </p>
                                    <p><?php echo htmlspecialchars($scanned_product['description']); ?></p>
                                    
                                    <?php if (isset($scanned_product['overall_score'])): ?>
                                        <div class="row mt-3">
                                            <div class="col-md-6">
                                                <h5>Sustainability Score</h5>
                                                <h2 class="text-<?php echo getScoreColor($scanned_product['overall_score']); ?>">
                                                    <?php echo $scanned_product['overall_score']; ?>/100
                                                </h2>
                                                <?php echo getSustainabilityBadge($scanned_product['overall_score']); ?>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-2">
                                                    <small>Carbon Footprint: <?php echo $scanned_product['carbon_footprint']; ?> kg CO₂</small>
                                                    <div class="progress" style="height: 5px;">
                                                        <div class="progress-bar bg-danger" style="width: <?php echo min(100, $scanned_product['carbon_footprint'] * 10); ?>%"></div>
                                                    </div>
                                                </div>
                                                <div class="mb-2">
                                                    <small>Recyclability: <?php echo $scanned_product['recyclability']; ?>%</small>
                                                    <div class="progress" style="height: 5px;">
                                                        <div class="progress-bar bg-info" style="width: <?php echo $scanned_product['recyclability']; ?>%"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="fas fa-chart-line"></i> Sustainability data not yet available for this product.
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="mt-4">
                                        <a href="../products/get-product.php?id=<?php echo $scanned_product['id']; ?>" class="btn btn-primary">
                                            <i class="fas fa-info-circle"></i> View Full Details
                                        </a>
                                        <a href="scan-product.php" class="btn btn-secondary">
                                            <i class="fas fa-camera"></i> Scan Another
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Demo Barcodes -->
                <div class="card mt-4">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-info-circle"></i> Demo Barcodes to Try</h6>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <code>8901234567890</code>
                                <br><small>Water Bottle</small>
                            </div>
                            <div class="col-md-3">
                                <code>8901234567891</code>
                                <br><small>Bamboo Toothbrush</small>
                            </div>
                            <div class="col-md-3">
                                <code>8901234567892</code>
                                <br><small>Recycled Notebook</small>
                            </div>
                            <div class="col-md-3">
                                <code>8901234567893</code>
                                <br><small>Solar Power Bank</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Focus on barcode input on page load
        document.querySelector('input[name="barcode"]').focus();
    </script>
</body>
</html>
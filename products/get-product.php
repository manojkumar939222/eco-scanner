<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$product_id) {
    setFlashMessage('danger', 'Invalid product ID');
    redirect('get-products.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

// Get product details
$query = "SELECT p.*, s.overall_score, s.carbon_footprint, s.water_usage, 
                 s.recyclability, s.renewable_materials, s.ethical_score, 
                 s.certified_by, s.last_updated
          FROM products p
          LEFT JOIN sustainability_scores s ON p.id = s.product_id
          WHERE p.id = :id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id', $product_id);
$stmt->execute();

if ($stmt->rowCount() == 0) {
    setFlashMessage('danger', 'Product not found');
    redirect('get-products.php');
    exit();
}

$product = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if product is saved by user
$checkSaved = "SELECT id FROM saved_products WHERE user_id = :user_id AND product_id = :product_id";
$checkStmt = $conn->prepare($checkSaved);
$checkStmt->bindParam(':user_id', $_SESSION['user_id']);
$checkStmt->bindParam(':product_id', $product_id);
$checkStmt->execute();
$isSaved = $checkStmt->rowCount() > 0;

// Handle save/unsave
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['save'])) {
        if (!$isSaved) {
            $insertQuery = "INSERT INTO saved_products (user_id, product_id) VALUES (:user_id, :product_id)";
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bindParam(':user_id', $_SESSION['user_id']);
            $insertStmt->bindParam(':product_id', $product_id);
            if ($insertStmt->execute()) {
                setFlashMessage('success', 'Product saved to your list!');
                redirect("get-product.php?id=$product_id");
                exit();
            }
        }
    } elseif (isset($_POST['unsave'])) {
        $deleteQuery = "DELETE FROM saved_products WHERE user_id = :user_id AND product_id = :product_id";
        $deleteStmt = $conn->prepare($deleteQuery);
        $deleteStmt->bindParam(':user_id', $_SESSION['user_id']);
        $deleteStmt->bindParam(':product_id', $product_id);
        if ($deleteStmt->execute()) {
            setFlashMessage('success', 'Product removed from saved list');
            redirect("get-product.php?id=$product_id");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - Product Sustainability Scanner</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .product-image {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .score-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(#28a745 0deg <?php echo ($product['overall_score'] ?? 0) * 3.6; ?>deg, #e9ecef <?php echo ($product['overall_score'] ?? 0) * 3.6; ?>deg 360deg);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            margin: 0 auto;
        }
        .score-inner {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: white;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .metric-card {
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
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
                    <a href="../scanner/scan-product.php">
                        <i class="fas fa-camera"></i> Scan Product
                    </a>
                    <a href="get-products.php">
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
                <div class="mb-3">
                    <a href="get-products.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back to Products
                    </a>
                </div>
                
                <?php displayFlashMessage(); ?>
                
                <div class="row">
                    <div class="col-md-5">
                        <div class="product-image">
                            <img src="<?php echo $product['image_url'] ?: 'https://via.placeholder.com/500x500?text=Product'; ?>" 
                                 class="img-fluid" alt="<?php echo $product['name']; ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-7">
                        <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                        <p class="text-muted">
                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['brand']); ?>
                            <span class="mx-2">•</span>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span>
                        </p>
                        
                        <p><?php echo htmlspecialchars($product['description']); ?></p>
                        
                        <div class="mb-4">
                            <?php if ($isSaved): ?>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="unsave" class="btn btn-danger">
                                        <i class="fas fa-heart-broken"></i> Remove from Saved
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="save" class="btn btn-success">
                                        <i class="fas fa-heart"></i> Save Product
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <a href="../scanner/scan-product.php" class="btn btn-info">
                                <i class="fas fa-camera"></i> Scan Another
                            </a>
                        </div>
                        
                        <?php if (isset($product['overall_score'])): ?>
                            <div class="row mt-4">
                                <div class="col-md-6 text-center">
                                    <div class="score-circle mb-3">
                                        <div class="score-inner">
                                            <h2 class="mb-0"><?php echo $product['overall_score']; ?></h2>
                                            <small class="text-muted">Overall Score</small>
                                        </div>
                                    </div>
                                    <?php echo getSustainabilityBadge($product['overall_score']); ?>
                                    <?php if ($product['certified_by']): ?>
                                        <p class="mt-2"><i class="fas fa-certificate text-success"></i> <?php echo $product['certified_by']; ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="metric-card">
                                        <h6><i class="fas fa-cloud"></i> Carbon Footprint</h6>
                                        <p class="h4"><?php echo $product['carbon_footprint']; ?> kg CO₂</p>
                                        <small class="text-muted">Lower is better</small>
                                    </div>
                                    
                                    <div class="metric-card">
                                        <h6><i class="fas fa-tint"></i> Water Usage</h6>
                                        <p class="h4"><?php echo $product['water_usage']; ?> L</p>
                                        <small class="text-muted">Per unit</small>
                                    </div>
                                </div>
                            </div>
                            
                            <h5 class="mt-4">Sustainability Metrics</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <label>Recyclability</label>
                                    <div class="progress mb-3" style="height: 25px;">
                                        <div class="progress-bar bg-info" style="width: <?php echo $product['recyclability']; ?>%">
                                            <?php echo $product['recyclability']; ?>%
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label>Renewable Materials</label>
                                    <div class="progress mb-3" style="height: 25px;">
                                        <div class="progress-bar bg-success" style="width: <?php echo $product['renewable_materials']; ?>%">
                                            <?php echo $product['renewable_materials']; ?>%
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <label>Ethical Score</label>
                                    <div class="progress mb-3" style="height: 25px;">
                                        <div class="progress-bar bg-warning" style="width: <?php echo $product['ethical_score']; ?>%">
                                            <?php echo $product['ethical_score']; ?>%
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <small class="text-muted">Last updated: <?php echo date('F j, Y', strtotime($product['last_updated'])); ?></small>
                        <?php else: ?>
                            <div class="alert alert-warning mt-3">
                                <i class="fas fa-chart-line"></i> Sustainability score not yet available for this product.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
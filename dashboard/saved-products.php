<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Handle remove action
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
    $deleteQuery = "DELETE FROM saved_products WHERE id = :id AND user_id = :user_id";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $_GET['remove']);
    $deleteStmt->bindParam(':user_id', $_SESSION['user_id']);
    
    if ($deleteStmt->execute()) {
        setFlashMessage('success', 'Product removed from saved list');
        redirect('saved-products.php');
        exit();
    }
}

// Get saved products
$query = "SELECT sp.id as saved_id, p.*, s.overall_score, s.carbon_footprint, 
                 s.recyclability, s.renewable_materials, s.ethical_score, sp.saved_at
          FROM saved_products sp
          JOIN products p ON sp.product_id = p.id
          LEFT JOIN sustainability_scores s ON p.id = s.product_id
          WHERE sp.user_id = :user_id
          ORDER BY sp.saved_at DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$savedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Saved Products - Product Sustainability Scanner</title>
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
        .sidebar a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #43e97b;
        }
        .product-card {
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
            margin-bottom: 20px;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .score-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 1rem;
            padding: 5px 12px;
            border-radius: 20px;
            z-index: 1;
        }
        .remove-btn {
            position: absolute;
            bottom: 10px;
            right: 10px;
            background: rgba(220,53,69,0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            transition: all 0.3s;
        }
        .remove-btn:hover {
            background: #dc3545;
            transform: scale(1.1);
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
                    <a href="profile.php">
                        <i class="fas fa-user"></i> Profile
                    </a>
                    <a href="saved-products.php" class="active">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-heart text-danger"></i> Saved Products</h2>
                    <span class="badge bg-primary"><?php echo count($savedProducts); ?> Products</span>
                </div>
                
                <?php displayFlashMessage(); ?>
                
                <?php if (empty($savedProducts)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-2x mb-2"></i>
                        <h5>No saved products yet</h5>
                        <p>Start scanning products and save your favorites!</p>
                        <a href="../scanner/scan-product.php" class="btn btn-primary">
                            <i class="fas fa-camera"></i> Scan a Product
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($savedProducts as $product): ?>
                            <div class="col-md-4 col-lg-3">
                                <div class="product-card card position-relative">
                                    <?php if (isset($product['overall_score'])): ?>
                                        <div class="score-badge badge bg-<?php echo getScoreColor($product['overall_score']); ?>">
                                            🌱 Score: <?php echo $product['overall_score']; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <a href="../products/get-product.php?id=<?php echo $product['id']; ?>">
                                        <img src="<?php echo $product['image_url'] ?: 'https://via.placeholder.com/300x300?text=Product'; ?>" 
                                             class="card-img-top" alt="<?php echo $product['name']; ?>"
                                             style="height: 200px; object-fit: cover;">
                                    </a>
                                    
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                                        <p class="card-text small text-muted">
                                            <?php echo htmlspecialchars($product['brand']); ?>
                                            <br>
                                            <i class="fas fa-calendar-alt"></i> Saved: <?php echo date('M d, Y', strtotime($product['saved_at'])); ?>
                                        </p>
                                        
                                        <?php if (isset($product['overall_score'])): ?>
                                            <div class="mt-2">
                                                <small class="text-muted">Sustainability Score</small>
                                                <div class="progress" style="height: 5px;">
                                                    <div class="progress-bar bg-<?php echo getScoreColor($product['overall_score']); ?>" 
                                                         style="width: <?php echo $product['overall_score']; ?>%"></div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <a href="?remove=<?php echo $product['saved_id']; ?>" 
                                       class="remove-btn"
                                       onclick="return confirm('Remove this product from saved list?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get user statistics
$stats = [];

// Total saved products
$savedQuery = "SELECT COUNT(*) as total FROM saved_products WHERE user_id = :user_id";
$savedStmt = $conn->prepare($savedQuery);
$savedStmt->bindParam(':user_id', $_SESSION['user_id']);
$savedStmt->execute();
$stats['saved_products'] = $savedStmt->fetch(PDO::FETCH_ASSOC)['total'];

// Recently scanned products
$recentQuery = "SELECT sp.id as saved_id, p.*, s.overall_score, sp.saved_at
                FROM saved_products sp
                JOIN products p ON sp.product_id = p.id
                LEFT JOIN sustainability_scores s ON p.id = s.product_id
                WHERE sp.user_id = :user_id
                ORDER BY sp.saved_at DESC
                LIMIT 5";
$recentStmt = $conn->prepare($recentQuery);
$recentStmt->bindParam(':user_id', $_SESSION['user_id']);
$recentStmt->execute();
$recentProducts = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

// Top eco-friendly products
$topQuery = "SELECT p.*, s.overall_score 
             FROM products p
             JOIN sustainability_scores s ON p.id = s.product_id
             ORDER BY s.overall_score DESC
             LIMIT 5";
$topStmt = $conn->prepare($topQuery);
$topStmt->execute();
$topProducts = $topStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Product Sustainability Scanner</title>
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
        .sidebar a.active {
            background: rgba(255,255,255,0.2);
            border-left: 4px solid #43e97b;
        }
        .card-stats {
            border-radius: 15px;
            transition: transform 0.3s;
        }
        .card-stats:hover {
            transform: translateY(-5px);
        }
        .product-card {
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .score-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 1.2rem;
            padding: 5px 12px;
            border-radius: 20px;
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
                    <a href="dashboard.php" class="active">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="profile.php">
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                    <div class="text-muted">
                        <i class="fas fa-calendar-alt"></i> <?php echo date('F j, Y'); ?>
                    </div>
                </div>
                
                <?php displayFlashMessage(); ?>
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-3">
                        <div class="card card-stats bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Saved Products</h6>
                                        <h2><?php echo $stats['saved_products']; ?></h2>
                                    </div>
                                    <i class="fas fa-heart fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card card-stats bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Products Scanned</h6>
                                        <h2><?php echo $stats['saved_products']; ?></h2>
                                    </div>
                                    <i class="fas fa-camera fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card card-stats bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Carbon Saved</h6>
                                        <h2>12.5kg</h2>
                                    </div>
                                    <i class="fas fa-cloud fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="card card-stats bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6>Eco Points</h6>
                                        <h2>1,250</h2>
                                    </div>
                                    <i class="fas fa-trophy fa-3x opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Products -->
                <div class="card mb-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-clock"></i> Recently Saved Products</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach ($recentProducts as $product): ?>
                                <div class="col-md-3 mb-3">
                                    <div class="product-card card position-relative">
                                        <?php if (isset($product['overall_score'])): ?>
                                            <div class="score-badge badge bg-<?php echo getScoreColor($product['overall_score']); ?>">
                                                Score: <?php echo $product['overall_score']; ?>
                                            </div>
                                        <?php endif; ?>
                                        <img src="<?php echo $product['image_url'] ?: 'https://via.placeholder.com/300'; ?>" 
                                             class="card-img-top" alt="<?php echo $product['name']; ?>"
                                             style="height: 200px; object-fit: cover;">
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                                            <p class="card-text small text-muted"><?php echo htmlspecialchars($product['brand']); ?></p>
                                            <a href="../products/get-product.php?id=<?php echo $product['id']; ?>" 
                                               class="btn btn-sm btn-outline-success">View Details</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Top Eco-Friendly Products -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-leaf"></i> Top Eco-Friendly Products</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Brand</th>
                                        <th>Category</th>
                                        <th>Sustainability Score</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($topProducts as $product): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($product['name']); ?></td>
                                            <td><?php echo htmlspecialchars($product['brand']); ?></td>
                                            <td><?php echo htmlspecialchars($product['category']); ?></td>
                                            <td>
                                                <?php echo getSustainabilityBadge($product['overall_score']); ?>
                                                <div class="progress mt-1" style="height: 5px;">
                                                    <div class="progress-bar bg-success" style="width: <?php echo $product['overall_score']; ?>%"></div>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="../products/get-product.php?id=<?php echo $product['id']; ?>" 
                                                   class="btn btn-sm btn-info">View</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$searchQuery = isset($_GET['q']) ? sanitizeInput($_GET['q']) : '';

if (empty($searchQuery)) {
    redirect('get-products.php');
    exit();
}

$database = new Database();
$conn = $database->getConnection();

$searchTerm = '%' . $searchQuery . '%';
$query = "SELECT p.*, s.overall_score
          FROM products p
          LEFT JOIN sustainability_scores s ON p.id = s.product_id
          WHERE p.name LIKE :search 
          OR p.brand LIKE :search 
          OR p.category LIKE :search
          OR p.barcode LIKE :search
          ORDER BY 
            CASE 
                WHEN p.name LIKE :exact THEN 1
                WHEN p.name LIKE :start THEN 2
                ELSE 3
            END,
            p.name ASC
          LIMIT 50";
$stmt = $conn->prepare($query);
$exactTerm = $searchQuery;
$startTerm = $searchQuery . '%';
$stmt->bindParam(':search', $searchTerm);
$stmt->bindParam(':exact', $exactTerm);
$stmt->bindParam(':start', $startTerm);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results - Product Sustainability Scanner</title>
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
        .product-card {
            border-radius: 15px;
            overflow: hidden;
            transition: all 0.3s;
            margin-bottom: 20px;
            cursor: pointer;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .highlight {
            background-color: yellow;
            font-weight: bold;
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-search"></i> Search Results</h2>
                    <form class="d-flex" method="GET" action="">
                        <input class="form-control me-2" type="search" name="q" value="<?php echo htmlspecialchars($searchQuery); ?>" required>
                        <button class="btn btn-outline-success" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                
                <p class="text-muted">Found <?php echo count($products); ?> results for "<?php echo htmlspecialchars($searchQuery); ?>"</p>
                
                <div class="row">
                    <?php if (empty($products)): ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle fa-2x mb-2"></i>
                                <h5>No products found</h5>
                                <p>Try searching with different keywords</p>
                                <a href="get-products.php" class="btn btn-primary">Browse All Products</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <div class="col-md-4 col-lg-3">
                                <div class="product-card card" 
                                     onclick="window.location.href='get-product.php?id=<?php echo $product['id']; ?>'">
                                    <img src="<?php echo $product['image_url'] ?: 'https://via.placeholder.com/300x300?text=Product'; ?>" 
                                         class="card-img-top" alt="<?php echo $product['name']; ?>"
                                         style="height: 200px; object-fit: cover;">
                                    <div class="card-body">
                                        <h6 class="card-title">
                                            <?php 
                                            $displayName = htmlspecialchars($product['name']);
                                            if (stripos($product['name'], $searchQuery) !== false) {
                                                $displayName = str_ireplace($searchQuery, '<mark>' . $searchQuery . '</mark>', $displayName);
                                            }
                                            echo $displayName;
                                            ?>
                                        </h6>
                                        <p class="card-text small text-muted">
                                            <?php echo htmlspecialchars($product['brand']); ?>
                                            <br>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span>
                                        </p>
                                        <?php if (isset($product['overall_score'])): ?>
                                            <small>
                                                Score: <?php echo getSustainabilityBadge($product['overall_score']); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
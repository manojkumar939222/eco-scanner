<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;
$category = isset($_GET['category']) ? $_GET['category'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';

// Build query
$whereClause = "";
$params = [];

if (!empty($category)) {
    $whereClause = "WHERE p.category = :category";
    $params[':category'] = $category;
}

$orderBy = "ORDER BY ";
switch($sort) {
    case 'score_desc':
        $orderBy .= "s.overall_score DESC";
        break;
    case 'score_asc':
        $orderBy .= "s.overall_score ASC";
        break;
    case 'name_desc':
        $orderBy .= "p.name DESC";
        break;
    default:
        $orderBy .= "p.name ASC";
}

$query = "SELECT p.*, s.overall_score, s.carbon_footprint
          FROM products p
          LEFT JOIN sustainability_scores s ON p.id = s.product_id
          $whereClause
          $orderBy
          LIMIT :offset, :limit";

$stmt = $conn->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM products p $whereClause";
$countStmt = $conn->prepare($countQuery);
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($total / $limit);

// Get categories for filter
$catQuery = "SELECT DISTINCT category FROM products WHERE category IS NOT NULL";
$catStmt = $conn->prepare($catQuery);
$catStmt->execute();
$categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Products - Product Sustainability Scanner</title>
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
        .score-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.9rem;
            padding: 5px 10px;
            border-radius: 20px;
            z-index: 1;
        }
        .filter-sidebar {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            position: sticky;
            top: 20px;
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
                    <a href="get-products.php" class="active">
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
                    <h2><i class="fas fa-box"></i> Browse Products</h2>
                    <form class="d-flex" method="GET" action="search-product.php">
                        <input class="form-control me-2" type="search" name="q" placeholder="Search products..." required>
                        <button class="btn btn-outline-success" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                
                <?php displayFlashMessage(); ?>
                
                <div class="row">
                    <!-- Filters -->
                    <div class="col-md-3">
                        <div class="filter-sidebar">
                            <h5><i class="fas fa-filter"></i> Filters</h5>
                            <hr>
                            <h6>Category</h6>
                            <div class="mb-3">
                                <a href="get-products.php" class="d-block mb-2 text-decoration-none <?php echo empty($category) ? 'text-primary fw-bold' : ''; ?>">
                                    All Categories
                                </a>
                                <?php foreach ($categories as $cat): ?>
                                    <a href="?category=<?php echo urlencode($cat); ?>&sort=<?php echo $sort; ?>" 
                                       class="d-block mb-2 text-decoration-none <?php echo $category == $cat ? 'text-primary fw-bold' : ''; ?>">
                                        <?php echo htmlspecialchars($cat); ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            
                            <h6>Sort By</h6>
                            <div class="mb-3">
                                <a href="?category=<?php echo $category; ?>&sort=name" 
                                   class="d-block mb-2 text-decoration-none <?php echo $sort == 'name' ? 'text-primary fw-bold' : ''; ?>">
                                    Name (A-Z)
                                </a>
                                <a href="?category=<?php echo $category; ?>&sort=score_desc" 
                                   class="d-block mb-2 text-decoration-none <?php echo $sort == 'score_desc' ? 'text-primary fw-bold' : ''; ?>">
                                    Highest Score
                                </a>
                                <a href="?category=<?php echo $category; ?>&sort=score_asc" 
                                   class="d-block mb-2 text-decoration-none <?php echo $sort == 'score_asc' ? 'text-primary fw-bold' : ''; ?>">
                                    Lowest Score
                                </a>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Products Grid -->
                    <div class="col-md-9">
                        <div class="row">
                            <?php foreach ($products as $product): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="product-card card position-relative" 
                                         onclick="window.location.href='get-product.php?id=<?php echo $product['id']; ?>'">
                                        <?php if (isset($product['overall_score'])): ?>
                                            <div class="score-badge badge bg-<?php echo getScoreColor($product['overall_score']); ?>">
                                                🌱 <?php echo $product['overall_score']; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <img src="<?php echo $product['image_url'] ?: 'https://via.placeholder.com/300x300?text=Product'; ?>" 
                                             class="card-img-top" alt="<?php echo $product['name']; ?>"
                                             style="height: 200px; object-fit: cover;">
                                        
                                        <div class="card-body">
                                            <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                                            <p class="card-text small text-muted">
                                                <?php echo htmlspecialchars($product['brand']); ?>
                                                <br>
                                                <span class="badge bg-secondary"><?php echo htmlspecialchars($product['category']); ?></span>
                                            </p>
                                            
                                            <?php if (isset($product['carbon_footprint'])): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-cloud"></i> Carbon: <?php echo $product['carbon_footprint']; ?> kg CO₂
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($totalPages > 1): ?>
                            <nav class="mt-4">
                                <ul class="pagination justify-content-center">
                                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo $category; ?>&sort=<?php echo $sort; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
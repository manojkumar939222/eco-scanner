<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$product_ids = isset($_GET['ids']) ? explode(',', $_GET['ids']) : [];
$products = [];

if (!empty($product_ids)) {
    $database = new Database();
    $conn = $database->getConnection();
    
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    $query = "SELECT p.id, p.name, p.brand, p.category, p.image_url,
                     s.overall_score, s.carbon_footprint, s.water_usage, 
                     s.recyclability, s.renewable_materials, s.ethical_score
              FROM products p
              LEFT JOIN sustainability_scores s ON p.id = s.product_id
              WHERE p.id IN ($placeholders)";
    $stmt = $conn->prepare($query);
    foreach ($product_ids as $key => $id) {
        $stmt->bindValue($key + 1, $id);
    }
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get all products for selection dropdown
$allProductsQuery = "SELECT id, name FROM products ORDER BY name";
$allStmt = $conn->prepare($allProductsQuery);
$allStmt->execute();
$allProducts = $allStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compare Products - Product Sustainability Scanner</title>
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
        .comparison-table th, .comparison-table td {
            vertical-align: middle;
            text-align: center;
        }
        .product-img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .best-score {
            background-color: #d4edda;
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
                <h2><i class="fas fa-chart-line"></i> Compare Products</h2>
                
                <?php displayFlashMessage(); ?>
                
                <!-- Product Selection -->
                <div class="card mb-4">
                    <div class="card-body">
                        <h5>Select Products to Compare</h5>
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-4">
                                <select name="ids[]" class="form-select" required>
                                    <option value="">Select Product 1</option>
                                    <?php foreach ($allProducts as $product): ?>
                                        <option value="<?php echo $product['id']; ?>" 
                                            <?php echo (isset($product_ids[0]) && $product_ids[0] == $product['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <select name="ids[]" class="form-select" required>
                                    <option value="">Select Product 2</option>
                                    <?php foreach ($allProducts as $product): ?>
                                        <option value="<?php echo $product['id']; ?>"
                                            <?php echo (isset($product_ids[1]) && $product_ids[1] == $product['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-chart-line"></i> Compare
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <?php if (!empty($products)): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered comparison-table">
                            <thead class="table-dark">
                                <tr>
                                    <th style="width: 200px;">Attribute</th>
                                    <?php foreach ($products as $product): ?>
                                        <th>
                                            <img src="<?php echo $product['image_url'] ?: 'https://via.placeholder.com/100'; ?>" 
                                                 class="product-img" alt="<?php echo $product['name']; ?>">
                                            <br>
                                            <?php echo htmlspecialchars($product['name']); ?>
                                            <br>
                                            <small class="text-muted"><?php echo htmlspecialchars($product['brand']); ?></small>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold">Category</td>
                                    <?php foreach ($products as $product): ?>
                                        <td><?php echo htmlspecialchars($product['category']); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td class="fw-bold bg-light">Overall Score</td>
                                    <?php 
                                    $scores = array_column($products, 'overall_score');
                                    $maxScore = max($scores);
                                    foreach ($products as $product): ?>
                                        <td class="<?php echo $product['overall_score'] == $maxScore ? 'best-score' : ''; ?>">
                                            <h3><?php echo $product['overall_score'] ?? 'N/A'; ?></h3>
                                            <?php echo getSustainabilityBadge($product['overall_score'] ?? 0); ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Carbon Footprint</td>
                                    <?php 
                                    $carbon = array_column($products, 'carbon_footprint');
                                    $minCarbon = min($carbon);
                                    foreach ($products as $product): ?>
                                        <td class="<?php echo $product['carbon_footprint'] == $minCarbon ? 'best-score' : ''; ?>">
                                            <?php echo $product['carbon_footprint'] ?? 'N/A'; ?> kg CO₂
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td class="fw-bold bg-light">Water Usage</td>
                                    <?php 
                                    $water = array_column($products, 'water_usage');
                                    $minWater = min($water);
                                    foreach ($products as $product): ?>
                                        <td class="<?php echo $product['water_usage'] == $minWater ? 'best-score' : ''; ?>">
                                            <?php echo $product['water_usage'] ?? 'N/A'; ?> L
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Recyclability</td>
                                    <?php 
                                    $recyclability = array_column($products, 'recyclability');
                                    $maxRecyclability = max($recyclability);
                                    foreach ($products as $product): ?>
                                        <td class="<?php echo $product['recyclability'] == $maxRecyclability ? 'best-score' : ''; ?>">
                                            <?php echo $product['recyclability'] ?? 'N/A'; ?>%
                                            <div class="progress mt-1" style="height: 5px;">
                                                <div class="progress-bar bg-info" style="width: <?php echo $product['recyclability'] ?? 0; ?>%"></div>
                                            </div>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td class="fw-bold bg-light">Renewable Materials</td>
                                    <?php 
                                    $renewable = array_column($products, 'renewable_materials');
                                    $maxRenewable = max($renewable);
                                    foreach ($products as $product): ?>
                                        <td class="<?php echo $product['renewable_materials'] == $maxRenewable ? 'best-score' : ''; ?>">
                                            <?php echo $product['renewable_materials'] ?? 'N/A'; ?>%
                                            <div class="progress mt-1" style="height: 5px;">
                                                <div class="progress-bar bg-success" style="width: <?php echo $product['renewable_materials'] ?? 0; ?>%"></div>
                                            </div>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Ethical Score</td>
                                    <?php 
                                    $ethical = array_column($products, 'ethical_score');
                                    $maxEthical = max($ethical);
                                    foreach ($products as $product): ?>
                                        <td class="<?php echo $product['ethical_score'] == $maxEthical ? 'best-score' : ''; ?>">
                                            <?php echo $product['ethical_score'] ?? 'N/A'; ?>%
                                            <div class="progress mt-1" style="height: 5px;">
                                                <div class="progress-bar bg-warning" style="width: <?php echo $product['ethical_score'] ?? 0; ?>%"></div>
                                            </div>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Summary:</strong> 
                        <?php 
                        $bestOverall = $products[array_search($maxScore, $scores)];
                        $mostRecyclable = $products[array_search($maxRecyclability, $recyclability)];
                        $lowestCarbon = $products[array_search($minCarbon, $carbon)];
                        ?>
                        <ul class="mb-0 mt-2">
                            <li>🏆 Best Overall: <strong><?php echo $bestOverall['name']; ?></strong> (Score: <?php echo $bestOverall['overall_score']; ?>)</li>
                            <li>♻️ Most Recyclable: <strong><?php echo $mostRecyclable['name']; ?></strong> (<?php echo $mostRecyclable['recyclability']; ?>%)</li>
                            <li>🌍 Lowest Carbon: <strong><?php echo $lowestCarbon['name']; ?></strong> (<?php echo $lowestCarbon['carbon_footprint']; ?> kg CO₂)</li>
                        </ul>
                    </div>
                <?php elseif (isset($_GET['ids'])): ?>
                    <div class="alert alert-warning">Please select at least 2 products to compare.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
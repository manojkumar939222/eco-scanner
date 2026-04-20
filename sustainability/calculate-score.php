<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../utils/response.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/auth-check.php';

requireLogin();

$database = new Database();
$conn = $database->getConnection();

// Get products for dropdown
$productsQuery = "SELECT id, name FROM products ORDER BY name";
$productsStmt = $conn->prepare($productsQuery);
$productsStmt->execute();
$products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

$calculated_score = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = (int)$_POST['product_id'];
    $carbon_footprint = (float)$_POST['carbon_footprint'];
    $water_usage = (float)$_POST['water_usage'];
    $recyclability = (int)$_POST['recyclability'];
    $renewable_materials = (int)$_POST['renewable_materials'];
    $ethical_score = (int)$_POST['ethical_score'];
    
    // Validate inputs
    if ($recyclability < 0 || $recyclability > 100) $error = 'Recyclability must be between 0 and 100';
    if ($renewable_materials < 0 || $renewable_materials > 100) $error = 'Renewable materials must be between 0 and 100';
    if ($ethical_score < 0 || $ethical_score > 100) $error = 'Ethical score must be between 0 and 100';
    
    if (empty($error)) {
        // Calculate overall score
        $carbon_normalized = max(0, 100 - ($carbon_footprint * 10));
        $water_normalized = max(0, 100 - ($water_usage * 10));
        
        $overall_score = round(
            ($carbon_normalized * 0.25) +
            ($water_normalized * 0.15) +
            ($recyclability * 0.25) +
            ($renewable_materials * 0.20) +
            ($ethical_score * 0.15)
        , 2);
        
        // Check if score exists
        $checkQuery = "SELECT id FROM sustainability_scores WHERE product_id = :product_id";
        $checkStmt = $conn->prepare($checkQuery);
        $checkStmt->bindParam(':product_id', $product_id);
        $checkStmt->execute();
        
        if ($checkStmt->rowCount() > 0) {
            $query = "UPDATE sustainability_scores 
                      SET carbon_footprint = :carbon, water_usage = :water, 
                          recyclability = :recyclability, renewable_materials = :renewable,
                          ethical_score = :ethical, overall_score = :overall,
                          last_updated = NOW()
                      WHERE product_id = :product_id";
        } else {
            $query = "INSERT INTO sustainability_scores 
                      (product_id, carbon_footprint, water_usage, recyclability, 
                       renewable_materials, ethical_score, overall_score)
                      VALUES (:product_id, :carbon, :water, :recyclability, 
                              :renewable, :ethical, :overall)";
        }
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':carbon', $carbon_footprint);
        $stmt->bindParam(':water', $water_usage);
        $stmt->bindParam(':recyclability', $recyclability);
        $stmt->bindParam(':renewable', $renewable_materials);
        $stmt->bindParam(':ethical', $ethical_score);
        $stmt->bindParam(':overall', $overall_score);
        
        if ($stmt->execute()) {
            $calculated_score = [
                'overall' => $overall_score,
                'carbon_normalized' => round($carbon_normalized, 2),
                'water_normalized' => round($water_normalized, 2),
                'recyclability' => $recyclability,
                'renewable' => $renewable_materials,
                'ethical' => $ethical_score
            ];
            setFlashMessage('success', 'Sustainability score calculated and saved!');
        } else {
            $error = 'Failed to save sustainability score';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calculate Sustainability Score</title>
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
        .result-box {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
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
                    <a href="../products/get-products.php">
                        <i class="fas fa-box"></i> Browse Products
                    </a>
                    <hr class="bg-white">
                    <a href="../auth/logout.php">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
            
            <div class="col-md-10 p-4">
                <h2><i class="fas fa-calculator"></i> Calculate Sustainability Score</h2>
                
                <?php displayFlashMessage(); ?>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-white">
                                <h5 class="mb-0">Product Information</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($error): ?>
                                    <div class="alert alert-danger"><?php echo $error; ?></div>
                                <?php endif; ?>
                                
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">Select Product</label>
                                        <select name="product_id" class="form-select" required>
                                            <option value="">Choose a product...</option>
                                            <?php foreach ($products as $product): ?>
                                                <option value="<?php echo $product['id']; ?>">
                                                    <?php echo htmlspecialchars($product['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Carbon Footprint (kg CO₂)</label>
                                        <input type="number" step="0.1" name="carbon_footprint" class="form-control" required>
                                        <small class="text-muted">Lower is better (0-10 typical range)</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Water Usage (liters)</label>
                                        <input type="number" step="0.1" name="water_usage" class="form-control" required>
                                        <small class="text-muted">Lower is better</small>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Recyclability (%)</label>
                                        <input type="number" name="recyclability" class="form-control" min="0" max="100" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Renewable Materials (%)</label>
                                        <input type="number" name="renewable_materials" class="form-control" min="0" max="100" required>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Ethical Score (%)</label>
                                        <input type="number" name="ethical_score" class="form-control" min="0" max="100" required>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fas fa-calculator"></i> Calculate Score
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <?php if ($calculated_score): ?>
                            <div class="result-box">
                                <i class="fas fa-chart-line fa-3x mb-3"></i>
                                <h3>Overall Sustainability Score</h3>
                                <h1 class="display-1"><?php echo $calculated_score['overall']; ?></h1>
                                <p class="lead">/100</p>
                                <?php echo getSustainabilityBadge($calculated_score['overall']); ?>
                                
                                <hr class="bg-white">
                                
                                <div class="text-start mt-4">
                                    <h6>Score Breakdown:</h6>
                                    <div class="mb-2">
                                        <small>Carbon Footprint: <?php echo $calculated_score['carbon_normalized']; ?>/100</small>
                                        <div class="progress">
                                            <div class="progress-bar bg-danger" style="width: <?php echo $calculated_score['carbon_normalized']; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <small>Water Usage: <?php echo $calculated_score['water_normalized']; ?>/100</small>
                                        <div class="progress">
                                            <div class="progress-bar bg-info" style="width: <?php echo $calculated_score['water_normalized']; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <small>Recyclability: <?php echo $calculated_score['recyclability']; ?>/100</small>
                                        <div class="progress">
                                            <div class="progress-bar bg-success" style="width: <?php echo $calculated_score['recyclability']; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <small>Renewable Materials: <?php echo $calculated_score['renewable']; ?>/100</small>
                                        <div class="progress">
                                            <div class="progress-bar bg-warning" style="width: <?php echo $calculated_score['renewable']; ?>%"></div>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <small>Ethical Score: <?php echo $calculated_score['ethical']; ?>/100</small>
                                        <div class="progress">
                                            <div class="progress-bar bg-primary" style="width: <?php echo $calculated_score['ethical']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>How it works:</strong>
                                <p class="mt-2">The sustainability score is calculated using a weighted average:</p>
                                <ul>
                                    <li>Carbon Footprint: 25% (normalized, lower is better)</li>
                                    <li>Water Usage: 15% (normalized, lower is better)</li>
                                    <li>Recyclability: 25% (higher is better)</li>
                                    <li>Renewable Materials: 20% (higher is better)</li>
                                    <li>Ethical Score: 15% (higher is better)</li>
                                </ul>
                                <p class="mb-0">Fill in the form to calculate a product's sustainability score.</p>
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
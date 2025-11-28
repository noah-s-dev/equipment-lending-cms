<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';

try {
    $pdo = new PDO("mysql:host=localhost;dbname=equipment_lending_cms", "root", "");
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if (!empty($search)) {
        $where_conditions[] = "(name LIKE ? OR description LIKE ? OR serial_number LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if (!empty($category)) {
        $where_conditions[] = "category_id = ?";
        $params[] = $category;
    }
    
    if (!empty($status)) {
        $where_conditions[] = "status = ?";
        $params[] = $status;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get equipment
    $sql = "SELECT e.*, c.name as category_name 
            FROM equipment e 
            LEFT JOIN categories c ON e.category_id = c.id 
            $where_clause 
            ORDER BY e.name";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $equipment = $stmt->fetchAll();
    
    // Get categories for filter
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Equipment - Equipment Lending CMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f8f9fa; }
        .navbar { background: #2c3e50; color: white; padding: 1rem 0; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .navbar .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h1 { font-size: 1.5rem; font-weight: 300; }
        .navbar a { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 4px; transition: background 0.3s; }
        .navbar a:hover { background: rgba(255,255,255,0.1); }
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .filters { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .filters h3 { margin-bottom: 15px; color: #2c3e50; }
        .filter-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 5px; font-weight: 500; color: #555; }
        .filter-group input, .filter-group select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .filter-actions { display: flex; gap: 10px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; }
        .equipment-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .equipment-card { background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); overflow: hidden; transition: transform 0.3s, box-shadow 0.3s; }
        .equipment-card:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.15); }
        .equipment-image { height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; }
        .equipment-content { padding: 20px; }
        .equipment-title { font-size: 1.2rem; font-weight: 600; margin-bottom: 10px; color: #2c3e50; }
        .equipment-details { margin-bottom: 15px; }
        .equipment-details p { margin-bottom: 5px; color: #666; font-size: 14px; }
        .equipment-details strong { color: #2c3e50; }
        .status-badge { display: inline-block; padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: 500; text-transform: uppercase; }
        .status-available { background: #d4edda; color: #155724; }
        .status-borrowed { background: #fff3cd; color: #856404; }
        .status-maintenance { background: #f8d7da; color: #721c24; }
        .status-retired { background: #e2e3e5; color: #383d41; }
        .equipment-actions { display: flex; gap: 10px; }
        .no-equipment { text-align: center; padding: 40px; color: #666; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2rem; font-weight: 700; color: #3498db; margin-bottom: 5px; }
        .stat-label { color: #666; font-size: 14px; }
        @media (max-width: 768px) { .filter-row { grid-template-columns: 1fr; } .equipment-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1><i class="fas fa-tools"></i> Equipment Lending CMS</h1>
            <div>
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="filters">
            <h3><i class="fas fa-filter"></i> Filter Equipment</h3>
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="search">Search:</label>
                        <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Name, description, or serial number">
                    </div>
                    <div class="filter-group">
                        <label for="category">Category:</label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <label for="status">Status:</label>
                        <select id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="available" <?php echo $status === 'available' ? 'selected' : ''; ?>>Available</option>
                            <option value="borrowed" <?php echo $status === 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                            <option value="maintenance" <?php echo $status === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                            <option value="retired" <?php echo $status === 'retired' ? 'selected' : ''; ?>>Retired</option>
                        </select>
                    </div>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Apply Filters</button>
                    <a href="equipment.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear Filters</a>
                </div>
            </form>
        </div>

        <?php if (isset($equipment) && !empty($equipment)): ?>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($equipment); ?></div>
                    <div class="stat-label">Total Equipment</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count(array_filter($equipment, fn($e) => $e['status'] === 'available')); ?></div>
                    <div class="stat-label">Available</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count(array_filter($equipment, fn($e) => $e['status'] === 'borrowed')); ?></div>
                    <div class="stat-label">Borrowed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count(array_filter($equipment, fn($e) => $e['status'] === 'maintenance')); ?></div>
                    <div class="stat-label">In Maintenance</div>
                </div>
            </div>

            <div class="equipment-grid">
                <?php foreach ($equipment as $item): ?>
                    <div class="equipment-card">
                        <div class="equipment-image">
                            <i class="fas fa-tools"></i>
                        </div>
                        <div class="equipment-content">
                            <h3 class="equipment-title"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <div class="equipment-details">
                                <p><strong>Category:</strong> <?php echo htmlspecialchars($item['category_name'] ?? 'Uncategorized'); ?></p>
                                <p><strong>Serial:</strong> <?php echo htmlspecialchars($item['serial_number'] ?? 'N/A'); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars(substr($item['description'] ?? 'No description', 0, 100)); ?><?php echo strlen($item['description'] ?? '') > 100 ? '...' : ''; ?></p>
                                <p><strong>Status:</strong> 
                                    <span class="status-badge status-<?php echo $item['status']; ?>">
                                        <?php echo ucfirst($item['status']); ?>
                                    </span>
                                </p>
                            </div>
                            <div class="equipment-actions">
                                <?php if ($item['status'] === 'available'): ?>
                                    <a href="request_loan.php?equipment_id=<?php echo $item['id']; ?>" class="btn btn-success">
                                        <i class="fas fa-hand-holding"></i> Request Loan
                                    </a>
                                <?php endif; ?>
                                <a href="equipment_details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-equipment">
                <i class="fas fa-search" style="font-size: 3rem; color: #ddd; margin-bottom: 20px;"></i>
                <h3>No Equipment Found</h3>
                <p>Try adjusting your search criteria or check back later.</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>


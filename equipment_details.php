<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$equipment_id = $_GET['id'] ?? null;

if (!$equipment_id) {
    header('Location: equipment.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=equipment_lending_cms", "root", "");
    
    // Get equipment details with category and current loan status
    $sql = "SELECT e.*, c.name as category_name, c.description as category_description
            FROM equipment e
            LEFT JOIN categories c ON e.category_id = c.id
            WHERE e.id = ?";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch();
    
    if (!$equipment) {
        header('Location: equipment.php');
        exit();
    }
    
    // Get loan history for this equipment
    $sql = "SELECT lr.*, u.username, u.full_name
            FROM lending_records lr
            LEFT JOIN users u ON lr.user_id = u.id
            WHERE lr.equipment_id = ?
            ORDER BY lr.request_date DESC
            LIMIT 10";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$equipment_id]);
    $loan_history = $stmt->fetchAll();
    
    // Get current loan if any
    $current_loan = null;
    if ($equipment['status'] === 'borrowed') {
        $sql = "SELECT lr.*, u.username, u.full_name, u.email
                FROM lending_records lr
                LEFT JOIN users u ON lr.user_id = u.id
                WHERE lr.equipment_id = ? AND lr.status = 'borrowed'
                ORDER BY lr.borrow_date DESC
                LIMIT 1";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$equipment_id]);
        $current_loan = $stmt->fetch();
    }
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($equipment['name']); ?> - Equipment Details</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }
        
        .navbar {
            background: #2c3e50;
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .navbar .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .navbar h1 {
            font-size: 1.5rem;
            font-weight: 300;
        }
        
        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        .navbar a:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .breadcrumb {
            background: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .equipment-header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
            align-items: center;
        }
        
        .equipment-image {
            height: 300px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        
        .equipment-info h1 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 2.5rem;
        }
        
        .equipment-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
        }
        
        .meta-item i {
            color: #667eea;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 20px;
        }
        
        .status-available { background: #d4edda; color: #155724; }
        .status-borrowed { background: #fff3cd; color: #856404; }
        .status-maintenance { background: #f8d7da; color: #721c24; }
        .status-retired { background: #e2e3e5; color: #383d41; }
        
        .equipment-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            font-weight: 600;
        }
        
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; transform: translateY(-2px); }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; transform: translateY(-2px); }
        .btn-warning { background: #f39c12; color: white; }
        .btn-warning:hover { background: #e67e22; transform: translateY(-2px); }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; transform: translateY(-2px); }
        
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .detail-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .detail-card h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .detail-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-item:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            font-weight: 600;
            color: #555;
        }
        
        .detail-value {
            color: #333;
        }
        
        .loan-history {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .loan-history h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .loan-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .loan-item:last-child {
            border-bottom: none;
        }
        
        .loan-user {
            font-weight: 600;
            color: #2c3e50;
        }
        
        .loan-date {
            color: #666;
            font-size: 14px;
        }
        
        .loan-status {
            padding: 6px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .no-loans {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .no-loans i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .equipment-header {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .details-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                justify-content: center;
            }
            
            .equipment-image {
                height: 200px;
                font-size: 3rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1><i class="fas fa-tools"></i> Equipment Lending CMS</h1>
            <div>
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="equipment.php"><i class="fas fa-tools"></i> Equipment</a>
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="breadcrumb">
            <a href="equipment.php"><i class="fas fa-arrow-left"></i> Back to Equipment</a>
        </div>

        <div class="equipment-header">
            <div class="equipment-image">
                <i class="fas fa-tools"></i>
            </div>
            
            <div class="equipment-info">
                <h1><?php echo htmlspecialchars($equipment['name']); ?></h1>
                
                <div class="equipment-meta">
                    <div class="meta-item">
                        <i class="fas fa-tag"></i>
                        <span><?php echo htmlspecialchars($equipment['category_name'] ?? 'Uncategorized'); ?></span>
                    </div>
                    <?php if ($equipment['serial_number']): ?>
                        <div class="meta-item">
                            <i class="fas fa-barcode"></i>
                            <span>S/N: <?php echo htmlspecialchars($equipment['serial_number']); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="meta-item">
                        <i class="fas fa-calendar"></i>
                        <span>Added: <?php echo date('M j, Y', strtotime($equipment['created_at'] ?? 'now')); ?></span>
                    </div>
                </div>
                
                <span class="status-badge status-<?php echo $equipment['status']; ?>">
                    <?php echo ucfirst($equipment['status']); ?>
                </span>
                
                <?php if ($equipment['description']): ?>
                    <p class="equipment-description"><?php echo htmlspecialchars($equipment['description']); ?></p>
                <?php endif; ?>
                
                <div class="action-buttons">
                    <?php if ($equipment['status'] === 'available'): ?>
                        <a href="request_loan.php?equipment_id=<?php echo $equipment['id']; ?>" class="btn btn-success">
                            <i class="fas fa-hand-holding"></i> Request Loan
                        </a>
                    <?php endif; ?>
                    
                    <?php if ($equipment['status'] === 'borrowed' && $current_loan && $current_loan['user_id'] == $_SESSION['user_id']): ?>
                        <a href="return_equipment.php?loan_id=<?php echo $current_loan['id']; ?>" class="btn btn-warning">
                            <i class="fas fa-undo"></i> Return Equipment
                        </a>
                    <?php endif; ?>
                    
                    <a href="equipment.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to List
                    </a>
                </div>
            </div>
        </div>

        <div class="details-grid">
            <div class="detail-card">
                <h3><i class="fas fa-info-circle"></i> Equipment Details</h3>
                
                <div class="detail-item">
                    <span class="detail-label">Name:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($equipment['name']); ?></span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Category:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($equipment['category_name'] ?? 'Uncategorized'); ?></span>
                </div>
                
                <?php if ($equipment['serial_number']): ?>
                    <div class="detail-item">
                        <span class="detail-label">Serial Number:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($equipment['serial_number']); ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="detail-item">
                    <span class="detail-label">Status:</span>
                    <span class="detail-value">
                        <span class="status-badge status-<?php echo $equipment['status']; ?>">
                            <?php echo ucfirst($equipment['status']); ?>
                        </span>
                    </span>
                </div>
                
                <div class="detail-item">
                    <span class="detail-label">Added Date:</span>
                    <span class="detail-value"><?php echo date('F j, Y', strtotime($equipment['created_at'] ?? 'now')); ?></span>
                </div>
            </div>

            <div class="detail-card">
                <h3><i class="fas fa-user"></i> Current Status</h3>
                
                <?php if ($equipment['status'] === 'available'): ?>
                    <div class="detail-item">
                        <span class="detail-label">Availability:</span>
                        <span class="detail-value" style="color: #27ae60;">Available for loan</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Action:</span>
                        <span class="detail-value">
                            <a href="request_loan.php?equipment_id=<?php echo $equipment['id']; ?>" class="btn btn-success" style="padding: 8px 16px; font-size: 14px;">
                                Request Loan
                            </a>
                        </span>
                    </div>
                <?php elseif ($equipment['status'] === 'borrowed' && $current_loan): ?>
                    <div class="detail-item">
                        <span class="detail-label">Borrowed By:</span>
                        <span class="detail-value"><?php echo htmlspecialchars($current_loan['full_name'] ?? $current_loan['username']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Borrow Date:</span>
                        <span class="detail-value"><?php echo date('F j, Y', strtotime($current_loan['borrow_date'] ?? $current_loan['request_date'])); ?></span>
                    </div>
                    <?php if ($current_loan['expected_return_date']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Expected Return:</span>
                            <span class="detail-value"><?php echo date('F j, Y', strtotime($current_loan['expected_return_date'])); ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if ($current_loan['user_id'] == $_SESSION['user_id']): ?>
                        <div class="detail-item">
                            <span class="detail-label">Action:</span>
                            <span class="detail-value">
                                <a href="return_equipment.php?loan_id=<?php echo $current_loan['id']; ?>" class="btn btn-warning" style="padding: 8px 16px; font-size: 14px;">
                                    Return Equipment
                                </a>
                            </span>
                        </div>
                    <?php endif; ?>
                <?php elseif ($equipment['status'] === 'maintenance'): ?>
                    <div class="detail-item">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value" style="color: #e74c3c;">Under maintenance</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Action:</span>
                        <span class="detail-value">Contact administrator</span>
                    </div>
                <?php else: ?>
                    <div class="detail-item">
                        <span class="detail-label">Status:</span>
                        <span class="detail-value"><?php echo ucfirst($equipment['status']); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="loan-history">
            <h3><i class="fas fa-history"></i> Loan History</h3>
            
            <?php if (!empty($loan_history)): ?>
                <?php foreach ($loan_history as $loan): ?>
                    <div class="loan-item">
                        <div>
                            <div class="loan-user"><?php echo htmlspecialchars($loan['full_name'] ?? $loan['username']); ?></div>
                            <div class="loan-date">
                                <?php echo date('M j, Y', strtotime($loan['request_date'])); ?>
                                <?php if ($loan['borrow_date']): ?>
                                    - <?php echo date('M j, Y', strtotime($loan['borrow_date'])); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="loan-status status-<?php echo $loan['status']; ?>">
                            <?php echo ucfirst($loan['status']); ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-loans">
                    <i class="fas fa-inbox"></i>
                    <h4>No loan history</h4>
                    <p>This equipment hasn't been borrowed yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

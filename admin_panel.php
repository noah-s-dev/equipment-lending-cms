<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit();
}

try {
    $pdo = new PDO("mysql:host=localhost;dbname=equipment_lending_cms", "root", "");
    
    // Get system statistics
    $stats = [];
    
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    // Total equipment
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM equipment");
    $stats['total_equipment'] = $stmt->fetch()['count'];
    
    // Available equipment
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM equipment WHERE status = 'available'");
    $stats['available_equipment'] = $stmt->fetch()['count'];
    
    // Borrowed equipment
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM equipment WHERE status = 'borrowed'");
    $stats['borrowed_equipment'] = $stmt->fetch()['count'];
    
    // Total loans
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM lending_records");
    $stats['total_loans'] = $stmt->fetch()['count'];
    
    // Pending loans
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM lending_records WHERE status = 'pending'");
    $stats['pending_loans'] = $stmt->fetch()['count'];
    
    // Recent users
    $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();
    
    // Recent loans
    $stmt = $pdo->query("
        SELECT lr.*, u.username, u.full_name, e.name as equipment_name 
        FROM lending_records lr 
        LEFT JOIN users u ON lr.user_id = u.id 
        LEFT JOIN equipment e ON lr.equipment_id = e.id 
        ORDER BY lr.request_date DESC LIMIT 5
    ");
    $recent_loans = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Equipment Lending CMS</title>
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
            max-width: 1400px;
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
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .page-header {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            text-align: center;
        }
        
        .page-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 2.5rem;
        }
        
        .page-header p {
            color: #666;
            font-size: 18px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #3498db;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            color: #3498db;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .admin-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .admin-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .admin-card h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .admin-item:last-child {
            border-bottom: none;
        }
        
        .admin-item-info h4 {
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .admin-item-info p {
            color: #666;
            font-size: 14px;
        }
        
        .admin-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
        }
        
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-warning:hover { background: #e67e22; }
        .btn-danger { background: #e74c3c; color: white; }
        .btn-danger:hover { background: #c0392b; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-info:hover { background: #138496; }
        
        .quick-actions {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .quick-actions h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .action-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .action-item:hover {
            background: #e9ecef;
            transform: translateY(-2px);
        }
        
        .action-icon {
            font-size: 2rem;
            color: #3498db;
            margin-bottom: 15px;
        }
        
        .action-item h4 {
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .action-item p {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .copyright {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            border-top: 1px solid #dee2e6;
        }
        
        .copyright .text-center {
            text-align: center;
        }
        
        .copyright .my-2 {
            margin: 0.5rem 0;
        }
        
        .copyright .text-dark {
            color: #333;
        }
        
        .copyright .fw-bold {
            font-weight: bold;
        }
        
        .copyright .text-decoration-none {
            text-decoration: none;
        }
        
        .copyright a {
            color: #667eea;
            transition: color 0.3s ease;
        }
        
        .copyright a:hover {
            color: #764ba2;
        }
        
        @media (max-width: 768px) {
            .admin-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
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
                <a href="profile.php"><i class="fas fa-user"></i> Profile</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-cog"></i> Admin Panel</h1>
            <p>Manage your equipment lending system</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_users'] ?? 0; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-tools"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_equipment'] ?? 0; ?></div>
                <div class="stat-label">Total Equipment</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-number"><?php echo $stats['available_equipment'] ?? 0; ?></div>
                <div class="stat-label">Available Equipment</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-hand-holding"></i>
                </div>
                <div class="stat-number"><?php echo $stats['borrowed_equipment'] ?? 0; ?></div>
                <div class="stat-label">Borrowed Equipment</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="stat-number"><?php echo $stats['total_loans'] ?? 0; ?></div>
                <div class="stat-label">Total Loans</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-number"><?php echo $stats['pending_loans'] ?? 0; ?></div>
                <div class="stat-label">Pending Loans</div>
            </div>
        </div>

        <div class="quick-actions">
            <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            <div class="actions-grid">
                <div class="action-item">
                    <div class="action-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h4>Add User</h4>
                    <p>Create new user accounts</p>
                    <a href="admin/users.php" class="btn btn-primary">Manage Users</a>
                </div>
                
                <div class="action-item">
                    <div class="action-icon">
                        <i class="fas fa-tools"></i>
                    </div>
                    <h4>Manage Equipment</h4>
                    <p>Add, edit, or remove equipment</p>
                    <a href="admin/equipment.php" class="btn btn-success">Manage Equipment</a>
                </div>
                
                <div class="action-item">
                    <div class="action-icon">
                        <i class="fas fa-tags"></i>
                    </div>
                    <h4>Categories</h4>
                    <p>Manage equipment categories</p>
                    <a href="admin/categories.php" class="btn btn-info">Manage Categories</a>
                </div>
                
                <div class="action-item">
                    <div class="action-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <h4>Loan Management</h4>
                    <p>Approve, reject, or track loans</p>
                    <a href="admin/loans.php" class="btn btn-warning">Manage Loans</a>
                </div>
                
                <div class="action-item">
                    <div class="action-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h4>Reports</h4>
                    <p>View system analytics and reports</p>
                    <a href="admin/reports.php" class="btn btn-danger">View Reports</a>
                </div>
            </div>
        </div>

        <div class="admin-grid">
            <div class="admin-card">
                <h3><i class="fas fa-users"></i> Recent Users</h3>
                <?php if (!empty($recent_users)): ?>
                    <?php foreach ($recent_users as $user): ?>
                        <div class="admin-item">
                            <div class="admin-item-info">
                                <h4><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h4>
                                <p><?php echo htmlspecialchars($user['username']); ?> • <?php echo ucfirst($user['role']); ?></p>
                            </div>
                            <div class="admin-actions">
                                <a href="admin/users.php?id=<?php echo $user['id']; ?>" class="btn btn-info btn-sm">View</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #666; text-align: center; padding: 20px;">No users found</p>
                <?php endif; ?>
            </div>

            <div class="admin-card">
                <h3><i class="fas fa-history"></i> Recent Loans</h3>
                <?php if (!empty($recent_loans)): ?>
                    <?php foreach ($recent_loans as $loan): ?>
                        <div class="admin-item">
                            <div class="admin-item-info">
                                <h4><?php echo htmlspecialchars($loan['equipment_name'] ?? 'Unknown Equipment'); ?></h4>
                                <p><?php echo htmlspecialchars($loan['full_name'] ?? $loan['username']); ?> • <?php echo ucfirst($loan['status']); ?></p>
                            </div>
                            <div class="admin-actions">
                                <a href="admin/loans.php?id=<?php echo $loan['id']; ?>" class="btn btn-info btn-sm">View</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #666; text-align: center; padding: 20px;">No loans found</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="copyright">
            <div class="text-center my-2">
                <div>
                    <span>© 2025 . </span>
                    <span class="text-dark">Developed by </span>
                    <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

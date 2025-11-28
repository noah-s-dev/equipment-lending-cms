<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$status_filter = $_GET['status'] ?? '';

try {
    $pdo = new PDO("mysql:host=localhost;dbname=equipment_lending_cms", "root", "");
    
    // Build query for user's loans
    $where_conditions = ["user_id = ?"];
    $params = [$_SESSION['user_id']];
    
    if (!empty($status_filter)) {
        $where_conditions[] = "status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
    
    // Get user's loans with equipment details
    $sql = "SELECT lr.*, e.name as equipment_name, e.serial_number, c.name as category_name
            FROM lending_records lr
            LEFT JOIN equipment e ON lr.equipment_id = e.id
            LEFT JOIN categories c ON e.category_id = c.id
            $where_clause
            ORDER BY lr.request_date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $loans = $stmt->fetchAll();
    
    // Get loan statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_loans,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_loans,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_loans,
            SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as borrowed_loans,
            SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned_loans,
            SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_loans
        FROM lending_records 
        WHERE user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $stats = $stmt->fetch();
    
} catch (Exception $e) {
    $error = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>My Loans - Equipment Lending CMS</title>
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
        .page-header { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; text-align: center; }
        .page-header h1 { color: #2c3e50; margin-bottom: 10px; }
        .page-header p { color: #666; font-size: 18px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; border-left: 4px solid #3498db; }
        .stat-number { font-size: 2.5rem; font-weight: 700; color: #3498db; margin-bottom: 5px; }
        .stat-label { color: #666; font-size: 14px; text-transform: uppercase; letter-spacing: 1px; }
        .filters { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .filter-row { display: flex; gap: 15px; align-items: end; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 5px; font-weight: 500; color: #555; }
        .filter-group select { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; min-width: 150px; }
        .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-primary { background: #3498db; color: white; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #95a5a6; color: white; }
        .btn-secondary:hover { background: #7f8c8d; }
        .loans-table { background: white; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); overflow: hidden; }
        .loans-table table { width: 100%; border-collapse: collapse; }
        .loans-table th { background: #f8f9fa; padding: 15px; text-align: left; font-weight: 600; color: #2c3e50; border-bottom: 1px solid #dee2e6; }
        .loans-table td { padding: 15px; border-bottom: 1px solid #dee2e6; }
        .loans-table tr:hover { background: #f8f9fa; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; text-transform: uppercase; }
        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d1ecf1; color: #0c5460; }
        .status-borrowed { background: #d4edda; color: #155724; }
        .status-returned { background: #e2e3e5; color: #383d41; }
        .status-overdue { background: #f8d7da; color: #721c24; }
        .status-rejected { background: #f5c6cb; color: #721c24; }
        .no-loans { text-align: center; padding: 60px; color: #666; }
        .no-loans i { font-size: 4rem; color: #ddd; margin-bottom: 20px; }
        .action-buttons { display: flex; gap: 8px; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        .btn-success { background: #27ae60; color: white; }
        .btn-success:hover { background: #229954; }
        .btn-warning { background: #f39c12; color: white; }
        .btn-warning:hover { background: #e67e22; }
        .btn-info { background: #17a2b8; color: white; }
        .btn-info:hover { background: #138496; }
        @media (max-width: 768px) { .filter-row { flex-direction: column; align-items: stretch; } .loans-table { overflow-x: auto; } }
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
        <div class="page-header">
            <h1><i class="fas fa-history"></i> My Loan History</h1>
            <p>Track your equipment requests and current loans</p>
        </div>

        <?php if (isset($stats)): ?>
            <div class="stats">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_loans']; ?></div>
                    <div class="stat-label">Total Loans</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['pending_loans']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['borrowed_loans']; ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['returned_loans']; ?></div>
                    <div class="stat-label">Returned</div>
                </div>
            </div>
        <?php endif; ?>

        <div class="filters">
            <form method="GET" action="">
                <div class="filter-row">
                    <div class="filter-group">
                        <label for="status">Filter by Status:</label>
                        <select id="status" name="status">
                            <option value="">All Statuses</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                            <option value="borrowed" <?php echo $status_filter === 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                            <option value="returned" <?php echo $status_filter === 'returned' ? 'selected' : ''; ?>>Returned</option>
                            <option value="overdue" <?php echo $status_filter === 'overdue' ? 'selected' : ''; ?>>Overdue</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Apply Filter</button>
                    <a href="my_loans.php" class="btn btn-secondary"><i class="fas fa-times"></i> Clear Filter</a>
                </div>
            </form>
        </div>

        <?php if (isset($loans) && !empty($loans)): ?>
            <div class="loans-table">
                <table>
                    <thead>
                        <tr>
                            <th>Equipment</th>
                            <th>Category</th>
                            <th>Request Date</th>
                            <th>Expected Return</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($loans as $loan): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($loan['equipment_name']); ?></strong>
                                    <?php if ($loan['serial_number']): ?>
                                        <br><small style="color: #666;">S/N: <?php echo htmlspecialchars($loan['serial_number']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($loan['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo date('M j, Y', strtotime($loan['request_date'])); ?></td>
                                <td>
                                    <?php if ($loan['expected_return_date']): ?>
                                        <?php echo date('M j, Y', strtotime($loan['expected_return_date'])); ?>
                                    <?php else: ?>
                                        <span style="color: #999;">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $loan['status']; ?>">
                                        <?php echo ucfirst($loan['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="loan_details.php?id=<?php echo $loan['id']; ?>" class="btn btn-info btn-sm">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <?php if ($loan['status'] === 'borrowed'): ?>
                                            <a href="return_equipment.php?loan_id=<?php echo $loan['id']; ?>" class="btn btn-success btn-sm">
                                                <i class="fas fa-undo"></i> Return
                                            </a>
                                        <?php endif; ?>
                                        <?php if ($loan['status'] === 'pending'): ?>
                                            <a href="cancel_request.php?loan_id=<?php echo $loan['id']; ?>" class="btn btn-warning btn-sm">
                                                <i class="fas fa-times"></i> Cancel
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="no-loans">
                <i class="fas fa-inbox"></i>
                <h3>No Loans Found</h3>
                <p>You haven't requested any equipment loans yet.</p>
                <a href="equipment.php" class="btn btn-primary" style="margin-top: 20px;">
                    <i class="fas fa-tools"></i> Browse Equipment
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

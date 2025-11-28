<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

if ($_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

$errors = [];
$success = false;

try {
    $pdo = new PDO("mysql:host=localhost;dbname=equipment_lending_cms", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Handle form submissions
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'approve') {
            $loan_id = $_POST['loan_id'] ?? '';
            $admin_notes = trim($_POST['admin_notes'] ?? '');
            
            if (!empty($loan_id)) {
                // Get loan details
                $stmt = $pdo->prepare("SELECT * FROM lending_records WHERE id = ? AND status = 'pending'");
                $stmt->execute([$loan_id]);
                $loan = $stmt->fetch();
                
                if ($loan) {
                    // Update loan status
                    $stmt = $pdo->prepare("
                        UPDATE lending_records 
                        SET status = 'approved', approved_date = NOW(), approved_by = ?, admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id'], $admin_notes, $loan_id]);
                    
                    $success = 'Loan request approved successfully!';
                } else {
                    $errors[] = 'Loan request not found or already processed';
                }
            }
        }
        
        elseif ($action === 'reject') {
            $loan_id = $_POST['loan_id'] ?? '';
            $admin_notes = trim($_POST['admin_notes'] ?? '');
            
            if (!empty($loan_id)) {
                // Get loan details
                $stmt = $pdo->prepare("SELECT * FROM lending_records WHERE id = ? AND status = 'pending'");
                $stmt->execute([$loan_id]);
                $loan = $stmt->fetch();
                
                if ($loan) {
                    // Update loan status
                    $stmt = $pdo->prepare("
                        UPDATE lending_records 
                        SET status = 'rejected', approved_by = ?, admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$_SESSION['user_id'], $admin_notes, $loan_id]);
                    
                    $success = 'Loan request rejected.';
                } else {
                    $errors[] = 'Loan request not found or already processed';
                }
            }
        }
        
        elseif ($action === 'lend') {
            $loan_id = $_POST['loan_id'] ?? '';
            $admin_notes = trim($_POST['admin_notes'] ?? '');
            
            if (!empty($loan_id)) {
                // Get loan details
                $stmt = $pdo->prepare("
                    SELECT lr.*, e.id as equipment_id 
                    FROM lending_records lr 
                    JOIN equipment e ON lr.equipment_id = e.id 
                    WHERE lr.id = ? AND lr.status = 'approved' AND e.status = 'available'
                ");
                $stmt->execute([$loan_id]);
                $loan = $stmt->fetch();
                
                if ($loan) {
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Update loan status
                    $stmt = $pdo->prepare("
                        UPDATE lending_records 
                        SET status = 'borrowed', borrowed_date = NOW(), admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$admin_notes, $loan_id]);
                    
                    // Update equipment status
                    $stmt = $pdo->prepare("UPDATE equipment SET status = 'borrowed' WHERE id = ?");
                    $stmt->execute([$loan['equipment_id']]);
                    
                    $pdo->commit();
                    
                    $success = 'Equipment lent successfully!';
                } else {
                    $errors[] = 'Loan request not found or equipment not available';
                }
            }
        }
        
        elseif ($action === 'return') {
            $loan_id = $_POST['loan_id'] ?? '';
            $admin_notes = trim($_POST['admin_notes'] ?? '');
            
            if (!empty($loan_id)) {
                // Get loan details
                $stmt = $pdo->prepare("
                    SELECT lr.*, e.id as equipment_id 
                    FROM lending_records lr 
                    JOIN equipment e ON lr.equipment_id = e.id 
                    WHERE lr.id = ? AND lr.status = 'borrowed'
                ");
                $stmt->execute([$loan_id]);
                $loan = $stmt->fetch();
                
                if ($loan) {
                    // Start transaction
                    $pdo->beginTransaction();
                    
                    // Update loan status
                    $stmt = $pdo->prepare("
                        UPDATE lending_records 
                        SET status = 'returned', actual_return_date = NOW(), admin_notes = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$admin_notes, $loan_id]);
                    
                    // Update equipment status
                    $stmt = $pdo->prepare("UPDATE equipment SET status = 'available' WHERE id = ?");
                    $stmt->execute([$loan['equipment_id']]);
                    
                    $pdo->commit();
                    
                    $success = 'Equipment returned successfully!';
                } else {
                    $errors[] = 'Loan record not found or equipment not borrowed';
                }
            }
        }
    }
    
    // Get filter
    $status_filter = $_GET['status'] ?? '';
    
    // Build query
    $where_conditions = [];
    $params = [];
    
    if (!empty($status_filter)) {
        $where_conditions[] = "lr.status = ?";
        $params[] = $status_filter;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get loans
    $stmt = $pdo->prepare("
        SELECT lr.*, 
               u.full_name as user_name, u.email as user_email,
               e.name as equipment_name, e.serial_number,
               c.name as category_name,
               admin.full_name as approved_by_name,
               CASE 
                   WHEN lr.status = 'borrowed' AND lr.expected_return_date < CURDATE() THEN 'overdue'
                   ELSE lr.status
               END as display_status
        FROM lending_records lr
        JOIN users u ON lr.user_id = u.id
        JOIN equipment e ON lr.equipment_id = e.id
        LEFT JOIN categories c ON e.category_id = c.id
        LEFT JOIN users admin ON lr.approved_by = admin.id
        $where_clause
        ORDER BY 
            CASE lr.status 
                WHEN 'pending' THEN 1 
                WHEN 'approved' THEN 2 
                WHEN 'borrowed' THEN 3 
                ELSE 4 
            END,
            lr.request_date DESC
    ");
    $stmt->execute($params);
    $loans = $stmt->fetchAll();
    
    // Get statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_loans,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_loans,
            SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_loans,
            SUM(CASE WHEN status = 'borrowed' THEN 1 ELSE 0 END) as active_loans,
            SUM(CASE WHEN status = 'returned' THEN 1 ELSE 0 END) as returned_loans,
            SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_loans,
            SUM(CASE WHEN status = 'borrowed' AND expected_return_date < CURDATE() THEN 1 ELSE 0 END) as overdue_loans
        FROM lending_records
    ");
    $stats = $stmt->fetch();
    
} catch (Exception $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Loans - Admin Panel</title>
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        }
        
        .stat-number {
            font-size: 2rem;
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
        
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            margin: 2px;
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
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
        
        .filters-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .filters-section h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            align-items: end;
        }
        
        .loans-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .loans-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .loans-table th,
        .loans-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .loans-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .loans-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-pending { color: #3498db; font-weight: 600; }
        .status-approved { color: #27ae60; font-weight: 600; }
        .status-borrowed { color: #f39c12; font-weight: 600; }
        .status-returned { color: #27ae60; font-weight: 600; }
        .status-rejected { color: #e74c3c; font-weight: 600; }
        .status-overdue { color: #e74c3c; font-weight: 600; }
        
        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 8px;
            width: 80%;
            max-width: 500px;
        }
        
        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #000;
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
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            .loans-table {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <h1><i class="fas fa-tools"></i> Equipment Lending CMS</h1>
            <div>
                <a href="../dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="../admin_panel.php"><i class="fas fa-cog"></i> Admin Panel</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1><i class="fas fa-list"></i> Manage Loans</h1>
            <p>Review and manage equipment loan requests</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> 
                <?php foreach ($errors as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_loans'] ?? 0; ?></div>
                <div class="stat-label">Total Loans</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['pending_loans'] ?? 0; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['approved_loans'] ?? 0; ?></div>
                <div class="stat-label">Approved</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['active_loans'] ?? 0; ?></div>
                <div class="stat-label">Active</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['overdue_loans'] ?? 0; ?></div>
                <div class="stat-label">Overdue</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['returned_loans'] ?? 0; ?></div>
                <div class="stat-label">Returned</div>
            </div>
        </div>

        <div class="filters-section">
            <h3><i class="fas fa-filter"></i> Filters</h3>
            <form method="GET" class="form-row">
                <div class="form-group">
                    <label for="status">Filter by Status</label>
                    <select id="status" name="status">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $status_filter === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="borrowed" <?php echo $status_filter === 'borrowed' ? 'selected' : ''; ?>>Borrowed</option>
                        <option value="returned" <?php echo $status_filter === 'returned' ? 'selected' : ''; ?>>Returned</option>
                        <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
                
                <div class="form-group">
                    <a href="loans.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Clear Filters
                    </a>
                </div>
            </form>
        </div>

        <div class="loans-table">
            <h3 style="padding: 20px; margin: 0; border-bottom: 1px solid #f0f0f0;">
                <i class="fas fa-list"></i> Loan Requests
            </h3>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Equipment</th>
                        <th>Request Date</th>
                        <th>Expected Return</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($loans)): ?>
                        <?php foreach ($loans as $loan): ?>
                            <tr class="<?php echo $loan['display_status'] === 'overdue' ? 'table-danger' : ''; ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($loan['user_name']); ?></strong>
                                    <br><small style="color: #666;"><?php echo htmlspecialchars($loan['user_email']); ?></small>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($loan['equipment_name']); ?></strong>
                                    <?php if ($loan['category_name']): ?>
                                        <br><small style="color: #666;"><?php echo htmlspecialchars($loan['category_name']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php 
                                    if (!empty($loan['request_date'])) {
                                        echo date('M j, Y', strtotime($loan['request_date']));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($loan['expected_return_date']): ?>
                                        <?php echo date('M j, Y', strtotime($loan['expected_return_date'])); ?>
                                        <?php if ($loan['display_status'] === 'overdue'): ?>
                                            <br><small style="color: #e74c3c;">
                                                <i class="fas fa-exclamation-triangle"></i> Overdue
                                            </small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #666;">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-<?php echo $loan['display_status']; ?>">
                                        <?php echo ucfirst($loan['display_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($loan['status'] === 'pending'): ?>
                                        <button class="btn btn-success btn-sm" onclick="approveLoan(<?php echo $loan['id']; ?>, '<?php echo htmlspecialchars($loan['equipment_name']); ?>', '<?php echo htmlspecialchars($loan['user_name']); ?>')">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button class="btn btn-danger btn-sm" onclick="rejectLoan(<?php echo $loan['id']; ?>, '<?php echo htmlspecialchars($loan['equipment_name']); ?>', '<?php echo htmlspecialchars($loan['user_name']); ?>')">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    <?php elseif ($loan['status'] === 'approved'): ?>
                                        <button class="btn btn-primary btn-sm" onclick="lendEquipment(<?php echo $loan['id']; ?>, '<?php echo htmlspecialchars($loan['equipment_name']); ?>', '<?php echo htmlspecialchars($loan['user_name']); ?>')">
                                            <i class="fas fa-hand-paper"></i> Lend
                                        </button>
                                    <?php elseif ($loan['status'] === 'borrowed'): ?>
                                        <button class="btn btn-warning btn-sm" onclick="returnEquipment(<?php echo $loan['id']; ?>, '<?php echo htmlspecialchars($loan['equipment_name']); ?>', '<?php echo htmlspecialchars($loan['user_name']); ?>')">
                                            <i class="fas fa-undo"></i> Return
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #666;">
                                <i class="fas fa-info-circle"></i> No loan requests found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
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

    <!-- Approve Modal -->
    <div id="approveModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('approveModal')">&times;</span>
            <h3><i class="fas fa-check"></i> Approve Loan Request</h3>
            <form method="POST">
                <input type="hidden" name="action" value="approve">
                <input type="hidden" name="loan_id" id="approve_loan_id">
                
                <div class="form-group">
                    <label>Equipment: <span id="approve_equipment_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label>User: <span id="approve_user_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label for="approve_admin_notes">Admin Notes (Optional)</label>
                    <textarea id="approve_admin_notes" name="admin_notes" rows="3" placeholder="Add any notes for this approval..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-check"></i> Approve Request
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('approveModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('rejectModal')">&times;</span>
            <h3><i class="fas fa-times"></i> Reject Loan Request</h3>
            <form method="POST">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="loan_id" id="reject_loan_id">
                
                <div class="form-group">
                    <label>Equipment: <span id="reject_equipment_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label>User: <span id="reject_user_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label for="reject_admin_notes">Reason for Rejection *</label>
                    <textarea id="reject_admin_notes" name="admin_notes" rows="3" placeholder="Please provide a reason for rejection..." required></textarea>
                </div>
                
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-times"></i> Reject Request
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('rejectModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </form>
        </div>
    </div>

    <!-- Lend Modal -->
    <div id="lendModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('lendModal')">&times;</span>
            <h3><i class="fas fa-hand-paper"></i> Lend Equipment</h3>
            <form method="POST">
                <input type="hidden" name="action" value="lend">
                <input type="hidden" name="loan_id" id="lend_loan_id">
                
                <div class="form-group">
                    <label>Equipment: <span id="lend_equipment_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label>User: <span id="lend_user_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label for="lend_admin_notes">Notes (Optional)</label>
                    <textarea id="lend_admin_notes" name="admin_notes" rows="3" placeholder="Add any notes about the lending..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-hand-paper"></i> Mark as Lent
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('lendModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </form>
        </div>
    </div>

    <!-- Return Modal -->
    <div id="returnModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('returnModal')">&times;</span>
            <h3><i class="fas fa-undo"></i> Return Equipment</h3>
            <form method="POST">
                <input type="hidden" name="action" value="return">
                <input type="hidden" name="loan_id" id="return_loan_id">
                
                <div class="form-group">
                    <label>Equipment: <span id="return_equipment_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label>User: <span id="return_user_name"></span></label>
                </div>
                
                <div class="form-group">
                    <label for="return_admin_notes">Return Notes (Optional)</label>
                    <textarea id="return_admin_notes" name="admin_notes" rows="3" placeholder="Add any notes about the return condition..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-warning">
                    <i class="fas fa-undo"></i> Mark as Returned
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('returnModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </form>
        </div>
    </div>

    <script>
        function approveLoan(id, equipmentName, userName) {
            document.getElementById('approve_loan_id').value = id;
            document.getElementById('approve_equipment_name').textContent = equipmentName;
            document.getElementById('approve_user_name').textContent = userName;
            document.getElementById('approveModal').style.display = 'block';
        }
        
        function rejectLoan(id, equipmentName, userName) {
            document.getElementById('reject_loan_id').value = id;
            document.getElementById('reject_equipment_name').textContent = equipmentName;
            document.getElementById('reject_user_name').textContent = userName;
            document.getElementById('rejectModal').style.display = 'block';
        }
        
        function lendEquipment(id, equipmentName, userName) {
            document.getElementById('lend_loan_id').value = id;
            document.getElementById('lend_equipment_name').textContent = equipmentName;
            document.getElementById('lend_user_name').textContent = userName;
            document.getElementById('lendModal').style.display = 'block';
        }
        
        function returnEquipment(id, equipmentName, userName) {
            document.getElementById('return_loan_id').value = id;
            document.getElementById('return_equipment_name').textContent = equipmentName;
            document.getElementById('return_user_name').textContent = userName;
            document.getElementById('returnModal').style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }
    </script>
</body>
</html>


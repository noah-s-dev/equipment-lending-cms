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
        
        if ($action === 'toggle_status') {
            $user_id = $_POST['user_id'] ?? '';
            $new_status = $_POST['new_status'] ?? '';
            
            if (!empty($user_id) && in_array($new_status, ['0', '1'])) {
                // Don't allow deactivating the current admin
                if ($user_id == $_SESSION['user_id'] && $new_status == '0') {
                    $errors[] = 'You cannot deactivate your own account';
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET is_active = ? WHERE id = ?");
                    $stmt->execute([$new_status, $user_id]);
                    
                    $status_text = $new_status == '1' ? 'activated' : 'deactivated';
                    $success = "User $status_text successfully!";
                }
            }
        }
        
        elseif ($action === 'change_role') {
            $user_id = $_POST['user_id'] ?? '';
            $new_role = $_POST['new_role'] ?? '';
            
            if (!empty($user_id) && in_array($new_role, ['admin', 'user'])) {
                // Don't allow changing own role from admin to user
                if ($user_id == $_SESSION['user_id'] && $new_role == 'user') {
                    $errors[] = 'You cannot change your own role from admin to user';
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$new_role, $user_id]);
                    
                    $success = "User role updated successfully!";
                }
            }
        }
    }
    
    // Get users with loan statistics
    $stmt = $pdo->query("
        SELECT u.*, 
               COUNT(lr.id) as total_loans,
               SUM(CASE WHEN lr.status = 'borrowed' THEN 1 ELSE 0 END) as active_loans,
               SUM(CASE WHEN lr.status = 'returned' THEN 1 ELSE 0 END) as returned_loans
        FROM users u
        LEFT JOIN lending_records lr ON u.id = lr.user_id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ");
    $users = $stmt->fetchAll();
    
    // Get statistics
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_users,
            SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_users,
            SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users
        FROM users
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
    <title>Manage Users - Admin Panel</title>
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
        
        .users-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .users-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .users-table th,
        .users-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .users-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .users-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-active { color: #27ae60; font-weight: 600; }
        .status-inactive { color: #e74c3c; font-weight: 600; }
        .role-admin { color: #e74c3c; font-weight: 600; }
        .role-user { color: #3498db; font-weight: 600; }
        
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
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
            
            .users-table {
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
            <h1><i class="fas fa-users"></i> Manage Users</h1>
            <p>View and manage user accounts in your system</p>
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
                <div class="stat-number"><?php echo $stats['total_users'] ?? 0; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['active_users'] ?? 0; ?></div>
                <div class="stat-label">Active Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['admin_users'] ?? 0; ?></div>
                <div class="stat-label">Admin Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['regular_users'] ?? 0; ?></div>
                <div class="stat-label">Regular Users</div>
            </div>
        </div>

        <div class="users-table">
            <h3 style="padding: 20px; margin: 0; border-bottom: 1px solid #f0f0f0;">
                <i class="fas fa-list"></i> User List
            </h3>
            <table>
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Loans</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></strong>
                                    <br><small style="color: #666;"><?php echo htmlspecialchars($user['username']); ?></small>
                                    <?php if (!empty($user['email'])): ?>
                                        <br><small style="color: #666;"><?php echo htmlspecialchars($user['email']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="role-<?php echo $user['role']; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 12px;">
                                        <div>Total: <?php echo $user['total_loans'] ?? 0; ?></div>
                                        <div style="color: #e74c3c;">Active: <?php echo $user['active_loans'] ?? 0; ?></div>
                                        <div style="color: #27ae60;">Returned: <?php echo $user['returned_loans'] ?? 0; ?></div>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    if (!empty($user['created_at'])) {
                                        echo date('M j, Y', strtotime($user['created_at']));
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <!-- Toggle Status -->
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="new_status" value="<?php echo $user['is_active'] ? '0' : '1'; ?>">
                                            <button type="submit" class="btn <?php echo $user['is_active'] ? 'btn-warning' : 'btn-success'; ?> btn-sm">
                                                <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                                                <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                            </button>
                                        </form>
                                        
                                        <!-- Change Role -->
                                        <?php if ($user['role'] != 'admin'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="change_role">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="new_role" value="admin">
                                                <button type="submit" class="btn btn-info btn-sm">
                                                    <i class="fas fa-user-shield"></i> Make Admin
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="change_role">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="new_role" value="user">
                                                <button type="submit" class="btn btn-secondary btn-sm">
                                                    <i class="fas fa-user"></i> Make User
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #666; font-style: italic;">Current User</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #666;">
                                <i class="fas fa-info-circle"></i> No users found.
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
</body>
</html>


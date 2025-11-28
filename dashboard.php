<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$username = $_SESSION['username'] ?? 'Unknown';
$full_name = $_SESSION['full_name'] ?? 'Unknown User';
$role = $_SESSION['role'] ?? 'user';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 0; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 30px; }
        .welcome { background: #e7f3ff; padding: 20px; border-radius: 5px; margin-bottom: 30px; }
        .menu { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .menu-item { background: #f8f9fa; padding: 20px; border-radius: 5px; text-align: center; text-decoration: none; color: #333; border: 1px solid #dee2e6; }
        .menu-item:hover { background: #e9ecef; }
        .logout { text-align: center; margin-top: 30px; }
        .logout a { background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; }
        .logout a:hover { background: #c82333; }
        .admin-badge { background: #28a745; color: white; padding: 5px 10px; border-radius: 15px; font-size: 12px; margin-left: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>
            Welcome, <?php echo htmlspecialchars($full_name); ?>!
            <?php if ($role === 'admin'): ?>
                <span class="admin-badge">ADMIN</span>
            <?php endif; ?>
        </h1>
        
        <div class="welcome">
            <h3>🎉 You're successfully logged in!</h3>
            <p><strong>Username:</strong> <?php echo htmlspecialchars($username); ?></p>
            <p><strong>Role:</strong> <?php echo htmlspecialchars($role); ?></p>
            <p><strong>Login Time:</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
        </div>
        
        <div class="menu">
            <a href="profile.php" class="menu-item">
                <h3>📱 Profile</h3>
                <p>View and edit your profile</p>
            </a>
            
            <a href="equipment.php" class="menu-item">
                <h3>🔧 Equipment</h3>
                <p>Browse available equipment</p>
            </a>
            
            <a href="my_loans.php" class="menu-item">
                <h3>📋 My Loans</h3>
                <p>View your loan history</p>
            </a>
            
            <?php if ($role === 'admin'): ?>
            <a href="admin_panel.php" class="menu-item">
                <h3>⚙️ Admin Panel</h3>
                <p>Manage users and equipment</p>
            </a>
            <?php endif; ?>
        </div>
        
        <div class="logout">
            <a href="logout.php">Logout</a>
        </div>
        
        <div class="copyright">
            <div class="text-center my-2">
                <div>
                    <span>© 2025 . </span>
                    <span class="text-***">Developed by </span>
                    <a href="https://rivertheme.com" class="fw-bold text-decoration-none" target="_blank" rel="noopener">RiverTheme</a>
                </div>
            </div>
        </div>
    </div>
    
    <style>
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
        
        .copyright .text-primary {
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
    </style>
</body>
</html>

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
        
        if ($action === 'add') {
            $name = trim($_POST['name'] ?? '');
            $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
            $description = trim($_POST['description'] ?? '');
            $serial_number = trim($_POST['serial_number'] ?? '');
            $status = $_POST['status'] ?? 'available';
            
            // Validate required fields
            if (empty($name)) {
                $errors[] = 'Equipment name is required';
            }
            
            // Check if serial number is unique (if provided)
            if (!empty($serial_number)) {
                $stmt = $pdo->prepare("SELECT id FROM equipment WHERE serial_number = ?");
                $stmt->execute([$serial_number]);
                if ($stmt->fetch()) {
                    $errors[] = 'Serial number already exists';
                }
            }
            
            // Add equipment if no errors
            if (empty($errors)) {
                $stmt = $pdo->prepare("
                    INSERT INTO equipment (name, category_id, description, serial_number, status) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $category_id, $description, $serial_number, $status]);
                
                $success = 'Equipment added successfully!';
            }
        }
        
        elseif ($action === 'edit') {
            $equipment_id = $_POST['equipment_id'] ?? '';
            $name = trim($_POST['name'] ?? '');
            $category_id = !empty($_POST['category_id']) ? $_POST['category_id'] : null;
            $description = trim($_POST['description'] ?? '');
            $serial_number = trim($_POST['serial_number'] ?? '');
            $status = $_POST['status'] ?? 'available';
            
            // Validate required fields
            if (empty($name) || empty($equipment_id)) {
                $errors[] = 'Equipment name and ID are required';
            }
            
            // Check if serial number is unique (if provided and changed)
            if (!empty($serial_number)) {
                $stmt = $pdo->prepare("SELECT id FROM equipment WHERE serial_number = ? AND id != ?");
                $stmt->execute([$serial_number, $equipment_id]);
                if ($stmt->fetch()) {
                    $errors[] = 'Serial number already exists';
                }
            }
            
            // Update equipment if no errors
            if (empty($errors)) {
                $stmt = $pdo->prepare("
                    UPDATE equipment 
                    SET name = ?, category_id = ?, description = ?, serial_number = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$name, $category_id, $description, $serial_number, $status, $equipment_id]);
                
                $success = 'Equipment updated successfully!';
            }
        }
        
        elseif ($action === 'delete') {
            $equipment_id = $_POST['equipment_id'] ?? '';
            
            if (!empty($equipment_id)) {
                // Check if equipment is currently borrowed
                $stmt = $pdo->prepare("SELECT status FROM equipment WHERE id = ?");
                $stmt->execute([$equipment_id]);
                $equipment = $stmt->fetch();
                
                if ($equipment && $equipment['status'] === 'borrowed') {
                    $errors[] = 'Cannot delete equipment that is currently borrowed';
                } else {
                    $stmt = $pdo->prepare("DELETE FROM equipment WHERE id = ?");
                    $stmt->execute([$equipment_id]);
                    
                    $success = 'Equipment deleted successfully!';
                }
            }
        }
    }
    
    // Get all equipment with category names
    $stmt = $pdo->query("
        SELECT e.*, c.name as category_name 
        FROM equipment e 
        LEFT JOIN categories c ON e.category_id = c.id 
        ORDER BY e.name
    ");
    $equipment_list = $stmt->fetchAll();
    
    // Get categories for dropdown
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
    
} catch (Exception $e) {
    $errors[] = 'Database error: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Equipment - Admin Panel</title>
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
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s;
            margin: 5px;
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
        
        .form-section {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .form-section h3 {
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
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .form-group textarea {
            height: 100px;
            resize: vertical;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .equipment-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .equipment-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .equipment-table th,
        .equipment-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .equipment-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .equipment-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-available { color: #27ae60; font-weight: 600; }
        .status-borrowed { color: #e74c3c; font-weight: 600; }
        .status-maintenance { color: #f39c12; font-weight: 600; }
        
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
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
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
            
            .equipment-table {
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
            <h1><i class="fas fa-tools"></i> Manage Equipment</h1>
            <p>Add, edit, and manage equipment in your system</p>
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

        <div class="form-section">
            <h3><i class="fas fa-plus"></i> Add New Equipment</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Equipment Name *</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_id">Category</label>
                        <select id="category_id" name="category_id">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Enter equipment description..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="serial_number">Serial Number</label>
                        <input type="text" id="serial_number" name="serial_number" placeholder="Optional">
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="available">Available</option>
                            <option value="borrowed">Borrowed</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-plus"></i> Add Equipment
                </button>
            </form>
        </div>

        <div class="equipment-table">
            <h3 style="padding: 20px; margin: 0; border-bottom: 1px solid #f0f0f0;">
                <i class="fas fa-list"></i> Equipment List
            </h3>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Serial Number</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($equipment_list)): ?>
                        <?php foreach ($equipment_list as $equipment): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($equipment['name']); ?></strong>
                                    <?php if (!empty($equipment['description'])): ?>
                                        <br><small style="color: #666;"><?php echo htmlspecialchars(substr($equipment['description'], 0, 50)) . (strlen($equipment['description']) > 50 ? '...' : ''); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($equipment['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo htmlspecialchars($equipment['serial_number'] ?? 'N/A'); ?></td>
                                <td>
                                    <span class="status-<?php echo $equipment['status']; ?>">
                                        <?php echo ucfirst($equipment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-info btn-sm" onclick="editEquipment(<?php echo htmlspecialchars(json_encode($equipment)); ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteEquipment(<?php echo $equipment['id']; ?>, '<?php echo htmlspecialchars($equipment['name']); ?>')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: #666;">
                                <i class="fas fa-info-circle"></i> No equipment found. Add some equipment to get started.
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

    <!-- Edit Equipment Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h3><i class="fas fa-edit"></i> Edit Equipment</h3>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="equipment_id" id="edit_equipment_id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_name">Equipment Name *</label>
                        <input type="text" id="edit_name" name="name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_category_id">Category</label>
                        <select id="edit_category_id" name="category_id">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_description">Description</label>
                    <textarea id="edit_description" name="description" placeholder="Enter equipment description..."></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_serial_number">Serial Number</label>
                        <input type="text" id="edit_serial_number" name="serial_number" placeholder="Optional">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_status">Status *</label>
                        <select id="edit_status" name="status" required>
                            <option value="available">Available</option>
                            <option value="borrowed">Borrowed</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Update Equipment
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h3>
            <p>Are you sure you want to delete "<span id="deleteEquipmentName"></span>"?</p>
            <p style="color: #e74c3c; font-weight: 600;">This action cannot be undone!</p>
            
            <form method="POST" id="deleteForm">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="equipment_id" id="delete_equipment_id">
                
                <button type="submit" class="btn btn-danger">
                    <i class="fas fa-trash"></i> Yes, Delete
                </button>
                <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
            </form>
        </div>
    </div>

    <script>
        function editEquipment(equipment) {
            document.getElementById('edit_equipment_id').value = equipment.id;
            document.getElementById('edit_name').value = equipment.name;
            document.getElementById('edit_category_id').value = equipment.category_id || '';
            document.getElementById('edit_description').value = equipment.description || '';
            document.getElementById('edit_serial_number').value = equipment.serial_number || '';
            document.getElementById('edit_status').value = equipment.status;
            
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        function deleteEquipment(id, name) {
            document.getElementById('delete_equipment_id').value = id;
            document.getElementById('deleteEquipmentName').textContent = name;
            document.getElementById('deleteModal').style.display = 'block';
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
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


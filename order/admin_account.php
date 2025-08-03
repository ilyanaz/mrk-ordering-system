<?php
require('config.php');
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'add') {
            $name = $_POST['name'];
            $phoneNo = $_POST['phoneNo'];
            $email = $_POST['email'];
            $password = $_POST['password'];
            $role = $_POST['role'];
            $subCompany = $_POST['subCompany'];
            
            $insert_query = "INSERT INTO users (name, email, phoneNo, password, role, subCompany) VALUES (?, ?, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($con, $insert_query);
            mysqli_stmt_bind_param($insert_stmt, 'sssss', $name, $email, $phoneNo, $password, $role, $subCompany);
            
            if (mysqli_stmt_execute($insert_stmt)) {
                $success_message = "Akaun berjaya ditambah";
            } else {
                $error_message = "Ralat semasa menambah akaun";
            }
        } elseif ($action === 'edit') {
            $userID = $_POST['userID'];
            $password = $_POST['password'];
            $subCompany = $_POST['subCompany'];
            
            $update_fields = [];
            $update_types = '';
            $update_params = [];

            if (!empty($password)) {
                $update_fields[] = "password = ?";
                $update_types .= 's';
                $update_params[] = $password;
            }
            
            // Always update subCompany
            $update_fields[] = "subCompany = ?";
            $update_types .= 's';
            $update_params[] = $subCompany;

            if (!empty($update_fields)) {
                $update_query = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE userID = ?";
                $update_types .= 'i'; // for userID
                $update_params[] = $userID;

                $update_stmt = mysqli_prepare($con, $update_query);
                mysqli_stmt_bind_param($update_stmt, $update_types, ...$update_params);
                
                if (mysqli_stmt_execute($update_stmt)) {
                    $success_message = "Akaun berjaya dikemaskini";
                } else {
                    $error_message = "Ralat semasa mengemaskini akaun";
                }
            } else {
                // This case should ideally not be reached if subCompany is always updated
                // but added for robustness.
                $error_message = "Tiada perubahan untuk dikemaskini.";
            }
        } elseif ($action === 'delete') {
            $userID = $_POST['userID'];
            
            $delete_query = "DELETE FROM users WHERE userID = ?";
            $delete_stmt = mysqli_prepare($con, $delete_query);
            mysqli_stmt_bind_param($delete_stmt, 'i', $userID);
            
            if (mysqli_stmt_execute($delete_stmt)) {
                $success_message = "Akaun berjaya dipadamkan";
            } else {
                $error_message = "Ralat semasa memadamkan akaun";
            }
        }
        
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : '';

// Build the query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(name LIKE ? OR email LIKE ? OR subCompany LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($role_filter)) {
    $where_conditions[] = "role = ?";
    $params[] = $role_filter;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $where_conditions);
}

$query = "SELECT * FROM users $where_clause ORDER BY userID ASC";

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $query);
    $types = str_repeat('s', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $dataA = mysqli_stmt_get_result($stmt);
} else {
    $dataA = mysqli_query($con, $query);
}

$totalUsers = mysqli_num_rows($dataA);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengurusan Akaun - MRK Engineering</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #1e3c72 100%);
            min-height: 100vh;
            color: #333;
        }

        .navbar {
            background: #e8f4fd;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            padding: 1rem 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nav-logo {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .nav-title {
            color: #1e3c72;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #666;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: all 0.3s;
        }

        .nav-links a:hover, .nav-links a.active {
            color: #1e3c72;
            background: white;
        }

        .nav-icons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .nav-icon {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1e3c72;
            cursor: pointer;
            transition: all 0.3s;
        }

        .nav-icon:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .user-dropdown {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }

        .user-dropdown:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .user-name {
            color: #1e3c72;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            min-width: 180px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            margin-top: 0.5rem;
        }

        .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            color: #666;
            text-decoration: none;
            transition: all 0.3s;
            border-bottom: 1px solid #f0f0f0;
        }

        .dropdown-item:last-child {
            border-bottom: none;
        }

        .dropdown-item:hover {
            background: #f8fafc;
            color: #1e3c72;
        }

        .dropdown-item.logout {
            color: #dc3545;
        }

        .dropdown-item.logout:hover {
            background: #fce4ec;
            color: #c2185b;
        }

        .main-content {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        .page-header {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
        }

        .page-title {
            font-size: 2rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .page-subtitle {
            color: #666;
            font-size: 1rem;
        }

        .controls-section {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .search-control, .filter-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .search-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }

        .search-input, .filter-select {
            padding: 0.5rem 1rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            background: #f8fafc;
            outline: none;
            transition: all 0.3s;
        }

        .search-input:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            background: white;
        }

        .add-user-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .add-user-btn:hover {
            background: #218838;
            transform: translateY(-1px);
        }

        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
        }

        .user-table thead {
            background: #e8f4fd;
            color: #1e3c72;
        }

        .user-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .user-table td {
            padding: 1rem;
            border-bottom: 1px solid #e8f4fd;
            font-size: 0.95rem;
        }

        .user-table tbody tr:hover {
            background: #f8fafc;
            transition: background 0.3s ease;
        }

        .user-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }

        .user-number {
            font-weight: 600;
            color: #1e3c72;
        }

        .user-id {
            font-weight: 600;
            color: #1e3c72;
            font-family: monospace;
        }

        .user-name-cell {
            font-weight: 600;
            color: #333;
        }

        .user-email {
            color: #666;
            font-family: monospace;
        }

        .user-role {
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .role-pic {
            background: #e3f2fd;
            color: #1976d2;
        }

        .role-supervisor {
            background: #fff3e0;
            color: #f57c00;
        }

        .role-admin {
            background: #fce4ec;
            color: #c2185b;
        }

        .user-company {
            color: #666;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-edit, .btn-delete {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-edit {
            background: #ffc107;
            color: white;
        }

        .btn-edit:hover {
            background: #e0a800;
            transform: translateY(-1px);
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-1px);
        }

        .no-data {
            text-align: center;
            padding: 3rem;
            color: #666;
            font-style: italic;
        }

        .no-data i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        .security-notice {
            background: #e8f4fd;
            border: 1px solid #b3d9f2;
            border-radius: 4px;
            padding: 0.75rem;
            margin-top: 1rem;
            font-size: 0.8rem;
            color: #1e3c72;
            text-align: center;
        }

        /* Modal Styles */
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
            padding: 2rem;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .modal-title {
            font-size: 1.5rem;
            color: #1e3c72;
            font-weight: 700;
        }

        .close {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #000;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #1e3c72;
        }

        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .form-input:focus, .form-select:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            outline: none;
        }

        .form-input[readonly] {
            background-color: #e9ecef;
            cursor: not-allowed;
        }

        .form-select[readonly] {
            background-color: #e9ecef;
            pointer-events: none;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        .btn-save {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-save:hover {
            background: #218838;
        }

        @media (max-width: 768px) {
            .nav-container {
                flex-direction: column;
                gap: 1rem;
            }
            
            .main-content {
                padding: 0 1rem;
            }
            
            .page-title {
                font-size: 1.5rem;
            }
            
            .controls-section {
                flex-direction: column;
                align-items: stretch;
            }
            
            .user-table th,
            .user-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }
        }

        /* Custom Popup Styles */
        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .popup-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .popup {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            transform: scale(0.8);
            transition: all 0.3s ease;
            border: 1px solid #e8f4fd;
        }

        .popup.show {
            transform: scale(1);
        }

        .popup-icon {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .popup-icon.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .popup-icon.error {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
        }

        .popup-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #1e3c72;
        }

        .popup-message {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .popup-btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .popup-btn.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .popup-btn.error {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            color: white;
        }

        .popup-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <div class="nav-logo">
                    <i class="fas fa-users-cog"></i>
                </div>
                <div class="nav-title">MRK Engineering</div>
            </div>
            
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_account.php" class="active">Pengurusan Akaun</a>
                <!--<a href="admin_orders.php">Pesanan</a>
                <a href="admin_reports.php">Laporan</a>-->
            </div>
            
            <div class="nav-icons">
                <div class="nav-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <!--<div class="nav-icon">
                    <i class="fas fa-comments"></i>
                </div>-->
                <div class="user-dropdown" onclick="toggleDropdown()">
                    <span class="user-name"><?php echo isset($_SESSION['email']) ? ucfirst($_SESSION['position']) : 'Admin'; ?></span>
                    <i class="fas fa-chevron-down"></i>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="admin_profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            Profil Saya
                        </a>
                        <!--<a href="admin_settings.php" class="dropdown-item">
                            <i class="fas fa-cog"></i>
                            Tetapan
                        </a>-->
                        <a href="logout.php" class="dropdown-item logout">
                            <i class="fas fa-sign-out-alt"></i>
                            Log Keluar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <div class="main-content">
        <div class="page-header">
            <h1 class="page-title">Pengurusan Akaun</h1>
            <p class="page-subtitle">Sistem Pengurusan Akaun MRK Engineering</p>
        </div>

        <div class="controls-section">
            <div class="search-control">
                <span class="search-label">Cari</span>
                <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                    <input type="text" name="search" class="search-input" 
                           placeholder="Cari nama, email atau syarikat..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn-save" style="padding: 0.5rem 1rem;">
                        <i class="fas fa-search"></i>
                    </button>
                </form>
            </div>

            <div class="filter-control">
                <span class="search-label">Peranan</span>
                <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                    <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <select name="role" class="filter-select" onchange="this.form.submit()">
                        <option value="">Semua Peranan</option>
                        <option value="pic" <?php echo $role_filter === 'pic' ? 'selected' : ''; ?>>PIC</option>
                        <option value="supervisor" <?php echo $role_filter === 'supervisor' ? 'selected' : ''; ?>>Supervisor</option>
                        <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    </select>
                </form>
            </div>

            <button class="add-user-btn" onclick="openAddModal()">
                <i class="fas fa-plus"></i>
                Tambah Akaun
            </button>
        </div>

        <div class="table-container">
            <table class="user-table">
                <thead>
                    <tr>
                        <th width="8%">Bil.</th>
                        <th width="12%">ID Pengguna</th>
                        <th width="25%">Nama</th>
                        <th width="25%">Email</th>
                        <th width="15%">Password</th>
                        <th width="15%">Peranan</th>
                        <th width="15%">Syarikat</th>
                        <th width="12%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = 1;
                    
                    if ($totalUsers > 0) {
                        while ($infoA = mysqli_fetch_array($dataA)) {
                            $roleClass = 'role-' . $infoA['role'];
                            ?>
                            <tr>
                                <td class="user-number"><?php echo $no; ?></td>
                                <td class="user-id"><?php echo $infoA['userID']; ?></td>
                                <td class="user-name-cell"><?php echo htmlspecialchars($infoA['name']); ?></td>
                                <td class="user-email"><?php echo htmlspecialchars($infoA['email']); ?></td>
                                <td class="user-password"><?php echo htmlspecialchars($infoA['password']); ?></td>
                                <td>
                                    <span class="user-role <?php echo $roleClass; ?>">
                                        <?php echo strtoupper($infoA['role']); ?>
                                    </span>
                                </td>
                                <td class="user-company"><?php echo htmlspecialchars($infoA['subCompany'] ?: 'Tiada syarikat'); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-edit" title="Sunting akaun" onclick="openEditModal(<?php echo $infoA['userID']; ?>, '<?php echo htmlspecialchars($infoA['name']); ?>', '<?php echo htmlspecialchars($infoA['email']); ?>', '<?php echo $infoA['role']; ?>', '<?php echo htmlspecialchars($infoA['subCompany']); ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Adakah anda pasti mahu memadamkan akaun ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="userID" value="<?php echo $infoA['userID']; ?>">
                                            <button type="submit" class="btn-delete" title="Padamkan akaun">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php
                            $no++;
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="7" class="no-data">
                                <i class="fas fa-users"></i>
                                <p>Tidak ada akaun dijumpai</p>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <div class="security-notice">
            <i class="fas fa-shield-alt"></i>
            <strong>Amaran Keselamatan:</strong> Sistem ini adalah untuk kegunaan rasmi sahaja. 
            Akses tanpa kebenaran adalah dilarang.
        </div>
    </div>

    <!-- Custom Popup -->
    <div class="popup-overlay" id="popupOverlay">
        <div class="popup" id="popup">
            <div class="popup-icon" id="popupIcon">
                <i id="popupIconClass"></i>
            </div>
            <h3 class="popup-title" id="popupTitle"></h3>
            <p class="popup-message" id="popupMessage"></p>
            <button class="popup-btn" id="popupBtn" onclick="closePopup()">
                OK
            </button>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Akaun Baru</h2>
                <span class="close" onclick="closeModal('addModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label class="form-label">Nama Penuh</label>
                    <input type="text" name="name" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Kata Laluan</label>
                    <input type="password" name="password" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Peranan</label>
                    <select name="role" class="form-select" required>
                        <option value="">Pilih Peranan</option>
                        <option value="pic">PIC</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Syarikat</label>
                    <input type="text" name="subCompany" class="form-input">
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeModal('addModal')">Batal</button>
                    <button type="submit" class="btn-save">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Sunting Akaun</h2>
                <span class="close" onclick="closeModal('editModal')">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="userID" id="editUserID">
                
                <div class="form-group">
                    <label class="form-label">Nama Penuh</label>
                    <input type="text" name="name" id="editName" class="form-input" readonly style="background-color: #e9ecef;" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="editEmail" class="form-input" readonly style="background-color: #e9ecef;" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Kata Laluan (Kosongkan jika tidak mahu tukar)</label>
                    <input type="password" name="password" id="editPassword" class="form-input" placeholder="Biarkan kosong untuk mengekalkan kata laluan sedia ada">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Peranan</label>
                    <select name="role" id="editRole" class="form-select" readonly style="background-color: #e9ecef; pointer-events: none;" required>
                        <option value="">Pilih Peranan</option>
                        <option value="pic">PIC</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Syarikat</label>
                    <input type="text" name="subCompany" id="editSubCompany" class="form-input">
                </div>
                
                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeModal('editModal')">Batal</button>
                    <button type="submit" class="btn-save">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functionality
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function openEditModal(userID, name, email, role, subCompany) {
            document.getElementById('editUserID').value = userID;
            document.getElementById('editName').value = name;
            document.getElementById('editEmail').value = email;
            document.getElementById('editPassword').value = ''; // Clear password field
            document.getElementById('editRole').value = role;
            document.getElementById('editSubCompany').value = subCompany;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (event.target === addModal) {
                addModal.style.display = 'none';
            }
            if (event.target === editModal) {
                editModal.style.display = 'none';
            }
        }

        // Add row hover effects
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.user-table tbody tr');
            rows.forEach(row => {
                row.addEventListener('mouseenter', function() {
                    this.style.transform = 'scale(1.01)';
                    this.style.transition = 'transform 0.2s ease';
                });
                
                row.addEventListener('mouseleave', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        });

        // Dropdown functionality
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('userDropdown');
            const userDropdown = document.querySelector('.user-dropdown');
            
            if (!userDropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Show popup if there's a message
        <?php if (isset($success_message) || isset($error_message)): ?>
        window.onload = function() {
            <?php if (isset($success_message)): ?>
            showPopup('success', '<?php echo $success_message; ?>');
            <?php endif; ?>
            <?php if (isset($error_message)): ?>
            showPopup('error', '<?php echo $error_message; ?>');
            <?php endif; ?>
        };
        <?php endif; ?>

        function showPopup(type, message) {
            const overlay = document.getElementById('popupOverlay');
            const popup = document.getElementById('popup');
            const icon = document.getElementById('popupIcon');
            const iconClass = document.getElementById('popupIconClass');
            const title = document.getElementById('popupTitle');
            const messageEl = document.getElementById('popupMessage');
            const btn = document.getElementById('popupBtn');

            // Set content based on type
            if (type === 'success') {
                icon.className = 'popup-icon success';
                iconClass.className = 'fas fa-check';
                title.textContent = 'Berjaya!';
                btn.className = 'popup-btn success';
            } else {
                icon.className = 'popup-icon error';
                iconClass.className = 'fas fa-exclamation-triangle';
                title.textContent = 'Ralat!';
                btn.className = 'popup-btn error';
            }

            messageEl.textContent = message;

            // Show popup
            overlay.classList.add('show');
            setTimeout(() => {
                popup.classList.add('show');
            }, 100);
        }

        function closePopup() {
            const overlay = document.getElementById('popupOverlay');
            const popup = document.getElementById('popup');
            popup.classList.remove('show');
            setTimeout(() => {
                overlay.classList.remove('show');
            }, 300);
        }

        // Close popup when clicking outside
        document.getElementById('popupOverlay').addEventListener('click', function(e) {
            if (e.target === this) {
                closePopup();
            }
        });
    </script>
</body>
</html>
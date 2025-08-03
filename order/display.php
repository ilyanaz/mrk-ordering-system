<?php
require('config.php');
session_start();

// Check if user is logged in and is supervisor
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'supervisor') {
    header('Location: login.php');
    exit();
}

// Get user's name
$user_name = 'Supervisor';
if (isset($_SESSION['email'])) {
    $name_query = "SELECT name FROM users WHERE email = ?";
    $name_stmt = mysqli_prepare($con, $name_query);
    mysqli_stmt_bind_param($name_stmt, 's', $_SESSION['email']);
    mysqli_stmt_execute($name_stmt);
    $name_result = mysqli_stmt_get_result($name_stmt);
    if ($name_row = mysqli_fetch_assoc($name_result)) {
        $user_name = $name_row['name'];
    }
}

// Get search and filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
$display_limit = isset($_GET['display_limit']) ? (int)$_GET['display_limit'] : 10;

// Build the query
$where_clause = '';
$params = [];

if (!empty($search)) {
    $where_clause = "WHERE equipmentName LIKE ? OR equipmentType LIKE ?";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_type)) {
    if (!empty($where_clause)) {
        $where_clause .= " AND equipmentType = ?";
    } else {
        $where_clause = "WHERE equipmentType = ?";
    }
    $params[] = $filter_type;
}

$query = "SELECT * FROM equipment $where_clause ORDER BY equipmentID ASC";

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $query);
    $types = str_repeat('s', count($params));
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $dataA = mysqli_stmt_get_result($stmt);
} else {
    $dataA = mysqli_query($con, $query);
}

$totalProducts = mysqli_num_rows($dataA);

// Get unique equipment types for filter
$types_query = "SELECT DISTINCT equipmentType FROM equipment WHERE equipmentType IS NOT NULL AND equipmentType != '' ORDER BY equipmentType";
$types_result = mysqli_query($con, $types_query);
$equipment_types = [];
while ($type_row = mysqli_fetch_assoc($types_result)) {
    $equipment_types[] = $type_row['equipmentType'];
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Produk - MRK Engineering (Supervisor)</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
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
            position: relative;
        }
        
        .nav-icon:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
            min-width: 20px;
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
        }
        
        .controls-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .controls-row:last-child {
            margin-bottom: 0;
        }
        
        .search-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .search-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }
        
        .search-input {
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
        
        .filter-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }
        
        .filter-select {
            padding: 0.5rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            background: #f8fafc;
            cursor: pointer;
        }
        
        .display-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .display-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }
        
        .display-select {
            padding: 0.5rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            background: #f8fafc;
            cursor: pointer;
        }
        
        .btn-search {
            background: #28a745;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-search:hover {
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
        
        .product-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .product-table thead {
            background: #e8f4fd;
            color: #1e3c72;
        }
        
        .product-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .product-table td {
            padding: 1rem;
            border-bottom: 1px solid #e8f4fd;
            font-size: 0.95rem;
        }
        
        .product-table tbody tr:hover {
            background: #f8fafc;
            transition: background 0.3s ease;
        }
        
        .product-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }
        
        .product-number {
            font-weight: 600;
            color: #1e3c72;
        }
        
        .product-id {
            font-weight: 600;
            color: #1e3c72;
            font-family: monospace;
        }
        
        .product-name {
            font-weight: 600;
            color: #333;
        }
        
        .product-type {
            color: #666;
        }
        
        .product-price {
            font-weight: 600;
            color: #28a745;
        }
        
        .cart-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-cart {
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
        
        .btn-add {
            background: #28a745;
            color: white;
        }
        
        .btn-add:hover {
            background: #218838;
            transform: translateY(-1px);
        }
        
        .btn-remove {
            background: #dc3545;
            color: white;
        }
        
        .btn-remove:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        
        .btn-remove:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }
        
        .quantity-display {
            font-weight: 600;
            color: #1e3c72;
            min-width: 30px;
            text-align: center;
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
            
            .controls-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .product-table th, .product-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }
            
            .cart-controls {
                flex-direction: column;
            }
        }
    </style>
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <div class="nav-logo">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="nav-title">MRK Engineering</div>
            </div>
            <div class="nav-links">
                <a href="displayItem2.php" class="active">Senarai Produk</a>
                <a href="orderHistory2.php">Senarai Pesanan</a>
                <a href="traceOrder2.php">Jejak Pesanan</a>
            </div>
            <div class="nav-icons">
                <div class="nav-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="user-dropdown" onclick="toggleDropdown()">
                    <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                    <i class="fas fa-chevron-down"></i>
                    <div class="dropdown-menu" id="userDropdown">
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
            <h1 class="page-title">Senarai Produk</h1>
            <p class="page-subtitle">Sistem Pengurusan Produk MRK Engineering</p>
        </div>

        <div class="controls-section">
            <div class="controls-row">
                <div class="search-control">
                    <form method="GET" action="">
                        <input type="text" name="search" placeholder="Cari nama produk atau jenis..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit">Cari</button>
                    </form>
                </div>
                <div class="filter-control">
                    <form method="GET" action="">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="display_limit" value="<?php echo $display_limit; ?>">
                        <select name="filter_type" onchange="this.form.submit()">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($equipment_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filter_type === $type ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="add-product-button">
                    <a href="addProduct.php" class="btn-add-product">+ Tambah Produk</a>
                </div>
            </div>
        </div>

        <div class="table-container">
            <table class="product-table">
                <thead>
                    <tr>
                        <th>Bil.</th>
                        <th>ID Produk</th>
                        <th>Nama Produk</th>
                        <th>Jenis Produk</th>
                        <th>Harga (RM)</th>
                    </tr>
                </thead>
                <tbody>
                <?php 
                $no = 1;
                $displayed = 0;
                if ($totalProducts > 0) {
                    while ($infoA = mysqli_fetch_array($dataA) && $displayed < $display_limit) {
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($infoA['equipmentID']); ?></td>
                            <td><?php echo htmlspecialchars($infoA['equipmentName']); ?></td>
                            <td><?php echo htmlspecialchars($infoA['equipmentType']); ?></td>
                            <td><?php echo number_format($infoA['price'], 2); ?></td>
                        </tr>
                    <?php 
                        $displayed++;
                    }
                } else {
                    echo '<tr><td colspan="5">Tiada produk dijumpai.</td></tr>';
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('show');
        }
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('userDropdown');
            const userDropdown = document.querySelector('.user-dropdown');
            if (!userDropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
    </script>
</body>
</html>

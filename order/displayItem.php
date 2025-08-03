<?php
require('config.php');
session_start();

$user_name = 'Supervisor'; // default

if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $name_query = "SELECT name FROM users WHERE email = ?";
    $name_stmt = mysqli_prepare($con, $name_query);
    mysqli_stmt_bind_param($name_stmt, 's', $email);
    mysqli_stmt_execute($name_stmt);
    $name_result = mysqli_stmt_get_result($name_stmt);
    if ($name_row = mysqli_fetch_assoc($name_result)) {
        $user_name = $name_row['name'];
    }
}

// Handle add product action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_product') {
    $equipmentName = $_POST['equipmentName'];
    $equipmentType = $_POST['equipmentType'];
    $price = $_POST['price'];
    
    $insert_query = "INSERT INTO equipment (equipmentName, equipmentType, price) VALUES (?, ?, ?)";
    $insert_stmt = mysqli_prepare($con, $insert_query);
    mysqli_stmt_bind_param($insert_stmt, 'ssd', $equipmentName, $equipmentType, $price);
    $result = mysqli_stmt_execute($insert_stmt);
    
    if ($result) {
        // Redirect with success message
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&success=add');
    } else {
        // Redirect with error message
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&error=add');
    }
    exit();
}

// Handle edit product action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_product') {
    $equipmentID = $_POST['equipmentID'];
    $price = $_POST['price'];
    
    $update_query = "UPDATE equipment SET price = ? WHERE equipmentID = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'di', $price, $equipmentID);
    $result = mysqli_stmt_execute($update_stmt);
    
    if ($result) {
        // Redirect with success message
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&success=edit');
    } else {
        // Redirect with error message
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&error=edit');
    }
    exit();
}

// Handle delete product action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_product') {
    $equipmentID = $_POST['equipmentID'];
    
    // Check if product is in any orders before deleting
    $check_query = "SELECT COUNT(*) as count FROM order_items WHERE equipmentID = ?";
    $check_stmt = mysqli_prepare($con, $check_query);
    mysqli_stmt_bind_param($check_stmt, 'i', $equipmentID);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $check_row = mysqli_fetch_assoc($check_result);
    
    if ($check_row['count'] == 0) {
        // Safe to delete - no orders using this product
        $delete_query = "DELETE FROM equipment WHERE equipmentID = ?";
        $delete_stmt = mysqli_prepare($con, $delete_query);
        mysqli_stmt_bind_param($delete_stmt, 'i', $equipmentID);
        $result = mysqli_stmt_execute($delete_stmt);
        
        if ($result) {
            // Redirect with success message
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&success=delete');
        } else {
            // Redirect with error message
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&error=delete');
        }
    } else {
        // Product is used in orders, cannot delete
        header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&error=delete_used');
    }
    exit();
}

// Get search and filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
$display_limit = isset($_GET['display_limit']) ? (int)$_GET['display_limit'] : 10;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Build the query for equipment
$where_clause = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $where_clause .= " AND (equipmentName LIKE ? OR equipmentType LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_type)) {
    $where_clause .= " AND equipmentType = ?";
    $params[] = $filter_type;
}

$query = "SELECT * FROM equipment $where_clause ORDER BY equipmentName ASC";

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $query);
    if ($stmt) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $dataA = mysqli_stmt_get_result($stmt);
    } else {
        $dataA = false;
    }
} else {
    $dataA = mysqli_query($con, $query);
}

$totalProducts = mysqli_num_rows($dataA);

// Calculate pagination
$total_pages = ceil($totalProducts / $display_limit);
$offset = ($current_page - 1) * $display_limit;

// Get paginated data
$query_with_limit = "SELECT * FROM equipment $where_clause ORDER BY equipmentName ASC LIMIT $display_limit OFFSET $offset";

if (!empty($params)) {
    $stmt = mysqli_prepare($con, $query_with_limit);
    if ($stmt) {
        $types = str_repeat('s', count($params));
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $dataA = mysqli_stmt_get_result($stmt);
    } else {
        $dataA = false;
    }
} else {
    $dataA = mysqli_query($con, $query_with_limit);
}

// Get unique equipment types for filter
$type_query = "SELECT DISTINCT equipmentType FROM equipment WHERE equipmentType IS NOT NULL AND equipmentType != '' ORDER BY equipmentType";
$type_result = mysqli_query($con, $type_query);
$equipment_types = [];
while ($type_row = mysqli_fetch_assoc($type_result)) {
    $equipment_types[] = $type_row['equipmentType'];
}

// Get user's name from database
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
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senarai Produk - MRK Engineering</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #1e3c72 100%); min-height: 100vh; color: #333; }
        .navbar { background: #e8f4fd; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 1rem 2rem; position: sticky; top: 0; z-index: 100; }
        .nav-container { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .nav-brand { display: flex; align-items: center; gap: 1rem; }
        .nav-logo { width: 40px; height: 40px; background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); border-radius: 6px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem; }
        .nav-title { color: #1e3c72; font-weight: 700; font-size: 1.2rem; }
        .nav-links { display: flex; gap: 2rem; align-items: center; }
        .nav-links a { text-decoration: none; color: #666; font-weight: 500; padding: 0.5rem 1rem; border-radius: 4px; transition: all 0.3s; }
        .nav-links a:hover, .nav-links a.active { color: #1e3c72; background: white; }
        .nav-icons { display: flex; gap: 1rem; align-items: center; }
        .nav-icon { width: 40px; height: 40px; background: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1e3c72; cursor: pointer; transition: all 0.3s; position: relative; }
        .nav-icon:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .user-dropdown { display: flex; align-items: center; gap: 0.5rem; background: white; padding: 0.5rem 1rem; border-radius: 6px; cursor: pointer; transition: all 0.3s; position: relative; }
        .user-dropdown:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .user-name { color: #1e3c72; font-weight: 600; font-size: 0.9rem; }
        .dropdown-menu { position: absolute; top: 100%; right: 0; background: white; border-radius: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); min-width: 180px; opacity: 0; visibility: hidden; transform: translateY(-10px); transition: all 0.3s ease; z-index: 1000; margin-top: 0.5rem; }
        .dropdown-menu.show { opacity: 1; visibility: visible; transform: translateY(0); }
        .dropdown-item { display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1rem; color: #666; text-decoration: none; transition: all 0.3s; border-bottom: 1px solid #f0f0f0; }
        .dropdown-item:last-child { border-bottom: none; }
        .dropdown-item:hover { background: #f8fafc; color: #1e3c72; }
        .dropdown-item.logout { color: #dc3545; }
        .dropdown-item.logout:hover { background: #fce4ec; color: #c2185b; }
        .main-content { max-width: 1200px; margin: 2rem auto; padding: 0 2rem; }
        .page-header { background: white; border-radius: 8px; padding: 2rem; margin-bottom: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center; }
        .page-title { font-size: 2rem; color: #1e3c72; margin-bottom: 0.5rem; font-weight: 700; }
        .page-subtitle { color: #666; font-size: 1rem; }
        .controls-section { background: white; border-radius: 8px; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .controls-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem; }
        .controls-row:last-child { margin-bottom: 0; }
        .search-control { display: flex; align-items: center; gap: 0.5rem; }
        .search-label { font-weight: 600; color: #1e3c72; font-size: 0.9rem; }
        .search-input { padding: 0.5rem 1rem; border: 2px solid #e1e8f0; border-radius: 4px; font-size: 0.9rem; background: #f8fafc; outline: none; transition: all 0.3s; }
        .search-input:focus { border-color: #1e3c72; box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1); background: white; }
        .filter-control { display: flex; align-items: center; gap: 0.5rem; }
        .filter-label { font-weight: 600; color: #1e3c72; font-size: 0.9rem; }
        .filter-select { padding: 0.5rem; border: 2px solid #e1e8f0; border-radius: 4px; font-size: 0.9rem; background: #f8fafc; cursor: pointer; }
        .display-control { display: flex; align-items: center; gap: 0.5rem; }
        .display-label { font-weight: 600; color: #1e3c72; font-size: 0.9rem; }
        .display-select { padding: 0.5rem; border: 2px solid #e1e8f0; border-radius: 4px; font-size: 0.9rem; background: #f8fafc; cursor: pointer; }
        .btn-search { background: #28a745; color: white; border: none; padding: 0.5rem 1rem; border-radius: 4px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .btn-search:hover { background: #218838; transform: translateY(-1px); }
        .btn-add-product { background: #007bff; color: white; border: none; padding: 0.5rem 1rem; border-radius: 4px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .btn-add-product:hover { background: #0056b3; transform: translateY(-1px); }
        .table-container { background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); overflow: hidden; margin-bottom: 2rem; }
        .product-table { width: 100%; border-collapse: collapse; }
        .product-table thead { background: #e8f4fd; color: #1e3c72; }
        .product-table th { padding: 1rem; text-align: left; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .product-table td { padding: 1rem; border-bottom: 1px solid #e8f4fd; font-size: 0.95rem; }
        .product-table tbody tr:hover { background: #f8fafc; transition: background 0.3s ease; }
        .product-table tbody tr:nth-child(even) { background: #fafbfc; }
        .product-number { font-weight: 600; color: #1e3c72; }
        .product-name { font-weight: 600; color: #333; }
        .product-type { color: #666; }
        .product-price { font-weight: 600; color: #28a745; }
        .action-buttons { display: flex; gap: 0.5rem; }
        .btn-action { padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 0.8rem; transition: all 0.3s; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem; }
        .btn-edit { background: #ffc107; color: #212529; }
        .btn-edit:hover { background: #e0a800; transform: translateY(-1px); }
        .btn-delete { background: #dc3545; color: white; }
        .btn-delete:hover { background: #c82333; transform: translateY(-1px); }
        .no-data { text-align: center; padding: 3rem; color: #666; font-style: italic; }
        .no-data i { font-size: 3rem; color: #ddd; margin-bottom: 1rem; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.4); }
        .modal-content { background-color: #fefefe; margin: 5% auto; padding: 2rem; border-radius: 8px; width: 90%; max-width: 500px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
        .modal-title { font-size: 1.5rem; color: #1e3c72; font-weight: 700; }
        .close { color: #aaa; font-size: 28px; font-weight: bold; cursor: pointer; }
        .close:hover { color: #000; }
        .form-group { margin-bottom: 1rem; }
        .form-label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: #1e3c72; }
        .form-input { width: 100%; padding: 0.75rem; border: 2px solid #e1e8f0; border-radius: 4px; font-size: 0.9rem; background: #f8fafc; outline: none; transition: all 0.3s; }
        .form-input:focus { border-color: #1e3c72; box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1); background: white; }
        .btn-submit { background: #28a745; color: white; border: none; padding: 0.75rem 1.5rem; border-radius: 4px; cursor: pointer; font-weight: 600; transition: all 0.3s; }
        .btn-submit:hover { background: #218838; transform: translateY(-1px); }
        /* Custom Popup Styles */
        .popup-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); display: flex; align-items: center; justify-content: center; z-index: 1000; opacity: 0; visibility: hidden; transition: all 0.3s ease; }
        .popup-overlay.show { opacity: 1; visibility: visible; }
        .popup { background: white; border-radius: 8px; padding: 2rem; max-width: 400px; width: 90%; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.3); transform: scale(0.8); transition: all 0.3s ease; border: 1px solid #e8f4fd; }
        .popup.show { transform: scale(1); }
        .popup-icon { width: 60px; height: 60px; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; font-size: 1.5rem; color: white; }
        .popup-icon.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        .popup-icon.error { background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); }
        .popup-title { font-size: 1.4rem; font-weight: 700; margin-bottom: 0.5rem; color: #1e3c72; }
        .popup-message { color: #666; margin-bottom: 1.5rem; line-height: 1.5; }
        .popup-btn { padding: 0.75rem 2rem; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: all 0.3s; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .popup-btn.success { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; }
        .popup-btn.error { background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); color: white; }
        .popup-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 0.5rem; margin-top: 2rem; }
        .pagination-info { text-align: center; margin-bottom: 1rem; color: #666; font-size: 0.9rem; }
        .page-link { padding: 0.5rem 1rem; border: 2px solid #e1e8f0; border-radius: 4px; text-decoration: none; color: #1e3c72; font-weight: 600; transition: all 0.3s; background: white; }
        .page-link:hover { background: #1e3c72; color: white; border-color: #1e3c72; }
        .page-link.active { background: #1e3c72; color: white; border-color: #1e3c72; }
        .page-link.disabled { color: #ccc; cursor: not-allowed; }
        .page-link.disabled:hover { background: white; color: #ccc; border-color: #e1e8f0; }
        @media (max-width: 768px) { .nav-container { flex-direction: column; gap: 1rem; } .main-content { padding: 0 1rem; } .page-title { font-size: 1.5rem; } .controls-row { flex-direction: column; align-items: stretch; } .product-table th, .product-table td { padding: 0.75rem 0.5rem; font-size: 0.85rem; } .action-buttons { flex-direction: column; } .pagination { flex-wrap: wrap; } }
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
                <a href="sv_dashboard.php">Dashboard</a>
                <a href="displayItem.php" class="active">Senarai Produk</a>
                <a href="orderHistory.php">Sejarah Pesanan</a>
                <a href="traceOrder.php">Jejak Pesanan</a>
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
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <div class="controls-section">
            <div class="controls-row">
                <div class="search-control">
                    <span class="search-label">Cari</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="text" name="search" class="search-input" placeholder="Cari produk atau jenis..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn-search">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="filter-control">
                    <span class="filter-label">Jenis Produk</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="display_limit" value="<?php echo $display_limit; ?>">
                        <select name="filter_type" class="filter-select" onchange="this.form.submit()">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($equipment_types as $type): ?>
                                <option value="<?php echo htmlspecialchars($type); ?>" <?php echo $filter_type === $type ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($type); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="display-control">
                    <span class="display-label">Paparan</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_type" value="<?php echo htmlspecialchars($filter_type); ?>">
                        <select name="display_limit" class="display-select" onchange="this.form.submit()">
                            <option value="10" <?php echo $display_limit === 10 ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo $display_limit === 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $display_limit === 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $display_limit === 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </form>
                </div>
                <button class="btn-add-product" onclick="openAddModal()">
                    <i class="fas fa-plus"></i>
                    Tambah Produk
                </button>
            </div>
        </div>

        <div class="table-container">
            <table class="product-table">
                <thead>
                    <tr>
                        <th width="10%">Bil.</th>
                        <th width="35%">Nama Produk</th>
                        <th width="25%">Jenis Produk</th>
                        <th width="20%">Harga (RM)</th>
                        <th width="10%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $no = ($current_page - 1) * $display_limit + 1;
                    if ($dataA && $totalProducts > 0) {
                        while ($infoA = mysqli_fetch_array($dataA)) {
                            ?>
                            <tr>
                                <td class="product-number"><?php echo $no++; ?></td>
                                <td class="product-name"><?php echo htmlspecialchars($infoA['equipmentName']); ?></td>
                                <td class="product-type"><?php echo htmlspecialchars($infoA['equipmentType'] ?: 'Tiada jenis'); ?></td>
                                <td class="product-price">RM <?php echo number_format($infoA['price'], 2); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-edit" onclick="openEditModal(<?php echo $infoA['equipmentID']; ?>, '<?php echo htmlspecialchars($infoA['equipmentName']); ?>', '<?php echo htmlspecialchars($infoA['equipmentType']); ?>', <?php echo $infoA['price']; ?>)" title="Edit Harga">
                                            <i class="fas fa-edit"></i>
                                            Edit
                                        </button>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirmDelete('Adakah anda pasti mahu memadamkan produk ini?');">
                                            <input type="hidden" name="action" value="delete_product">
                                            <input type="hidden" name="equipmentID" value="<?php echo $infoA['equipmentID']; ?>">
                                            <button type="submit" class="btn-action btn-delete" title="Padam Produk">
                                                <i class="fas fa-trash"></i>
                                                Padam
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php
                        }
                    } else {
                        ?>
                        <tr>
                            <td colspan="5" class="no-data">
                                <i class="fas fa-box-open"></i>
                                <p>Tidak ada produk ditemui.</p>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination-info">
            Menunjukkan <?php echo ($offset + 1); ?> - <?php echo min($offset + $display_limit, $totalProducts); ?> daripada <?php echo $totalProducts; ?> produk
        </div>
        <div class="pagination">
            <?php
            // Previous page
            if ($current_page > 1) {
                $prev_url = $_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['page' => $current_page - 1]));
                echo '<a href="' . $prev_url . '" class="page-link"><i class="fas fa-chevron-left"></i> Sebelum</a>';
            } else {
                echo '<span class="page-link disabled"><i class="fas fa-chevron-left"></i> Sebelum</span>';
            }

            // Page numbers
            $start_page = max(1, $current_page - 2);
            $end_page = min($total_pages, $current_page + 2);

            if ($start_page > 1) {
                $first_url = $_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['page' => 1]));
                echo '<a href="' . $first_url . '" class="page-link">1</a>';
                if ($start_page > 2) {
                    echo '<span class="page-link disabled">...</span>';
                }
            }

            for ($i = $start_page; $i <= $end_page; $i++) {
                if ($i == $current_page) {
                    echo '<span class="page-link active">' . $i . '</span>';
                } else {
                    $page_url = $_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['page' => $i]));
                    echo '<a href="' . $page_url . '" class="page-link">' . $i . '</a>';
                }
            }

            if ($end_page < $total_pages) {
                if ($end_page < $total_pages - 1) {
                    echo '<span class="page-link disabled">...</span>';
                }
                $last_url = $_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['page' => $total_pages]));
                echo '<a href="' . $last_url . '" class="page-link">' . $total_pages . '</a>';
            }

            // Next page
            if ($current_page < $total_pages) {
                $next_url = $_SERVER['PHP_SELF'] . '?' . http_build_query(array_merge($_GET, ['page' => $current_page + 1]));
                echo '<a href="' . $next_url . '" class="page-link">Seterus <i class="fas fa-chevron-right"></i></a>';
            } else {
                echo '<span class="page-link disabled">Seterus <i class="fas fa-chevron-right"></i></span>';
            }
            ?>
        </div>
        <?php endif; ?>
                </tbody>
            </table>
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
            <button class="popup-btn" id="popupBtn" onclick="handlePopupButton()">
                OK
            </button>
        </div>
    </div>

    <!-- Add Product Modal -->
    <div id="addProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Produk Baru</h2>
                <span class="close" onclick="closeAddModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_product">
                <div class="form-group">
                    <label class="form-label">Nama Produk</label>
                    <input type="text" name="equipmentName" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Jenis Produk</label>
                    <input type="text" name="equipmentType" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga (RM)</label>
                    <input type="number" name="price" class="form-input" step="0.01" min="0" required>
                </div>
                <div style="text-align: right;">
                    <button type="button" class="btn-action btn-delete" onclick="closeAddModal()" style="margin-right: 0.5rem;">Batal</button>
                    <button type="submit" class="btn-submit">Tambah Produk</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Product Modal -->
    <div id="editProductModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit Harga Produk</h2>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit_product">
                <input type="hidden" name="equipmentID" id="editEquipmentID">
                <div class="form-group">
                    <label class="form-label">Nama Produk</label>
                    <input type="text" id="editProductName" class="form-input" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Jenis Produk</label>
                    <input type="text" id="editProductType" class="form-input" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Harga (RM)</label>
                    <input type="number" name="price" id="editProductPrice" class="form-input" step="0.01" min="0" required>
                </div>
                <div style="text-align: right;">
                    <button type="button" class="btn-action btn-delete" onclick="closeEditModal()" style="margin-right: 0.5rem;">Batal</button>
                    <button type="submit" class="btn-submit">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
            dropdown.classList.toggle('show');
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            if (!event.target.matches('.user-dropdown') && !event.target.matches('.user-name')) {
                const dropdowns = document.getElementsByClassName('dropdown-menu');
                for (let dropdown of dropdowns) {
                    if (dropdown.classList.contains('show')) {
                        dropdown.classList.remove('show');
                    }
                }
            }
        }

        function openAddModal() {
            document.getElementById('addProductModal').style.display = 'block';
        }

        function closeAddModal() {
            document.getElementById('addProductModal').style.display = 'none';
        }

        function openEditModal(id, name, type, price) {
            document.getElementById('editEquipmentID').value = id;
            document.getElementById('editProductName').value = name;
            document.getElementById('editProductType').value = type;
            document.getElementById('editProductPrice').value = price;
            document.getElementById('editProductModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editProductModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addProductModal');
            const editModal = document.getElementById('editProductModal');
            if (event.target === addModal) {
                closeAddModal();
            }
            if (event.target === editModal) {
                closeEditModal();
            }
        }

        // Custom Popup functionality
        <?php if (isset($_GET['success']) || isset($_GET['error'])): ?>
        window.onload = function() {
            <?php if (isset($_GET['success'])): ?>
            <?php
            $message = '';
            switch ($_GET['success']) {
                case 'add':
                    $message = 'Produk berjaya ditambah!';
                    break;
                case 'edit':
                    $message = 'Harga produk berjaya dikemaskini!';
                    break;
                case 'delete':
                    $message = 'Produk berjaya dipadamkan!';
                    break;
            }
            ?>
            showPopup('success', '<?php echo $message; ?>');
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
            <?php
            $message = '';
            switch ($_GET['error']) {
                case 'add':
                    $message = 'Gagal menambah produk. Sila cuba lagi.';
                    break;
                case 'edit':
                    $message = 'Gagal mengemaskini harga. Sila cuba lagi.';
                    break;
                case 'delete':
                    $message = 'Gagal memadamkan produk. Sila cuba lagi.';
                    break;
                case 'delete_used':
                    $message = 'Tidak boleh memadamkan produk yang telah digunakan dalam pesanan.';
                    break;
            }
            ?>
            showPopup('error', '<?php echo $message; ?>');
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

            if (type === 'success') {
                icon.className = 'popup-icon success';
                iconClass.className = 'fas fa-check';
                title.textContent = 'Berjaya!';
                btn.className = 'popup-btn success';
                btn.textContent = 'OK';
            } else {
                icon.className = 'popup-icon error';
                iconClass.className = 'fas fa-exclamation-triangle';
                title.textContent = 'Ralat!';
                btn.className = 'popup-btn error';
                btn.textContent = 'OK';
            }

            messageEl.textContent = message;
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
        
        function handlePopupButton() {
            const btn = document.getElementById('popupBtn');
            if (btn.textContent === 'Ya, Teruskan') {
                // This is a confirmation popup
                if (window.pendingForm) {
                    window.pendingForm.submit();
                }
            }
            closePopup();
        }

        document.getElementById('popupOverlay').addEventListener('click', function(e) {
            if (e.target === this) {
                closePopup();
            }
        });
        
        // Custom confirmation function
        function confirmDelete(message) {
            const overlay = document.getElementById('popupOverlay');
            const popup = document.getElementById('popup');
            const icon = document.getElementById('popupIcon');
            const iconClass = document.getElementById('popupIconClass');
            const title = document.getElementById('popupTitle');
            const messageEl = document.getElementById('popupMessage');
            const btn = document.getElementById('popupBtn');
            
            // Set up confirmation popup
            icon.className = 'popup-icon error';
            iconClass.className = 'fas fa-question-circle';
            title.textContent = 'Sahkan Tindakan';
            messageEl.textContent = message;
            btn.textContent = 'Ya, Teruskan';
            btn.className = 'popup-btn error';
            
            // Show popup
            overlay.classList.add('show');
            setTimeout(() => {
                popup.classList.add('show');
            }, 100);
            
            // Store the form that triggered this confirmation
            window.pendingForm = event.target.closest('form');
            
            return false; // Prevent form submission
        }
    </script>
</body>
</html>

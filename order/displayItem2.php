<?php
require('config.php');
session_start();



// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $equipmentID = $_POST['equipmentID'];
        $action = $_POST['action'];
        
        // Get user ID
        $userID = null;
        if (isset($_SESSION['email'])) {
            $user_query = "SELECT userID FROM users WHERE email = ?";
            $user_stmt = mysqli_prepare($con, $user_query);
            mysqli_stmt_bind_param($user_stmt, 's', $_SESSION['email']);
            mysqli_stmt_execute($user_stmt);
            $user_result = mysqli_stmt_get_result($user_stmt);
            if ($user_row = mysqli_fetch_assoc($user_result)) {
                $userID = $user_row['userID'];
            }
        }
        
        if ($action === 'add' && $userID) {
            // Get or create pending order
            $order_query = "SELECT orderID FROM orders WHERE userID = ? AND status = 'Pending' AND remarks = 'In Progress' LIMIT 1";
            $order_stmt = mysqli_prepare($con, $order_query);
            mysqli_stmt_bind_param($order_stmt, 'i', $userID);
            mysqli_stmt_execute($order_stmt);
            $order_result = mysqli_stmt_get_result($order_stmt);
            
            if ($order_row = mysqli_fetch_assoc($order_result)) {
                $orderID = $order_row['orderID'];
            } else {
                // Create new pending order
                $order_date = date('Y-m-d H:i:s');
                $create_order_query = "INSERT INTO orders (userID, orderDate, status, remarks) VALUES (?, ?, 'Pending', 'In Progress')";
                $create_order_stmt = mysqli_prepare($con, $create_order_query);
                mysqli_stmt_bind_param($create_order_stmt, 'is', $userID, $order_date);
                $create_result = mysqli_stmt_execute($create_order_stmt);
                if ($create_result) {
                    $orderID = mysqli_insert_id($con);
                } else {
                    // Handle error
                    error_log("Failed to create order for userID: $userID");
                    header('Location: ' . $_SERVER['PHP_SELF'] . '?error=order_creation');
                    exit();
                }
            }
            
            // Check if item already exists in cart
            $check_query = "SELECT * FROM order_items WHERE equipmentID = ? AND orderID = ?";
            $check_stmt = mysqli_prepare($con, $check_query);
            mysqli_stmt_bind_param($check_stmt, 'ii', $equipmentID, $orderID);
            mysqli_stmt_execute($check_stmt);
            $check_result = mysqli_stmt_get_result($check_stmt);
            
            if (mysqli_num_rows($check_result) > 0) {
                // Update quantity
                $update_query = "UPDATE order_items SET quantity = quantity + 1, totalPrice = (quantity + 1) * (SELECT price FROM equipment WHERE equipmentID = ?) WHERE equipmentID = ? AND orderID = ?";
                $update_stmt = mysqli_prepare($con, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'iii', $equipmentID, $equipmentID, $orderID);
                $update_result = mysqli_stmt_execute($update_stmt);
                if (!$update_result) {
                    error_log("Failed to update item quantity: orderID=$orderID, equipmentID=$equipmentID");
                }
            } else {
                // Add new item
                $insert_query = "INSERT INTO order_items (orderID, equipmentID, quantity, totalPrice) 
                               SELECT ?, ?, 1, price 
                               FROM equipment WHERE equipmentID = ?";
                $insert_stmt = mysqli_prepare($con, $insert_query);
                mysqli_stmt_bind_param($insert_stmt, 'iii', $orderID, $equipmentID, $equipmentID);
                $insert_result = mysqli_stmt_execute($insert_stmt);
                if (!$insert_result) {
                    error_log("Failed to add item to cart: orderID=$orderID, equipmentID=$equipmentID");
                }
            }
        } elseif ($action === 'remove' && $userID) {
            // Get order ID
            $order_query = "SELECT orderID FROM orders WHERE userID = ? AND status = 'Pending' AND remarks = 'In Progress' LIMIT 1";
            $order_stmt = mysqli_prepare($con, $order_query);
            mysqli_stmt_bind_param($order_stmt, 'i', $userID);
            mysqli_stmt_execute($order_stmt);
            $order_result = mysqli_stmt_get_result($order_stmt);
            
            if ($order_row = mysqli_fetch_assoc($order_result)) {
                $orderID = $order_row['orderID'];
                
                // Check if item exists and has quantity > 1
                $check_query = "SELECT quantity FROM order_items WHERE equipmentID = ? AND orderID = ?";
                $check_stmt = mysqli_prepare($con, $check_query);
                mysqli_stmt_bind_param($check_stmt, 'ii', $equipmentID, $orderID);
                mysqli_stmt_execute($check_stmt);
                $check_result = mysqli_stmt_get_result($check_stmt);
                
                if (mysqli_num_rows($check_result) > 0) {
                    $item = mysqli_fetch_assoc($check_result);
                    if ($item['quantity'] > 1) {
                        // Decrease quantity
                        $update_query = "UPDATE order_items SET quantity = quantity - 1, totalPrice = (quantity - 1) * (SELECT price FROM equipment WHERE equipmentID = ?) WHERE equipmentID = ? AND orderID = ?";
                        $update_stmt = mysqli_prepare($con, $update_query);
                        mysqli_stmt_bind_param($update_stmt, 'iii', $equipmentID, $equipmentID, $orderID);
                        mysqli_stmt_execute($update_stmt);
                    } else {
                        // Remove item completely
                        $delete_query = "DELETE FROM order_items WHERE equipmentID = ? AND orderID = ?";
                        $delete_stmt = mysqli_prepare($con, $delete_query);
                        mysqli_stmt_bind_param($delete_stmt, 'ii', $equipmentID, $orderID);
                        mysqli_stmt_execute($delete_stmt);
                    }
                }
            }
        }
        
        // Redirect back to prevent form resubmission
        if (isset($_POST['action']) && $_POST['action'] === 'add') {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING'] . '&added=1');
        } else {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $_SERVER['QUERY_STRING']);
        }
        exit();
    }
}

// Get cart count for display
$cart_count = 0;
if (isset($_SESSION['email'])) {
    $user_query = "SELECT userID FROM users WHERE email = ?";
    $user_stmt = mysqli_prepare($con, $user_query);
    mysqli_stmt_bind_param($user_stmt, 's', $_SESSION['email']);
    mysqli_stmt_execute($user_stmt);
    $user_result = mysqli_stmt_get_result($user_stmt);
    if ($user_row = mysqli_fetch_assoc($user_result)) {
        $userID = $user_row['userID'];
        
        $cart_count_query = "SELECT SUM(oi.quantity) as total 
                            FROM order_items oi 
                            JOIN orders o ON oi.orderID = o.orderID 
                            WHERE o.userID = ? AND o.status = 'Pending' AND o.remarks = 'In Progress'";
        $cart_count_stmt = mysqli_prepare($con, $cart_count_query);
        mysqli_stmt_bind_param($cart_count_stmt, 'i', $userID);
        mysqli_stmt_execute($cart_count_stmt);
        $cart_count_result = mysqli_stmt_get_result($cart_count_stmt);
        if ($cart_count_row = mysqli_fetch_assoc($cart_count_result)) {
            $cart_count = $cart_count_row['total'] ?: 0;
        }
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
        .cart-badge { position: absolute; top: -5px; right: -5px; background: #dc3545; color: white; border-radius: 50%; width: 20px; height: 20px; display: flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: 600; min-width: 20px; }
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
        .table-container { background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); overflow: hidden; margin-bottom: 2rem; }
        .product-table { width: 100%; border-collapse: collapse; }
        .product-table thead { background: #e8f4fd; color: #1e3c72; }
        .product-table th { padding: 1rem; text-align: left; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .product-table td { padding: 1rem; border-bottom: 1px solid #e8f4fd; font-size: 0.95rem; }
        .product-table tbody tr:hover { background: #f8fafc; transition: background 0.3s ease; }
        .product-table tbody tr:nth-child(even) { background: #fafbfc; }
        .product-number { font-weight: 600; color: #1e3c72; }
        .product-id { font-weight: 600; color: #1e3c72; font-family: monospace; }
        .product-name { font-weight: 600; color: #333; }
        .product-type { color: #666; }
        .product-price { font-weight: 600; color: #28a745; }
        .cart-controls { display: flex; align-items: center; gap: 0.5rem; }
        .btn-cart { width: 32px; height: 32px; border: none; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 0.8rem; transition: all 0.3s; display: flex; align-items: center; justify-content: center; }
        .btn-add { background: #28a745; color: white; }
        .btn-add:hover { background: #218838; transform: translateY(-1px); }
        .btn-remove { background: #dc3545; color: white; }
        .btn-remove:hover { background: #c82333; transform: translateY(-1px); }
        .quantity-display { font-weight: 600; color: #1e3c72; min-width: 30px; text-align: center; }
        .no-data { text-align: center; padding: 3rem; color: #666; font-style: italic; }
        .no-data i { font-size: 3rem; color: #ddd; margin-bottom: 1rem; }
        .security-notice { background: #e8f4fd; border: 1px solid #b3d9f2; border-radius: 4px; padding: 0.75rem; margin-top: 1rem; font-size: 0.8rem; color: #1e3c72; text-align: center; }
        @media (max-width: 768px) { .nav-container { flex-direction: column; gap: 1rem; } .main-content { padding: 0 1rem; } .page-title { font-size: 1.5rem; } .controls-row { flex-direction: column; align-items: stretch; } .product-table th, .product-table td { padding: 0.75rem 0.5rem; font-size: 0.85rem; } .cart-controls { flex-direction: column; } }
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
                <a href="cart2.php" >Troli</a>
                <a href="orderHistory2.php">Senarai Pesanan</a>
                <a href="traceOrder2.php">Jejak Pesanan</a>
            </div>
            
            <div class="nav-icons">
                <div class="nav-icon" id="cart-icon" onclick="window.location.href='cart2.php'">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cart_count > 0): ?>
                    <span class="cart-badge" id="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </div>
                <div class="nav-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <?php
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

        <?php if (isset($_GET['added']) && $_GET['added'] == '1'): ?>
            <div style="background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; text-align: center;">
                <i class="fas fa-check-circle"></i>
                Produk berjaya ditambah ke troli!
            </div>
        <?php endif; ?>

        <div class="controls-section">
            <div class="controls-row">
                <div class="search-control">
                    <span class="search-label">Cari</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="text" name="search" class="search-input" placeholder="Cari nama produk atau jenis..." value="<?php echo htmlspecialchars($search); ?>">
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
            </div>
        </div>

        <div class="table-container">
            <table class="product-table">
                <thead>
                    <tr>
                        <th width="8%">Bil.</th>
                        <th width="10%">ID Produk</th>
                        <th width="25%">Nama Produk</th>
                        <th width="20%">Jenis Produk</th>
                        <th width="15%">Harga (RM)</th>
                        <th width="22%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    $displayed = 0;
                    if ($dataA && $totalProducts > 0) {
                        while (($infoA = mysqli_fetch_array($dataA)) && $displayed < $display_limit) {

                            // Get current quantity in cart for this item
                            $cart_quantity = 0;
                            if (isset($_SESSION['email'])) {
                                $user_query = "SELECT userID FROM users WHERE email = ?";
                                $user_stmt = mysqli_prepare($con, $user_query);
                                mysqli_stmt_bind_param($user_stmt, 's', $_SESSION['email']);
                                mysqli_stmt_execute($user_stmt);
                                $user_result = mysqli_stmt_get_result($user_stmt);
                                if ($user_row = mysqli_fetch_assoc($user_result)) {
                                    $userID = $user_row['userID'];
                                    
                                    // Get quantity from pending order for this user
                                    $cart_check_query = "SELECT oi.quantity FROM order_items oi 
                                                        JOIN orders o ON oi.orderID = o.orderID 
                                                        WHERE oi.equipmentID = ? AND o.userID = ? AND o.status = 'Pending' AND o.remarks = 'In Progress'";
                                    $cart_check_stmt = mysqli_prepare($con, $cart_check_query);
                                    mysqli_stmt_bind_param($cart_check_stmt, 'ii', $infoA['equipmentID'], $userID);
                                    mysqli_stmt_execute($cart_check_stmt);
                                    $cart_check_result = mysqli_stmt_get_result($cart_check_stmt);
                                    if ($cart_row = mysqli_fetch_assoc($cart_check_result)) {
                                        $cart_quantity = $cart_row['quantity'];
                                    }
                                }
                            }
                    ?>

                        <tr>
                            <td class="product-number"><?php echo $no; ?></td>
                            <td class="product-id"><?php echo $infoA['equipmentID']; ?></td>
                            <td class="product-name"><?php echo htmlspecialchars($infoA['equipmentName']); ?></td>
                            <td class="product-type"><?php echo htmlspecialchars($infoA['equipmentType'] ?: 'Tiada jenis'); ?></td>
                            <td class="product-price"><?php echo number_format($infoA['price'], 2); ?></td>
                            <td>
                                <div class="cart-controls">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="equipmentID" value="<?php echo $infoA['equipmentID']; ?>">
                                        <button type="submit" class="btn-cart btn-remove" title="Kurangkan kuantiti" <?php echo $cart_quantity <= 0 ? 'disabled' : ''; ?>>
                                            <i class="fas fa-minus"></i>
                                        </button>
                                    </form>
                                    
                                    <span class="quantity-display"><?php echo $cart_quantity; ?></span>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="equipmentID" value="<?php echo $infoA['equipmentID']; ?>">
                                        <button type="submit" class="btn-cart btn-add" title="Tambah kuantiti">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php 
                            $no++;
                            $displayed++;
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="6" class="no-data">
                                <i class="fas fa-box-open"></i>
                                <p>Tidak ada produk dijumpai</p>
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

    <script>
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
    </script>
</body>
</html>
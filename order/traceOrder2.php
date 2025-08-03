<?php
require('config.php');
session_start();

// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $orderID = $_POST['orderID'];

    $delete_items_query = "DELETE FROM order_items WHERE orderID = ?";
    $delete_items_stmt = mysqli_prepare($con, $delete_items_query);
    mysqli_stmt_bind_param($delete_items_stmt, 'i', $orderID);
    mysqli_stmt_execute($delete_items_stmt);

    $delete_order_query = "DELETE FROM orders WHERE orderID = ?";
    $delete_order_stmt = mysqli_prepare($con, $delete_order_query);
    mysqli_stmt_bind_param($delete_order_stmt, 'i', $orderID);
    mysqli_stmt_execute($delete_order_stmt);

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}



$search = $_GET['search'] ?? '';
$filter_remarks = $_GET['filter_remarks'] ?? '';
$filter_date = $_GET['filter_date'] ?? '';
$display_limit = isset($_GET['display_limit']) ? (int)$_GET['display_limit'] : 10;

$current_user_email = $_SESSION['email'] ?? '';
$current_user_id = null;
if (!empty($current_user_email)) {
    $user_query = "SELECT userID FROM users WHERE email = ?";
    $user_stmt = mysqli_prepare($con, $user_query);
    mysqli_stmt_bind_param($user_stmt, 's', $current_user_email);
    mysqli_stmt_execute($user_stmt);
    $user_result = mysqli_stmt_get_result($user_stmt);
    $current_user = mysqli_fetch_assoc($user_result);
    $current_user_id = $current_user['userID'] ?? null;
}

$where_clause = "WHERE o.userID = ? AND o.status = 'Approved'";
$params = [$current_user_id];
$types = "i";

if (!empty($search)) {
    $where_clause .= " AND (e.equipmentName LIKE ? OR o.remarks LIKE ? OR o.orderID LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

if (!empty($filter_remarks)) {
    $where_clause .= " AND o.remarks = ?";
    $params[] = $filter_remarks;
    $types .= "s";
}

if (!empty($filter_date)) {
    $where_clause .= " AND DATE(o.orderDate) = ?";
    $params[] = $filter_date;
    $types .= "s";
}

$query = "SELECT o.*, u.name as userName, 
          GROUP_CONCAT(CONCAT(e.equipmentName, ' (', oi.quantity, ')') SEPARATOR ', ') as items,
          SUM(oi.totalPrice) as totalAmount,
          COUNT(oi.itemID) as totalItems,
          DATE(o.orderDate) as orderDateOnly
          FROM orders o 
          LEFT JOIN users u ON o.userID = u.userID 
          LEFT JOIN order_items oi ON o.orderID = oi.orderID 
          LEFT JOIN equipment e ON oi.equipmentID = e.equipmentID 
          $where_clause 
          GROUP BY o.orderID 
          ORDER BY o.orderDate DESC";

$stmt = mysqli_prepare($con, $query);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $dataA = mysqli_stmt_get_result($stmt);
    $totalOrders = mysqli_num_rows($dataA);
} else {
    $dataA = false;
    $totalOrders = 0;
}

$order_remarks = [];
if ($current_user_id !== null) {
    $remarks_query = "SELECT DISTINCT remarks FROM orders WHERE userID = ? ORDER BY remarks";
    $remarks_stmt = mysqli_prepare($con, $remarks_query);
    mysqli_stmt_bind_param($remarks_stmt, 'i', $current_user_id);
    mysqli_stmt_execute($remarks_stmt);
    $remarks_result = mysqli_stmt_get_result($remarks_stmt);
    while ($row = mysqli_fetch_assoc($remarks_result)) {
        $order_remarks[] = $row['remarks'];
    }
}

// Get cart count for current user
$cart_count = 0;
if ($current_user_id !== null) {
    $cart_count_query = "SELECT SUM(oi.quantity) as total 
                        FROM order_items oi 
                        JOIN orders o ON oi.orderID = o.orderID 
                        WHERE o.userID = ? AND o.status = 'Pending' AND o.remarks = 'In Progress'";
    $cart_count_stmt = mysqli_prepare($con, $cart_count_query);
    mysqli_stmt_bind_param($cart_count_stmt, 'i', $current_user_id);
    mysqli_stmt_execute($cart_count_stmt);
    $cart_count_result = mysqli_stmt_get_result($cart_count_stmt);
    if ($cart_count_row = mysqli_fetch_assoc($cart_count_result)) {
        $cart_count = $cart_count_row['total'] ?: 0;
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jejak Pesanan - MRK Engineering</title>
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
        
        .btn-clear {
            background: #6c757d;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-clear:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }
        
        .table-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .order-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .order-table thead {
            background: #e8f4fd;
            color: #1e3c72;
        }
        
        .order-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .order-table td {
            padding: 1rem;
            border-bottom: 1px solid #e8f4fd;
            font-size: 0.95rem;
        }
        
        .order-table tbody tr:hover {
            background: #f8fafc;
            transition: background 0.3s ease;
        }
        
        .order-table tbody tr:nth-child(even) {
            background: #fafbfc;
        }
        
        .order-number {
            font-weight: 600;
            color: #1e3c72;
        }
        
        .order-id {
            font-weight: 600;
            color: #1e3c72;
            font-family: monospace;
        }
        
        .order-date {
            color: #666;
        }
        
    
        
        .order-remarks {
            font-weight: 600;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            text-transform: uppercase;
        }
        
        .remarks-progress {
            background: #cce5ff;
            color: #004085;
        }
        
        .remarks-delivered {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .order-amount {
            font-weight: 600;
            color: #28a745;
        }
        
        .order-items {
            color: #666;
            font-size: 0.9rem;
            max-width: 300px;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .btn-edit {
            background: #ffc107;
            color: #212529;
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
        
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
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
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e1e8f0;
        }
        
        .modal-title {
            font-size: 1.5rem;
            color: #1e3c72;
            font-weight: 700;
        }
        
        .close {
            color: #aaa;
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .close:hover {
            color: #1e3c72;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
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
            background: #f8fafc;
            transition: all 0.3s;
        }
        
        .form-input:focus, .form-select:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            background: white;
            outline: none;
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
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
            transform: translateY(-1px);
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
            transform: translateY(-1px);
        }
        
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
            
            .order-table th, .order-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
        
        /* Notification Styles */
        .notification-badge {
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
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            min-width: 300px;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: all 0.3s ease;
            z-index: 1000;
            margin-top: 0.5rem;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .notification-dropdown.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .notification-header {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            background: #f8f9fa;
            border-radius: 8px 8px 0 0;
        }
        
        .notification-header h4 {
            margin: 0;
            color: #333;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .notification-count {
            font-size: 0.8rem;
            color: #666;
            margin-top: 0.25rem;
            display: block;
        }
        
        .notification-item {
            padding: 1rem;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
        }
        
        .notification-item:last-child {
            border-bottom: none;
        }
        
        .notification-icon {
            color: #28a745;
            font-size: 1.2rem;
            margin-top: 0.1rem;
        }
        
        .notification-content {
            flex: 1;
        }
        
        .notification-title {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
            font-size: 0.9rem;
        }
        
        .notification-text {
            color: #666;
            font-size: 0.8rem;
            line-height: 1.4;
            margin-bottom: 0.5rem;
        }
        
        .notification-time {
            font-size: 0.7rem;
            color: #999;
        }
        
        .notification-footer {
            padding: 1rem;
            border-top: 1px solid #eee;
            background: #f8f9fa;
            border-radius: 0 0 8px 8px;
        }
        
        .view-all-link {
            color: #1e3c72;
            text-decoration: none;
            font-weight: 500;
            font-size: 0.9rem;
            display: block;
            text-align: center;
            padding: 0.5rem;
            border-radius: 4px;
            transition: background-color 0.3s;
        }
        
        .view-all-link:hover {
            background: #e8f4fd;
        }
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
                <a href="displayItem2.php">Senarai Produk</a>
                <a href="cart2.php">Troli</a>
                <a href="orderHistory2.php">Sejarah Pesanan</a>
                <a href="traceOrder2.php" class="active">Jejak Pesanan</a>
            </div>
            <div class="nav-icons">
                <div class="nav-icon" id="cart-icon" onclick="window.location.href='cart2.php'">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cart_count > 0): ?>
                    <span class="cart-badge" id="cart-count"><?php echo $cart_count; ?></span>
                    <?php endif; ?>
                </div>
                <div class="nav-icon" onclick="toggleNotificationDropdown()">
                    <i class="fas fa-bell"></i>
                    <?php
                    // Count orders with delivered remarks
                    $delivered_notification_count = 0;
                    if ($current_user_id !== null) {
                        $delivered_query = "SELECT COUNT(*) as count FROM orders WHERE userID = ? AND remarks = 'Delivered' AND orderDate >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                        $delivered_stmt = mysqli_prepare($con, $delivered_query);
                        mysqli_stmt_bind_param($delivered_stmt, 'i', $current_user_id);
                        mysqli_stmt_execute($delivered_stmt);
                        $delivered_result = mysqli_stmt_get_result($delivered_stmt);
                        if ($delivered_result) {
                            $delivered_row = mysqli_fetch_assoc($delivered_result);
                            $delivered_notification_count = $delivered_row['count'];
                        }
                    }
                    
                    // Check if user has viewed notifications (using session)
                    $notifications_viewed = isset($_SESSION['traceOrder_notifications_viewed']) ? $_SESSION['traceOrder_notifications_viewed'] : false;
                    $show_badge = $delivered_notification_count > 0 && !$notifications_viewed;
                    
                    if ($show_badge): ?>
                        <div class="notification-badge" id="notificationBadge"><?php echo $delivered_notification_count; ?></div>
                    <?php endif; ?>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>Notifikasi</h4>
                            <span class="notification-count"><?php echo $delivered_notification_count; ?> pesanan dihantar (7 hari lepas)</span>
                        </div>
                        <?php if ($delivered_notification_count > 0): ?>
                            <div class="notification-item">
                                <i class="fas fa-truck notification-icon" style="color: #17a2b8;"></i>
                                <div class="notification-content">
                                    <div class="notification-title">Pesanan Dihantar</div>
                                    <div class="notification-text"><?php echo $delivered_notification_count; ?> pesanan anda telah dihantar dalam 7 hari lepas.</div>
                                    <div class="notification-time">Baru sahaja</div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="notification-item">
                                <div class="notification-content">
                                    <div class="notification-text">Tiada notifikasi baru</div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="notification-footer">
                            <a href="traceOrder2.php" class="view-all-link" onclick="markNotificationsAsViewed()">Lihat Semua Pesanan</a>
                        </div>
                    </div>
                </div>
                <?php
                // Get user's name from database
                $user_name = 'PIC';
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
        
        <div class="page-header">
            <h1 class="page-title">Jejak Pesanan</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <div class="controls-section">
            <div class="controls-row">
                <div class="search-control">
                    <span class="search-label">Cari</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="text" name="search" class="search-input" placeholder="Cari ID Pesanan..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn-search">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
               
                <div class="filter-control">
                    <span class="filter-label">Catatan</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                        <input type="hidden" name="display_limit" value="<?php echo $display_limit; ?>">
                        <select name="filter_remarks" class="filter-select" onchange="this.form.submit()">
                            <option value="">Semua Catatan</option>
                            <?php foreach ($order_remarks as $remarks): ?>
                                <option value="<?php echo htmlspecialchars($remarks); ?>" <?php echo $filter_remarks === $remarks ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($remarks); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="filter-control">
                    <span class="filter-label">Tarikh</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_remarks" value="<?php echo htmlspecialchars($filter_remarks); ?>">
                        <input type="hidden" name="display_limit" value="<?php echo $display_limit; ?>">
                        <input type="date" name="filter_date" class="filter-select" value="<?php echo htmlspecialchars($filter_date); ?>" onchange="this.form.submit()">
                    </form>
                </div>
                <div class="display-control">
                    <span class="display-label">Paparan</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_remarks" value="<?php echo htmlspecialchars($filter_remarks); ?>">
                        <input type="hidden" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                        <select name="display_limit" class="display-select" onchange="this.form.submit()">
                            <option value="10" <?php echo $display_limit === 10 ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo $display_limit === 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $display_limit === 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $display_limit === 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </form>
                </div>
                <a href="traceOrder2.php" class="btn-clear">
                    <i class="fas fa-times"></i>
                    Padam Penapis
                </a>
            </div>
        </div>

        <div class="table-container">
            <table class="order-table">
                <thead>
                    <tr>
                        <th width="5%">Bil.</th>
                        <th width="10%">ID Pesanan</th>
                        <th width="15%">Item</th>
                        <th width="12%">Tarikh Pesanan</th>
                        <th width="12%">Tarikh Terima</th>
                        <th width="12%">Jumlah (RM)</th>
                        <th width="10%">Catatan</th>
                        <th width="10%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
<?php
$no = 1;
$displayed = 0;
if ($dataA && mysqli_num_rows($dataA) > 0) {
    while (($infoA = mysqli_fetch_assoc($dataA)) && $displayed < $display_limit) {
        $displayed++;
        ?>
        <tr>
            <td class="order-number"><?php echo $no++; ?></td>
            <td class="order-id">#<?php echo htmlspecialchars($infoA['orderID']); ?></td>
            <td class="order-items"><?php echo htmlspecialchars($infoA['items']); ?></td>
                                    <td class="order-date"><?php echo date('d/m/Y', strtotime($infoA['orderDateOnly'] . ' +8 hours')); ?></td>
            <td class="order-date">
                <?php
                if (strtolower($infoA['remarks']) !== 'delivered') {
                    echo "<span style='color:#dc3545;'>Sila tunggu pesanan dihantar</span>";
                } else {
                    echo $infoA['receiveDate'] ? date('d/m/Y', strtotime($infoA['receiveDate'])) : 'Belum ditetapkan';
                }
                ?>
            </td>
            <td class="order-amount">RM <?php echo number_format($infoA['totalAmount'], 2); ?></td>
            <td>
                <span class="order-remarks remarks-<?php echo strtolower($infoA['remarks']); ?>">
                    <?php echo htmlspecialchars($infoA['remarks']); ?>
                </span>
            </td>
            <td>
                <div class="action-buttons">
                                                <form method="POST" action="" style="display: inline;" onsubmit="return confirmDelete('Adakah anda pasti mahu memadamkan pesanan ini?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="orderID" value="<?php echo $infoA['orderID']; ?>">
                        <button type="submit" class="btn-action btn-delete" title="Padam Pesanan">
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
        <td colspan="8" class="no-data">
            <i class="fas fa-search"></i>
            <p>Tidak ada pesanan ditemui.</p>
        </td>
    </tr>
    <?php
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

        function toggleNotificationDropdown() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('show');
        }

        function markNotificationsAsViewed() {
            // Hide the notification badge
            const badge = document.getElementById('notificationBadge');
            if (badge) {
                badge.style.display = 'none';
            }
            
            // Send AJAX request to mark notifications as viewed
            fetch('mark_notifications_viewed.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'page=traceOrder'
            });
        }

        // Close dropdown when clicking outside
        window.onclick = function(event) {
            // Close user dropdown when clicking outside
            if (!event.target.matches('.user-dropdown') && !event.target.matches('.user-name')) {
                const dropdowns = document.getElementsByClassName('dropdown-menu');
                for (let dropdown of dropdowns) {
                    if (dropdown.classList.contains('show')) {
                        dropdown.classList.remove('show');
                    }
                }
            }
            
            // Close notification dropdown when clicking outside
            if (!event.target.matches('.nav-icon') && !event.target.matches('.fa-bell')) {
                const notificationDropdown = document.getElementById('notificationDropdown');
                if (notificationDropdown && notificationDropdown.classList.contains('show')) {
                    notificationDropdown.classList.remove('show');
                }
            }
        }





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
    </script>
</body>
</html>

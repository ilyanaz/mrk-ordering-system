<?php
require('config.php');
session_start();



$user_name = 'PIC'; // default
$current_user_id = null;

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
    
    // Get user ID for cart count
    $user_id_query = "SELECT userID FROM users WHERE email = ?";
    $user_id_stmt = mysqli_prepare($con, $user_id_query);
    mysqli_stmt_bind_param($user_id_stmt, 's', $email);
    mysqli_stmt_execute($user_id_stmt);
    $user_id_result = mysqli_stmt_get_result($user_id_stmt);
    if ($user_id_row = mysqli_fetch_assoc($user_id_result)) {
        $current_user_id = $user_id_row['userID'];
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

// Handle edit order action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_order') {
    $orderID = $_POST['orderID'];
    
    $items = $_POST['items'] ?? [];
    
    $success = true;
    
   
    
    // Update each item quantity
    foreach ($items as $itemID => $quantity) {
        if ($quantity > 0) {
            // Get the equipment price to recalculate totalPrice
            $price_query = "SELECT e.price FROM order_items oi 
                            JOIN equipment e ON oi.equipmentID = e.equipmentID 
                            WHERE oi.itemID = ?";
            $price_stmt = mysqli_prepare($con, $price_query);
            mysqli_stmt_bind_param($price_stmt, 'i', $itemID);
            mysqli_stmt_execute($price_stmt);
            $price_result = mysqli_stmt_get_result($price_stmt);
            $price_row = mysqli_fetch_assoc($price_result);
            $price = $price_row['price'];
            
            $new_total_price = $price * $quantity;
            
            $update_query = "UPDATE order_items SET quantity = ?, totalPrice = ? WHERE itemID = ?";
            $update_stmt = mysqli_prepare($con, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'idi', $quantity, $new_total_price, $itemID);
            $result = mysqli_stmt_execute($update_stmt);
            
            if (!$result) {
                $success = false;
            }
        } else {
            // Delete item if quantity is 0
            $delete_query = "DELETE FROM order_items WHERE itemID = ?";
            $delete_stmt = mysqli_prepare($con, $delete_query);
            mysqli_stmt_bind_param($delete_stmt, 'i', $itemID);
            $result = mysqli_stmt_execute($delete_stmt);
            
            if (!$result) {
                $success = false;
            }
        }
    }
    
    if ($success) {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=edit');
    } else {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?error=edit');
    }
    exit();
}

// Handle delete order item action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_item') {
    $itemID = $_POST['itemID'];
    
    $delete_query = "DELETE FROM order_items WHERE itemID = ?";
    $delete_stmt = mysqli_prepare($con, $delete_query);
    mysqli_stmt_bind_param($delete_stmt, 'i', $itemID);
    $result = mysqli_stmt_execute($delete_stmt);
    
    if ($result) {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=delete');
    } else {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?error=delete');
    }
    exit();
}

// Handle delete entire order action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_order') {
    $orderID = $_POST['orderID'];

    $delete_items_query = "DELETE FROM order_items WHERE orderID = ?";
    $delete_items_stmt = mysqli_prepare($con, $delete_items_query);
    mysqli_stmt_bind_param($delete_items_stmt, 'i', $orderID);
    mysqli_stmt_execute($delete_items_stmt);

    $delete_order_query = "DELETE FROM orders WHERE orderID = ?";
    $delete_order_stmt = mysqli_prepare($con, $delete_order_query);
    mysqli_stmt_bind_param($delete_order_stmt, 'i', $orderID);
    mysqli_stmt_execute($delete_order_stmt);

    header('Location: ' . $_SERVER['PHP_SELF'] . '?success=delete_order');
    exit();
}

$search = $_GET['search'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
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

$where_clause = "WHERE o.userID = ?";
$params = [$current_user_id];
$types = "i";

if (!empty($search)) {
    $where_clause .= " AND (e.equipmentName LIKE ? OR o.status LIKE ? OR o.orderDate LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sss";
}

if (!empty($filter_status)) {
    $where_clause .= " AND o.status = ?";
    $params[] = $filter_status;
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

// Pagination logic
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, $current_page); // Ensure page is at least 1

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT o.orderID) as total FROM orders o 
                LEFT JOIN users u ON o.userID = u.userID 
                LEFT JOIN order_items oi ON o.orderID = oi.orderID 
                LEFT JOIN equipment e ON oi.equipmentID = e.equipmentID 
                $where_clause";

$count_stmt = mysqli_prepare($con, $count_query);
if ($count_stmt) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $count_row = mysqli_fetch_assoc($count_result);
    $totalOrders = $count_row['total'];
} else {
    $totalOrders = 0;
}

$total_pages = ceil($totalOrders / $display_limit);
$offset = ($current_page - 1) * $display_limit;

// Add LIMIT and OFFSET to the main query
$query_with_limit = $query . " LIMIT $display_limit OFFSET $offset";

$stmt = mysqli_prepare($con, $query_with_limit);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $dataA = mysqli_stmt_get_result($stmt);
} else {
    $dataA = false;
}

$order_statuses = [];
if ($current_user_id !== null) {
    $status_query = "SELECT DISTINCT status FROM orders WHERE userID = ? ORDER BY status";
    $status_stmt = mysqli_prepare($con, $status_query);
    mysqli_stmt_bind_param($status_stmt, 'i', $current_user_id);
    mysqli_stmt_execute($status_stmt);
    $status_result = mysqli_stmt_get_result($status_stmt);
    while ($row = mysqli_fetch_assoc($status_result)) {
        $order_statuses[] = $row['status'];
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sejarah Pesanan - MRK Engineering</title>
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
        
        .order-status {
            font-weight: 600;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            text-transform: uppercase;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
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
        
        .order-quantity {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-edit-quantity {
            background: #ffc107;
            color: #212529;
            border: none;
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s;
        }
        
        .btn-edit-quantity:hover {
            background: #e0a800;
            transform: translateY(-1px);
        }
        
        .order-price {
            font-weight: 600;
            color: #666;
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
        
        /* Pagination */
        .pagination-info {
            text-align: center;
            margin: 1rem 0;
            color: #666;
            font-size: 0.9rem;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin: 2rem 0;
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            text-decoration: none;
            color: #666;
            font-weight: 600;
            transition: all 0.3s;
            background: white;
        }
        
        .page-link:hover {
            border-color: #1e3c72;
            color: #1e3c72;
            transform: translateY(-1px);
        }
        
        .page-link.active {
            background: #1e3c72;
            color: white;
            border-color: #1e3c72;
        }
        
        .page-ellipsis {
            padding: 0.5rem;
            color: #666;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 100000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 0;
            border-radius: 8px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
            animation: modalSlideIn 0.3s ease-out;
        }
        
        @keyframes modalSlideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-header {
            background: #e8f4fd;
            padding: 1.5rem;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid #e1e8f0;
        }
        
        .modal-title {
            color: #1e3c72;
            font-weight: 700;
            font-size: 1.2rem;
            margin: 0;
        }
        
        .close {
            color: #666;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            transition: color 0.3s;
        }
        
        .close:hover {
            color: #dc3545;
        }
        
        .modal form {
            padding: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: #1e3c72;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }
        
        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 0.9rem;
            background: #f8fafc;
            outline: none;
            transition: all 0.3s;
        }
        
        .form-input:focus, .form-select:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            background: white;
        }
        
        .readonly-input {
            background-color: #f8f9fa !important;
            color: #6c757d !important;
            cursor: not-allowed;
            border-color: #dee2e6 !important;
        }
        
        .readonly-input:focus {
            border-color: #dee2e6 !important;
            box-shadow: none !important;
            background-color: #f8f9fa !important;
        }
        
        .item-row {
            display: flex;
            gap: 1rem;
            align-items: flex-start;
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 4px;
            border: 1px solid #e1e8f0;
        }
        
        .item-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .item-name {
            font-weight: 600;
            color: #1e3c72;
            margin-bottom: 0.25rem;
        }
        
        .item-price {
            color: #666;
            font-size: 0.9rem;
        }
        
        .quantity-controls {
            display: flex;
            align-items: flex-end;
            gap: 0.5rem;
            flex-direction: column;
        }
        
        .quantity-input {
            width: 80px;
            padding: 0.5rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            text-align: center;
            font-weight: 600;
        }
        
        .btn-remove-item {
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 0.5rem;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s;
        }
        
        .btn-remove-item:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        
        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #e1e8f0;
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
                <a href="orderHistory2.php" class="active">Sejarah Pesanan</a>
                <a href="traceOrder2.php">Jejak Pesanan</a>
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
                    // Count orders that have been approved or rejected by supervisor
                    $status_notification_count = 0;
                    $approved_count = 0;
                    $rejected_count = 0;
                    if ($current_user_id !== null) {
                        // Get approved orders count (last 7 days instead of 24 hours for better visibility)
                        $approved_query = "SELECT COUNT(*) as count FROM orders WHERE userID = ? AND status = 'Approved' AND orderDate >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                        $approved_stmt = mysqli_prepare($con, $approved_query);
                        mysqli_stmt_bind_param($approved_stmt, 'i', $current_user_id);
                        mysqli_stmt_execute($approved_stmt);
                        $approved_result = mysqli_stmt_get_result($approved_stmt);
                        if ($approved_result) {
                            $approved_row = mysqli_fetch_assoc($approved_result);
                            $approved_count = $approved_row['count'];
                        }
                        
                        // Get rejected orders count (last 7 days instead of 24 hours for better visibility)
                        $rejected_query = "SELECT COUNT(*) as count FROM orders WHERE userID = ? AND status = 'Rejected' AND orderDate >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
                        $rejected_stmt = mysqli_prepare($con, $rejected_query);
                        mysqli_stmt_bind_param($rejected_stmt, 'i', $current_user_id);
                        mysqli_stmt_execute($rejected_stmt);
                        $rejected_result = mysqli_stmt_get_result($rejected_stmt);
                        if ($rejected_result) {
                            $rejected_row = mysqli_fetch_assoc($rejected_result);
                            $rejected_count = $rejected_row['count'];
                        }
                        
                        $status_notification_count = $approved_count + $rejected_count;
                    }
                    
                    // Check if user has viewed notifications (using session)
                    $notifications_viewed = isset($_SESSION['orderHistory_notifications_viewed']) ? $_SESSION['orderHistory_notifications_viewed'] : false;
                    $show_badge = $status_notification_count > 0 && !$notifications_viewed;
                    
                    if ($show_badge): ?>
                        <div class="notification-badge" id="notificationBadge"><?php echo $status_notification_count; ?></div>
                    <?php endif; ?>
                    <div class="notification-dropdown" id="notificationDropdown">
                        <div class="notification-header">
                            <h4>Notifikasi</h4>
                            <span class="notification-count"><?php echo $status_notification_count; ?> status dikemas kini (7 hari lepas)</span>
                        </div>
                        <?php if ($status_notification_count > 0): ?>
                            <?php if ($approved_count > 0): ?>
                            <div class="notification-item">
                                <i class="fas fa-check-circle notification-icon" style="color: #28a745;"></i>
                                <div class="notification-content">
                                    <div class="notification-title">Pesanan Diluluskan</div>
                                    <div class="notification-text"><?php echo $approved_count; ?> pesanan anda telah diluluskan oleh penyelia dalam 7 hari lepas.</div>
                                    <div class="notification-time">Baru sahaja</div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if ($rejected_count > 0): ?>
                            <div class="notification-item">
                                <i class="fas fa-times-circle notification-icon" style="color: #dc3545;"></i>
                                <div class="notification-content">
                                    <div class="notification-title">Pesanan Ditolak</div>
                                    <div class="notification-text"><?php echo $rejected_count; ?> pesanan anda telah ditolak oleh penyelia dalam 7 hari lepas.</div>
                                    <div class="notification-time">Baru sahaja</div>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="notification-item">
                                <div class="notification-content">
                                    <div class="notification-text">Tiada notifikasi baru</div>
                                </div>
                            </div>
                        <?php endif; ?>
                        <div class="notification-footer">
                            <a href="orderHistory2.php" class="view-all-link" onclick="markNotificationsAsViewed()">Lihat Semua Pesanan</a>
                        </div>
                    </div>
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
            <h1 class="page-title">Sejarah Pesanan</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <div class="controls-section">
            <div class="controls-row">
                <div class="search-control">
                    <span class="search-label">Cari</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="text" name="search" class="search-input" placeholder="Cari Nama Item..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn-search">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="filter-control">
                    <span class="filter-label">Status</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                        <input type="hidden" name="display_limit" value="<?php echo $display_limit; ?>">
                        <select name="filter_status" class="filter-select" onchange="this.form.submit()">
                            <option value="">Semua Status</option>
                            <?php foreach ($order_statuses as $status): ?>
                                <option value="<?php echo htmlspecialchars($status); ?>" <?php echo $filter_status === $status ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($status); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="filter-control">
                    <span class="filter-label">Tarikh</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($filter_status); ?>">
                        <input type="hidden" name="display_limit" value="<?php echo $display_limit; ?>">
                        <input type="date" name="filter_date" class="filter-select" value="<?php echo htmlspecialchars($filter_date); ?>" onchange="this.form.submit()">
                    </form>
                </div>
                <div class="display-control">
                    <span class="display-label">Paparan</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($filter_status); ?>">
                        <input type="hidden" name="filter_date" value="<?php echo htmlspecialchars($filter_date); ?>">
                        <select name="display_limit" class="display-select" onchange="this.form.submit()">
                            <option value="10" <?php echo $display_limit === 10 ? 'selected' : ''; ?>>10</option>
                            <option value="25" <?php echo $display_limit === 25 ? 'selected' : ''; ?>>25</option>
                            <option value="50" <?php echo $display_limit === 50 ? 'selected' : ''; ?>>50</option>
                            <option value="100" <?php echo $display_limit === 100 ? 'selected' : ''; ?>>100</option>
                        </select>
                    </form>
                </div>
                <a href="orderHistory2.php" class="btn-clear">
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
                        <th width="10%">Kuantiti</th>
                        <th width="12%">Harga Seunit (RM)</th>
                        <th width="12%">Jumlah (RM)</th>
                        <th width="12%">Tarikh Pesanan</th>
                        <th width="10%">Status</th>
                        <th width="16%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $no = ($current_page - 1) * $display_limit + 1;
                if ($dataA && mysqli_num_rows($dataA) > 0) {
                    while ($infoA = mysqli_fetch_assoc($dataA)) {
                        // Get individual order items for this order
                        $orderID = $infoA['orderID'];
                        $items_query = "SELECT oi.*, e.equipmentName, e.price as unitPrice 
                                       FROM order_items oi 
                                       JOIN equipment e ON oi.equipmentID = e.equipmentID 
                                       WHERE oi.orderID = ?";
                        $items_stmt = mysqli_prepare($con, $items_query);
                        mysqli_stmt_bind_param($items_stmt, 'i', $orderID);
                        mysqli_stmt_execute($items_stmt);
                        $items_result = mysqli_stmt_get_result($items_stmt);
                        
                        while ($item = mysqli_fetch_assoc($items_result)) {
                ?>
                    <tr>
                        <td class="order-number"><?php echo $no++; ?></td>
                        <td class="order-id">#<?php echo htmlspecialchars($orderID); ?></td>
                        <td class="order-items"><?php echo htmlspecialchars($item['equipmentName']); ?></td>
                        <td class="order-quantity"><?php echo htmlspecialchars($item['quantity']); ?></td>
                        <td class="order-price">RM <?php echo number_format($item['unitPrice'], 2); ?></td>
                        <td class="order-amount">RM <?php echo number_format($item['totalPrice'], 2); ?></td>
                                                    <td class="order-date"><?php echo date('d/m/Y', strtotime($infoA['orderDateOnly'] . ' +8 hours')); ?></td>
                        <td><span class="order-status status-<?php echo strtolower($infoA['status']); ?>"><?php echo htmlspecialchars($infoA['status']); ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <?php if ($infoA['status'] === 'Pending'): ?>
                                    <button class="btn-action btn-edit" onclick="openEditModal(<?php echo $orderID; ?>)">
                                        <i class="fas fa-edit"></i>
                                        Edit
                                    </button>
                                <?php endif; ?>
                                <form method="POST" action="" style="display: inline;" onsubmit="return confirmDelete('Adakah anda pasti mahu memadamkan pesanan ini?');">
                                    <input type="hidden" name="action" value="delete_order">
                                    <input type="hidden" name="orderID" value="<?php echo $infoA['orderID']; ?>">
                                    <button type="submit" class="btn-action btn-delete">
                                        <i class="fas fa-trash"></i>
                                        Padam
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php 
                        }
                    }
                } else { 
                ?>
                    <tr>
                        <td colspan="9" class="no-data">
                            <i class="fas fa-inbox"></i>
                            <p>Tiada sejarah pesanan ditemui.</p>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        
        <!-- Edit Modal -->
        <div id="editModal" class="modal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Edit Pesanan</h3>
                    <span class="close" onclick="closeEditModal()">&times;</span>
                </div>
                <div style="padding: 0 1.5rem; margin-bottom: 1rem;">
                    <p style="color: #666; font-size: 0.9rem; margin: 0;">
                        <i class="fas fa-info-circle"></i> 
                        Hanya kuantiti boleh diedit. Nama produk dan harga adalah tetap.
                    </p>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit_order">
                    <input type="hidden" name="orderID" id="editOrderID">
                    
                    
                    
                    <div id="orderItemsContainer">
                        <!-- Order items will be loaded here -->
                    </div>
                    
                    <div class="modal-actions">
                        <button type="button" class="btn-cancel" onclick="closeEditModal()">Batal</button>
                        <button type="submit" class="btn-save">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination-info">
            Menunjukkan <?php echo ($offset + 1); ?> - <?php echo min($offset + $display_limit, $totalOrders); ?> daripada <?php echo $totalOrders; ?> pesanan
        </div>
        <div class="pagination">
            <?php
            // Previous page
            if ($current_page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page - 1])); ?>" class="page-link">
                    <i class="fas fa-chevron-left"></i> Sebelum
                </a>
            <?php endif; ?>
            
            <?php
            // Page numbers
            $start_page = max(1, $current_page - 2);
            $end_page = min($total_pages, $current_page + 2);
            
            // First page
            if ($start_page > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>" class="page-link">1</a>
                <?php if ($start_page > 2): ?>
                    <span class="page-ellipsis">...</span>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php
            // Page numbers around current page
            for ($i = $start_page; $i <= $end_page; $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                   class="page-link <?php echo $i === $current_page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php
            // Last page
            if ($end_page < $total_pages): ?>
                <?php if ($end_page < $total_pages - 1): ?>
                    <span class="page-ellipsis">...</span>
                <?php endif; ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>" class="page-link">
                    <?php echo $total_pages; ?>
                </a>
            <?php endif; ?>
            
            <?php
            // Next page
            if ($current_page < $total_pages): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $current_page + 1])); ?>" class="page-link">
                    Seterus <i class="fas fa-chevron-right"></i>
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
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
                body: 'page=orderHistory'
            });
        }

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

        function openEditModal(orderID) {
            console.log('Opening edit modal for orderID:', orderID);
            
            // Check if modal element exists
            const modal = document.getElementById('editModal');
            if (!modal) {
                console.error('Modal element not found');
                showPopup('error', 'Modal tidak ditemui. Sila muat semula halaman.');
                return;
            }
            
            // Test modal display first
            modal.style.display = 'block';
            console.log('Modal display test - should be visible now');
            
            // Set a simple test content
            const container = document.getElementById('orderItemsContainer');
            if (container) {
                container.innerHTML = '<p style="color: #666; text-align: center; padding: 1rem;">Memuatkan item pesanan...</p>';
            }
            
            // Set the order ID
            const orderIDInput = document.getElementById('editOrderID');
            if (orderIDInput) {
                orderIDInput.value = orderID;
            }
            
            // Load order items via AJAX
            fetch('get_order_items.php?orderID=' + orderID)
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Loaded data:', data);
                    
                    // Set the status dropdown
                    const statusSelect = document.getElementById('editStatus');
                    if (statusSelect && data.status) {
                        statusSelect.value = data.status;
                    }
                    
                    // Load items into container
                    const container = document.getElementById('orderItemsContainer');
                    if (container) {
                        container.innerHTML = '';
                        
                        if (data.items && data.items.length > 0) {
                            data.items.forEach(item => {
                                const itemRow = document.createElement('div');
                                itemRow.className = 'item-row';
                                itemRow.innerHTML = `
                                    <div class="item-info">
                                        <div class="item-name">
                                            <label class="form-label">Nama Produk:</label>
                                            <input type="text" value="${item.equipmentName}" readonly class="form-input readonly-input">
                                        </div>
                                        <div class="item-price">
                                            <label class="form-label">Harga Seunit:</label>
                                            <input type="text" value="RM ${parseFloat(item.unitPrice).toFixed(2)}" readonly class="form-input readonly-input">
                                        </div>
                                    </div>
                                    <div class="quantity-controls">
                                        <label class="form-label">Kuantiti:</label>
                                        <input type="number" name="items[${item.itemID}]" value="${item.quantity}" 
                                               min="0" class="quantity-input" required>
                                        <button type="button" class="btn-remove-item" onclick="removeItem(this)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                `;
                                container.appendChild(itemRow);
                            });
                        } else {
                            container.innerHTML = '<p style="color: #666; text-align: center; padding: 1rem;">Tiada item ditemui untuk pesanan ini.</p>';
                        }
                    }
                    
                    // Show the modal
                    modal.style.display = 'block';
                    console.log('Modal displayed successfully');
                })
                .catch(error => {
                    console.error('Error loading order items:', error);
                    showPopup('error', 'Gagal memuatkan item pesanan. Sila cuba lagi.');
                });
        }
        
        function closeEditModal() {
            const modal = document.getElementById('editModal');
            if (modal) {
                modal.style.display = 'none';
                console.log('Modal closed');
            }
        }
        

        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeEditModal();
            }
        }
        
        function removeItem(button) {
            const itemRow = button.closest('.item-row');
            const quantityInput = itemRow.querySelector('input[type="number"]');
            quantityInput.value = '0';
            itemRow.style.display = 'none';
        }

        // Custom Popup functionality
        <?php if (isset($_GET['success']) || isset($_GET['error'])): ?>
        window.onload = function() {
            <?php if (isset($_GET['success'])): ?>
            <?php
            $message = '';
            switch ($_GET['success']) {
                case 'edit': $message = 'Item berjaya dikemaskini!'; break;
                case 'delete': $message = 'Item berjaya dipadamkan!'; break;
                case 'delete_order': $message = 'Pesanan berjaya dipadamkan!'; break;
            }
            ?>
            showPopup('success', '<?php echo $message; ?>');
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
            <?php
            $message = '';
            switch ($_GET['error']) {
                case 'edit': $message = 'Gagal mengemaskini item. Sila cuba lagi.'; break;
                case 'delete': $message = 'Gagal memadamkan item. Sila cuba lagi.'; break;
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
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>

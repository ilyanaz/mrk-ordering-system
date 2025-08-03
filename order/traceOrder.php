<?php
require('config.php');
session_start();

// Check if user is logged in and is a supervisor
if (!isset($_SESSION['email']) || $_SESSION['role'] !== 'supervisor') {
    header("Location: login.php");
    exit();
}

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

// Handle download requests
if (isset($_GET['download'])) {
    $download_type = $_GET['download'];
    $search = $_GET['search'] ?? '';
    $filter_remarks = $_GET['filter_remarks'] ?? '';
    $filter_date = $_GET['filter_date'] ?? '';
    
    // Build the same query as the main page
    $where_clause = "WHERE o.status = 'Approved'";
    $params = [];
    $types = "";

    if (!empty($search)) {
        $where_clause .= " AND (e.equipmentName LIKE ? OR o.remarks LIKE ? OR o.orderID LIKE ? OR u.name LIKE ? OR u.subCompany LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= "sssss";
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

    $query = "SELECT o.*, u.name as userName, u.subCompany as userCompany, 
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
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($download_type === 'pdf') {
            downloadAsPDF($result, 'Trace_Order_Report');
        } elseif ($download_type === 'excel') {
            downloadAsExcel($result, 'Trace_Order_Report');
        }
    }
    exit();
}

function downloadAsPDF($result, $filename) {
    require_once('tcpdf/tcpdf.php');
    
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('MRK Engineering');
    $pdf->SetAuthor('MRK Engineering');
    $pdf->SetTitle('Trace Order Report');
    $pdf->SetSubject('Trace Order Report');
    
    $pdf->SetHeaderData('', 0, 'MRK Engineering - Trace Order Report', date('Y-m-d H:i:s'));
    $pdf->setHeaderFont(Array('helvetica', '', 12));
    $pdf->setFooterFont(Array('helvetica', '', 8));
    $pdf->SetDefaultMonospacedFont('courier');
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetHeaderMargin(5);
    $pdf->SetFooterMargin(10);
    $pdf->SetAutoPageBreak(TRUE, 25);
    $pdf->setImageScale(1.25);
    $pdf->SetFont('helvetica', '', 10);
    
    $pdf->AddPage();
    
    // Table header
    $html = '<table border="1" cellpadding="5" cellspacing="0">
                <tr style="background-color: #e8f4fd; font-weight: bold;">
                    <th>Bil.</th>
                    <th>ID Pesanan</th>
                    <th>Syarikat</th>
                    <th>Item</th>
                    <th>Tarikh Pesanan</th>
                    <th>Tarikh Terima</th>
                    <th>Jumlah (RM)</th>
                    <th>Remarks</th>
                </tr>';
    
    $no = 1;
    while ($row = mysqli_fetch_assoc($result)) {
        $receive_date_display = '';
        if (strtolower($row['remarks']) !== 'delivered') {
            $receive_date_display = 'Sila tunggu pesanan dihantar';
        } else {
            $receive_date_display = $row['receiveDate'] ? date('d/m/Y', strtotime($row['receiveDate'])) : 'Belum ditetapkan';
        }
        
        $html .= '<tr>
                    <td>' . $no++ . '</td>
                    <td>#' . $row['orderID'] . '</td>
                    <td>' . htmlspecialchars($row['userCompany'] ?: $row['userName']) . '</td>
                    <td>' . htmlspecialchars($row['items']) . '</td>
                    <td>' . date('d/m/Y', strtotime($row['orderDateOnly'] . ' +8 hours')) . '</td>
                    <td>' . $receive_date_display . '</td>
                    <td>RM ' . number_format($row['totalAmount'], 2) . '</td>
                    <td>' . htmlspecialchars($row['remarks']) . '</td>
                  </tr>';
    }
    
    $html .= '</table>';
    $pdf->writeHTML($html, true, false, true, false, '');
    
    $pdf->Output($filename . '_' . date('Y-m-d') . '.pdf', 'D');
}

function downloadAsExcel($result, $filename) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');
    
    echo '<table border="1">
            <tr style="background-color: #e8f4fd; font-weight: bold;">
                <th>Bil.</th>
                <th>ID Pesanan</th>
                <th>Syarikat</th>
                <th>Item</th>
                <th>Tarikh Pesanan</th>
                <th>Tarikh Terima</th>
                <th>Jumlah (RM)</th>
                <th>Remarks</th>
            </tr>';
    
    $no = 1;
    while ($row = mysqli_fetch_assoc($result)) {
        $receive_date_display = '';
        if (strtolower($row['remarks']) !== 'delivered') {
            $receive_date_display = 'Sila tunggu pesanan dihantar';
        } else {
            $receive_date_display = $row['receiveDate'] ? date('d/m/Y', strtotime($row['receiveDate'])) : 'Belum ditetapkan';
        }
        
        echo '<tr>
                <td>' . $no++ . '</td>
                <td>#' . $row['orderID'] . '</td>
                <td>' . htmlspecialchars($row['userCompany'] ?: $row['userName']) . '</td>
                <td>' . htmlspecialchars($row['items']) . '</td>
                <td>' . date('d/m/Y', strtotime($row['orderDateOnly'] . ' +8 hours')) . '</td>
                <td>' . $receive_date_display . '</td>
                <td>RM ' . number_format($row['totalAmount'], 2) . '</td>
                <td>' . htmlspecialchars($row['remarks']) . '</td>
              </tr>';
    }
    
    echo '</table>';
}

// Handle edit remarks action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_remarks') {
    $orderID = $_POST['orderID'];
    $new_remarks = $_POST['remarks'];
    $receive_date = $_POST['receive_date'];

    $update_query = "UPDATE orders SET remarks = ?, receiveDate = ? WHERE orderID = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'ssi', $new_remarks, $receive_date, $orderID);
    $result = mysqli_stmt_execute($update_stmt);

    if ($result) {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=edit');
    } else {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?error=edit');
    }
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

// For supervisor: show all approved orders
$where_clause = "WHERE o.status = 'Approved'";
$params = [];
$types = "";

if (!empty($search)) {
    $where_clause .= " AND (e.equipmentName LIKE ? OR o.remarks LIKE ? OR o.orderID LIKE ? OR u.name LIKE ? OR u.subCompany LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "sssss";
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

$query = "SELECT o.*, u.name as userName, u.subCompany as userCompany, 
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
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $dataA = mysqli_stmt_get_result($stmt);
    $totalOrders = mysqli_num_rows($dataA);
} else {
    $dataA = false;
    $totalOrders = 0;
}

$order_remarks = [];
// Get all unique remarks for supervisors
$remarks_query = "SELECT DISTINCT remarks FROM orders WHERE status = 'Approved' ORDER BY remarks";
$remarks_result = mysqli_query($con, $remarks_query);
if ($remarks_result) {
    while ($row = mysqli_fetch_assoc($remarks_result)) {
        $order_remarks[] = $row['remarks'];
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
             border-bottom: 1px solid #e1e8f0;
             display: flex;
             justify-content: space-between;
             align-items: center;
         }
         
         .notification-header h4 {
             margin: 0;
             color: #1e3c72;
             font-size: 1rem;
             font-weight: 600;
         }
         
         .notification-count {
             background: #dc3545;
             color: white;
             padding: 0.25rem 0.5rem;
             border-radius: 12px;
             font-size: 0.7rem;
             font-weight: 600;
         }
         
         .notification-item {
             padding: 1rem;
             border-bottom: 1px solid #f0f0f0;
             display: flex;
             align-items: flex-start;
             gap: 0.75rem;
             transition: background 0.3s;
         }
         
         .notification-item:hover {
             background: #f8fafc;
         }
         
         .notification-icon {
             color: #ffc107;
             font-size: 1.2rem;
             margin-top: 0.1rem;
         }
         
         .notification-content {
             flex: 1;
         }
         
         .notification-title {
             font-weight: 600;
             color: #1e3c72;
             font-size: 0.9rem;
             margin-bottom: 0.25rem;
         }
         
         .notification-text {
             color: #666;
             font-size: 0.85rem;
             line-height: 1.4;
             margin-bottom: 0.5rem;
         }
         
         .notification-time {
             color: #999;
             font-size: 0.75rem;
         }
         
         .notification-footer {
             padding: 1rem;
             border-top: 1px solid #e1e8f0;
             text-align: center;
         }
         
         .view-all-link {
             color: #1e3c72;
             text-decoration: none;
             font-weight: 600;
             font-size: 0.9rem;
             transition: color 0.3s;
         }
         
         .view-all-link:hover {
             color: #2a5298;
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
        
        .export-controls {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .export-label {
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
        }
        
        .export-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-export {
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
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-pdf {
            background: #dc3545;
            color: white;
        }
        
        .btn-pdf:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        
        .btn-excel {
            background: #28a745;
            color: white;
        }
        
        .btn-excel:hover {
            background: #218838;
            transform: translateY(-1px);
        }
        
        .btn-print {
            background: #17a2b8;
            color: white;
        }
        
        .btn-print:hover {
            background: #138496;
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
        
        .popup {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            color: white;
            font-weight: 600;
            z-index: 2000;
            animation: slideIn 0.5s ease-out;
        }
        
        .popup.success {
            background: #28a745;
        }
        
        .popup.error {
            background: #dc3545;
        }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        /* Pagination Styles */
        .pagination-info {
            text-align: center;
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .page-link {
            padding: 0.5rem 1rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            text-decoration: none;
            color: #666;
            font-weight: 500;
            transition: all 0.3s;
            background: white;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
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
        
        @media print {
            .navbar, .controls-section, .action-buttons, .export-controls {
                display: none !important;
            }
            
            .main-content {
                margin: 0;
                padding: 0;
            }
            
            .page-header {
                margin-bottom: 1rem;
                padding: 1rem;
            }
            
            .table-container {
                box-shadow: none;
                border: 1px solid #ccc;
            }
            
            .order-table th {
                background: #f0f0f0 !important;
                color: #000 !important;
            }
            
            body {
                background: white !important;
                color: black !important;
            }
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
                <a href="sv_dashboard.php">Dashboard</a>
                <a href="displayItem.php">Senarai Produk</a>
                <a href="orderHistory.php">Sejarah Pesanan</a>
                <a href="traceOrder.php" class="active">Jejak Pesanan</a>
            </div>
            <div class="nav-icons">
                                 <div class="nav-icon" onclick="toggleNotificationDropdown()">
                     <i class="fas fa-bell"></i>
                     <?php
                     // Count pending orders for notification badge
                     $pending_count = 0;
                     $pending_query = "SELECT COUNT(*) as count FROM orders WHERE status = 'Pending'";
                     $pending_result = mysqli_query($con, $pending_query);
                     if ($pending_result) {
                         $pending_row = mysqli_fetch_assoc($pending_result);
                         $pending_count = $pending_row['count'];
                     }
                     if ($pending_count > 0): ?>
                         <div class="notification-badge"><?php echo $pending_count; ?></div>
                     <?php endif; ?>
                     <div class="notification-dropdown" id="notificationDropdown">
                         <div class="notification-header">
                             <h4>Notifikasi</h4>
                             <span class="notification-count"><?php echo $pending_count; ?> pesanan pending</span>
                         </div>
                         <?php if ($pending_count > 0): ?>
                             <div class="notification-item">
                                 <i class="fas fa-clock notification-icon"></i>
                                 <div class="notification-content">
                                     <div class="notification-title">Pesanan Baru</div>
                                     <div class="notification-text">Anda mempunyai <?php echo $pending_count; ?> pesanan pending yang memerlukan kelulusan.</div>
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
                             <a href="orderHistory.php" class="view-all-link">Lihat Semua Pesanan</a>
                         </div>
                     </div>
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
        <!-- Popup Messages -->
        <?php
        if (isset($_GET['success'])) {
            $message = '';
            switch ($_GET['success']) {
                case 'edit': $message = '✓ Pesanan berjaya dikemaskini!'; break;
            }
            if ($message) { echo '<div id="successPopup" class="popup success">' . $message . '</div>'; }
        }
        if (isset($_GET['error'])) {
            $message = '';
            switch ($_GET['error']) {
                case 'edit': $message = '✗ Gagal mengemaskini pesanan. Sila cuba lagi.'; break;
            }
            if ($message) { echo '<div id="errorPopup" class="popup error">' . $message . '</div>'; }
        }
        ?>
        
        <div class="page-header">
            <h1 class="page-title">Jejak Pesanan</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

                 <div class="controls-section">
             <div class="controls-row">
                 <div class="search-control">
                     <span class="search-label">Cari</span>
                     <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                         <input type="text" name="search" class="search-input" placeholder="Cari ID pesanan, item, atau syarikat..." value="<?php echo htmlspecialchars($search); ?>">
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
                         <input type="date" name="filter_date" class="search-input" value="<?php echo htmlspecialchars($filter_date); ?>" onchange="this.form.submit()">
                     </form>
                 </div>
                 <div class="filter-control">
                     <a href="traceOrder.php" class="btn-search" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem;">
                         <i class="fas fa-times"></i>
                         Clear Filter
                     </a>
                 </div>
             </div>
             <div class="controls-row">
                 <div class="export-controls">
                     <span class="export-label">Export & Print</span>
                     <div class="export-buttons">
                         <a href="?<?php echo http_build_query(array_merge($_GET, ['download' => 'pdf'])); ?>" class="btn-export btn-pdf" title="Download as PDF">
                             <i class="fas fa-file-pdf"></i>
                             PDF
                         </a>
                         <a href="?<?php echo http_build_query(array_merge($_GET, ['download' => 'excel'])); ?>" class="btn-export btn-excel" title="Download as Excel">
                             <i class="fas fa-file-excel"></i>
                             Excel
                         </a>
                         <button type="button" class="btn-export btn-print" onclick="window.print()" title="Print Report">
                             <i class="fas fa-print"></i>
                             Print
                         </button>
                     </div>
                 </div>
             </div>
         </div>

        <div class="table-container">
            <table class="order-table">
                <thead>
                    <tr>
                        <th width="5%">Bil.</th>
                        <th width="10%">ID Pesanan</th>
                        <th width="15%">Syarikat</th>
                        <th width="15%">Item</th>
                        <th width="12%">Tarikh Pesanan</th>
                        <th width="12%">Tarikh Terima</th>
                        <th width="12%">Jumlah (RM)</th>
                        <th width="10%">Remarks</th>
                        <th width="10%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
<?php
$no = 1; // For row numbering
if ($dataA && mysqli_num_rows($dataA) > 0) {
    while ($infoA = mysqli_fetch_assoc($dataA)) {
        ?>
        <tr>
            <td class="order-number"><?php echo $no++; ?></td>
            <td class="order-id">#<?php echo htmlspecialchars($infoA['orderID']); ?></td>
            <td class="order-user"><?php echo htmlspecialchars($infoA['userCompany'] ?: $infoA['userName']); ?></td>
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
                    <button class="btn-action btn-edit" onclick="openEditModal(<?php echo $infoA['orderID']; ?>, '<?php echo htmlspecialchars($infoA['remarks']); ?>', '<?php echo htmlspecialchars($infoA['receiveDate']); ?>')" title="Edit Pesanan">
                        <i class="fas fa-edit"></i>
                        Edit
                    </button>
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
        <td colspan="9" class="no-data">
            <i class="fas fa-search"></i>
            <p>Tidak ada pesanan approved ditemui.</p>
        </td>
    </tr>
    <?php
}
?>
</tbody>

            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Pesanan</h3>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="edit_remarks">
                <input type="hidden" name="orderID" id="editOrderID">
                
                <div class="form-group">
                    <label class="form-label">Status Pesanan</label>
                    <select name="remarks" id="editRemarks" class="form-select" required>
                        <option value="progress">Progress</option>
                        <option value="delivered">Delivered</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tarikh Terima</label>
                    <input type="date" name="receive_date" id="editReceiveDate" class="form-input">
                    <small style="color: #666; font-size: 0.8rem;">Biarkan kosong jika belum diterima</small>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Batal</button>
                    <button type="submit" class="btn-save">Simpan</button>
                </div>
            </form>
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
             
             // Close notification dropdown when clicking outside
             if (!event.target.matches('.nav-icon') && !event.target.matches('.fa-bell')) {
                 const notificationDropdown = document.getElementById('notificationDropdown');
                 if (notificationDropdown && notificationDropdown.classList.contains('show')) {
                     notificationDropdown.classList.remove('show');
                 }
             }
         }

        function openEditModal(orderID, remarks, receiveDate) {
            document.getElementById('editOrderID').value = orderID;
            document.getElementById('editRemarks').value = remarks;
            document.getElementById('editReceiveDate').value = receiveDate;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editModal');
            if (event.target === modal) {
                closeEditModal();
            }
        }

        // Auto-hide popup messages
        window.onload = function() {
            const successPopup = document.getElementById('successPopup');
            const errorPopup = document.getElementById('errorPopup');
            if (successPopup) { setTimeout(function() { successPopup.style.display = 'none'; }, 3000); }
            if (errorPopup) { setTimeout(function() { errorPopup.style.display = 'none'; }, 5000); }
        }
        
        // Custom confirmation function
        function confirmDelete(message) {
            if (confirm(message)) {
                return true;
            }
            return false;
        }
    </script>
</body>
</html>

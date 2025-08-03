<?php
require('config.php');
session_start();

// Handle download requests
if (isset($_GET['download'])) {
    $download_type = $_GET['download'];
    $search = $_GET['search'] ?? '';
    $filter_status = $_GET['filter_status'] ?? '';
    $filter_date = $_GET['filter_date'] ?? '';
    
    // Build the same query as the main page
    $where_clause = "WHERE 1=1";
    $params = [];
    $types = "";

    if (!empty($search)) {
        $where_clause .= " AND (e.equipmentName LIKE ? OR o.status LIKE ? OR u.name LIKE ? OR o.orderID LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $types .= "ssss";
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
              ORDER BY o.orderID DESC";

    $stmt = mysqli_prepare($con, $query);
    if ($stmt) {
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($download_type === 'pdf') {
            downloadAsPDF($result, 'Order_History_Report');
        } elseif ($download_type === 'excel') {
            downloadAsExcel($result, 'Order_History_Report');
        }
    }
    exit();
}

function downloadAsPDF($result, $filename) {
    require_once('tcpdf/tcpdf.php');
    
    $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
    $pdf->SetCreator('MRK Engineering');
    $pdf->SetAuthor('MRK Engineering');
    $pdf->SetTitle('Order History Report');
    $pdf->SetSubject('Order History Report');
    
    $pdf->SetHeaderData('', 0, 'MRK Engineering - Order History Report', date('Y-m-d H:i:s'));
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
                    <th>Item</th>
                    <th>Tarikh Pesanan</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Pengguna</th>
                    <th>Company</th>
                </tr>';
    
    $no = 1;
    while ($row = mysqli_fetch_assoc($result)) {
        $html .= '<tr>
                    <td>' . $no++ . '</td>
                    <td>#' . $row['orderID'] . '</td>
                    <td>' . htmlspecialchars($row['items']) . '</td>
                    <td>' . date('d/m/Y', strtotime($row['orderDateOnly'] . ' +8 hours')) . '</td>
                    <td>RM ' . number_format($row['totalAmount'], 2) . '</td>
                    <td>' . htmlspecialchars($row['status']) . '</td>
                    <td>' . htmlspecialchars($row['userName']) . '</td>
                    <td>' . htmlspecialchars($row['userCompany'] ?? 'N/A') . '</td>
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
                <th>Item</th>
                <th>Tarikh Pesanan</th>
                <th>Jumlah</th>
                <th>Status</th>
                <th>Pengguna</th>
                <th>Company</th>
            </tr>';
    
    $no = 1;
    while ($row = mysqli_fetch_assoc($result)) {
        echo '<tr>
                <td>' . $no++ . '</td>
                <td>#' . $row['orderID'] . '</td>
                <td>' . htmlspecialchars($row['items']) . '</td>
                <td>' . date('d/m/Y', strtotime($row['orderDateOnly'] . ' +8 hours')) . '</td>
                <td>RM ' . number_format($row['totalAmount'], 2) . '</td>
                <td>' . htmlspecialchars($row['status']) . '</td>
                <td>' . htmlspecialchars($row['userName']) . '</td>
                <td>' . htmlspecialchars($row['userCompany'] ?? 'N/A') . '</td>
              </tr>';
    }
    
    echo '</table>';
}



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

// Handle approve/reject action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $orderID = $_POST['orderID'];
    $new_status = $_POST['status'];

    // Automatically update remarks based on status
    $new_remarks = '';
    if ($new_status === 'Approved') {
        $new_remarks = 'Approved'; // Keep as 'Approved' when status is approved
    } elseif ($new_status === 'Rejected') {
        $new_remarks = 'Rejected';
    } else {
        $new_remarks = 'In Progress'; // Default for other statuses
    }

    $update_query = "UPDATE orders SET status = ?, remarks = ? WHERE orderID = ?";
    $update_stmt = mysqli_prepare($con, $update_query);
    mysqli_stmt_bind_param($update_stmt, 'ssi', $new_status, $new_remarks, $orderID);
    $result = mysqli_stmt_execute($update_stmt);

    if ($result) {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=update');
    } else {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?error=update');
    }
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

    header('Location: ' . $_SERVER['PHP_SELF'] . '?success=delete');
    exit();
}

$search = $_GET['search'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$filter_date = $_GET['filter_date'] ?? '';
$display_limit = (int) ($_GET['display_limit'] ?? 10);

// Get all orders for supervisor to review
$where_clause = "WHERE 1=1";
$params = [];
$types = "";

if (!empty($search)) {
    $where_clause .= " AND (e.equipmentName LIKE ? OR o.status LIKE ? OR u.name LIKE ? OR o.orderID LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types .= "ssss";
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
          ORDER BY o.orderID DESC";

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

$order_statuses = [];
$status_query = "SELECT DISTINCT status FROM orders ORDER BY status";
$status_stmt = mysqli_prepare($con, $status_query);
mysqli_stmt_execute($status_stmt);
$status_result = mysqli_stmt_get_result($status_stmt);
while ($row = mysqli_fetch_assoc($status_result)) {
    $order_statuses[] = $row['status'];
}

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
    if (!empty($params)) {
        mysqli_stmt_bind_param($count_stmt, $types, ...$params);
    }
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
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $dataA = mysqli_stmt_get_result($stmt);
} else {
    $dataA = false;
}

$grouped_orders = [];
$no = ($current_page - 1) * $display_limit + 1; // For row numbering
if ($dataA && $totalOrders > 0) {
    while ($infoA = mysqli_fetch_assoc($dataA)) {
        $order_id_key = $infoA['orderID'];
        if (!isset($grouped_orders[$order_id_key])) {
            $grouped_orders[$order_id_key] = [];
        }
        $grouped_orders[$order_id_key][] = $infoA;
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
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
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
        
        .btn-approve {
            background: #28a745;
            color: white;
        }
        
        .btn-approve:hover {
            background: #218838;
            transform: translateY(-1px);
        }
        
        .btn-reject {
            background: #dc3545;
            color: white;
        }
        
        .btn-reject:hover {
            background: #c82333;
            transform: translateY(-1px);
        }
        
        .btn-delete {
            background: #6c757d;
            color: white;
        }
        
        .btn-delete:hover {
            background: #5a6268;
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
        
        .date-group {
            margin-bottom: 2rem;
        }
        
        .date-group:last-child {
            margin-bottom: 0;
        }
        
        .date-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 8px 8px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .date-header h3 {
            margin: 0;
            font-size: 1.1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .order-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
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
                <a href="displayItem.php" >Senarai Produk</a>
                <a href="orderHistory.php" class="active">Sejarah Pesanan</a>
                <a href="traceOrder.php">Jejak Pesanan</a>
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
                <div class="user-dropdown" onclick="toggleDropdown()">
                    <span class="user-name"><?php echo htmlspecialchars($user_name); ?></span>
                    <i class="fas fa-chevron-down"></i>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="admin_profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            Profil
                        </a>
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
                case 'update': $message = '✓ Status pesanan berjaya dikemaskini!'; break;
                case 'delete': $message = '✓ Pesanan berjaya dipadamkan!'; break;
            }
            if ($message) { echo '<div id="successPopup" class="popup success">' . $message . '</div>'; }
        }
        if (isset($_GET['error'])) {
            $message = '';
            switch ($_GET['error']) {
                case 'update': $message = '✗ Gagal mengemaskini status. Sila cuba lagi.'; break;
            }
            if ($message) { echo '<div id="errorPopup" class="popup error">' . $message . '</div>'; }
        }
        ?>
        
        <div class="page-header">
            <h1 class="page-title">Sejarah Pesanan</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering - Supervisor</p>
        </div>

        <div class="controls-section">
            <div class="controls-row">
                <div class="search-control">
                    <span class="search-label">Cari</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="text" name="search" class="search-input" placeholder="Cari produk, status atau pengguna..." value="<?php echo htmlspecialchars($search); ?>">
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
                 <div class="filter-control">
                     <a href="orderHistory.php" class="btn-search" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem;">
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
                        <th width="15%">Item</th>
                        <th width="12%">Tarikh Pesanan</th>
                        <th width="10%">Jumlah</th>
                        <th width="10%">Status</th>
                        <th width="12%">Pengguna</th>
                        <th width="12%">Company</th>
                        <th width="14%">Tindakan</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                if (!empty($grouped_orders)) {
                    $no = 1;
                    foreach ($grouped_orders as $order_id => $orders):
                        foreach ($orders as $infoA):
                ?>
                    <tr>
                        <td class="order-number"><?php echo $no++; ?></td>
                        <td class="order-id">#<?php echo htmlspecialchars($infoA['orderID']); ?></td>
                        <td class="order-items"><?php echo htmlspecialchars($infoA['items']); ?></td>
                        <td class="order-date"><?php echo date('d/m/Y', strtotime($infoA['orderDateOnly'] . ' +8 hours')); ?></td>
                        <td class="order-amount">RM <?php echo number_format($infoA['totalAmount'], 2); ?></td>
                        <td><span class="order-status status-<?php echo strtolower($infoA['status']); ?>"><?php echo htmlspecialchars($infoA['status']); ?></span></td>
                        <td class="order-user"><?php echo htmlspecialchars($infoA['userName']); ?></td>
                        <td class="order-company"><?php echo htmlspecialchars($infoA['userCompany'] ?? 'N/A'); ?></td>
                        <td>
                            <div class="action-buttons">
                                <?php if (strtolower($infoA['status']) === 'pending'): ?>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="orderID" value="<?php echo $infoA['orderID']; ?>">
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn-action btn-approve" title="Lulus Pesanan">
                                            <i class="fas fa-check"></i>
                                            Lulus
                                        </button>
                                    </form>
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="orderID" value="<?php echo $infoA['orderID']; ?>">
                                        <input type="hidden" name="status" value="rejected">
                                        <button type="submit" class="btn-action btn-reject" title="Tolak Pesanan">
                                            <i class="fas fa-times"></i>
                                            Tolak
                                        </button>
                                    </form>
                                <?php endif; ?>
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
                        endforeach;
                    endforeach;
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

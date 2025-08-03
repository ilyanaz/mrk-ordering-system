<?php
require('config.php');
session_start();


$user_name = 'PIC'; // default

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


// Handle delete action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $orderID = $_POST['orderID'];

    $delete_items_query = "DELETE FROM order_items WHERE orderID = ?";
    $delete_items_stmt = mysqli_prepare($con, $delete_items_query);
    mysqli_stmt_bind_param($delete_items_stmt, 'i', $orderID);
    mysqli_stmt_execute($delete_items_stmt);
    mysqli_stmt_close($delete_items_stmt);

    $delete_order_query = "DELETE FROM orders WHERE orderID = ?";
    $delete_order_stmt = mysqli_prepare($con, $delete_order_query);
    mysqli_stmt_bind_param($delete_order_stmt, 'i', $orderID);
    mysqli_stmt_execute($delete_order_stmt);
    mysqli_stmt_close($delete_order_stmt);

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

$search = $_GET['search'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$display_limit = (int) ($_GET['display_limit'] ?? 10);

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
    mysqli_stmt_close($user_stmt);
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
    mysqli_stmt_close($stmt);
} else {
    $dataA = false;
    $totalOrders = 0;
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
    mysqli_stmt_close($status_stmt);
}

$grouped_orders = [];
$displayed = 0;
$no = 1;
if ($dataA && $totalOrders > 0) {
    while (($infoA = mysqli_fetch_assoc($dataA)) && $displayed < $display_limit) {
        $date_key = $infoA['orderDateOnly'];
        if (!isset($grouped_orders[$date_key])) {
            $grouped_orders[$date_key] = [];
        }
        $grouped_orders[$date_key][] = $infoA;
        $displayed++;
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
                    <span class="cart-badge" id="cart-count">0</span>
                </div>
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
            <h1 class="page-title">Sejarah Pesanan</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <div class="controls-section">
            <div class="controls-row">
                <div class="search-control">
                    <span class="search-label">Cari</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="text" name="search" class="search-input" placeholder="Cari produk, status atau catatan..." value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit" class="btn-search">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="filter-control">
                    <span class="filter-label">Status</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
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
                <div class="display-control">
                    <span class="display-label">Paparan</span>
                    <form method="GET" action="" style="display: flex; gap: 0.5rem;">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        <input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($filter_status); ?>">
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
            <?php
            if (!empty($dataA) && $totalOrders > 0) {
                $grouped_orders = [];
                $displayed = 0;
                while ($infoA = mysqli_fetch_assoc($dataA) && $displayed < $display_limit) {
                    $date_key = $infoA['orderDateOnly'] ?? $infoA['orderDate'];
                    $grouped_orders[$date_key][] = $infoA;
                    $displayed++;
                }
                $no = 1;
                foreach ($grouped_orders as $date => $orders):
                    $formatted_date = date('d/m/Y', strtotime($date));
            ?>
                <div class="date-group">
                    <div class="date-header">
                        <h3><i class="fas fa-calendar"></i> <?php echo $formatted_date; ?></h3>
                        <span class="order-count"><?php echo count($orders); ?> pesanan</span>
                    </div>
                    <table class="order-table">
                        <thead>
                            <tr>
                                <th width="5%">Bil.</th>
                                <th width="10%">ID Pesanan</th>
                                <th width="12%">Tarikh Pesanan</th>
                                <th width="12%">Tarikh Terima</th>
                                <th width="10%">Status</th>
                                <th width="10%">Catatan</th>
                                <th width="15%">Jumlah (RM)</th>
                                <th width="20%">Item</th>
                                <th width="16%">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orders as $infoA): ?>
                            <tr>
                                <td class="order-number"><?php echo $no++; ?></td>
                                <td class="order-id">#<?php echo htmlspecialchars($infoA['orderID']); ?></td>
                                <td class="order-date"><?php echo htmlspecialchars($infoA['orderDate']); ?></td>
                                <td class="order-date"><?php echo ($infoA['receiveDate'] && $infoA['receiveDate'] != '0000-00-00') ? htmlspecialchars($infoA['receiveDate']) : 'Belum ditetapkan'; ?></td>
                                <td><span class="order-status status-<?php echo strtolower($infoA['status']); ?>"><?php echo htmlspecialchars($infoA['status']); ?></span></td>
                                <td><span class="order-remarks remarks-<?php echo strtolower($infoA['remarks']); ?>"><?php echo htmlspecialchars($infoA['remarks']); ?></span></td>
                                <td class="order-amount">RM <?php echo number_format($infoA['totalAmount'], 2); ?></td>
                                <td class="order-items"><?php echo htmlspecialchars($infoA['items']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="editOrder2.php?id=<?php echo $infoA['orderID']; ?>" class="btn-action btn-edit">
                                            <i class="fas fa-edit"></i>
                                            Edit
                                        </a>
                                        <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Adakah anda pasti mahu memadamkan pesanan ini?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="orderID" value="<?php echo $infoA['orderID']; ?>">
                                            <button type="submit" class="btn-action btn-delete">
                                                <i class="fas fa-trash"></i>
                                                Padam
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; } else { ?>
                <div class="no-data">
                    <i class="fas fa-inbox"></i>
                    <p>Tiada sejarah pesanan ditemui.</p>
                </div>
            <?php } ?>
        </div>
    </div>

    <script>
        function toggleDropdown() {
            const dropdown = document.getElementById('userDropdown');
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
        }
    </script>
</body>
</html>

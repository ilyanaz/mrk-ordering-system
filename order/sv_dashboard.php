<?php
session_start();


// Database connection
$con = mysqli_connect("localhost", "root", "", "order");

if (!$con) {
    die("Connection failed: " . mysqli_connect_error());
}

// Get user information
$user_name = 'Supervisor'; // default
$current_user_id = null;

if (isset($_SESSION['email'])) {
    $email = $_SESSION['email'];
    $name_query = "SELECT name, userID FROM users WHERE email = ?";
    $name_stmt = mysqli_prepare($con, $name_query);
    mysqli_stmt_bind_param($name_stmt, 's', $email);
    mysqli_stmt_execute($name_stmt);
    $name_result = mysqli_stmt_get_result($name_stmt);
    
    if ($name_row = mysqli_fetch_assoc($name_result)) {
        $user_name = $name_row['name'];
        $current_user_id = $name_row['userID'];
    }
}

// Get order statistics by status
$pending_count = 0;
$approved_count = 0;
$rejected_count = 0;
$delivered_count = 0;

// Count orders by status
$status_counts_query = "SELECT status, COUNT(*) as count FROM orders GROUP BY status";
$status_counts_result = mysqli_query($con, $status_counts_query);
if ($status_counts_result) {
    while ($row = mysqli_fetch_assoc($status_counts_result)) {
        switch ($row['status']) {
            case 'Pending':
                $pending_count = $row['count'];
                break;
            case 'Approved':
                $approved_count = $row['count'];
                break;
            case 'Rejected':
                $rejected_count = $row['count'];
                break;
        }
    }
}

// Count delivered orders by remarks instead of status
$delivered_query = "SELECT COUNT(*) as count FROM orders WHERE remarks = 'Delivered'";
$delivered_result = mysqli_query($con, $delivered_query);
if ($delivered_result) {
    $delivered_row = mysqli_fetch_assoc($delivered_result);
    $delivered_count = $delivered_row['count'];
}

// Get recent orders for display (max 3)
$recent_orders_query = "SELECT o.*, u.name as userName,
                        GROUP_CONCAT(CONCAT(e.equipmentName, ' (', oi.quantity, ')') SEPARATOR ', ') as items,
                        SUM(oi.totalPrice) as totalAmount,
                        DATE(o.orderDate) as orderDateOnly
                        FROM orders o
                        LEFT JOIN users u ON o.userID = u.userID
                        LEFT JOIN order_items oi ON o.orderID = oi.orderID
                        LEFT JOIN equipment e ON oi.equipmentID = e.equipmentID
                        GROUP BY o.orderID
                        ORDER BY o.orderDate DESC
                        LIMIT 3";
$recent_orders_result = mysqli_query($con, $recent_orders_query);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supervisor Dashboard - MRK Engineering</title>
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
        
        .stats-section {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .stats-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin-bottom: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        
        .stat-item {
            background: #f8fafc;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            border-left: 4px solid #1e3c72;
            transition: all 0.3s ease;
        }
        
        .stat-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .stat-item.pending {
            border-left-color: #ffc107;
        }
        
        .stat-item.approved {
            border-left-color: #28a745;
        }
        
        .stat-item.rejected {
            border-left-color: #dc3545;
        }
        
        .stat-item.delivered {
            border-left-color: #17a2b8;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .recent-orders {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .recent-orders h2 {
            color: #1e3c72;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .order-item {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 4px solid #1e3c72;
            transition: all 0.3s ease;
        }
        
        .order-item:hover {
            transform: translateX(5px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .order-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .order-id {
            font-weight: 600;
            color: #1e3c72;
            font-size: 1.1rem;
        }
        
        .order-status {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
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
        
        .status-delivered {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        
        .order-details {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .order-user {
            font-weight: 600;
            color: #333;
        }
        
        .order-amount {
            font-weight: 600;
            color: #1e3c72;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .action-card {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.15);
        }
        
        .action-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(45deg, #1e3c72, #2a5298);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }
        
        .action-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }
        
        .action-description {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.4;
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
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .quick-actions {
                grid-template-columns: 1fr;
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
                <a href="sv_dashboard.php" class="active">Dashboard</a>
                <a href="displayItem.php">Senarai Produk</a>
                <a href="orderHistory.php">Sejarah Pesanan</a>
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
            <h1 class="page-title">Supervisor Dashboard</h1>
            <p class="page-subtitle">Sistem Pengurusan Pesanan MRK Engineering</p>
        </div>

        <!-- Order Statistics -->
        <div class="stats-section">
            <h2 class="stats-title">
                <i class="fas fa-chart-bar"></i>
                Statistik Pesanan
            </h2>
            <div class="stats-grid">
                <div class="stat-item pending">
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-item approved">
                    <div class="stat-number"><?php echo $approved_count; ?></div>
                    <div class="stat-label">Approved</div>
                </div>
                <div class="stat-item rejected">
                    <div class="stat-number"><?php echo $rejected_count; ?></div>
                    <div class="stat-label">Rejected</div>
                </div>
                <div class="stat-item delivered">
                    <div class="stat-number"><?php echo $delivered_count; ?></div>
                    <div class="stat-label">Delivered</div>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="recent-orders">
            <h2>
                <i class="fas fa-history"></i>
                Pesanan Terkini
            </h2>
            <?php if (mysqli_num_rows($recent_orders_result) > 0): ?>
                <?php while ($order = mysqli_fetch_assoc($recent_orders_result)): ?>
                    <div class="order-item">
                        <div class="order-header">
                            <div class="order-id">Order #<?php echo htmlspecialchars($order['orderID']); ?></div>
                            <div class="order-status status-<?php echo strtolower($order['status']); ?>">
                                <?php echo htmlspecialchars($order['status']); ?>
                            </div>
                        </div>
                        <div class="order-details">
                            <div><strong>User:</strong> <span class="order-user"><?php echo htmlspecialchars($order['userName']); ?></span></div>
                            <div><strong>Items:</strong> <?php echo htmlspecialchars($order['items']); ?></div>
                            <div><strong>Total Amount:</strong> <span class="order-amount">RM <?php echo number_format($order['totalAmount'], 2); ?></span></div>
                            <div><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($order['orderDateOnly'] . ' +8 hours')); ?></div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="order-item">
                    <div class="order-details">
                        <em>Tidak ada pesanan terkini.</em>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="orderHistory.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-list-alt"></i>
                </div>
                <div class="action-title">Sejarah Pesanan</div>
                <div class="action-description">Lihat dan urus semua pesanan dengan tindakan kelulusan/penolakan</div>
            </a>

            <a href="traceOrder.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-search"></i>
                </div>
                <div class="action-title">Jejak Pesanan</div>
                <div class="action-description">Jejak status pesanan dan kemaskini maklumat penghantaran</div>
            </a>

            <a href="displayItem.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="action-title">Urus Produk</div>
                <div class="action-description">Tambah, edit, dan urus katalog produk</div>
            </a>

            <a href="admin_profile.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-user-cog"></i>
                </div>
                <div class="action-title">Tetapan Profil</div>
                <div class="action-description">Kemaskini maklumat profil dan tetapan anda</div>
            </a>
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

        // Add some interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Animate stat items on load
            const statItems = document.querySelectorAll('.stat-item');
            statItems.forEach((item, index) => {
                setTimeout(() => {
                    item.style.opacity = '0';
                    item.style.transform = 'translateY(20px)';
                    item.style.transition = 'all 0.6s ease';
                    
                    setTimeout(() => {
                        item.style.opacity = '1';
                        item.style.transform = 'translateY(0)';
                    }, 100);
                }, index * 200);
            });

            // Add click effects to action cards
            const actionCards = document.querySelectorAll('.action-card');
            actionCards.forEach(card => {
                card.addEventListener('click', function(e) {
                    // Add a ripple effect
                    const ripple = document.createElement('div');
                    ripple.style.position = 'absolute';
                    ripple.style.borderRadius = '50%';
                    ripple.style.background = 'rgba(255, 255, 255, 0.6)';
                    ripple.style.transform = 'scale(0)';
                    ripple.style.animation = 'ripple 0.6s linear';
                    ripple.style.left = e.clientX - card.offsetLeft + 'px';
                    ripple.style.top = e.clientY - card.offsetTop + 'px';
                    ripple.style.width = ripple.style.height = '20px';
                    
                    card.style.position = 'relative';
                    card.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
        });

        // Add CSS animation for ripple effect
        const style = document.createElement('style');
        style.textContent = `
            @keyframes ripple {
                to {
                    transform: scale(4);
                    opacity: 0;
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html> 
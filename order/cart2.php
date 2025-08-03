<?php
require('config.php');
session_start();

// Get user ID
$userID = null;
$orderID = null;
if (isset($_SESSION['email'])) {
    $user_query = "SELECT userID FROM users WHERE email = ?";
    $user_stmt = mysqli_prepare($con, $user_query);
    mysqli_stmt_bind_param($user_stmt, 's', $_SESSION['email']);
    mysqli_stmt_execute($user_stmt);
    $user_result = mysqli_stmt_get_result($user_stmt);
    if ($user_row = mysqli_fetch_assoc($user_result)) {
        $userID = $user_row['userID'];

        // Get existing pending order (In Progress)
        $find_order_query = "SELECT orderID FROM orders 
                            WHERE userID = ? AND status = 'Pending' AND remarks = 'In Progress'
                            LIMIT 1";
        $find_order_stmt = mysqli_prepare($con, $find_order_query);
        mysqli_stmt_bind_param($find_order_stmt, 'i', $userID);
        mysqli_stmt_execute($find_order_stmt);
        $find_order_result = mysqli_stmt_get_result($find_order_stmt);

        if ($row = mysqli_fetch_assoc($find_order_result)) {
            $orderID = $row['orderID'];
        }
    }
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        if ($action === 'update_quantity') {
            $equipmentID = $_POST['equipmentID'];
            $quantity = (int)$_POST['quantity'];

            if ($quantity > 0) {
                // Update quantity and recalculate totalPrice
                $update_query = "UPDATE order_items SET quantity = ?, totalPrice = ? * (SELECT price FROM equipment WHERE equipmentID = ?) WHERE equipmentID = ? AND orderID = ?";
                $update_stmt = mysqli_prepare($con, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'idiii', $quantity, $quantity, $equipmentID, $equipmentID, $orderID);
                mysqli_stmt_execute($update_stmt);
            } else {
                // Remove item completely if quantity is 0
                $delete_query = "DELETE FROM order_items WHERE equipmentID = ? AND orderID = ?";
                $delete_stmt = mysqli_prepare($con, $delete_query);
                mysqli_stmt_bind_param($delete_stmt, 'ii', $equipmentID, $orderID);
                mysqli_stmt_execute($delete_stmt);
            }
        } elseif ($action === 'remove_item') {
            $equipmentID = $_POST['equipmentID'];
            $delete_query = "DELETE FROM order_items WHERE equipmentID = ? AND orderID = ?";
            $delete_stmt = mysqli_prepare($con, $delete_query);
            mysqli_stmt_bind_param($delete_stmt, 'ii', $equipmentID, $orderID);
            mysqli_stmt_execute($delete_stmt);
        } elseif ($action === 'submit_order') {
            $cart_query = "SELECT * FROM order_items WHERE orderID = ?";
            $cart_stmt = mysqli_prepare($con, $cart_query);
            mysqli_stmt_bind_param($cart_stmt, 'i', $orderID);
            mysqli_stmt_execute($cart_stmt);
            $cart_result = mysqli_stmt_get_result($cart_stmt);

            if (mysqli_num_rows($cart_result) > 0) {
                $receive_date = date('d/m/Y', strtotime('+7 days'));
                // Update order status to 'Pending' and remarks to 'Submitted'
                $update_order_query = "UPDATE orders SET status = 'Pending', receiveDate = ?, remarks = 'Submitted' WHERE orderID = ?";
                $update_stmt = mysqli_prepare($con, $update_order_query);
                mysqli_stmt_bind_param($update_stmt, 'si', $receive_date, $orderID);
                $result = mysqli_stmt_execute($update_stmt);

                if ($result) {
                    // Set session variable to indicate order was submitted
                    $_SESSION['order_submitted'] = true;
                    $_SESSION['submitted_order_id'] = $orderID;
                    $success_message = "Pesanan berjaya dihantar! ID Pesanan: " . $orderID . ". Status: Pending (Menunggu kelulusan supervisor). Troli telah dikosongkan.";
                } else {
                    $error_message = "Gagal menghantar pesanan. Sila cuba lagi.";
                }
            } else {
                $error_message = "Troli kosong. Sila tambah produk terlebih dahulu.";
            }
        }

        // Redirect back to prevent form resubmission
        if (isset($success_message)) {
            header('Location: ' . $_SERVER['PHP_SELF'] . '?success=submitted');
        } else {
            header('Location: ' . $_SERVER['PHP_SELF']);
        }
        exit();
    }
}

// Get cart items
$cart_items = [];
$total_items = 0;
$total_amount = 0;
$order_submitted = false;

// Check if order was recently submitted
if (isset($_SESSION['order_submitted']) && $_SESSION['order_submitted'] === true) {
    $order_submitted = true;
    // Clear the session variable after displaying
    unset($_SESSION['order_submitted']);
    // Clear the submitted order ID after displaying
    if (isset($_SESSION['submitted_order_id'])) {
        unset($_SESSION['submitted_order_id']);
    }
}

// Also check if we should show success message from URL parameter
if (isset($_GET['success']) && $_GET['success'] === 'submitted') {
    $order_submitted = true;
}

if ($orderID && !$order_submitted) {
    $cart_query = "SELECT oi.*, e.equipmentName, e.equipmentType, e.price 
                   FROM order_items oi 
                   JOIN equipment e ON oi.equipmentID = e.equipmentID 
                   WHERE oi.orderID = ?
                   ORDER BY oi.equipmentID ASC";
    $cart_stmt = mysqli_prepare($con, $cart_query);
    mysqli_stmt_bind_param($cart_stmt, 'i', $orderID);
    mysqli_stmt_execute($cart_stmt);
    $cart_result = mysqli_stmt_get_result($cart_stmt);

    while ($item = mysqli_fetch_assoc($cart_result)) {
        $cart_items[] = $item;
        $total_items += $item['quantity'];
        $total_amount += $item['totalPrice'];
    }
}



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

// Get cart count for current user
$cart_count = 0;
if ($userID !== null) {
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
?>

<!-- The rest of your HTML and CSS style remains the same -->


<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Troli - MRK Engineering</title>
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
        .cart-container { background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); overflow: hidden; margin-bottom: 2rem; }
        .cart-table { width: 100%; border-collapse: collapse; }
        .cart-table thead { background: #e8f4fd; color: #1e3c72; }
        .cart-table th { padding: 1rem; text-align: left; font-weight: 600; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .cart-table td { padding: 1rem; border-bottom: 1px solid #e8f4fd; font-size: 0.95rem; }
        .cart-table tbody tr:hover { background: #f8fafc; transition: background 0.3s ease; }
        .cart-table tbody tr:nth-child(even) { background: #fafbfc; }
        .item-number { font-weight: 600; color: #1e3c72; }
        .item-id { font-weight: 600; color: #1e3c72; font-family: monospace; }
        .item-name { font-weight: 600; color: #333; }
        .item-type { color: #666; }
        .item-price { font-weight: 600; color: #28a745; }
        .item-total { font-weight: 600; color: #1e3c72; }
        .quantity-control { display: flex; align-items: center; gap: 0.5rem; }
        .cart-controls { 
            display: flex; 
            align-items: center; 
            border: 2px solid #e1e8f0; 
            border-radius: 6px; 
            overflow: hidden; 
            width: fit-content; 
        }
        .btn-cart { 
            width: 36px; 
            height: 36px; 
            border: none; 
            cursor: pointer; 
            font-weight: 600; 
            font-size: 0.9rem; 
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
        }
        .btn-remove { 
            background: #6c757d; 
            color: white; 
        }
        .btn-remove:hover { 
            background: #5a6268; 
        }
        .btn-remove:disabled { 
            background: #dee2e6; 
            color: #adb5bd; 
            cursor: not-allowed; 
        }
        .btn-remove:disabled:hover { 
            background: #dee2e6; 
            transform: none; 
        }
        .quantity-display { 
            font-weight: 600; 
            color: #007bff; 
            min-width: 40px; 
            text-align: center; 
            padding: 0.5rem; 
            background: white; 
            font-size: 1rem; 
        }
        .btn-remove-item { background: #dc3545; color: white; border: none; padding: 0.5rem 0.75rem; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 0.8rem; transition: all 0.3s; }
        .btn-remove-item:hover { background: #c82333; transform: translateY(-1px); }
        .empty-cart { text-align: center; padding: 3rem; color: #666; font-style: italic; }
        .empty-cart i { font-size: 3rem; color: #ddd; margin-bottom: 1rem; }
        .cart-summary { background: white; border-radius: 8px; padding: 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .summary-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
        .summary-row:last-child { margin-bottom: 0; border-top: 2px solid #e8f4fd; padding-top: 1rem; font-weight: 700; font-size: 1.2rem; color: #1e3c72; }
        .summary-label { font-weight: 600; color: #666; }
        .summary-value { font-weight: 600; color: #1e3c72; }
        .btn-submit { background: #28a745; color: white; border: none; padding: 1rem 2rem; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 1rem; transition: all 0.3s; width: 100%; margin-top: 1rem; }
        .btn-submit:hover { background: #218838; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .btn-submit:disabled { background: #6c757d; cursor: not-allowed; transform: none; box-shadow: none; }
        .btn-continue { background: #17a2b8; color: white; border: none; padding: 1rem 2rem; border-radius: 6px; cursor: pointer; font-weight: 600; font-size: 1rem; transition: all 0.3s; width: 100%; margin-top: 1rem; }
        .btn-continue:hover { background: #138496; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.2); }
        .security-notice { background: #e8f4fd; border: 1px solid #b3d9f2; border-radius: 4px; padding: 0.75rem; margin-top: 1rem; font-size: 0.8rem; color: #1e3c72; text-align: center; }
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
        @media (max-width: 768px) { .nav-container { flex-direction: column; gap: 1rem; } .main-content { padding: 0 1rem; } .page-title { font-size: 1.5rem; } .cart-table th, .cart-table td { padding: 0.75rem 0.5rem; font-size: 0.85rem; } .quantity-control { flex-direction: column; } }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <div class="nav-logo">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="nav-title">MRK Engineering</div>
            </div>
            
            <div class="nav-links">
                <a href="displayItem2.php">Senarai Produk</a>
                <a href="cart2.php" class="active">Troli</a>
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
            <h1 class="page-title">Troli</h1>
            <p class="page-subtitle">Semak dan hantar pesanan anda</p>
        </div>

        <?php if (empty($cart_items)): ?>
            <div class="cart-container">
                <div class="empty-cart">
                    <?php if ($order_submitted): ?>
                        <i class="fas fa-check-circle" style="color: #28a745; font-size: 3rem; margin-bottom: 1rem;"></i>
                        <h3 style="color: #28a745; margin-bottom: 0.5rem;">Pesanan Berjaya Dihantar!</h3>
                        <p>Pesanan anda telah dihantar dan sedang menunggu kelulusan supervisor.</p>
                        <?php if (isset($_SESSION['submitted_order_id'])): ?>
                        <p style="font-weight: 600; color: #1e3c72;">ID Pesanan: #<?php echo $_SESSION['submitted_order_id']; ?></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <i class="fas fa-shopping-cart"></i>
                        <p>Troli anda kosong</p>
                    <?php endif; ?>
                    <a href="displayItem2.php" class="btn-continue" style="text-decoration: none; display: inline-block; margin-top: 1rem;">
                        <i class="fas fa-arrow-left"></i>
                        Teruskan Membeli
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th width="8%">Bil.</th>
                            <th width="10%">ID Produk</th>
                            <th width="25%">Nama Produk</th>
                            <th width="15%">Jenis Produk</th>
                            <th width="12%">Harga (RM)</th>
                            <th width="15%">Kuantiti</th>
                            <th width="15%">Jumlah (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        foreach ($cart_items as $item): 
                            $item_total = $item['totalPrice'];
                        ?>
                            <tr>
                                <td class="item-number"><?php echo $no; ?></td>
                                <td class="item-id"><?php echo $item['equipmentID']; ?></td>
                                <td class="item-name"><?php echo htmlspecialchars($item['equipmentName']); ?></td>
                                <td class="item-type"><?php echo htmlspecialchars($item['equipmentType'] ?: 'Tiada jenis'); ?></td>
                                <td class="item-price"><?php echo number_format($item['price'], 2); ?></td>
                                <td>
                                    <div class="quantity-control">
                                        <form method="POST" style="display: flex; gap: 0.5rem; align-items: center;">
                                            <input type="hidden" name="action" value="update_quantity">
                                            <input type="hidden" name="equipmentID" value="<?php echo $item['equipmentID']; ?>">
                                            <div class="cart-controls">
                                                <button type="button" class="btn-cart btn-remove" onclick="updateQuantity(<?php echo $item['equipmentID']; ?>, -1)" title="Kurangkan kuantiti" <?php echo $item['quantity'] <= 1 ? 'disabled' : ''; ?>>
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <span class="quantity-display"><?php echo $item['quantity']; ?></span>
                                                <button type="button" class="btn-cart btn-add" onclick="updateQuantity(<?php echo $item['equipmentID']; ?>, 1)" title="Tambah kuantiti">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="equipmentID" value="<?php echo $item['equipmentID']; ?>">
                                                                                         <button type="submit" class="btn-remove-item" title="Buang item" onclick="return confirmDelete('Adakah anda pasti mahu membuang item ini?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                                <td class="item-total"><?php echo number_format($item_total, 2); ?></td>
                            </tr>
                        <?php 
                            $no++;
                        endforeach; 
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-summary">
                <div class="summary-row">
                    <span class="summary-label">Jumlah Item:</span>
                    <span class="summary-value"><?php echo $total_items; ?></span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">Jumlah Harga:</span>
                    <span class="summary-value">RM <?php echo number_format($total_amount, 2); ?></span>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="action" value="submit_order">
                                         <button type="submit" class="btn-submit" onclick="return confirmDelete('Adakah anda pasti mahu menghantar pesanan ini?')">
                        <i class="fas fa-paper-plane"></i>
                        Hantar Pesanan
                    </button>
                </form>
                
                <a href="displayItem2.php" class="btn-continue" style="text-decoration: none; display: inline-block;">
                    <i class="fas fa-arrow-left"></i>
                    Teruskan Membeli
                </a>
            </div>
        <?php endif; ?>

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
            <button class="popup-btn" id="popupBtn" onclick="handlePopupButton()">
                OK
            </button>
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

        // Custom Popup functionality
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
         
         // Handle confirmation button click
         function handleConfirmation() {
             if (window.pendingForm) {
                 window.pendingForm.submit();
             }
             closePopup();
         }
         
         // Quantity update function
         function updateQuantity(equipmentID, change) {
            const quantityDisplay = event.target.closest('.cart-controls').querySelector('.quantity-display');
            let currentQuantity = parseInt(quantityDisplay.textContent);
            let newQuantity = currentQuantity + change;
            
            // Ensure quantity doesn't go below 0 (allow removal)
            if (newQuantity < 0) {
                newQuantity = 0;
            }
            
            // Update the display immediately
            quantityDisplay.textContent = newQuantity;
            
            // Create and submit form data
            const formData = new FormData();
            formData.append('action', 'update_quantity');
            formData.append('equipmentID', equipmentID);
            formData.append('quantity', newQuantity);
            
            // Send AJAX request
            fetch(window.location.href, {
                method: 'POST',
                body: formData
            }).then(response => {
                if (response.ok) {
                    // Reload the page to show updated quantities
                    window.location.reload();
                }
            }).catch(error => {
                console.error('Error updating quantity:', error);
                // Revert the display if there was an error
                quantityDisplay.textContent = currentQuantity;
            });
        }
    </script>
</body>
</html> 
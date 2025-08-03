<?php
require('config.php');
session_start();

// Check if user is logged in and is supervisor
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'supervisor') {
    header('Location: login.php');
    exit();
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        if ($action === 'update_quantity') {
            $equipmentID = $_POST['equipmentID'];
            $quantity = (int)$_POST['quantity'];
            
            if ($quantity > 0) {
                $update_query = "UPDATE order_items SET quantity = ? WHERE equipmentID = ? AND orderID = 0";
                $update_stmt = mysqli_prepare($con, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'ii', $quantity, $equipmentID);
                mysqli_stmt_execute($update_stmt);
            } else {
                $delete_query = "DELETE FROM order_items WHERE equipmentID = ? AND orderID = 0";
                $delete_stmt = mysqli_prepare($con, $delete_query);
                mysqli_stmt_bind_param($delete_stmt, 'i', $equipmentID);
                mysqli_stmt_execute($delete_stmt);
            }
        } elseif ($action === 'remove_item') {
            $equipmentID = $_POST['equipmentID'];
            
            $delete_query = "DELETE FROM order_items WHERE equipmentID = ? AND orderID = 0";
            $delete_stmt = mysqli_prepare($con, $delete_query);
            mysqli_stmt_bind_param($delete_stmt, 'i', $equipmentID);
            mysqli_stmt_execute($delete_stmt);
        } elseif ($action === 'submit_order') {
            // Get current user information
            $user_email = $_SESSION['email'];
            $user_query = "SELECT * FROM users WHERE email = ?";
            $user_stmt = mysqli_prepare($con, $user_query);
            mysqli_stmt_bind_param($user_stmt, 's', $user_email);
            mysqli_stmt_execute($user_stmt);
            $user_result = mysqli_stmt_get_result($user_stmt);
            $user_data = mysqli_fetch_assoc($user_result);
            
            // Get cart items
            $cart_query = "SELECT * FROM order_items WHERE orderID = 0";
            $cart_result = mysqli_query($con, $cart_query);
            
            if (mysqli_num_rows($cart_result) > 0) {
                // Create order
                $order_date = date('Y-m-d');
                $receive_date = date('Y-m-d', strtotime('+7 days')); // Default receive date 7 days from now
                
                $insert_order_query = "INSERT INTO orders (userID, orderDate, receiveDate, status, remarks) VALUES (?, ?, ?, 'Pending', 'In Progress')";
                $insert_order_stmt = mysqli_prepare($con, $insert_order_query);
                mysqli_stmt_bind_param($insert_order_stmt, 'iss', $user_data['userID'], $order_date, $receive_date);
                
                if (mysqli_stmt_execute($insert_order_stmt)) {
                    $orderID = mysqli_insert_id($con);
                    
                    // Insert order items
                    while ($cart_item = mysqli_fetch_assoc($cart_result)) {
                        $insert_item_query = "INSERT INTO order_items (orderID, equipmentID, quantity, totalPrice) VALUES (?, ?, ?, ?)";
                        $insert_item_stmt = mysqli_prepare($con, $insert_item_query);
                        $total_price = $cart_item['totalPrice'] * $cart_item['quantity'];
                        mysqli_stmt_bind_param($insert_item_stmt, 'iiid', $orderID, $cart_item['equipmentID'], $cart_item['quantity'], $total_price);
                        mysqli_stmt_execute($insert_item_stmt);
                    }
                    
                    // Clear cart
                    $clear_cart_query = "DELETE FROM order_items WHERE orderID = 0";
                    mysqli_query($con, $clear_cart_query);
                    
                    $success_message = "Pesanan berjaya dihantar! ID Pesanan: " . $orderID;
                } else {
                    $error_message = "Ralat semasa menghantar pesanan";
                }
            } else {
                $error_message = "Troli kosong. Sila tambah produk terlebih dahulu.";
            }
        }
        
        // Redirect back to prevent form resubmission
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get cart items
$cart_query = "SELECT oi.*, e.equipmentName, e.equipmentType, e.price 
               FROM order_items oi 
               JOIN equipment e ON oi.equipmentID = e.equipmentID 
               WHERE oi.orderID = 0
               ORDER BY oi.equipmentID ASC";
$cart_result = mysqli_query($con, $cart_query);

$total_items = 0;
$total_amount = 0;
$cart_items = [];

while ($item = mysqli_fetch_assoc($cart_result)) {
    $cart_items[] = $item;
    $total_items += $item['quantity'];
    $total_amount += ($item['totalPrice'] * $item['quantity']);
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
        .quantity-input { width: 60px; padding: 0.5rem; border: 2px solid #e1e8f0; border-radius: 4px; text-align: center; font-size: 0.9rem; }
        .btn-update { background: #ffc107; color: white; border: none; padding: 0.5rem 0.75rem; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 0.8rem; transition: all 0.3s; }
        .btn-update:hover { background: #e0a800; transform: translateY(-1px); }
        .btn-remove { background: #dc3545; color: white; border: none; padding: 0.5rem 0.75rem; border-radius: 4px; cursor: pointer; font-weight: 600; font-size: 0.8rem; transition: all 0.3s; }
        .btn-remove:hover { background: #c82333; transform: translateY(-1px); }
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
                <a href="displayItem.php">Senarai Produk</a>
                <a href="cart.php" class="active">Troli</a>
                <a href="orderHistory.php">Senarai Pesanan</a>
                <a href="traceOrder.php">Jejak Pesanan</a>
            </div>
            
            <div class="nav-icons">
                <div class="nav-icon" id="cart-icon" onclick="window.location.href='cart.php'">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-badge" id="cart-count"><?php echo $total_items; ?></span>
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
                    <i class="fas fa-shopping-cart"></i>
                    <p>Troli anda kosong</p>
                    <a href="displayItem.php" class="btn-continue" style="text-decoration: none; display: inline-block; margin-top: 1rem;">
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
                            $item_total = $item['totalPrice'] * $item['quantity'];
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
                                            <input type="number" name="quantity" class="quantity-input" value="<?php echo $item['quantity']; ?>" min="1" max="999">
                                            <button type="submit" class="btn-update" title="Kemaskini kuantiti">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </form>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="remove_item">
                                            <input type="hidden" name="equipmentID" value="<?php echo $item['equipmentID']; ?>">
                                            <button type="submit" class="btn-remove" title="Buang item" onclick="return confirm('Adakah anda pasti mahu membuang item ini?')">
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
                    <button type="submit" class="btn-submit" onclick="return confirm('Adakah anda pasti mahu menghantar pesanan ini?')">
                        <i class="fas fa-paper-plane"></i>
                        Hantar Pesanan
                    </button>
                </form>
                
                <a href="displayItem.php" class="btn-continue" style="text-decoration: none; display: inline-block;">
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
            <button class="popup-btn" id="popupBtn" onclick="closePopup()">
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
            } else {
                icon.className = 'popup-icon error';
                iconClass.className = 'fas fa-exclamation-triangle';
                title.textContent = 'Ralat!';
                btn.className = 'popup-btn error';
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
    </script>
</body>
</html>
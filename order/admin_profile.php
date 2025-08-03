<?php
require('config.php');
session_start();

// Check if user is logged in
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}

// Get current user's information
$user_email = $_SESSION['email'];
$user_query = "SELECT * FROM users WHERE email = ?";
$user_stmt = mysqli_prepare($con, $user_query);
mysqli_stmt_bind_param($user_stmt, 's', $user_email);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$user_data = mysqli_fetch_assoc($user_result);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $name = $_POST['name'];
    $phoneNo = $_POST['phoneNo'];
    $email = $_POST['email'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $success_message = '';
    $error_message = '';
    
    // Verify current password
    if ($current_password === $user_data['password']) {
        // Update profile
        if (!empty($new_password)) {
            if ($new_password === $confirm_password) {
                $update_query = "UPDATE users SET name = ?, phoneNo = ?, email = ?, password = ? WHERE userID = ?";
                $update_stmt = mysqli_prepare($con, $update_query);
                mysqli_stmt_bind_param($update_stmt, 'sisis', $name, $phoneNo, $email, $new_password, $user_data['userID']);
            } else {
                $error_message = "Kata laluan baharu tidak sepadan";
            }
        } else {
            $update_query = "UPDATE users SET name = ?, phoneNo = ?, email = ? WHERE userID = ?";
            $update_stmt = mysqli_prepare($con, $update_query);
            mysqli_stmt_bind_param($update_stmt, 'sisi', $name, $phoneNo, $email, $user_data['userID']);
        }
        
        if (isset($update_stmt) && mysqli_stmt_execute($update_stmt)) {
            $success_message = "Profil berjaya dikemaskini";
            // Refresh user data
            $user_query = "SELECT * FROM users WHERE email = ?";
            $user_stmt = mysqli_prepare($con, $user_query);
            mysqli_stmt_bind_param($user_stmt, 's', $email);
            mysqli_stmt_execute($user_stmt);
            $user_result = mysqli_stmt_get_result($user_stmt);
            $user_data = mysqli_fetch_assoc($user_result);
            $_SESSION['email'] = $email;
        } else {
            $error_message = "Ralat semasa mengemaskini profil";
        }
    } else {
        $error_message = "Kata laluan semasa tidak betul";
    }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - MRK Engineering</title>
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
        }

        .nav-icon:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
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
            max-width: 800px;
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

        .profile-section {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 2rem;
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 2px solid #e8f4fd;
        }

        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
            font-weight: 700;
            box-shadow: 0 4px 15px rgba(30, 60, 114, 0.3);
        }

        .profile-info {
            flex: 1;
        }

        .profile-name {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .profile-email {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 0.5rem;
        }

        .profile-phone {
            font-size: 1rem;
            color: #666;
            margin-bottom: 0.5rem;
        }

        .profile-role {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .role-admin {
            background: #fce4ec;
            color: #c2185b;
        }

        .role-supervisor {
            background: #fff3e0;
            color: #f57c00;
        }

        .role-pic {
            background: #e3f2fd;
            color: #1976d2;
        }

        .section-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin-bottom: 1.5rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #1e3c72;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e8f0;
            border-radius: 4px;
            font-size: 1rem;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .form-input:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            outline: none;
            background: white;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .password-section {
            background: #f8fafc;
            border: 1px solid #e1e8f0;
            border-radius: 8px;
            padding: 1.5rem;
            margin-top: 2rem;
        }

        .password-title {
            font-size: 1.2rem;
            color: #1e3c72;
            margin-bottom: 1rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-update {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-top: 1rem;
        }

        .btn-update:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.3);
        }

        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-1px);
        }

        .security-notice {
            background: #e8f4fd;
            border: 1px solid #b3d9f2;
            border-radius: 4px;
            padding: 0.75rem;
            margin-top: 1rem;
            font-size: 0.8rem;
            color: #1e3c72;
            text-align: center;
        }

        /* Custom Popup Styles */
        .popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .popup-overlay.show {
            opacity: 1;
            visibility: visible;
        }

        .popup {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            max-width: 400px;
            width: 90%;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            transform: scale(0.8);
            transition: all 0.3s ease;
            border: 1px solid #e8f4fd;
        }

        .popup.show {
            transform: scale(1);
        }

        .popup-icon {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .popup-icon.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .popup-icon.error {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
        }

        .popup-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: #1e3c72;
        }

        .popup-message {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.5;
        }

        .popup-btn {
            padding: 0.75rem 2rem;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .popup-btn.success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .popup-btn.error {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            color: white;
        }

        .popup-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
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
            
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .form-row {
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
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="nav-title">MRK Engineering</div>
            </div>
            
            <div class="nav-links">
                <a href="admin_dashboard.php">Dashboard</a>
                <a href="admin_account.php">Pengurusan Akaun</a>
                <a href="admin_profile.php" class="active">Profil Saya</a>
            </div>
            
            <div class="nav-icons">
                <div class="nav-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <div class="user-dropdown" onclick="toggleDropdown()">
                    <span class="user-name"><?php echo isset($_SESSION['email']) ? ucfirst($_SESSION['position']) : 'Admin'; ?></span>
                    <i class="fas fa-chevron-down"></i>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="admin_profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            Profil Saya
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
        <a href="admin_dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i>
            Kembali ke Dashboard
        </a>

        <div class="page-header">
            <h1 class="page-title">Profil Saya</h1>
            <p class="page-subtitle">Sistem Pengurusan MRK Engineering</p>
        </div>

        <div class="profile-section">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($user_data['name'], 0, 1)); ?>
                </div>
                <div class="profile-info">
                    <div class="profile-name"><?php echo htmlspecialchars($user_data['name']); ?></div>
                    <div class="profile-email"><?php echo htmlspecialchars($user_data['email']); ?></div>
                    <div class="profile-phone"><?php echo htmlspecialchars($user_data['phoneNo']); ?></div>
                    <span class="profile-role role-<?php echo $user_data['role']; ?>">
                        <?php echo strtoupper($user_data['role']); ?>
                    </span>
                </div>
            </div>

            <form method="POST">
                <input type="hidden" name="action" value="update_profile">
                
                <h2 class="section-title">
                    <i class="fas fa-edit"></i>
                    Kemaskini Maklumat Profil
                </h2>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nama Penuh</label>
                        <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($user_data['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Nombor Telefon</label>
                        <input type="tel" name="phoneNo" class="form-input" value="<?php echo htmlspecialchars($user_data['phoneNo']); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Emel</label>
                    <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($user_data['email']); ?>" required>
                </div>

                <div class="password-section">
                    <div class="password-title">
                        <i class="fas fa-lock"></i>
                        Tukar Kata Laluan
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Kata Laluan Semasa</label>
                        <input type="password" name="current_password" class="form-input" placeholder="Masukkan kata laluan semasa">
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Kata Laluan Baharu</label>
                            <input type="password" name="new_password" class="form-input" placeholder="Masukkan kata laluan baharu">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Sahkan Kata Laluan Baharu</label>
                            <input type="password" name="confirm_password" class="form-input" placeholder="Sahkan kata laluan baharu">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-update">
                    <i class="fas fa-save"></i>
                    Kemaskini Profil
                </button>
            </form>
        </div>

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

        // Show popup if there's a message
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

            // Set content based on type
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

            // Show popup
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

        // Close popup when clicking outside
        document.getElementById('popupOverlay').addEventListener('click', function(e) {
            if (e.target === this) {
                closePopup();
            }
        });
    </script>
</body>
</html>

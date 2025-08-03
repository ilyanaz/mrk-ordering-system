<?php
require('config.php');
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['email']) || $_SESSION['position'] !== 'admin') {
    header('Location: login.php');
    exit();
}

// Get statistics
$stats_query = "SELECT role, COUNT(*) as count FROM users GROUP BY role";
$stats_result = mysqli_query($con, $stats_query);

$role_counts = [];
$total_users = 0;

while ($row = mysqli_fetch_assoc($stats_result)) {
    $role_counts[$row['role']] = $row['count'];
    $total_users += $row['count'];
}

// Get recent users (last 5)
$recent_users_query = "SELECT * FROM users ORDER BY userID DESC LIMIT 5";
$recent_users_result = mysqli_query($con, $recent_users_query);
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - MRK Engineering</title>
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            text-align: center;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #1e3c72, #2a5298);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .stat-icon.total {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
        }

        .stat-icon.admin {
            background: linear-gradient(135deg, #c2185b 0%, #e91e63 100%);
        }

        .stat-icon.supervisor {
            background: linear-gradient(135deg, #f57c00 0%, #ff9800 100%);
        }

        .stat-icon.pic {
            background: linear-gradient(135deg, #1976d2 0%, #2196f3 100%);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            font-size: 1rem;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .recent-section {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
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

        .recent-users {
            display: grid;
            gap: 1rem;
        }

        .user-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .user-item:hover {
            background: #e8f4fd;
            transform: translateX(5px);
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.25rem;
        }

        .user-email {
            font-size: 0.9rem;
            color: #666;
        }

        .user-role {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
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

        .quick-actions {
            background: white;
            border-radius: 8px;
            padding: 2rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1.5rem;
            background: #f8fafc;
            border: 2px solid transparent;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .action-btn:hover {
            background: #e8f4fd;
            border-color: #1e3c72;
            transform: translateY(-2px);
            color: #1e3c72;
        }

        .action-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .action-icon.users {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .action-icon.logout {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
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
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .actions-grid {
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
                    <i class="fas fa-tachometer-alt"></i>
                </div>
                <div class="nav-title">MRK Engineering</div>
            </div>
            
            <div class="nav-links">
                <a href="admin_dashboard.php" class="active">Dashboard</a>
                <a href="admin_accounts.php">Pengurusan Akaun</a>
                <!--<a href="admin_orders.php">Pesanan</a>
                <a href="admin_reports.php">Laporan</a>-->
            </div>
            
            <div class="nav-icons">
                
                <!--<div class="nav-icon">
                    <i class="fas fa-comments"></i>
                </div>-->
                <div class="user-dropdown" onclick="toggleDropdown()">
                    <span class="user-name"><?php echo isset($_SESSION['email']) ? ucfirst($_SESSION['position']) : 'Admin'; ?></span>
                    <i class="fas fa-chevron-down"></i>
                    <div class="dropdown-menu" id="userDropdown">
                        <a href="admin_profile.php" class="dropdown-item">
                            <i class="fas fa-user"></i>
                            Profil Saya
                        </a>
                        <!--<a href="admin_settings.php" class="dropdown-item">
                            <i class="fas fa-cog"></i>
                            Tetapan
                        </a>-->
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
            <h1 class="page-title">Dashboard Admin</h1>
            <p class="page-subtitle">Sistem Pengurusan MRK Engineering</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon total">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-label">Jumlah Staff</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon admin">
                    <i class="fas fa-user-shield"></i>
                </div>
                <div class="stat-number"><?php echo isset($role_counts['admin']) ? $role_counts['admin'] : 0; ?></div>
                <div class="stat-label">Admin</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon supervisor">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div class="stat-number"><?php echo isset($role_counts['supervisor']) ? $role_counts['supervisor'] : 0; ?></div>
                <div class="stat-label">Supervisor</div>
            </div>

            <div class="stat-card">
                <div class="stat-icon pic">
                    <i class="fas fa-user"></i>
                </div>
                <div class="stat-number"><?php echo isset($role_counts['pic']) ? $role_counts['pic'] : 0; ?></div>
                <div class="stat-label">PIC</div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="recent-section">
            <h2 class="section-title">
                <i class="fas fa-clock"></i>
                Staff Terkini
            </h2>
            <div class="recent-users">
                <?php
                if (mysqli_num_rows($recent_users_result) > 0) {
                    while ($user = mysqli_fetch_assoc($recent_users_result)) {
                        $roleClass = 'role-' . $user['role'];
                        ?>
                        <div class="user-item">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars($user['name']); ?></div>
                                <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                            </div>
                            <span class="user-role <?php echo $roleClass; ?>">
                                <?php echo strtoupper($user['role']); ?>
                            </span>
                        </div>
                        <?php
                    }
                } else {
                    ?>
                    <div style="text-align: center; color: #666; padding: 2rem;">
                        <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; color: #ddd;"></i>
                        <p>Tiada staff dijumpai</p>
                    </div>
                    <?php
                }
                ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2 class="section-title">
                <i class="fas fa-bolt"></i>
                Tindakan Pantas
            </h2>
            <div class="actions-grid">
                <a href="admin_accounts.php" class="action-btn">
                    <div class="action-icon users">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700;">Pengurusan Akaun</div>
                        <div style="font-size: 0.9rem; color: #666;">Tambah, sunting atau padamkan akaun staff</div>
                    </div>
                </a>

                <a href="logout.php" class="action-btn">
                    <div class="action-icon logout">
                        <i class="fas fa-sign-out-alt"></i>
                    </div>
                    <div>
                        <div style="font-weight: 700;">Log Keluar</div>
                        <div style="font-size: 0.9rem; color: #666;">Keluar dari sistem</div>
                    </div>
                </a>
            </div>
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

        // Add card hover effects
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.stat-card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px) scale(1.02)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                });
            });
        });
    </script>
</body>
</html>

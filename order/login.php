<?php
//connect to sql database
require('config.php');
//login session
session_start();

$popup_message = '';
$popup_type = '';

//semak sama ada data dengan email telah dihantar
if (isset($_POST['submit'])) {
	//pembolehubah untuk memegang data yang dihantar
	$user = $_POST['email'];
	$pass = $_POST['password'];
	
	//arahan sql akan dilaksanakan - Updated to use 'users' table instead of 'login'
	$query = mysqli_query($con, "SELECT * FROM users WHERE email = '$user'");

	if(mysqli_num_rows($query) == 0)
	{
		//papar mesej popup jika login gagal
		$popup_message = 'Email atau Kata Laluan tidak sepadan.';
		$popup_type = 'error';
	}
	else
  	{
    	$row=mysqli_fetch_assoc($query);
    	
    	// Check if password is hashed (starts with $2y$)
    	if (strpos($row['password'], '$2y$') === 0) {
    		// Password is hashed, use password_verify()
    		$password_valid = password_verify($pass, $row['password']);
    	} else {
    		// Password is plain text, compare directly
    		$password_valid = ($pass === $row['password']);
    	}
    	
    	if ($password_valid) {
    		$_SESSION['email']=$row['email'];
    		$_SESSION['position']=$row['role']; // Changed from 'position' to 'role' to match users table
    		
    		//buka page admin - Updated role names to match database enum values
    		if ($row['role'] == "supervisor")
    		{
      	 		$popup_message = 'Log masuk berjaya!';
				$popup_type = 'success';
				echo "<script>setTimeout(function() { window.location = 'sv_dashboard.php'; }, 1500);</script>";
    		}
    		else if ($row['role'] == "pic")
    		{
       			$popup_message = 'Log masuk berjaya!';
				$popup_type = 'success';
				echo "<script>setTimeout(function() { window.location = 'displayItem2.php'; }, 1500);</script>";
    		}
    		else if ($row['role'] == "admin")
    		{
       			$popup_message = 'Log masuk berjaya!';
				$popup_type = 'success';
				echo "<script>setTimeout(function() { window.location = 'admin_dashboard.php'; }, 1500);</script>";
    		}
    	} else {
    		// Password verification failed
    		$popup_message = 'Email atau Kata Laluan tidak sepadan.';
			$popup_type = 'error';
    	}
  }
}
?>

<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pengurusan Equipment - MRK Engineering</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
            position: relative;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="rgba(255,255,255,0.03)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            pointer-events: none;
        }

        .login-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            padding: 2.5rem;
            width: 100%;
            max-width: 450px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.2);
            position: relative;
            backdrop-filter: blur(10px);
        }

        .header-section {
            margin-bottom: 2rem;
            border-bottom: 2px solid #e8f4fd;
            padding-bottom: 1.5rem;
        }

        .logo {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            color: white;
            font-size: 1.8rem;
            box-shadow: 0 4px 15px rgba(30, 60, 114, 0.3);
        }

        .login-title {
            font-size: 1.8rem;
            color: #1e3c72;
            margin-bottom: 0.5rem;
            font-weight: 700;
            letter-spacing: -0.5px;
        }

        .login-subtitle {
            color: #666;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .department-info {
            color: #1e3c72;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #1e3c72;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .input-group {
            position: relative;
        }

        .input-group i {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #1e3c72;
            font-size: 1.1rem;
        }

        .form-control {
            width: 100%;
            padding: 0.9rem 1rem 0.9rem 3rem;
            border: 2px solid #e1e8f0;
            border-radius: 6px;
            font-size: 1rem;
            transition: all 0.3s;
            outline: none;
            background: #f8fafc;
        }

        .form-control:focus {
            border-color: #1e3c72;
            box-shadow: 0 0 0 3px rgba(30, 60, 114, 0.1);
            background: white;
        }

        .btn-login {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(30, 60, 114, 0.3);
            background: linear-gradient(135deg, #2a5298 0%, #1e3c72 100%);
        }

        .forgot-password {
            color: #1e3c72;
            text-decoration: none;
            font-size: 0.85rem;
            transition: color 0.3s;
            font-weight: 500;
        }

        .forgot-password:hover {
            color: #2a5298;
            text-decoration: underline;
        }

        .footer {
            margin-top: 2rem;
            padding-top: 1rem;
            border-top: 1px solid #e8f4fd;
            color: #666;
            font-size: 0.8rem;
        }

        .company-name {
            color: #1e3c72;
            font-weight: 700;
        }

        .security-notice {
            background: #e8f4fd;
            border: 1px solid #b3d9f2;
            border-radius: 4px;
            padding: 0.75rem;
            margin-top: 1rem;
            font-size: 0.8rem;
            color: #1e3c72;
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

        @media (max-width: 480px) {
            .login-container {
                margin: 1rem;
                padding: 2rem;
            }
            
            .login-title {
                font-size: 1.5rem;
            }
        }

        /* Animation for form elements */
        .form-group {
            animation: fadeInUp 0.6s ease-out;
        }

        .form-group:nth-child(1) { animation-delay: 0.1s; }
        .form-group:nth-child(2) { animation-delay: 0.2s; }
        .btn-login { animation-delay: 0.3s; }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body>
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

    <div class="login-container">
        <div class="header-section">
            <div class="logo">
                <i class="fas fa-shield-alt"></i>
            </div>
            <h1 class="login-title">Sistem Pengurusan Equipment</h1>
        
            <p class="department-info">MRK Engineering Sdn Bhd</p>
        </div>

        <form method="POST">
            <div class="form-group">
                <label for="email">Alamat Emel</label>
                <div class="input-group">
                    <i class="fas fa-envelope"></i>
                    <input type="email" name="email" id="email" class="form-control" 
                           placeholder="Masukkan alamat emel anda" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="password">Kata Laluan</label>
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" id="password" class="form-control" 
                           placeholder="Masukkan kata laluan anda" required>
                </div>
            </div>

            <button type="submit" name="submit" class="btn-login">
                <i class="fas fa-sign-in-alt"></i> Log Masuk
            </button>
        </form>

        <a href="#" class="forgot-password">
            <i class="fas fa-question-circle"></i> Lupa kata laluan? Hubungi Pentadbir Sistem
        </a>

      
        <div class="footer">
            <p>&copy; 2024 <span class="company-name">MRK Engineering Sdn Bhd</span></p>
        </div>
    </div>

    <script>
        // Show popup if there's a message
        <?php if (!empty($popup_message)): ?>
        window.onload = function() {
            showPopup('<?php echo $popup_type; ?>', '<?php echo $popup_message; ?>');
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

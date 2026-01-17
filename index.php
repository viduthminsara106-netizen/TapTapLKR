<?php
require_once 'config.php';

if (isset($_SESSION['user_mobile'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['register'])) {
        // Registration
        $mobile = $_POST['mobile'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $referral_code = generateReferralCode();
        
        // Check if user exists
        if (getUserByMobile($mobile)) {
            $error = 'Mobile number already registered!';
        } else {
            // Handle referral
            $referred_by = null;
            if (!empty($_POST['referral_code'])) {
                $referrer = getUserByMobile($_POST['referral_code']);
                if ($referrer) {
                    $referred_by = $_POST['referral_code'];
                }
            }
            
            $stmt = $pdo->prepare("INSERT INTO users (mobile, password, referral_code, referred_by) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$mobile, $password, $referral_code, $referred_by])) {
                // Reward referrer
                if ($referred_by) {
                    updateUserBalance($referred_by, 10, 'add');
                    addTransaction($referred_by, 'referral', 10, 'Referral bonus from ' . $mobile);
                }
                $success = 'Registration successful! Please login.';
            }
        }
    } elseif (isset($_POST['login'])) {
        // Login
        $mobile = $_POST['mobile'];
        $user = getUserByMobile($mobile);
        
        if ($user && password_verify($_POST['password'], $user['password'])) {
            $_SESSION['user_mobile'] = $mobile;
            $_SESSION['user_data'] = $user;
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid mobile number or password!';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Login/Register</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="particles"></div>
    
    <div class="container">
        <div class="form-container glass">
            <div class="form-toggle">
                <button class="toggle-btn active" onclick="showLogin()">Login</button>
                <button class="toggle-btn" onclick="showRegister()">Register</button>
            </div>
            
            <form id="loginForm" class="form active" method="POST">
                <h2><i class="fas fa-coins"></i> Welcome Back</h2>
                
                <?php if ($error && isset($_POST['login'])): ?>
                    <div class="alert error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="input-group">
                    <i class="fas fa-mobile-alt"></i>
                    <input type="text" name="mobile" placeholder="Mobile Number" required>
                </div>
                
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                
                <div class="remember-me">
                    <label><input type="checkbox" name="remember"> Remember me</label>
                </div>
                
                <button type="submit" name="login" class="btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </button>
            </form>
            
            <form id="registerForm" class="form" method="POST">
                <h2><i class="fas fa-user-plus"></i> Create Account</h2>
                
                <?php if ($error && isset($_POST['register'])): ?>
                    <div class="alert error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <div class="input-group">
                    <i class="fas fa-mobile-alt"></i>
                    <input type="text" name="mobile" placeholder="Mobile Number" required>
                </div>
                
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                
                <div class="input-group">
                    <i class="fas fa-gift"></i>
                    <input type="text" name="referral_code" placeholder="Referral Code (Optional)">
                </div>
                
                <button type="submit" name="register" class="btn-primary">
                    <i class="fas fa-user-plus"></i> Register
                </button>
            </form>
        </div>
        
        <div class="info-panel glass">
            <h1><i class="fas fa-coins"></i> LKR Coin Mining</h1>
            <p>Mine LKR coins by tapping! Join the revolution of digital currency mining in Sri Lanka.</p>
            <div class="features">
                <div class="feature">
                    <i class="fas fa-hand-pointer"></i>
                    <span>Simple Tapping</span>
                </div>
                <div class="feature">
                    <i class="fas fa-crown"></i>
                    <span>VIP Packages</span>
                </div>
                <div class="feature">
                    <i class="fas fa-users"></i>
                    <span>Referral System</span>
                </div>
                <div class="feature">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Real Payouts</span>
                </div>
            </div>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
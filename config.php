<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'lkr_coin_mining');
define('DB_USER', 'root');
define('DB_PASS', '');

// Admin credentials
define('ADMIN_MOBILE', '0711452778');
define('ADMIN_PASSWORD', '12345678');

// Website settings
define('SITE_NAME', 'LKR Coin Mining');
define('BASE_URL', 'http://localhost/lkr-mining/');

try {
    $pdo = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

session_start();

function generateReferralCode() {
    return 'LKR' . rand(100000, 999999);
}

function getUserByMobile($mobile) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE mobile = ?");
    $stmt->execute([$mobile]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function updateUserBalance($mobile, $amount, $type = 'add') {
    global $pdo;
    if ($type == 'add') {
        $stmt = $pdo->prepare("UPDATE users SET balance = balance + ?, total_earned = total_earned + ? WHERE mobile = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE mobile = ?");
    }
    return $stmt->execute([$amount, $amount, $mobile]);
}

function addTransaction($user_mobile, $type, $amount, $description, $status = 'completed') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO transactions (user_mobile, type, amount, description, status) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([$user_mobile, $type, $amount, $description, $status]);
}
?>
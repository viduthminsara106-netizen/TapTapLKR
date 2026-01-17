<?php
require_once 'config.php';

if (!isset($_SESSION['user_mobile']) || $_SESSION['user_mobile'] != ADMIN_MOBILE) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['settings'])) {
    foreach ($_POST['settings'] as $key => $value) {
        $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        $stmt->execute([$value, $key]);
    }
    
    $_SESSION['success'] = 'Settings updated successfully!';
    header('Location: admin.php');
    exit;
}
?>
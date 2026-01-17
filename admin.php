<?php
require_once 'config.php';

// Check if admin
if (!isset($_SESSION['user_mobile']) || $_SESSION['user_mobile'] != ADMIN_MOBILE) {
    header('Location: index.php');
    exit;
}

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_balance'])) {
        $mobile = $_POST['mobile'];
        $amount = $_POST['amount'];
        $action = $_POST['action'];
        
        if ($action == 'add') {
            updateUserBalance($mobile, $amount, 'add');
            addTransaction($mobile, 'admin', $amount, 'Admin balance addition');
        } else {
            updateUserBalance($mobile, $amount, 'subtract');
            addTransaction($mobile, 'admin', -$amount, 'Admin balance deduction');
        }
        
        $success = "Balance updated successfully!";
    } elseif (isset($_POST['update_withdraw_status'])) {
        $user_mobile = $_POST['user_mobile'];
        $amount = $_POST['amount'];
        $status = $_POST['status'];
        
        if ($status == 'approved') {
            // Deduct from pending and add to balance deduction
            $stmt = $pdo->prepare("UPDATE users SET pending_withdraw = pending_withdraw - ? WHERE mobile = ?");
            $stmt->execute([$amount, $user_mobile]);
            
            // Update transaction status
            $stmt = $pdo->prepare("UPDATE transactions SET status = 'completed' WHERE user_mobile = ? AND type = 'withdraw' AND amount = ? AND status = 'pending'");
            $stmt->execute([$user_mobile, $amount]);
        } else {
            // Return to balance
            $stmt = $pdo->prepare("UPDATE users SET balance = balance + ?, pending_withdraw = pending_withdraw - ? WHERE mobile = ?");
            $stmt->execute([$amount, $amount, $user_mobile]);
            
            // Update transaction status
            $stmt = $pdo->prepare("UPDATE transactions SET status = 'rejected' WHERE user_mobile = ? AND type = 'withdraw' AND amount = ? AND status = 'pending'");
            $stmt->execute([$user_mobile, $amount]);
        }
        
        $success = "Withdrawal status updated!";
    }
}

// Get all users
$users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
$pending_withdrawals = $pdo->query("SELECT t.*, u.mobile FROM transactions t JOIN users u ON t.user_mobile = u.mobile WHERE t.type = 'withdraw' AND t.status = 'pending' ORDER BY t.created_at DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="admin-container">
        <header class="admin-header">
            <h1><i class="fas fa-coins"></i> Admin Panel</h1>
            <div class="admin-info">
                <span>Admin: <?php echo ADMIN_MOBILE; ?></span>
                <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </header>

        <nav class="admin-nav">
            <button class="nav-btn active" onclick="showAdminTab('users')">
                <i class="fas fa-users"></i> Users
            </button>
            <button class="nav-btn" onclick="showAdminTab('withdrawals')">
                <i class="fas fa-money-bill-wave"></i> Withdrawals
            </button>
            <button class="nav-btn" onclick="showAdminTab('transactions')">
                <i class="fas fa-history"></i> Transactions
            </button>
            <button class="nav-btn" onclick="showAdminTab('settings')">
                <i class="fas fa-cog"></i> Settings
            </button>
        </nav>

        <main class="admin-content">
            <?php if (isset($success)): ?>
            <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Users Tab -->
            <div id="users" class="admin-tab active">
                <h2>User Management</h2>
                <div class="users-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Mobile</th>
                                <th>Balance</th>
                                <th>Pending Withdraw</th>
                                <th>VIP Level</th>
                                <th>Referrals</th>
                                <th>Total Earned</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['mobile']; ?></td>
                                <td>LKR <?php echo number_format($user['balance'], 4); ?></td>
                                <td>LKR <?php echo number_format($user['pending_withdraw'], 4); ?></td>
                                <td><?php echo $user['vip_level']; ?></td>
                                <td><?php echo getReferralCount($user['mobile']); ?></td>
                                <td>LKR <?php echo number_format($user['total_earned'], 4); ?></td>
                                <td>
                                    <button class="btn-small" onclick="showBalanceModal('<?php echo $user['mobile']; ?>')">
                                        <i class="fas fa-edit"></i> Balance
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Withdrawals Tab -->
            <div id="withdrawals" class="admin-tab">
                <h2>Pending Withdrawals</h2>
                <div class="withdrawals-table">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pending_withdrawals as $withdrawal): ?>
                            <tr>
                                <td><?php echo $withdrawal['mobile']; ?></td>
                                <td>LKR <?php echo number_format($withdrawal['amount'], 2); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($withdrawal['created_at'])); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_mobile" value="<?php echo $withdrawal['mobile']; ?>">
                                        <input type="hidden" name="amount" value="<?php echo $withdrawal['amount']; ?>">
                                        <button type="submit" name="status" value="approved" class="btn-approve">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                        <button type="submit" name="status" value="rejected" class="btn-reject">
                                            <i class="fas fa-times"></i> Reject
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Transactions Tab -->
            <div id="transactions" class="admin-tab">
                <h2>Recent Transactions</h2>
                <div class="transactions-table">
                    <?php
                    $transactions = $pdo->query("SELECT t.*, u.mobile FROM transactions t JOIN users u ON t.user_mobile = u.mobile ORDER BY t.created_at DESC LIMIT 100")->fetchAll();
                    ?>
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                            <tr>
                                <td><?php echo $transaction['mobile']; ?></td>
                                <td><?php echo ucfirst($transaction['type']); ?></td>
                                <td>LKR <?php echo number_format($transaction['amount'], 4); ?></td>
                                <td><?php echo $transaction['description']; ?></td>
                                <td>
                                    <span class="status-<?php echo $transaction['status']; ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('Y-m-d H:i', strtotime($transaction['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Settings Tab -->
            <div id="settings" class="admin-tab">
                <h2>Website Settings</h2>
                <div class="settings-form">
                    <form method="POST" action="admin_settings.php">
                        <?php
                        $settings = $pdo->query("SELECT * FROM settings ORDER BY setting_key")->fetchAll();
                        foreach ($settings as $setting):
                        ?>
                        <div class="form-group">
                            <label><?php echo ucwords(str_replace('_', ' ', $setting['setting_key'])); ?></label>
                            <input type="text" name="settings[<?php echo $setting['setting_key']; ?>]" 
                                   value="<?php echo $setting['setting_value']; ?>" class="form-control">
                            <small><?php echo $setting['description']; ?></small>
                        </div>
                        <?php endforeach; ?>
                        <button type="submit" class="btn-primary">Save Settings</button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- Balance Modal -->
    <div id="balanceModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h3>Update User Balance</h3>
            <form method="POST">
                <input type="hidden" name="mobile" id="balanceUserMobile">
                <div class="form-group">
                    <label>Amount</label>
                    <input type="number" name="amount" step="0.0001" required>
                </div>
                <div class="form-group">
                    <label>Action</label>
                    <select name="action" required>
                        <option value="add">Add to Balance</option>
                        <option value="subtract">Subtract from Balance</option>
                    </select>
                </div>
                <button type="submit" name="update_balance" class="btn-primary">Update Balance</button>
            </form>
        </div>
    </div>

    <script src="assets/js/admin.js"></script>
</body>
</html>
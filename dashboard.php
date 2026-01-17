<?php
require_once 'config.php';

if (!isset($_SESSION['user_mobile'])) {
    header('Location: index.php');
    exit;
}

$user = getUserByMobile($_SESSION['user_mobile']);
$tap_value = getSetting('tap_value');
$vip_data = getVIPData($user['vip_level']);

// Update task2 if 24 hours have passed
$task2_update = strtotime($user['task2_last_updated']) + (24 * 3600);
if (time() >= $task2_update) {
    $stmt = $pdo->prepare("UPDATE users SET task2_completed = FALSE, task2_last_updated = NOW() WHERE mobile = ?");
    $stmt->execute([$user['mobile']]);
    $user['task2_completed'] = false;
}

function getSetting($key) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    return $stmt->fetchColumn();
}

function getVIPData($level) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM vip_packages WHERE level = ?");
    $stmt->execute([$level]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle tap action
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tap'])) {
    $current_tap_value = $user['vip_level'] > 0 ? $vip_data['tap_value'] : $tap_value;
    
    updateUserBalance($user['mobile'], $current_tap_value, 'add');
    addTransaction($user['mobile'], 'tap', $current_tap_value, 'Mining reward from tap');
    
    // Update session
    $user['balance'] += $current_tap_value;
    $_SESSION['user_data'] = $user;
    
    echo json_encode(['success' => true, 'balance' => number_format($user['balance'], 4), 'earned' => $current_tap_value]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Dashboard</title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="app-container">
        <!-- Header -->
        <header class="header glass">
            <div class="user-info">
                <div class="avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-details">
                    <span class="mobile"><?php echo $user['mobile']; ?></span>
                    <span class="vip-level">VIP <?php echo $user['vip_level']; ?></span>
                </div>
            </div>
            <div class="balance-info">
                <span class="label">Balance</span>
                <span class="balance">LKR <?php echo number_format($user['balance'], 4); ?></span>
            </div>
        </header>

        <!-- Navigation -->
        <nav class="nav-tabs glass">
            <button class="nav-tab active" onclick="showTab('home')">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </button>
            <button class="nav-tab" onclick="showTab('vip')">
                <i class="fas fa-crown"></i>
                <span>VIP</span>
            </button>
            <button class="nav-tab" onclick="showTab('tasks')">
                <i class="fas fa-tasks"></i>
                <span>Tasks</span>
            </button>
            <button class="nav-tab" onclick="showTab('team')">
                <i class="fas fa-users"></i>
                <span>Team</span>
            </button>
            <button class="nav-tab" onclick="showTab('payout')">
                <i class="fas fa-money-bill-wave"></i>
                <span>Payout</span>
            </button>
            <button class="nav-tab" onclick="showTab('profile')">
                <i class="fas fa-user"></i>
                <span>My</span>
            </button>
        </nav>

        <!-- Content Area -->
        <main class="content">
            <!-- Home Tab -->
            <div id="home" class="tab-content active">
                <div class="welcome-message">
                    <h2>Welcome to LKR Coin Mining! 🇱🇰</h2>
                    <p>Tap the hamster to mine LKR coins</p>
                </div>

                <div class="mining-area">
                    <div class="tap-counter">
                        <span id="tapCount">0</span> taps today
                    </div>
                    
                    <div class="hamster-container">
                        <img src="assets/images/hamster.png" alt="Hamster" class="hamster" id="tapHamster">
                        <div class="tap-effect" id="tapEffect"></div>
                    </div>

                    <div class="mining-stats">
                        <div class="stat">
                            <span class="label">Per Tap</span>
                            <span class="value"><?php echo $user['vip_level'] > 0 ? $vip_data['tap_value'] : $tap_value; ?> LKR</span>
                        </div>
                        <div class="stat">
                            <span class="label">Today's Earnings</span>
                            <span class="value" id="todayEarnings">0.0000 LKR</span>
                        </div>
                    </div>

                    <div class="timer" id="dailyTimer">
                        <i class="fas fa-clock"></i>
                        <span>Next daily update in: <span id="timerDisplay">24:00:00</span></span>
                    </div>
                </div>
            </div>

            <!-- VIP Tab -->
            <div id="vip" class="tab-content">
                <h2><i class="fas fa-crown"></i> VIP Packages</h2>
                <div class="vip-packages">
                    <?php
                    $stmt = $pdo->prepare("SELECT * FROM vip_packages ORDER BY level");
                    $stmt->execute();
                    $packages = $stmt->fetchAll();
                    
                    foreach ($packages as $package):
                    ?>
                    <div class="vip-card glass <?php echo $user['vip_level'] >= $package['level'] ? 'owned' : ''; ?>">
                        <div class="vip-header">
                            <h3><?php echo $package['name']; ?></h3>
                            <div class="vip-price">LKR <?php echo number_format($package['price'], 2); ?></div>
                        </div>
                        <div class="vip-benefits">
                            <div class="benefit">
                                <i class="fas fa-money-bill-wave"></i>
                                <span>Daily Profit: LKR <?php echo $package['daily_profit']; ?></span>
                            </div>
                            <div class="benefit">
                                <i class="fas fa-hand-pointer"></i>
                                <span>Per Tap: <?php echo $package['tap_value']; ?> LKR</span>
                            </div>
                        </div>
                        <?php if ($user['vip_level'] < $package['level']): ?>
                        <button class="btn-primary" onclick="buyVIP(<?php echo $package['level']; ?>)">
                            Upgrade Now
                        </button>
                        <?php else: ?>
                        <button class="btn-secondary" disabled>Owned</button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tasks Tab -->
            <div id="tasks" class="tab-content">
                <h2><i class="fas fa-tasks"></i> Daily Tasks</h2>
                <div class="tasks-list">
                    <div class="task-card glass <?php echo $user['task1_completed'] ? 'completed' : ''; ?>">
                        <div class="task-icon">
                            <i class="fab fa-telegram"></i>
                        </div>
                        <div class="task-details">
                            <h3>Join Telegram Channel</h3>
                            <p>Join our official Telegram channel</p>
                            <span class="reward">Reward: 10 LKR</span>
                        </div>
                        <?php if (!$user['task1_completed']): ?>
                        <a href="https://t.me/money_online_2025" target="_blank" class="btn-primary">Complete</a>
                        <?php else: ?>
                        <button class="btn-secondary" disabled>Completed</button>
                        <?php endif; ?>
                    </div>

                    <div class="task-card glass <?php echo $user['task2_completed'] ? 'completed' : ''; ?>">
                        <div class="task-icon">
                            <i class="fas fa-ad"></i>
                        </div>
                        <div class="task-details">
                            <h3>Watch Ads</h3>
                            <p>Watch advertisements to earn rewards</p>
                            <span class="reward">Reward: 10 LKR</span>
                        </div>
                        <?php if (!$user['task2_completed']): ?>
                        <button class="btn-primary" onclick="completeTask(2)">Watch Ads</button>
                        <?php else: ?>
                        <button class="btn-secondary" disabled>Completed</button>
                        <?php endif; ?>
                    </div>

                    <div class="task-card glass <?php echo $user['task3_completed'] ? 'completed' : ''; ?>">
                        <div class="task-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="task-details">
                            <h3>Refer 20 Friends</h3>
                            <p>Refer 20 friends to get bonus</p>
                            <span class="reward">Reward: 200 LKR</span>
                        </div>
                        <button class="btn-primary" onclick="shareReferral()">Share Link</button>
                    </div>
                </div>
            </div>

            <!-- Team Tab -->
            <div id="team" class="tab-content">
                <h2><i class="fas fa-users"></i> My Team</h2>
                <div class="team-stats">
                    <div class="stat-card glass">
                        <i class="fas fa-users"></i>
                        <div>
                            <span class="number"><?php echo getReferralCount($user['mobile']); ?></span>
                            <span class="label">Total Referrals</span>
                        </div>
                    </div>
                    <div class="stat-card glass">
                        <i class="fas fa-coins"></i>
                        <div>
                            <span class="number"><?php echo getReferralEarnings($user['mobile']); ?></span>
                            <span class="label">Referral Earnings</span>
                        </div>
                    </div>
                </div>
                
                <div class="referral-link glass">
                    <h3>Your Referral Link</h3>
                    <div class="link-container">
                        <input type="text" value="<?php echo BASE_URL; ?>?ref=<?php echo $user['referral_code']; ?>" readonly id="referralLink">
                        <button onclick="copyReferralLink()"><i class="fas fa-copy"></i></button>
                    </div>
                </div>
            </div>

            <!-- Payout Tab -->
            <div id="payout" class="tab-content">
                <h2><i class="fas fa-money-bill-wave"></i> Payout</h2>
                <div class="payout-options">
                    <div class="payout-card glass">
                        <h3><i class="fas fa-arrow-down"></i> Deposit</h3>
                        <div class="bank-details">
                            <p><strong>Name:</strong> N.V.Minsara</p>
                            <p><strong>Bank:</strong> Commercial Bank</p>
                            <p><strong>Account:</strong> 8020510080</p>
                            <p><strong>Fee:</strong> 10%</p>
                        </div>
                        <button class="btn-primary" onclick="openWhatsAppDeposit()">
                            <i class="fab fa-whatsapp"></i> Upload Receipt
                        </button>
                    </div>
                    
                    <div class="payout-card glass">
                        <h3><i class="fas fa-arrow-up"></i> Withdraw</h3>
                        <div class="withdraw-form">
                            <div class="input-group">
                                <label>Amount (Min: 500 LKR)</label>
                                <input type="number" id="withdrawAmount" min="500" step="0.01">
                            </div>
                            <div class="input-group">
                                <label>Bank Account</label>
                                <select id="withdrawBank">
                                    <option value="">Select Bank Account</option>
                                </select>
                            </div>
                            <p class="fee-info">Fee: 10%</p>
                        </div>
                        <button class="btn-primary" onclick="requestWithdrawal()">
                            <i class="fab fa-whatsapp"></i> Request Withdrawal
                        </button>
                    </div>
                </div>
            </div>

            <!-- Profile Tab -->
            <div id="profile" class="tab-content">
                <h2><i class="fas fa-user"></i> My Profile</h2>
                <div class="profile-info glass">
                    <div class="info-item">
                        <span class="label">Mobile Number</span>
                        <span class="value"><?php echo $user['mobile']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="label">My Team</span>
                        <span class="value"><?php echo getReferralCount($user['mobile']); ?> members</span>
                    </div>
                    <div class="info-item">
                        <span class="label">Total Earned</span>
                        <span class="value">LKR <?php echo number_format($user['total_earned'], 4); ?></span>
                    </div>
                </div>
                
                <div class="profile-actions">
                    <button class="btn-secondary" onclick="showBankAccounts()">
                        <i class="fas fa-university"></i> Bank Accounts
                    </button>
                    <button class="btn-secondary" onclick="showTransactions()">
                        <i class="fas fa-history"></i> Transaction History
                    </button>
                    <button class="btn-danger" onclick="logout()">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </button>
                </div>
                
                <div class="official-links">
                    <a href="https://t.me/money_online_2025" target="_blank" class="telegram-link">
                        <i class="fab fa-telegram"></i> Official Telegram Channel
                    </a>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/dashboard.js"></script>
</body>
</html>
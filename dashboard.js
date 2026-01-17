let todayEarnings = 0;
let tapCount = 0;

function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active class from all nav tabs
    document.querySelectorAll('.nav-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    
    // Add active class to clicked nav tab
    event.target.closest('.nav-tab').classList.add('active');
}

// Tap mining functionality
document.getElementById('tapHamster')?.addEventListener('click', function() {
    const hamster = this;
    const effect = document.getElementById('tapEffect');
    
    // Visual feedback
    hamster.style.transform = 'scale(0.95)';
    setTimeout(() => {
        hamster.style.transform = 'scale(1)';
    }, 100);
    
    // Show tap effect
    effect.textContent = '+' + (tapValue || 0.00001) + ' LKR';
    effect.classList.add('show');
    setTimeout(() => {
        effect.classList.remove('show');
    }, 1000);
    
    // Send tap to server
    fetch('dashboard.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'tap=true'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update balance display
            document.querySelector('.balance').textContent = 'LKR ' + data.balance;
            todayEarnings += parseFloat(data.earned);
            tapCount++;
            
            // Update today's earnings
            document.getElementById('todayEarnings').textContent = todayEarnings.toFixed(4) + ' LKR';
            document.getElementById('tapCount').textContent = tapCount;
        }
    });
});

// Update daily timer
function updateTimer() {
    const now = new Date();
    const tomorrow = new Date(now);
    tomorrow.setDate(tomorrow.getDate() + 1);
    tomorrow.setHours(0, 0, 0, 0);
    
    const diff = tomorrow - now;
    const hours = Math.floor(diff / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);
    
    document.getElementById('timerDisplay').textContent = 
        `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
}

setInterval(updateTimer, 1000);
updateTimer();

// WhatsApp functions
function openWhatsAppDeposit() {
    const message = `I want to deposit money to LKR Coin Mining. My mobile: ${userMobile}`;
    window.open(`https://wa.me/94711452778?text=${encodeURIComponent(message)}`, '_blank');
}

function requestWithdrawal() {
    const amount = document.getElementById('withdrawAmount').value;
    const bank = document.getElementById('withdrawBank').value;
    
    if (!amount || amount < 500) {
        alert('Minimum withdrawal amount is 500 LKR');
        return;
    }
    
    if (!bank) {
        alert('Please select a bank account');
        return;
    }
    
    const message = `I want to withdraw ${amount} LKR from LKR Coin Mining. My mobile: ${userMobile}, Bank: ${bank}`;
    window.open(`https://wa.me/94711452778?text=${encodeURIComponent(message)}`, '_blank');
}

function copyReferralLink() {
    const link = document.getElementById('referralLink');
    link.select();
    document.execCommand('copy');
    alert('Referral link copied to clipboard!');
}

function logout() {
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = 'logout.php';
    }
}

// Get user data from PHP
const userMobile = '<?php echo $user["mobile"]; ?>';
const tapValue = '<?php echo $user["vip_level"] > 0 ? $vip_data["tap_value"] : $tap_value; ?>';
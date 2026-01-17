-- Create database
CREATE DATABASE IF NOT EXISTS lkr_coin_mining;
USE lkr_coin_mining;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mobile VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    balance DECIMAL(10,4) DEFAULT 0.0000,
    pending_withdraw DECIMAL(10,4) DEFAULT 0.0000,
    vip_level INT DEFAULT 0,
    referral_code VARCHAR(20) UNIQUE,
    referred_by VARCHAR(20),
    total_earned DECIMAL(10,4) DEFAULT 0.0000,
    last_tap TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    daily_taps INT DEFAULT 0,
    task1_completed BOOLEAN DEFAULT FALSE,
    task2_completed BOOLEAN DEFAULT FALSE,
    task3_completed BOOLEAN DEFAULT FALSE,
    task2_last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Transactions table
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_mobile VARCHAR(20),
    type ENUM('deposit', 'withdraw', 'tap', 'referral', 'task', 'vip'),
    amount DECIMAL(10,4),
    description TEXT,
    status ENUM('pending', 'completed', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_mobile) REFERENCES users(mobile)
);

-- Bank accounts table
CREATE TABLE bank_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_mobile VARCHAR(20),
    account_name VARCHAR(100),
    bank_name VARCHAR(100),
    account_number VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_mobile) REFERENCES users(mobile)
);

-- VIP packages table
CREATE TABLE vip_packages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    level INT UNIQUE,
    name VARCHAR(50),
    price DECIMAL(10,2),
    daily_profit DECIMAL(10,2),
    tap_value DECIMAL(10,4),
    description TEXT
);

-- Insert VIP packages
INSERT INTO vip_packages (level, name, price, daily_profit, tap_value, description) VALUES
(1, 'VIP Level 1', 300.00, 10.00, 0.0001, 'Basic VIP package'),
(2, 'VIP Level 2', 500.00, 25.00, 0.0010, 'Standard VIP package'),
(3, 'VIP Level 3', 1000.00, 50.00, 0.0100, 'Premium VIP package'),
(4, 'VIP Level 4', 2000.00, 100.00, 0.1000, 'Ultimate VIP package');

-- Insert admin user
INSERT INTO users (mobile, password, balance, vip_level, referral_code) VALUES 
('0711452778', '$2y$10$YourHashedPasswordHere', 1000000.0000, 4, 'ADMIN001');

-- Settings table for website configuration
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(50) UNIQUE,
    setting_value TEXT,
    description TEXT
);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('tap_value', '0.00001', 'Base tap value for non-VIP users'),
('min_withdraw', '500.00', 'Minimum withdrawal amount'),
('withdraw_fee', '10', 'Withdrawal fee percentage'),
('deposit_fee', '10', 'Deposit fee percentage'),
('referral_bonus', '10.00', 'Referral bonus amount'),
('task1_reward', '10.00', 'Task 1 completion reward'),
('task3_reward', '200.00', 'Task 3 completion reward');
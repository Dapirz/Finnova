-- Buat database
CREATE DATABASE IF NOT EXISTS finnova;
USE finnova;

-- Tabel users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel accounts
CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    balance DECIMAL(10,2) DEFAULT 0.00,
    type ENUM('cash', 'bank', 'credit') DEFAULT 'cash',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Tabel categories
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Tabel transactions
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    account_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    note TEXT,
    type ENUM('income', 'expense') NOT NULL,
    date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- Tabel password_resets
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- === DATA DUMMY ===

-- User
INSERT INTO users (id, email, username, password) VALUES 
(1, 'user@example.com', 'john_doe', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
ON DUPLICATE KEY UPDATE email = email;

-- Akun
INSERT INTO accounts (id, user_id, name, balance, type) VALUES
(1, 1, 'Cash', 1000000.00, 'cash'),
(2, 1, 'BRI Savings', 2000000.00, 'bank'),
(3, 1, 'Credit Card', -500000.00, 'credit')
ON DUPLICATE KEY UPDATE name = name;

-- Kategori
INSERT INTO categories (id, user_id, name, type) VALUES
(1, 1, 'Salary', 'income'),
(2, 1, 'Freelance', 'income'),
(3, 1, 'Food & Dining', 'expense'),
(4, 1, 'Bills & Utilities', 'expense'),
(5, 1, 'Transportation', 'expense')
ON DUPLICATE KEY UPDATE name = name;

-- Hapus transaksi lama untuk user 1
DELETE FROM transactions WHERE user_id = 1;

-- Reset auto-increment
ALTER TABLE transactions AUTO_INCREMENT = 1;

-- Transaksi 10 hari: 23 Oktober – 1 November 2025
INSERT INTO transactions (user_id, account_id, category_id, amount, note, type, date) VALUES
-- Hari 1: 2025-10-23
(1, 2, 1, 2700000.00, 'Gaji bulan Oktober', 'income', '2025-10-23'),
(1, 1, 3, 15000.00, 'Makan siang', 'expense', '2025-10-23'),
(1, 1, 5, 8000.00, 'Ojek online ke kantor', 'expense', '2025-10-23'),

-- Hari 2: 2025-10-24
(1, 1, 3, 22000.00, 'Makan malam di restoran', 'expense', '2025-10-24'),
(1, 2, 4, 70100.00, 'Listrik bulanan', 'expense', '2025-10-24'),

-- Hari 3: 2025-10-25
(1, 1, 3, 12000.00, 'Sarapan di warung', 'expense', '2025-10-25'),
(1, 2, 2, 500000.00, 'Project freelance - pembayaran DP', 'income', '2025-10-25'),

-- Hari 4: 2025-10-26
(1, 1, 5, 15000.00, 'Bensin motor', 'expense', '2025-10-26'),
(1, 1, 3, 18000.00, 'Makan siang', 'expense', '2025-10-26'),

-- Hari 5: 2025-10-27
(1, 2, 2, 300000.00, 'Project freelance - pelunasan', 'income', '2025-10-27'),
(1, 1, 4, 50000.00, 'Pulsa & paket data', 'expense', '2025-10-27'),

-- Hari 6: 2025-10-28
(1, 1, 3, 25000.00, 'Makan malam keluarga', 'expense', '2025-10-28'),
(1, 1, 5, 10000.00, 'Parkir & transport', 'expense', '2025-10-28'),

-- Hari 7: 2025-10-29
(1, 2, 1, 2700000.00, 'Gaji tambahan (bonus)', 'income', '2025-10-29'),
(1, 1, 3, 13000.00, 'Makan siang', 'expense', '2025-10-29'),

-- Hari 8: 2025-10-30
(1, 1, 4, 120000.00, 'Tagihan air & internet', 'expense', '2025-10-30'),
(1, 1, 3, 20000.00, 'Makan malam', 'expense', '2025-10-30'),

-- Hari 9: 2025-10-31
(1, 2, 2, 200000.00, 'Jasa desain logo', 'income', '2025-10-31'),
(1, 1, 5, 25000.00, 'Taksi ke bandara', 'expense', '2025-10-31'),

-- Hari 10: 2025-11-01
(1, 1, 3, 17000.00, 'Sarapan pagi', 'expense', '2025-11-01'),
(1, 2, 4, 30000.00, 'Langganan software', 'expense', '2025-11-01'),
(1, 1, 3, 22000.00, 'Makan siang', 'expense', '2025-11-01');
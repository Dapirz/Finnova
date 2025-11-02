<?php
include 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Ambil total balance
$stmt = $pdo->prepare("SELECT SUM(balance) as total_balance FROM accounts WHERE user_id = ?");
$stmt->execute([$user_id]);
$balance = $stmt->fetch()['total_balance'] ?? 0;

// Ambil income & expense bulan ini
$today = date('Y-m-d');
$first_day_of_month = date('Y-m-01');
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions 
    WHERE user_id = ? AND date >= ?
");
$stmt->execute([$user_id, $first_day_of_month]);
$stats = $stmt->fetch();

$income = $stats['income'] ?? 0;
$expense = $stats['expense'] ?? 0;
$savings_rate = $income > 0 ? (($income - $expense) / $income) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Finnova</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo">
            <h2>Finnova</h2>
            <p>Personal Finance</p>
        </div>
        <nav>
            <ul>
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="transactions.php">Transactions</a></li>
                <li><a href="accounts.php">Accounts</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="analytics.php">Analytics</a></li>
                <li>
                    <a href="#" onclick="confirmLogout()" style="cursor: pointer;">
                        Logout
                    </a>
                </li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <div>
                <h1>Dashboard</h1>
                <p>Smart money management made simple</p>
            </div>
            <div style="display: flex; align-items: center; gap: 10px; font-size: 1rem; color: var(--text-dark);">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="36" height="36">
                    <path fill-rule="evenodd" d="M18.685 19.097A9.723 9.723 0 0021.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 003.065 7.097A9.716 9.716 0 0012 21.75a9.716 9.716 0 006.685-2.653zm-12.54-1.285A7.486 7.486 0 0112 15a7.486 7.486 0 015.855 2.812A8.224 8.224 0 0112 20.25a8.224 8.224 0 01-5.855-2.438zM15.75 9a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" clip-rule="evenodd" />
                </svg>
                <span><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
            </div>
        </div>

        <div class="search-bar">
            <input type="text" placeholder="Search transactions, budgets, goals, accounts...">
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="icon">💰</div>
                <div class="info">
                    <span>BALANCE</span>
                    <h3>Rp<?= number_format($balance, 2, ',', '.') ?></h3>
                    <small>Total available</small>
                </div>
                <div class="trend">📈</div>
            </div>
            <div class="stat-card income">
                <div class="icon">↑</div>
                <div class="info">
                    <span>INCOME</span>
                    <h3>Rp<?= number_format($income, 2, ',', '.') ?></h3>
                    <small>This month</small>
                </div>
                <div class="trend">📈</div>
            </div>
            <div class="stat-card expense">
                <div class="icon">↓</div>
                <div class="info">
                    <span>EXPENSES</span>
                    <h3>Rp<?= number_format(-$expense, 2, ',', '.') ?></h3>
                    <small>This month</small>
                </div>
                <div class="trend">📉</div>
            </div>
            <div class="stat-card savings">
                <div class="icon">🏆</div>
                <div class="info">
                    <span>SAVINGS</span>
                    <h3><?= round($savings_rate, 0) ?>%</h3>
                    <small>Saved this month</small>
                </div>
                <div class="trend">📈</div>
            </div>
        </div>

        <div class="section">
            <h2>AI Insights</h2>
            <div class="insight-box">
                <p><strong>More Data Needed for Insights</strong></p>
                <p>Add at least 5 transactions spanning at least 1 month to receive personalized financial insights and recommendations.</p>
                <span class="tag">medium</span>
            </div>
        </div>

        <div class="section">
            <h2>Spending Insights</h2>
            <div class="chart-container">
                <canvas id="spendingChart"></canvas>
            </div>
            <div class="view-all">
                <a href="analytics.php">View Analytics</a>
            </div>
        </div>
    </main>

    <script>
        function confirmLogout() {
            if (confirm('Yakin ingin keluar?')) {
                window.location.href = 'logout.php';
            }
        }

        // Chart.js example (dummy data)
        const ctx = document.getElementById('spendingChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Spending',
                    data: [12000, 15000, 10000, 18000, 20000, 16000],
                    borderColor: 'rgb(255, 99, 132)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                }
            }
        });
    </script>
</body>
</html>
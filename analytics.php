<?php
include 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Handle filter waktu
$filter = $_GET['filter'] ?? 'month';

if ($filter === 'custom' && isset($_GET['start_date']) && isset($_GET['end_date'])) {
    $date_from = $_GET['start_date'];
    $date_to = $_GET['end_date'];
    
    // Validasi tanggal
    if (strtotime($date_from) === false || strtotime($date_to) === false || $date_from > $date_to) {
        // Fallback ke bulan ini jika invalid
        $filter = 'month';
        $date_from = date('Y-m-01');
        $date_to = date('Y-m-d');
    }
} else {
    // Filter default
    $date_from = date('Y-m-01');
    $date_to = date('Y-m-d');
    
    if ($filter == 'day') {
        $date_from = date('Y-m-d');
    } elseif ($filter == 'year') {
        $date_from = date('Y-01-01');
    }
}

// === CHART 1: INCOME VS EXPENSE (LINE CHART) ===
$stmt = $pdo->prepare("
    SELECT 
        DATE(date) as transaction_date,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions 
    WHERE user_id = ? AND date BETWEEN ? AND ?
    GROUP BY DATE(date)
    ORDER BY transaction_date ASC
");
$stmt->execute([$user_id, $date_from, $date_to]);
$income_expense_data = $stmt->fetchAll();

// Format data untuk Chart.js
$dates = [];
$incomes = [];
$expenses = [];

foreach ($income_expense_data as $row) {
    $dates[] = $row['transaction_date'];
    $incomes[] = (float)$row['income'];
    $expenses[] = (float)$row['expense'];
}

// === CHART 2: CATEGORY DISTRIBUTION (PIE CHART) ===
$stmt = $pdo->prepare("
    SELECT c.name, SUM(t.amount) as total, c.type
    FROM transactions t
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ? AND t.date BETWEEN ? AND ?
    GROUP BY c.id, c.name, c.type
");
$stmt->execute([$user_id, $date_from, $date_to]);
$categories_data = $stmt->fetchAll();

// Generate dynamic colors for categories
$colors = [
    '#4f46e5', // indigo
    '#059669', // emerald
    '#f59e0b', // amber
    '#ec4899', // pink
    '#14b8a6', // teal
    '#8b5cf6', // violet
    '#f57c00', // orange
    '#3b82f6', // blue
    '#10b981', // green
    '#ef4444'  // red
];

$category_labels = [];
$category_data = [];
$category_colors = [];

foreach ($categories_data as $index => $row) {
    $category_labels[] = $row['name'];
    $category_data[] = (float)$row['total'];
    $category_colors[] = $colors[$index % count($colors)]; // Loop warna jika lebih dari 10 kategori
}

// Total income & expense
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions 
    WHERE user_id = ? AND date BETWEEN ? AND ?
");
$stmt->execute([$user_id, $date_from, $date_to]);
$totals = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Analytics - Finnova</title>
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
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="transactions.php">Transactions</a></li>
                <li><a href="accounts.php">Accounts</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="analytics.php" class="active">Analytics</a></li>
                <li><a href="#" onclick="confirmLogout()" style="cursor: pointer;">Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h1>Analytics</h1>
            <p>Visualize your spending and income</p>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; font-size: 1rem; color: var(--text-dark);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="36" height="36">
                <path fill-rule="evenodd" d="M18.685 19.097A9.723 9.723 0 0021.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 003.065 7.097A9.716 9.716 0 0012 21.75a9.716 9.716 0 006.685-2.653zm-12.54-1.285A7.486 7.486 0 0112 15a7.486 7.486 0 015.855 2.812A8.224 8.224 0 0112 20.25a8.224 8.224 0 01-5.855-2.438zM15.75 9a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
        </div>
    </div>

        <div class="filter-bar">
    <form method="GET" id="filterForm" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <label for="timeFilter">Filter Waktu:</label>
        <select name="filter" id="timeFilter" onchange="toggleCustomDate()" style="height: 36px; padding: 6px 10px; font-size: 14px; border: 1px solid #ccc; border-radius: 4px;">
            <option value="day" <?= ($filter == 'day') ? 'selected' : '' ?>>Hari Ini</option>
            <option value="month" <?= ($filter == 'month') ? 'selected' : '' ?>>Bulan Ini</option>
            <option value="year" <?= ($filter == 'year') ? 'selected' : '' ?>>Tahun Ini</option>
            <option value="custom" <?= ($filter == 'custom') ? 'selected' : '' ?>>Custom</option>
        </select>

        <!-- Input tanggal (selalu ada di DOM, tapi disembunyikan jika bukan custom) -->
        <input type="date" name="start_date"
               value="<?= htmlspecialchars($_GET['start_date'] ?? date('Y-m-01')) ?>"
               id="start_date"
               style="height: 36px; width: 130px; padding: 4px; font-size: 14px; border: 1px solid #ccc; border-radius: 4px; display: <?= ($filter == 'custom') ? 'inline-block' : 'none' ?>;">

        <span id="date-separator" style="display: <?= ($filter == 'custom') ? 'inline' : 'none' ?>;">–</span>

        <input type="date" name="end_date"
               value="<?= htmlspecialchars($_GET['end_date'] ?? date('Y-m-d')) ?>"
               id="end_date"
               style="height: 36px; width: 130px; padding: 4px; font-size: 14px; border: 1px solid #ccc; border-radius: 4px; display: <?= ($filter == 'custom') ? 'inline-block' : 'none' ?>;">

        <button type="submit" class="btn-primary"
                style="height: 36px; padding: 6px 12px; font-size: 14px; display: <?= ($filter == 'custom') ? 'inline-block' : 'none' ?>;">
            Terapkan
        </button>
    </form>
</div>

        <div class="stats-summary">
            <div class="stat">
                <h3>Total Income</h3>
                <p>Rp<?= number_format($totals['income'] ?? 0, 2, ',', '.') ?></p>
            </div>
            <div class="stat">
                <h3>Total Expense</h3>
                <p>Rp<?= number_format($totals['expense'] ?? 0, 2, ',', '.') ?></p>
            </div>
            <div class="stat">
                <h3>Net</h3>
                <p>Rp<?= number_format(($totals['income'] ?? 0) - ($totals['expense'] ?? 0), 2, ',', '.') ?></p>
            </div>
        </div>

        <!-- Chart 1: Income vs Expense -->
        <div class="chart-container">
            <h3>Trend Pemasukan & Pengeluaran</h3>
            <canvas id="incomeExpenseChart"></canvas>
        </div>

        <!-- Chart 2: Category Distribution -->
        <div class="chart-container">
            <h3>Distribusi Per Kategori</h3>
            <canvas id="categoryChart"></canvas>
        </div>

        <table style="width: 100%; border-collapse: collapse; font-size: 0.9rem;">
    <thead>
        <tr style="background: var(--gray-100); border-bottom: 2px solid var(--border);">
            <th style="padding: 10px; text-align: left; color: var(--text-dark);">Kategori</th>
            <th style="padding: 10px; text-align: left; color: var(--text-dark);">Jenis</th>
            <th style="padding: 10px; text-align: right; color: var(--text-dark);">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($categories_data as $row): ?>
            <tr style="border-bottom: 1px solid var(--border);">
                <td style="padding: 10px;"><?= htmlspecialchars($row['name']) ?></td>
                <td style="padding: 10px;"><?= ucfirst($row['type']) ?></td>
                <td style="padding: 10px; text-align: right;">Rp<?= number_format($row['total'], 2, ',', '.') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
    </main>

    <script>
        // Chart 1: Income vs Expense (Line Chart)
        const ctx1 = document.getElementById('incomeExpenseChart').getContext('2d');
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: <?= json_encode($dates) ?>,
                datasets: [
                    {
                        label: 'Pemasukan',
                        data: <?= json_encode($incomes) ?>,
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 128, 0.1)',
                        tension: 0.1
                    },
                    {
                        label: 'Pengeluaran',
                        data: <?= json_encode($expenses) ?>,
                        borderColor: '#ef4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.1
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(context.raw);
                                return label;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Jumlah (Rp)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Tanggal'
                        }
                    }
                }
            }
        });

        // Chart 2: Category Distribution (Pie Chart)
        const ctx2 = document.getElementById('categoryChart').getContext('2d');
        new Chart(ctx2, {
            type: 'pie',
            data: {
                labels: <?= json_encode($category_labels) ?>,
                datasets: [{
                    data: <?= json_encode($category_data) ?>,
                    backgroundColor: <?= json_encode($category_colors) ?>,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(context.raw);
                                return label;
                            }
                        }
                    }
                }
            }
        });

        function confirmLogout() {
    if (confirm('Yakin ingin keluar?')) {
        window.location.href = 'logout.php';
        }
}

    function toggleCustomDate() {
    const filter = document.getElementById('timeFilter').value;
    const show = filter === 'custom';
    document.getElementById('start_date').style.display = show ? 'inline-block' : 'none';
    document.getElementById('end_date').style.display = show ? 'inline-block' : 'none';
    document.getElementById('date-separator').style.display = show ? 'inline' : 'none';
    const submitBtn = document.querySelector('#filterForm button[type="submit"]');
    if (submitBtn) submitBtn.style.display = show ? 'inline-block' : 'none';

    // Jika bukan custom, langsung submit (opsional)
    if (!show) {
        document.getElementById('filterForm').submit();
    }
}
    </script>
</body>
</html>
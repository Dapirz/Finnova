<?php
include 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Handle add account
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_account'])) {
    $name = $_POST['name'] ?? '';
    $balance = $_POST['balance'] ?? 0;
    $type = $_POST['type'] ?? 'cash';

    if ($name) {
        $stmt = $pdo->prepare("INSERT INTO accounts (user_id, name, balance, type) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_id, $name, $balance, $type]);
        redirect('accounts.php?success=Akun+berhasil+dibuat');
    }
}

// Handle update balance
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_balance'])) {
    $account_id = $_POST['account_id'] ?? 0;
    $new_balance = $_POST['new_balance'] ?? 0;

    if ($account_id) {
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$new_balance, $account_id, $user_id]);
        redirect('accounts.php?success=Saldo+berhasil+diperbarui');
    }
}

// Handle delete account
if (isset($_GET['delete_account'])) {
    $account_id = $_GET['delete_account'];
    $stmt = $pdo->prepare("DELETE FROM accounts WHERE id = ? AND user_id = ?");
    $stmt->execute([$account_id, $user_id]);
    redirect('accounts.php?success=Akun+berhasil+dihapus');
}

// Get all accounts
$stmt = $pdo->prepare("SELECT * FROM accounts WHERE user_id = ?");
$stmt->execute([$user_id]);
$accounts = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Accounts - Finnova</title>
    <link rel="stylesheet" href="assets/css/style.css">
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
                <li><a href="accounts.php" class="active">Accounts</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><a href="analytics.php">Analytics</a></li>
                <li><a href="#" onclick="confirmLogout()" style="cursor: pointer;">Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h1>Accounts</h1>
            <p>Manage your money sources</p>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; font-size: 1rem; color: var(--text-dark);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="36" height="36">
                <path fill-rule="evenodd" d="M18.685 19.097A9.723 9.723 0 0021.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 003.065 7.097A9.716 9.716 0 0012 21.75a9.716 9.716 0 006.685-2.653zm-12.54-1.285A7.486 7.486 0 0112 15a7.486 7.486 0 015.855 2.812A8.224 8.224 0 0112 20.25a8.224 8.224 0 01-5.855-2.438zM15.75 9a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
        </div>
    </div>

        <div class="account-form">
            <h3>Tambah Akun Baru</h3>
            <form method="POST">
                <input type="text" name="name" placeholder="Nama Akun (misal: Cash, BRI)" required>
                <input type="number" name="balance" step="0.01" placeholder="Saldo Awal" required>
                <select name="type" required>
                    <option value="cash">Cash</option>
                    <option value="bank">Bank</option>
                    <option value="credit">Credit</option>
                </select>
                <button type="submit" name="add_account">Tambah Akun</button>
            </form>
        </div>

        <div class="accounts-list">
            <?php foreach ($accounts as $acc): ?>
                <div class="account-item">
                    <div class="icon">
                        <?php if ($acc['type'] == 'cash'): ?>💰
                        <?php elseif ($acc['type'] == 'bank'): ?>🏦
                        <?php else: ?>💳<?php endif; ?>
                    </div>
                    <div class="details">
                        <h4><?= htmlspecialchars($acc['name']) ?></h4>
                        <p><?= ucfirst($acc['type']) ?></p>
                    </div>
                    <div class="balance">
                        Rp<?= number_format($acc['balance'], 2, ',', '.') ?>
                    </div>
                    <div class="actions">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="account_id" value="<?= $acc['id'] ?>">
                            <input type="number" name="new_balance" value="<?= $acc['balance'] ?>" step="0.01">
                            <button type="submit" name="update_balance" class="btn-secondary">Update</button>
                        </form>
                        <a href="?delete_account=<?= $acc['id'] ?>" onclick="return confirm('Hapus akun ini?')" class="btn-danger">Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>
    <script>
function confirmLogout() {
    if (confirm('Yakin ingin keluar?')) {
        window.location.href = 'logout.php';
    }
}
</script>
</body>
</html>
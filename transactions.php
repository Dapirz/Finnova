<?php
include 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// === HANDLE DELETE TRANSACTION ===
if (isset($_GET['delete_transaction'])) {
    $transaction_id = (int)$_GET['delete_transaction'];

    // Ambil data transaksi sebelum dihapus (untuk koreksi saldo)
    $stmt = $pdo->prepare("SELECT account_id, type, amount FROM transactions WHERE id = ? AND user_id = ?");
    $stmt->execute([$transaction_id, $user_id]);
    $trans = $stmt->fetch();

    if ($trans) {
        // Koreksi saldo akun
        $stmt = $pdo->prepare("SELECT balance FROM accounts WHERE id = ? AND user_id = ?");
        $stmt->execute([$trans['account_id'], $user_id]);
        $current_balance = $stmt->fetch()['balance'] ?? 0;

        // Jika transaksi dihapus, balikkan efeknya
        $adjustment = $trans['type'] === 'income' ? -$trans['amount'] : $trans['amount'];
        $new_balance = $current_balance + $adjustment;

        $stmt = $pdo->prepare("UPDATE accounts SET balance = ? WHERE id = ?");
        $stmt->execute([$new_balance, $trans['account_id']]);

        // Hapus transaksi
        $stmt = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->execute([$transaction_id, $user_id]);

        redirect('transactions.php?success=Transaksi+berhasil+dihapus');
    } else {
        redirect('transactions.php?error=Transaksi+tidak+ditemukan');
    }
}

// === HANDLE ADD TRANSACTION ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_transaction'])) {
    $account_id = (int)($_POST['account_id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    $type = $_POST['type'] ?? 'expense';
    $date = $_POST['date'] ?? date('Y-m-d');

    if ($account_id && $category_id && $amount > 0) {
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, account_id, category_id, amount, note, type, date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $account_id, $category_id, $amount, $note, $type, $date]);

        // Update saldo akun
        $stmt = $pdo->prepare("SELECT balance FROM accounts WHERE id = ?");
        $stmt->execute([$account_id]);
        $current_balance = $stmt->fetch()['balance'] ?? 0;
        $new_balance = $current_balance + ($type === 'income' ? $amount : -$amount);
        $stmt = $pdo->prepare("UPDATE accounts SET balance = ? WHERE id = ?");
        $stmt->execute([$new_balance, $account_id]);

        redirect('transactions.php?success=Transaksi+berhasil+dibuat');
    } else {
        $error = 'Semua field wajib diisi dan jumlah harus > 0.';
    }
}

// === HANDLE EDIT TRANSACTION ===
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_transaction'])) {
    $transaction_id = (int)($_POST['transaction_id'] ?? 0);
    $account_id = (int)($_POST['account_id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    $type = $_POST['type'] ?? 'expense';
    $date = $_POST['date'] ?? date('Y-m-d');

    if ($transaction_id && $account_id && $category_id && $amount > 0) {
        // Ambil data lama
        $stmt = $pdo->prepare("SELECT account_id AS old_acc, type AS old_type, amount AS old_amount FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->execute([$transaction_id, $user_id]);
        $old = $stmt->fetch();

        if ($old) {
            // Koreksi saldo akun LAMA
            $stmt = $pdo->prepare("SELECT balance FROM accounts WHERE id = ?");
            $stmt->execute([$old['old_acc']]);
            $bal_old = $stmt->fetch()['balance'] ?? 0;
            $adjust_old = $old['old_type'] === 'income' ? -$old['old_amount'] : $old['old_amount'];
            $new_bal_old = $bal_old + $adjust_old;
            $stmt = $pdo->prepare("UPDATE accounts SET balance = ? WHERE id = ?");
            $stmt->execute([$new_bal_old, $old['old_acc']]);

            // Update transaksi
            $stmt = $pdo->prepare("UPDATE transactions SET account_id = ?, category_id = ?, amount = ?, note = ?, type = ?, date = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$account_id, $category_id, $amount, $note, $type, $date, $transaction_id, $user_id]);

            // Update saldo akun BARU
            $stmt = $pdo->prepare("SELECT balance FROM accounts WHERE id = ?");
            $stmt->execute([$account_id]);
            $bal_new = $stmt->fetch()['balance'] ?? 0;
            $adjust_new = $type === 'income' ? $amount : -$amount;
            $new_bal_new = $bal_new + $adjust_new;
            $stmt = $pdo->prepare("UPDATE accounts SET balance = ? WHERE id = ?");
            $stmt->execute([$new_bal_new, $account_id]);

            redirect('transactions.php?success=Transaksi+berhasil+diperbarui');
        }
    }
    $error = 'Gagal memperbarui transaksi.';
}

// === LOAD DATA ===
$stmt = $pdo->prepare("
    SELECT t.*, a.name as account_name, c.name as category_name 
    FROM transactions t
    JOIN accounts a ON t.account_id = a.id
    JOIN categories c ON t.category_id = c.id
    WHERE t.user_id = ?
    ORDER BY t.date DESC, t.created_at DESC
");
$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name FROM accounts WHERE user_id = ?");
$stmt->execute([$user_id]);
$accounts = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT id, name, type FROM categories WHERE user_id = ?");
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Transactions - Finnova</title>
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
                <li><a href="transactions.php" class="active">Transactions</a></li>
                <li><a href="accounts.php">Accounts</a></li>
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
            <h1>Transactions</h1>
            <p>Track all your financial activity</p>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; font-size: 1rem; color: var(--text-dark);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="36" height="36">
                <path fill-rule="evenodd" d="M18.685 19.097A9.723 9.723 0 0021.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 003.065 7.097A9.716 9.716 0 0012 21.75a9.716 9.716 0 006.685-2.653zm-12.54-1.285A7.486 7.486 0 0112 15a7.486 7.486 0 015.855 2.812A8.224 8.224 0 0112 20.25a8.224 8.224 0 01-5.855-2.438zM15.75 9a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
        </div>
    </div>

        <div class="search-bar">
            <input type="text" placeholder="Search transactions...">
        </div>

        <!-- Form Tambah Transaksi -->
        <div class="transaction-form">
            <h3>Tambah Transaksi</h3>
            <form method="POST" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                <select name="account_id" required>
                    <option value="">Pilih Akun</option>
                    <?php foreach ($accounts as $acc): ?>
                        <option value="<?= $acc['id'] ?>"><?= htmlspecialchars($acc['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="category_id" required>
                    <option value="">Pilih Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="amount" step="0.01" placeholder="Jumlah" min="0.01" required>
                <input type="text" name="note" placeholder="Catatan (opsional)">
                <select name="type" required>
                    <option value="income">Pemasukan</option>
                    <option value="expense" selected>Pengeluaran</option>
                </select>
                <input type="date" name="date" value="<?= date('Y-m-d') ?>" required style="width: auto;">
                <div style="grid-column: span 6; display: flex; justify-content: flex-end; align-items: end; gap: 10px;">
                    <button type="submit" name="add_transaction" class="btn-primary">Tambah</button>
                </div>
            </form>
        </div>

        <!-- Daftar Transaksi -->
        <div class="transactions-list">
            <?php foreach ($transactions as $t): ?>
                <div class="transaction-item">
                    <div class="icon <?= $t['type'] == 'income' ? 'green' : 'red' ?>">
                        <?= $t['type'] == 'income' ? '↑' : '↓' ?>
                    </div>
                    <div class="details">
                        <h4><?= htmlspecialchars($t['note'] ?: $t['category_name']) ?></h4>
                        <p><?= htmlspecialchars($t['category_name']) ?> • <?= $t['date'] ?></p>
                    </div>
                    <div class="amount <?= $t['type'] == 'income' ? 'green' : 'red' ?>">
                        <?= $t['type'] == 'income' ? '+' : '-' ?>Rp<?= number_format($t['amount'], 2, ',', '.') ?>
                    </div>
                    <div class="actions">
                        <button onclick="showEditTransaction(<?= $t['id'] ?>, <?= $t['account_id'] ?>, <?= $t['category_id'] ?>, <?= $t['amount'] ?>, '<?= addslashes($t['note']) ?>', '<?= $t['type'] ?>', '<?= $t['date'] ?>')" class="btn-secondary">Edit</button>
                        <a href="?delete_transaction=<?= $t['id'] ?>" onclick="return confirm('Hapus transaksi ini?')" class="btn-danger">Delete</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Modal Edit Transaksi -->
    <div id="editTransactionModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
        <div style="background:white; padding:20px; border-radius:8px; width:500px; max-width:90%;">
            <h3>Edit Transaksi</h3>
            <form method="POST">
                <input type="hidden" name="transaction_id" id="editTransactionId">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin: 10px 0;">
                    <select name="account_id" id="editAccount" required>
                        <option value="">Pilih Akun</option>
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= $acc['id'] ?>"><?= htmlspecialchars($acc['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="category_id" id="editCategory" required>
                        <option value="">Pilih Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="amount" id="editAmount" step="0.01" min="0.01" placeholder="Jumlah" required>
                    <input type="text" name="note" id="editNote" placeholder="Catatan (opsional)">
                    <select name="type" id="editType" required>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                    <input type="date" name="date" id="editDate" required>
                </div>
                <div style="display:flex; gap:10px; margin-top:15px;">
                    <button type="submit" name="edit_transaction" class="btn-primary" style="flex:1;">Simpan</button>
                    <button type="button" onclick="document.getElementById('editTransactionModal').style.display='none'" class="btn-danger" style="flex:1;">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showEditTransaction(id, accountId, categoryId, amount, note, type, date) {
            document.getElementById('editTransactionId').value = id;
            document.getElementById('editAccount').value = accountId;
            document.getElementById('editCategory').value = categoryId;
            document.getElementById('editAmount').value = amount;
            document.getElementById('editNote').value = note;
            document.getElementById('editType').value = type;
            document.getElementById('editDate').value = date;
            document.getElementById('editTransactionModal').style.display = 'flex';
        }

        // Opsional: sinkronkan tipe berdasarkan kategori (jika ingin otomatis)
        document.querySelectorAll('#editCategory option, select[name="category_id"] option').forEach(opt => {
            opt.addEventListener('click', function() {
                const type = this.getAttribute('data-type');
                if (type) {
                    const form = this.closest('form');
                    if (form) {
                        const typeSelect = form.querySelector('[name="type"]');
                        if (typeSelect) typeSelect.value = type;
                    }
                }
            });
        });

        function confirmLogout() {
    if (confirm('Yakin ingin keluar?')) {
        window.location.href = 'logout.php';
    }
}
    </script>
</body>
</html>
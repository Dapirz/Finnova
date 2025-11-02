<?php
include 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Handle add category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = $_POST['name'] ?? '';
    $type = $_POST['type'] ?? 'expense';

    if ($name) {
        $stmt = $pdo->prepare("INSERT INTO categories (user_id, name, type) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $name, $type]);
        redirect('categories.php?success=Kategori+berhasil+dibuat');
    }
}

// Handle edit category
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_category'])) {
    $category_id = $_POST['category_id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $type = $_POST['type'] ?? '';

    if ($category_id && $name) {
        $stmt = $pdo->prepare("UPDATE categories SET name = ?, type = ? WHERE id = ? AND user_id = ?");
        $stmt->execute([$name, $type, $category_id, $user_id]);
        redirect('categories.php?success=Kategori+berhasil+diperbarui');
    }
}

// Handle delete category
if (isset($_GET['delete_category'])) {
    $category_id = $_GET['delete_category'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
    $stmt->execute([$category_id, $user_id]);
    redirect('categories.php?success=Kategori+berhasil+dihapus');
}

// Get all categories
$stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ?");
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Categories - Finnova</title>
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
                <li><a href="accounts.php">Accounts</a></li>
                <li><a href="categories.php" class="active">Categories</a></li>
                <li><a href="analytics.php">Analytics</a></li>
                <li><a href="#" onclick="confirmLogout()" style="cursor: pointer;">Logout</a></li>
            </ul>
        </nav>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <div>
            <h1>Categories</h1>
            <p>Manage your income and expense categories</p>
        </div>
        <div style="display: flex; align-items: center; gap: 10px; font-size: 1rem; color: var(--text-dark);">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="36" height="36">
                <path fill-rule="evenodd" d="M18.685 19.097A9.723 9.723 0 0021.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 003.065 7.097A9.716 9.716 0 0012 21.75a9.716 9.716 0 006.685-2.653zm-12.54-1.285A7.486 7.486 0 0112 15a7.486 7.486 0 015.855 2.812A8.224 8.224 0 0112 20.25a8.224 8.224 0 01-5.855-2.438zM15.75 9a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" clip-rule="evenodd" />
            </svg>
            <span><?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
        </div>
    </div>

        <div class="category-form">
            <h3>Tambah Kategori Baru</h3>
            <form method="POST">
                <input type="text" name="name" placeholder="Nama Kategori (misal: Makan, Transport)" required>
                <select name="type" required>
                    <option value="income">Pemasukan</option>
                    <option value="expense">Pengeluaran</option>
                </select>
                <button type="submit" name="add_category" class="btn-primary">Tambah Kategori</button>
            </form>
        </div>

        <div class="categories-list">
            <h3>Daftar Kategori</h3>
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><?= htmlspecialchars($cat['name']) ?></td>
                            <td><?= ucfirst($cat['type']) ?></td>
                            <td>
                                <button onclick="showEditForm(<?= $cat['id'] ?>, '<?= addslashes($cat['name']) ?>', '<?= $cat['type'] ?>')" class="btn-secondary">Edit</button>
                                <a href="?delete_category=<?= $cat['id'] ?>" onclick="return confirm('Hapus kategori ini?')" class="btn-danger">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Edit Modal -->
    <div id="editModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
        <div style="background:white; padding:20px; border-radius:8px; width:400px;">
            <h3>Edit Kategori</h3>
            <form method="POST">
                <input type="hidden" name="category_id" id="editCategoryId">
                <input type="text" name="name" id="editCategoryName" placeholder="Nama Kategori" required style="width:100%; padding:8px; margin:10px 0; border:1px solid #ddd; border-radius:4px;">
                <select name="type" id="editCategoryType" required style="width:100%; padding:8px; margin:10px 0; border:1px solid #ddd; border-radius:4px;">
                    <option value="income">Pemasukan</option>
                    <option value="expense">Pengeluaran</option>
                </select>
                <div style="display:flex; gap:10px; margin-top:15px;">
                    <button type="submit" name="edit_category" class="btn-primary" style="flex:1;">Simpan</button>
                    <button type="button" onclick="document.getElementById('editModal').style.display='none'" class="btn-danger" style="flex:1;">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showEditForm(id, name, type) {
            document.getElementById('editCategoryId').value = id;
            document.getElementById('editCategoryName').value = name;
            document.getElementById('editCategoryType').value = type;
            document.getElementById('editModal').style.display = 'flex';
        }

        function confirmLogout() {
            if (confirm('Yakin ingin keluar?')) {
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>
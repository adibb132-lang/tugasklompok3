<?php
require_once '../config/database.php';
require_once '../auth/cek_login.php';

if (!isLoggedIn()) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$total_barang = $conn->query("
    SELECT COUNT(*) as total 
    FROM barang b
    JOIN user_gudang ug ON b.gudang_id = ug.gudang_id
    WHERE ug.user_id = $user_id
")->fetch_assoc()['total'] ?? 0;

$total_kategori = $conn->query("
    SELECT COUNT(*) as total 
    FROM kategori k
    JOIN gudang g ON k.gudang_id = g.id
    JOIN user_gudang ug ON g.id = ug.gudang_id
    WHERE ug.user_id = $user_id
")->fetch_assoc()['total'] ?? 0;

$total_supplier = $conn->query("
    SELECT COUNT(*) as total 
    FROM supplier s
    JOIN gudang g ON s.gudang_id = g.id
    JOIN user_gudang ug ON g.id = ug.gudang_id
    WHERE ug.user_id = $user_id
")->fetch_assoc()['total'] ?? 0;

$stok_habis = $conn->query("
    SELECT COUNT(*) as total 
    FROM barang b
    JOIN user_gudang ug ON b.gudang_id = ug.gudang_id
    WHERE ug.user_id = $user_id AND b.stok = 0
")->fetch_assoc()['total'] ?? 0;

$items = $conn->query("
    SELECT b.*, g.nama_gudang 
    FROM barang b
    JOIN gudang g ON b.gudang_id = g.id
    JOIN user_gudang ug ON g.id = ug.gudang_id
    WHERE ug.user_id = $user_id
    ORDER BY b.created_at DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Goodang WMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include_once '../layouts/header.php'; ?>

    <?php include_once '../layouts/sidebar.php'; ?>

    <div class="main">
        <div class="page-header">
            <div>
                <h1>Dashboard</h1>
                <p>Selamat datang, <?= $_SESSION['nama_depan'] ?? 'User' ?>! Berikut ringkasan sistem Anda.</p>
            </div>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="icon" style="background:#eef2ff;color:#4facfe;"><i class="fas fa-boxes"></i></div>
                <div class="number"><?= $total_barang ?></div>
                <div class="label">Total Barang</div>
            </div>
            <div class="stat-card">
                <div class="icon" style="background:#d4edda;color:#28a745;"><i class="fas fa-tags"></i></div>
                <div class="number"><?= $total_kategori ?></div>
                <div class="label">Kategori</div>
            </div>
            <div class="stat-card">
                <div class="icon" style="background:#fff3cd;color:#ffc107;"><i class="fas fa-truck"></i></div>
                <div class="number"><?= $total_supplier ?></div>
                <div class="label">Supplier</div>
            </div>
            <div class="stat-card">
                <div class="icon" style="background:#f8d7da;color:#dc3545;"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="number"><?= $stok_habis ?></div>
                <div class="label">Stok Habis</div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-clock"></i> Item Terbaru</h5>
                <a href="../barang/" style="color:#4facfe;text-decoration:none;font-size:14px;">Lihat Semua →</a>
            </div>
            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Item</th>
                            <th>Gudang</th>
                            <th>Stok</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($items && $items->num_rows > 0): ?>
                            <?php while($row = $items->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['kode_barang']) ?></td>
                                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                <td><?= htmlspecialchars($row['nama_gudang']) ?></td>
                                <td><?= number_format($row['stok']) ?> <?= htmlspecialchars($row['satuan'] ?? '') ?></td>
                                <td><span class="badge <?= htmlspecialchars($row['status']) ?>"><?= str_replace('_', ' ', ucfirst($row['status'])) ?></span></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" style="text-align:center;padding:30px;color:#999;">Belum ada data barang</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const menuBtn = document.querySelector('.btn-menu');
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && !menuBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });
    </script>
</body>
</html>


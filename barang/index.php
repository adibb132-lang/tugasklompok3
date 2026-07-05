<?php
require_once '../config/database.php';
require_once '../auth/cek_login.php';

if (!isLoggedIn()) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$gudang_list = $conn->query("
    SELECT g.*, ug.role 
    FROM gudang g
    JOIN user_gudang ug ON g.id = ug.gudang_id
    WHERE ug.user_id = $user_id
");

$selected_gudang_id = isset($_GET['gudang_id']) ? (int)$_GET['gudang_id'] : 0;

if ($selected_gudang_id == 0 && $gudang_list && $gudang_list->num_rows > 0) {
    $first_gudang = $gudang_list->fetch_assoc();
    $selected_gudang_id = $first_gudang['id'];
    $gudang_list->data_seek(0);
}

if (isset($_GET['delete']) && isAdmin()) {
    $id = (int)$_GET['delete'];
    $check = $conn->query("
        SELECT b.id FROM barang b
        JOIN user_gudang ug ON b.gudang_id = ug.gudang_id
        WHERE b.id = $id AND ug.user_id = $user_id
    ");
    if ($check && $check->num_rows > 0) {
        $conn->query("DELETE FROM barang WHERE id = $id");
    }
    header("Location: index.php" . ($selected_gudang_id > 0 ? "?gudang_id=$selected_gudang_id" : ""));
    exit();
}

$where_clause = "";
if ($selected_gudang_id > 0) {
    $where_clause = "AND b.gudang_id = $selected_gudang_id";
}

$items = $conn->query("
    SELECT b.*, s.nama_supplier, k.nama_kategori, g.nama_gudang
    FROM barang b 
    LEFT JOIN supplier s ON b.supplier_id = s.id
    LEFT JOIN kategori k ON b.kategori_id = k.id
    LEFT JOIN gudang g ON b.gudang_id = g.id
    WHERE b.gudang_id IN (
        SELECT gudang_id FROM user_gudang WHERE user_id = $user_id
    )
    $where_clause
    ORDER BY b.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Item | Goodang WMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include_once '../layouts/header.php'; ?>

    <?php include_once '../layouts/sidebar.php'; ?>

    <div class="main">
        <div class="page-header">
            <div>
                <h1>Daftar Item</h1>
                <p>Kelola semua item inventaris Anda</p>
            </div>
            <div class="header-actions">
                <a href="tambah.php<?= $selected_gudang_id > 0 ? '?gudang_id='.$selected_gudang_id : '' ?>" class="btn-add"><i class="fas fa-plus"></i> Tambah Item</a>
            </div>
        </div>

        <?php if ($gudang_list && $gudang_list->num_rows > 0): ?>
        <div class="card" style="margin-bottom:20px;">
            <div class="filter-section">
                <label for="gudang_filter"><i class="fas fa-warehouse"></i> Pilih Gudang:</label>
                <select id="gudang_filter" onchange="window.location.href='?gudang_id='+this.value">
                    <option value="0">Semua Gudang</option>
                    <?php while($gudang = $gudang_list->fetch_assoc()): ?>
                        <option value="<?= $gudang['id'] ?>" <?= $selected_gudang_id == $gudang['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($gudang['nama_gudang']) ?> 
                            (<?= $gudang['role'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
                <?php if ($selected_gudang_id > 0): ?>
                    <span class="warehouse-label"><i class="fas fa-check-circle"></i> Menampilkan: <?php 
                        $gudang_list->data_seek(0);
                        while($g = $gudang_list->fetch_assoc()) {
                            if($g['id'] == $selected_gudang_id) {
                                echo htmlspecialchars($g['nama_gudang']);
                                break;
                            }
                        }
                    ?></span>
                <?php endif; ?>
                <span style="margin-left:auto;color:#999;font-size:13px;">
                    <i class="fas fa-box"></i> Total: <?= $items->num_rows ?> item
                </span>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div style="overflow-x:auto;">
                <?php if ($items && $items->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Item</th>
                            <th>Kategori</th>
                            <th>Supplier</th>
                            <th>Gudang</th>
                            <th>Stok</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while($row = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><strong><?= htmlspecialchars($row['kode_barang']) ?></strong></td>
                            <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                            <td><?= htmlspecialchars($row['nama_kategori'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($row['nama_supplier'] ?? '-') ?></td>
                            <td><span class="warehouse-label"><?= htmlspecialchars($row['nama_gudang'] ?? '-') ?></span></td>
                            <td><?= number_format($row['stok']) ?> <?= htmlspecialchars($row['satuan'] ?? '') ?></td>
                            <td><span class="badge <?= htmlspecialchars($row['status']) ?>"><?= str_replace('_', ' ', ucfirst($row['status'])) ?></span></td>
                            <td>
                                <a href="edit.php?id=<?= $row['id'] ?>" class="btn-sm btn-warning"><i class="fas fa-edit"></i></a>
                                <?php if (isAdmin() || $_SESSION['role'] == 'admin'): ?>
                                <a href="?delete=<?= $row['id'] ?>&gudang_id=<?= $selected_gudang_id ?>" class="btn-sm btn-danger" onclick="return confirm('Yakin hapus item ini?')"><i class="fas fa-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <div class="no-items">
                        <i class="fas fa-box-open"></i>
                        <p>Belum ada data item untuk gudang ini.</p>
                        <a href="tambah.php<?= $selected_gudang_id > 0 ? '?gudang_id='.$selected_gudang_id : '' ?>" style="color:#4facfe;text-decoration:underline;">Tambah item pertama</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>


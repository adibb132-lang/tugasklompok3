<?php
require_once '../config/database.php';
require_once '../auth/cek_login.php';

if (!isLoggedIn()) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] ?? '') == 'admin';

$gudang_list = $conn->query("
    SELECT g.*, ug.role 
    FROM gudang g
    JOIN user_gudang ug ON g.id = ug.gudang_id
    WHERE ug.user_id = $user_id
    ORDER BY g.nama_gudang
");

if ($gudang_list->num_rows == 0) {
    header("Location: ../dashboard/?error=no_warehouse");
    exit();
}

$selected_gudang_id = isset($_GET['gudang_id']) ? (int)$_GET['gudang_id'] : 0;
if ($selected_gudang_id == 0 && $gudang_list->num_rows > 0) {
    $first = $gudang_list->fetch_assoc();
    $selected_gudang_id = $first['id'];
    $gudang_list->data_seek(0);
}

if (isset($_GET['delete']) && isAdmin()) {
    $id = (int)$_GET['delete'];
    
    $check = $conn->query("SELECT id FROM barang WHERE kategori_id = $id LIMIT 1");
    if ($check && $check->num_rows > 0) {
        $error = "Kategori tidak dapat dihapus karena masih digunakan oleh beberapa barang.";
    } else {
        $check_gudang = $conn->query("
            SELECT k.id FROM kategori k
            JOIN user_gudang ug ON k.gudang_id = ug.gudang_id
            WHERE k.id = $id AND ug.user_id = $user_id
        ");
        if ($check_gudang && $check_gudang->num_rows > 0) {
            $conn->query("DELETE FROM kategori WHERE id = $id");
            header("Location: ../kategori/?gudang_id=$selected_gudang_id");
            exit();
        } else {
            $error = "Anda tidak memiliki akses ke kategori ini.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $gudang_id = (int)$_POST['gudang_id'];
    $nama = $conn->real_escape_string($_POST['nama_kategori']);
    $deskripsi = $conn->real_escape_string($_POST['deskripsi'] ?? '');
    
    $check_gudang = $conn->query("
        SELECT id FROM user_gudang 
        WHERE user_id = $user_id AND gudang_id = $gudang_id
    ");
    
    if ($check_gudang->num_rows > 0) {
        $conn->query("
            INSERT INTO kategori (gudang_id, nama_kategori, deskripsi) 
            VALUES ($gudang_id, '$nama', '$deskripsi')
        ");
        header("Location: ../kategori/?gudang_id=$gudang_id");
        exit();
    } else {
        $error = "Anda tidak memiliki akses ke gudang ini.";
    }
}

$categories = $conn->query("
    SELECT k.*, g.nama_gudang 
    FROM kategori k
    JOIN gudang g ON k.gudang_id = g.id
    WHERE k.gudang_id = $selected_gudang_id
    ORDER BY k.nama_kategori
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori | Goodang WMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include_once '../layouts/header.php'; ?>

    <?php include_once '../layouts/sidebar.php'; ?>

    <div class="main">
        <div class="page-header">
            <div>
                <h1>Manajemen Kategori</h1>
                <p>Kelola kategori item inventaris</p>
            </div>
            <a href="../barang/<?= $selected_gudang_id > 0 ? '?gudang_id='.$selected_gudang_id : '' ?>" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Barang</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <?php if ($gudang_list->num_rows > 0): ?>
        <div class="card" style="margin-bottom:20px;">
            <div class="filter-section">
                <label for="gudang_filter"><i class="fas fa-warehouse"></i> Pilih Gudang:</label>
                <select id="gudang_filter" onchange="window.location.href='?gudang_id='+this.value">
                    <?php 
                    $gudang_list->data_seek(0);
                    while($gudang = $gudang_list->fetch_assoc()): 
                    ?>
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
                    <i class="fas fa-tags"></i> Total: <?= $categories->num_rows ?> kategori
                </span>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid-2">
            <div class="card">
                <h5><i class="fas fa-plus-circle"></i> Tambah Kategori</h5>
                <form method="POST">
                    <input type="hidden" name="gudang_id" value="<?= $selected_gudang_id ?>">
                    
                    <div class="form-group">
                        <label>Nama Kategori <span class="required">*</span></label>
                        <input type="text" name="nama_kategori" placeholder="Nama kategori" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" rows="2" placeholder="Deskripsi kategori"></textarea>
                    </div>
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Simpan</button>
                </form>
            </div>

            <div class="card">
                <h5><i class="fas fa-list"></i> Daftar Kategori</h5>
                <div style="overflow-x:auto;">
                    <?php if ($categories && $categories->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Deskripsi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['nama_kategori']) ?></strong></td>
                                <td><?= htmlspecialchars($row['deskripsi'] ?? '-') ?></td>
                                <td>
                                    <?php if (isAdmin()): ?>
                                    <a href="?delete=<?= $row['id'] ?>&gudang_id=<?= $selected_gudang_id ?>" class="btn-danger" onclick="return confirm('Yakin hapus kategori ini?')"><i class="fas fa-trash"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                        <p class="text-center">Belum ada kategori untuk gudang ini. <br>Silakan tambahkan kategori baru.</p>
                    <?php endif; ?>
                </div>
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


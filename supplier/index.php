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
    
    $check = $conn->query("SELECT id FROM barang WHERE supplier_id = $id LIMIT 1");
    if ($check && $check->num_rows > 0) {
        $error = "Supplier tidak dapat dihapus karena masih digunakan oleh beberapa barang.";
    } else {
        $check_gudang = $conn->query("
            SELECT s.id FROM supplier s
            JOIN user_gudang ug ON s.gudang_id = ug.gudang_id
            WHERE s.id = $id AND ug.user_id = $user_id
        ");
        if ($check_gudang && $check_gudang->num_rows > 0) {
            $conn->query("DELETE FROM supplier WHERE id = $id");
            header("Location: ../supplier/?gudang_id=$selected_gudang_id");
            exit();
        } else {
            $error = "Anda tidak memiliki akses ke supplier ini.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $gudang_id = (int)$_POST['gudang_id'];
    $nama_supplier = $conn->real_escape_string($_POST['nama_supplier']);
    $kontak = $conn->real_escape_string($_POST['kontak'] ?? '');
    $telepon = $conn->real_escape_string($_POST['telepon'] ?? '');
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $alamat = $conn->real_escape_string($_POST['alamat'] ?? '');
    
    $check_gudang = $conn->query("
        SELECT id FROM user_gudang 
        WHERE user_id = $user_id AND gudang_id = $gudang_id
    ");
    
    if ($check_gudang->num_rows > 0) {
        $conn->query("
            INSERT INTO supplier (gudang_id, nama_supplier, kontak, telepon, email, alamat) 
            VALUES ($gudang_id, '$nama_supplier', '$kontak', '$telepon', '$email', '$alamat')
        ");
        header("Location: ../supplier/?gudang_id=$gudang_id");
        exit();
    } else {
        $error = "Anda tidak memiliki akses ke gudang ini.";
    }
}

$suppliers = $conn->query("
    SELECT s.*, g.nama_gudang 
    FROM supplier s
    JOIN gudang g ON s.gudang_id = g.id
    WHERE s.gudang_id = $selected_gudang_id
    ORDER BY s.nama_supplier
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supplier | Goodang WMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="../dashboard/" class="brand">Goodang <span>WMS</span></a>
        <div class="nav-right">
            <span><i class="fas fa-user-circle"></i> <?= $_SESSION['nama_depan'] ?? 'User' ?></span>
            <button class="btn-menu" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
            <button class="btn-logout" onclick="window.location.href='../auth/logout.php'"><i class="fas fa-sign-out-alt"></i> Keluar</button>
        </div>
    </nav>

    <?php include_once '../layouts/sidebar.php'; ?>

    <div class="main">
        <div class="page-header">
            <div>
                <h1>Manajemen Supplier</h1>
                <p>Kelola data supplier / pemasok barang</p>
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
                    <i class="fas fa-truck"></i> Total: <?= $suppliers->num_rows ?> supplier
                </span>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid-2">
            <div class="card">
                <h5><i class="fas fa-plus-circle"></i> Tambah Supplier</h5>
                <form method="POST">
                    <input type="hidden" name="gudang_id" value="<?= $selected_gudang_id ?>">
                    
                    <div class="form-group">
                        <label>Nama Supplier <span class="required">*</span></label>
                        <input type="text" name="nama_supplier" placeholder="Nama supplier / perusahaan" required>
                    </div>
                    <div class="form-group">
                        <label>Kontak</label>
                        <input type="text" name="kontak" placeholder="Nama kontak / PIC">
                    </div>
                    <div class="form-group">
                        <label>Telepon</label>
                        <input type="text" name="telepon" placeholder="Nomor telepon">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" placeholder="Email supplier">
                    </div>
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" rows="2" placeholder="Alamat lengkap supplier"></textarea>
                    </div>
                    <button type="submit" class="btn-save"><i class="fas fa-save"></i> Simpan</button>
                </form>
            </div>

            <div class="card">
                <h5><i class="fas fa-list"></i> Daftar Supplier</h5>
                <div style="overflow-x:auto;">
                    <?php if ($suppliers && $suppliers->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Supplier</th>
                                <th>Kontak</th>
                                <th>Telepon</th>
                                <th>Email</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $suppliers->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($row['nama_supplier']) ?></strong></td>
                                <td><?= htmlspecialchars($row['kontak'] ?: '-') ?></td>
                                <td><?= htmlspecialchars($row['telepon'] ?: '-') ?></td>
                                <td><?= htmlspecialchars($row['email'] ?: '-') ?></td>
                                <td>
                                    <?php if (isAdmin()): ?>
                                    <a href="?delete=<?= $row['id'] ?>&gudang_id=<?= $selected_gudang_id ?>" class="btn-danger" onclick="return confirm('Yakin hapus supplier ini?')"><i class="fas fa-trash"></i></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                        <p class="text-center">Belum ada supplier untuk gudang ini. <br>Silakan tambahkan supplier baru.</p>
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


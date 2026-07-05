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

if ($selected_gudang_id > 0) {
    $last = $conn->query("
        SELECT kode_barang 
        FROM barang 
        WHERE gudang_id = $selected_gudang_id 
        ORDER BY id DESC LIMIT 1
    ");
    if ($last && $last->num_rows > 0) {
        $last_code = $last->fetch_assoc()['kode_barang'];
        $num = (int)substr($last_code, 3) + 1;
        $kode_barang = 'BRG' . str_pad($num, 4, '0', STR_PAD_LEFT);
    } else {
        $kode_barang = 'BRG0001';
    }
} else {
    $kode_barang = 'BRG0001';
}

$categories = $conn->query("
    SELECT * FROM kategori 
    WHERE gudang_id = $selected_gudang_id 
    ORDER BY nama_kategori
");

$suppliers = $conn->query("
    SELECT * FROM supplier 
    WHERE gudang_id = $selected_gudang_id 
    ORDER BY nama_supplier
");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $gudang_id = (int)$_POST['gudang_id'];
    $kode_barang = trim($_POST['kode_barang']);
    $nama_barang = trim($_POST['nama_barang']);
    $kategori_id = !empty($_POST['kategori_id']) ? (int)$_POST['kategori_id'] : null;
    $supplier_id = !empty($_POST['supplier_id']) ? (int)$_POST['supplier_id'] : null;
    $stok = (int)$_POST['stok'];
    $satuan = trim($_POST['satuan']);
    $deskripsi = trim($_POST['deskripsi']);
    
    $status = isset($_POST['status']) && !empty($_POST['status']) ? $_POST['status'] : 'ada';
    $valid_status = ['ada', 'stok_habis', 'dihentikan', 'masuk', 'keluar'];
    if (!in_array($status, $valid_status)) {
        $status = 'ada';
    }
    
    $check_gudang = $conn->query("
        SELECT id FROM user_gudang 
        WHERE user_id = $user_id AND gudang_id = $gudang_id
    ");
    
    if ($check_gudang->num_rows == 0) {
        $error = "Anda tidak memiliki akses ke gudang ini.";
    } else {
        $stmt = $conn->prepare("INSERT INTO barang (
            gudang_id, kode_barang, nama_barang, kategori_id, supplier_id, stok, satuan, deskripsi, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "issiiisss",
            $gudang_id, $kode_barang, $nama_barang, $kategori_id, $supplier_id,
            $stok, $satuan, $deskripsi, $status
        );

        if ($stmt->execute()) {
            header("Location: ../barang/?gudang_id=$gudang_id");
            exit();
        } else {
            $error = "Gagal menambahkan: " . $conn->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Item | Goodang WMS</title>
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
                <h1>Tambah Item</h1>
                <p>Tambahkan item baru ke inventaris</p>
            </div>
            <a href="../barang/<?= $selected_gudang_id > 0 ? '?gudang_id='.$selected_gudang_id : '' ?>" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali</a>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <?php if ($gudang_list->num_rows > 0): ?>
            <div class="info-box">
                <i class="fas fa-warehouse"></i>
                <span>Menambahkan item ke gudang: 
                    <strong>
                        <?php 
                        $gudang_list->data_seek(0);
                        while($g = $gudang_list->fetch_assoc()) {
                            if($g['id'] == $selected_gudang_id) {
                                echo htmlspecialchars($g['nama_gudang']);
                                break;
                            }
                        }
                        ?>
                    </strong>
                </span>
            </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="gudang_id" value="<?= $selected_gudang_id ?>">
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Gudang <span class="required">*</span></label>
                        <select name="gudang_id" required onchange="window.location.href='?gudang_id='+this.value">
                            <?php 
                            $gudang_list->data_seek(0);
                            while($g = $gudang_list->fetch_assoc()): 
                            ?>
                            <option value="<?= $g['id'] ?>" <?= $selected_gudang_id == $g['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['nama_gudang']) ?> (<?= $g['role'] ?>)
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kode Barang <span class="required">*</span></label>
                        <input type="text" name="kode_barang" value="<?= $kode_barang ?>" readonly>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Nama Barang <span class="required">*</span></label>
                        <input type="text" name="nama_barang" placeholder="Nama item" required>
                    </div>
                    <div class="form-group">
                        <label>Satuan</label>
                        <input type="text" name="satuan" placeholder="Unit, Pcs, Box">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Kategori</label>
                        <div class="wrapper-select">
                            <select name="kategori_id">
                                <option value="">Pilih Kategori</option>
                                <?php while($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['nama_kategori']) ?></option>
                                <?php endwhile; ?>
                            </select>
                            <button type="button" class="btn-add" onclick="window.location.href='../kategori/?gudang_id=<?= $selected_gudang_id ?>'">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Supplier</label>
                        <div class="wrapper-select">
                            <select name="supplier_id">
                                <option value="">Pilih Supplier</option>
                                <?php while($sup = $suppliers->fetch_assoc()): ?>
                                <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['nama_supplier']) ?></option>
                                <?php endwhile; ?>
                            </select>
                            <button type="button" class="btn-add" onclick="window.location.href='../supplier/?gudang_id=<?= $selected_gudang_id ?>'">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Stok</label>
                        <input type="number" name="stok" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label>Status <span class="required">*</span></label>
                        <select name="status" required>
                            <option value="ada" selected>Ada</option>
                            <option value="stok_habis">Stok Habis</option>
                            <option value="dihentikan">Dihentikan</option>
                            <option value="masuk">Masuk</option>
                            <option value="keluar">Keluar</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" rows="3" placeholder="Deskripsi item"></textarea>
                </div>
                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Simpan Item</button>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
    </script>
</body>
</html>


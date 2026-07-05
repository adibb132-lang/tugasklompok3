<?php
require_once '../config/database.php';

global $conn;

if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/");
    exit();
}

$error = '';
$success = '';
$user_id = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_depan = $_POST['nama_depan'];
    $nama_belakang = $_POST['nama_belakang'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $perusahaan = $_POST['perusahaan'] ?? '';
    $no_hp = $_POST['no_hp'] ?? '';
    $username = strtolower($nama_depan . '.' . $nama_belakang);
    
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $error = 'Email sudah terdaftar!';
    } else {
        $check_username = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_username->bind_param("s", $username);
        $check_username->execute();
        if ($check_username->get_result()->num_rows > 0) {
            $username = $username . rand(100, 999);
        }
        $check_username->close();
        
        $stmt = $conn->prepare("INSERT INTO users (username, password, nama_depan, nama_belakang, email, perusahaan, no_hp, role) VALUES (?, ?, ?, ?, ?, ?, ?, 'user')");
        $stmt->bind_param("sssssss", $username, $password, $nama_depan, $nama_belakang, $email, $perusahaan, $no_hp);
        
        if ($stmt->execute()) {
            $user_id = $conn->insert_id;
            
            $nama_gudang = "Gudang " . $nama_depan . " " . $nama_belakang;
            $lokasi = "Alamat " . $nama_depan . " " . $nama_belakang;
            
            $insert_gudang = $conn->prepare("INSERT INTO gudang (user_id, nama_gudang, lokasi) VALUES (?, ?, ?)");
            $insert_gudang->bind_param("iss", $user_id, $nama_gudang, $lokasi);
            
            if ($insert_gudang->execute()) {
                $gudang_id = $conn->insert_id;
                
                $insert_user_gudang = $conn->prepare("INSERT INTO user_gudang (user_id, gudang_id, role) VALUES (?, ?, 'owner')");
                $insert_user_gudang->bind_param("ii", $user_id, $gudang_id);
                
                if ($insert_user_gudang->execute()) {
                    $_SESSION['user_id'] = $user_id;
                    $_SESSION['username'] = $username;
                    $_SESSION['nama_depan'] = $nama_depan;
                    $_SESSION['nama_belakang'] = $nama_belakang;
                    $_SESSION['email'] = $email;
                    $_SESSION['perusahaan'] = $perusahaan;
                    $_SESSION['role'] = 'user';
                    $_SESSION['gudang_id'] = $gudang_id;
                    
                    header("Location: ../gudang/index.php?gudang_id=$gudang_id&edit=true");
                    exit();
                } else {
                    $error = 'Gagal menghubungkan user ke gudang: ' . $conn->error;
                }
                $insert_user_gudang->close();
            } else {
                $error = 'Gagal membuat gudang default: ' . $conn->error;
            }
            $insert_gudang->close();
        } else {
            $error = 'Gagal mendaftar! Silakan coba lagi.';
        }
        $stmt->close();
    }
    $check->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Goodang WMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-left">
            <div class="brand">Goodang <span>WMS</span></div>
            <h1>Mulai Kelola<br>Gudang Anda</h1>
            <p>Bergabunglah dengan ribuan bisnis yang telah mempercayakan manajemen inventaris mereka kepada kami.</p>
            <ul class="features">
                <li>Gratis 14 hari uji coba</li>
                <li>Tanpa komitmen jangka panjang</li>
                <li>Dukungan pelanggan 24/7</li>
            </ul>
        </div>
        
        <div class="auth-right">
            <div class="auth-card">
                <div class="logo-text">Goodang <span>WMS</span></div>
                <p class="subtitle">Mulai kelola inventaris dengan mudah</p>
                
                <div class="auth-switch">
                    Sudah punya akun? <a href="../auth/login.php">Login</a>
                </div>
                
                <h3 class="form-title">Buat Akun Baru</h3>
                
                <?php if ($error): ?>
                    <div class="alert-modern alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="nama_depan">Nama Depan <span class="required">*</span></label>
                            <input type="text" id="nama_depan" name="nama_depan" placeholder="Nama depan" required>
                        </div>
                        <div class="form-group">
                            <label for="nama_belakang">Nama Belakang <span class="required">*</span></label>
                            <input type="text" id="nama_belakang" name="nama_belakang" placeholder="Nama belakang" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="perusahaan">Perusahaan</label>
                            <input type="text" id="perusahaan" name="perusahaan" placeholder="Nama perusahaan">
                        </div>
                        <div class="form-group">
                            <label for="no_hp">Nomor HP</label>
                            <input type="text" id="no_hp" name="no_hp" placeholder="08xxxxxxxxxx">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="email">Alamat Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" placeholder="contoh@email.com" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Kata Sandi <span class="required">*</span></label>
                        <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" required minlength="6">
                    </div>
                    <button type="submit" class="btn-auth">
                        <i class="fas fa-user-plus"></i> Daftar Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>


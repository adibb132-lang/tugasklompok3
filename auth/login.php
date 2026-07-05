<?php
// auth/login.php
require_once '../config/database.php';

// Cek session langsung tanpa fungsi
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard/");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Look up by email only; never put the password in a SQL comparison
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();

        if (verifyPassword($password, $user['password'])) {
            // Transparently upgrade legacy md5 hashes to password_hash on successful login
            if (!password_verify($password, $user['password'])) {
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->bind_param("si", $newHash, $user['id']);
                $upd->execute();
                $upd->close();
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama_depan'] = $user['nama_depan'];
            $_SESSION['nama_belakang'] = $user['nama_belakang'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            header("Location: ../dashboard/");
            exit();
        } else {
            $error = 'Email atau password salah!';
        }
    } else {
        $error = 'Email atau password salah!';
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Goodang WMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-left">
            <div class="brand">Goodang <span>WMS</span></div>
            <h1>Selamat Datang<br>Kembali</h1>
            <p>Platform manajemen inventaris modern untuk bisnis Anda. Kelola stok, transaksi, dan laporan dengan mudah.</p>
            <ul class="features">
                <li>Tracking real-time semua item</li>
                <li>Laporan otomatis dan analisis</li>
                <li>Antarmuka intuitif dan cepat</li>
            </ul>
        </div>
        <div class="auth-right">
            <div class="auth-card">
                <div class="logo-text">Goodang <span>WMS</span></div>
                <p class="subtitle">Platform manajemen inventaris terpercaya</p>
                <div class="auth-switch">Belum punya akun? <a href="register.php">Daftar Sekarang</a></div>
                <h3 class="form-title">Masuk ke Akun</h3>
                <?php if ($error): ?>
                    <div class="alert-modern alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>
                <form method="POST">
                    <div class="form-group">
                        <label>Alamat Email</label>
                        <input type="email" name="email" placeholder="contoh@email.com" required>
                    </div>
                    <div class="form-group">
                        <label>Kata Sandi</label>
                        <input type="password" name="password" placeholder="Masukkan kata sandi" required>
                    </div>
                    <button type="submit" class="btn-auth">
                        <i class="fas fa-arrow-right"></i> Masuk
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>


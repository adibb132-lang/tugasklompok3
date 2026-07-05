<?php
require_once '../config/database.php';
require_once '../auth/cek_login.php';

if (!isLoggedIn()) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] ?? '') == 'admin';

if (!$is_admin) {
    header("Location: ../dashboard/");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_gudang = $conn->real_escape_string($_POST['nama_gudang']);
    $lokasi = $conn->real_escape_string($_POST['lokasi'] ?? '');
    
    $check = $conn->query("
        SELECT id FROM gudang 
        WHERE user_id = $user_id AND nama_gudang = '$nama_gudang'
    ");
    
    if ($check && $check->num_rows > 0) {
        header("Location: index.php?error=duplicate_name");
        exit();
    }
    
    $query = "INSERT INTO gudang (user_id, nama_gudang, lokasi) 
              VALUES ($user_id, '$nama_gudang', '$lokasi')";
    
    if ($conn->query($query)) {
        $gudang_id = $conn->insert_id;
        
        $conn->query("
            INSERT INTO user_gudang (user_id, gudang_id, role) 
            VALUES ($user_id, $gudang_id, 'owner')
        ");
        
        header("Location: index.php?gudang_id=$gudang_id&success=created");
    } else {
        header("Location: index.php?error=" . urlencode($conn->error));
    }
} else {
    header("Location: index.php");
}
exit();
?>


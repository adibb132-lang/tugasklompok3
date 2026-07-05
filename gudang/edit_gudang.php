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
    $gudang_id = (int)$_POST['gudang_id'];
    $nama_gudang = $conn->real_escape_string($_POST['nama_gudang']);
    $lokasi = $conn->real_escape_string($_POST['lokasi'] ?? '');
    
    $check = $conn->query("
        SELECT id FROM gudang 
        WHERE id = $gudang_id AND user_id = $user_id
    ");
    
    if ($check && $check->num_rows > 0) {
        $check_duplicate = $conn->query("
            SELECT id FROM gudang 
            WHERE user_id = $user_id 
            AND nama_gudang = '$nama_gudang' 
            AND id != $gudang_id
        ");
        
        if ($check_duplicate && $check_duplicate->num_rows > 0) {
            header("Location: index.php?gudang_id=$gudang_id&error=duplicate_name");
            exit();
        }
        
        $conn->query("
            UPDATE gudang 
            SET nama_gudang = '$nama_gudang', lokasi = '$lokasi' 
            WHERE id = $gudang_id
        ");
        header("Location: index.php?gudang_id=$gudang_id&success=updated");
    } else {
        header("Location: index.php?error=access_denied");
    }
} else {
    header("Location: index.php");
}
exit();
?>


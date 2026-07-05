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

if (isset($_GET['id'])) {
    $gudang_id = (int)$_GET['id'];
    
    $check = $conn->query("
        SELECT id FROM gudang 
        WHERE id = $gudang_id AND user_id = $user_id
    ");
    
    if ($check && $check->num_rows > 0) {
        $check_barang = $conn->query("
            SELECT id FROM barang WHERE gudang_id = $gudang_id LIMIT 1
        ");
        
        if ($check_barang && $check_barang->num_rows > 0) {
            header("Location: index.php?error=has_items");
            exit();
        }
        
        $conn->query("DELETE FROM user_gudang WHERE gudang_id = $gudang_id");
        
        $conn->query("DELETE FROM gudang WHERE id = $gudang_id");
        
        header("Location: index.php?success=deleted");
    } else {
        header("Location: index.php?error=access_denied");
    }
} else {
    header("Location: index.php");
}
exit();
?>


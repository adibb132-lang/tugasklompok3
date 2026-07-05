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
    $target_user_id = (int)$_POST['user_id'];
    $new_role = $conn->real_escape_string($_POST['role']);
    
    $valid_roles = ['manager', 'staff'];
    if (!in_array($new_role, $valid_roles)) {
        header("Location: index.php?gudang_id=$gudang_id&error=invalid_role");
        exit();
    }
    
    $check_gudang = $conn->query("
        SELECT id FROM gudang 
        WHERE id = $gudang_id AND user_id = $user_id
    ");
    
    if ($check_gudang->num_rows == 0) {
        header("Location: index.php?error=access_denied");
        exit();
    }
    
    $check_owner = $conn->query("
        SELECT id FROM user_gudang 
        WHERE user_id = $target_user_id 
        AND gudang_id = $gudang_id 
        AND role = 'owner'
    ");
    
    if ($check_owner && $check_owner->num_rows > 0) {
        header("Location: index.php?gudang_id=$gudang_id&error=cannot_change_owner");
        exit();
    }
    
    $conn->query("
        UPDATE user_gudang 
        SET role = '$new_role' 
        WHERE user_id = $target_user_id AND gudang_id = $gudang_id
    ");
    
    header("Location: index.php?gudang_id=$gudang_id&success=role_updated");
} else {
    header("Location: index.php");
}
exit();
?>


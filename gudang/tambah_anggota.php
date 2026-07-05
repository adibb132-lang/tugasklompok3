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
    $nama_depan = $conn->real_escape_string($_POST['nama_depan']);
    $nama_belakang = $conn->real_escape_string($_POST['nama_belakang'] ?? '');
    $perusahaan = $conn->real_escape_string($_POST['perusahaan'] ?? '');
    $no_hp = $conn->real_escape_string($_POST['no_hp'] ?? '');
    $email = $conn->real_escape_string($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $conn->real_escape_string($_POST['role']);
    
    $valid_roles = ['manager', 'staff'];
    if (!in_array($role, $valid_roles)) {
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
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: index.php?gudang_id=$gudang_id&error=invalid_email");
        exit();
    }
    
    $check_email = $conn->query("
        SELECT id, username FROM users WHERE email = '$email'
    ");
    
    if ($check_email->num_rows > 0) {
        $existing_user = $check_email->fetch_assoc();
        $existing_user_id = $existing_user['id'];
        
        $check_relation = $conn->query("
            SELECT id FROM user_gudang 
            WHERE user_id = $existing_user_id AND gudang_id = $gudang_id
        ");
        
        if ($check_relation->num_rows == 0) {
            $conn->query("
                INSERT INTO user_gudang (user_id, gudang_id, role) 
                VALUES ($existing_user_id, $gudang_id, '$role')
            ");
            $message = "added_existing";
        } else {
            $message = "already_member";
        }
        
        header("Location: index.php?gudang_id=$gudang_id&success=$message");
    } else {
        $username = strtolower($nama_depan . '.' . $nama_belakang);
        if (empty($nama_belakang)) {
            $username = strtolower($nama_depan);
        }
        
        $check_username = $conn->query("
            SELECT id FROM users WHERE username = '$username'
        ");
        if ($check_username->num_rows > 0) {
            $username = $username . rand(100, 999);
        }
        
        $query = "INSERT INTO users (
            username, password, nama_depan, nama_belakang, 
            email, perusahaan, no_hp, role
        ) VALUES (
            '$username', '$password', '$nama_depan', '$nama_belakang',
            '$email', '$perusahaan', '$no_hp', 'user'
        )";
        
        if ($conn->query($query)) {
            $new_user_id = $conn->insert_id;
            
            $conn->query("
                INSERT INTO user_gudang (user_id, gudang_id, role) 
                VALUES ($new_user_id, $gudang_id, '$role')
            ");
            
            header("Location: index.php?gudang_id=$gudang_id&success=added");
        } else {
            header("Location: index.php?gudang_id=$gudang_id&error=" . urlencode($conn->error));
        }
    }
} else {
    header("Location: index.php");
}
exit();
?>


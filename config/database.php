<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'goodang_db';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'Goodang');

function redirect($url) {
    header("Location: " . $url);
    exit();
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function verifyPassword($plainPassword, $storedHash) {
    if (password_verify($plainPassword, $storedHash)) {
        return true;
    }
    if (preg_match('/^[a-f0-9]{32}$/i', $storedHash) && md5($plainPassword) === $storedHash) {
        return true;
    }
    return false;
}
?>


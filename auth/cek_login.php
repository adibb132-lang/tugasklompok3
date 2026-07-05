<?php
require_once __DIR__ . '/../config/database.php';

function requireLogin()
{
    if (!isLoggedIn()) {
        header("Location: ../auth/login.php");
        exit();
    }
}

function requireAdmin()
{
    requireLogin();

    if (!isAdmin()) {
        header("Location: ../dashboard/");
        exit();
    }
}


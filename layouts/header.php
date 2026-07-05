<?php
//
?>
<nav class="navbar">
    <a href="../dashboard/" class="brand">Goodang <span>WMS</span></a>
    <div class="nav-right">
        <span><i class="fas fa-user-circle"></i> <?= $_SESSION['nama_depan'] ?? 'User' ?></span>
        <button class="btn-menu" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
        <button class="btn-logout" onclick="window.location.href='../auth/logout.php'"><i class="fas fa-sign-out-alt"></i> Keluar</button>
    </div>
</nav>
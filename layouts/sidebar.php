<?php
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$current_page = basename($_SERVER['PHP_SELF']);

$menu_map = [
    'dashboard' => '../dashboard/',
    'gudang' => '../gudang/',
    'barang' => '../barang/',
    'kategori' => '../kategori/',
    'supplier' => '../supplier/'
];

function isActiveMenu($dir, $current_dir, $exceptions = []) {
    if (in_array($current_dir, $exceptions)) {
        return '';
    }
    return ($dir == $current_dir) ? 'active' : '';
}
?>
<div class="sidebar" id="sidebar">
    <div class="menu-label">Menu Utama</div>
    <a href="../dashboard/" class="menu-item <?= isActiveMenu('dashboard', $current_dir) ?>">
        <i class="fas fa-chart-pie"></i> Dashboard
    </a>
    <a href="../barang/" class="menu-item <?= ($current_dir == 'barang' && !in_array($current_page, ['tambah.php', 'edit.php'])) ? 'active' : '' ?>">
        <i class="fas fa-boxes"></i> Daftar Item
    </a>
    <a href="../barang/tambah.php" class="menu-item <?= ($current_dir == 'barang' && in_array($current_page, ['tambah.php', 'edit.php'])) ? 'active' : '' ?>">
        <i class="fas fa-plus-circle"></i> Atur Item
    </a>
    
    <div class="menu-label">Manajemen</div>
    <a href="../gudang/" class="menu-item <?= isActiveMenu('gudang', $current_dir) ?>">
        <i class="fas fa-warehouse"></i> Gudang
    </a>
    <a href="../kategori/" class="menu-item <?= isActiveMenu('kategori', $current_dir) ?>">
        <i class="fas fa-tags"></i> Kategori
    </a>
    <a href="../supplier/" class="menu-item <?= isActiveMenu('supplier', $current_dir) ?>">
        <i class="fas fa-truck"></i> Supplier
    </a>
</div>


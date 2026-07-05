<?php
require_once '../config/database.php';
require_once '../auth/cek_login.php';

if (!isLoggedIn()) {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] ?? '') == 'admin';

$gudang_list = $conn->query("
    SELECT g.*, 
           COUNT(DISTINCT ug.user_id) as total_anggota,
           COUNT(DISTINCT b.id) as total_barang,
           ug.role as user_role
    FROM gudang g
    LEFT JOIN user_gudang ug ON g.id = ug.gudang_id
    LEFT JOIN barang b ON g.id = b.gudang_id
    WHERE g.id IN (
        SELECT gudang_id FROM user_gudang WHERE user_id = $user_id
    )
    GROUP BY g.id
    ORDER BY g.nama_gudang
");

$selected_gudang_id = isset($_GET['gudang_id']) ? (int)$_GET['gudang_id'] : 0;

if ($selected_gudang_id == 0 && $gudang_list && $gudang_list->num_rows > 0) {
    $first = $gudang_list->fetch_assoc();
    $selected_gudang_id = $first['id'];
    $gudang_list->data_seek(0);
}

$gudang_detail = null;
if ($selected_gudang_id > 0) {
    $detail_query = $conn->query("
        SELECT g.*, u.nama_depan, u.nama_belakang, u.email as owner_email
        FROM gudang g
        JOIN users u ON g.user_id = u.id
        WHERE g.id = $selected_gudang_id
    ");
    $gudang_detail = $detail_query->fetch_assoc();
}

$anggota_list = null;
if ($selected_gudang_id > 0) {
    $anggota_list = $conn->query("
        SELECT u.id, u.nama_depan, u.nama_belakang, u.email, u.perusahaan, 
               u.no_hp, ug.role, ug.created_at as joined_at
        FROM user_gudang ug
        JOIN users u ON ug.user_id = u.id
        WHERE ug.gudang_id = $selected_gudang_id
        ORDER BY FIELD(ug.role, 'owner', 'manager', 'staff'), u.nama_depan ASC
    ");
}

$is_owner = false;
if ($selected_gudang_id > 0) {
    $check_owner = $conn->query("
        SELECT id FROM user_gudang 
        WHERE user_id = $user_id 
        AND gudang_id = $selected_gudang_id 
        AND role = 'owner'
    ");
    $is_owner = $check_owner && $check_owner->num_rows > 0;
}

$success_msg = '';
$error_msg = '';

if (isset($_GET['success'])) {
    switch($_GET['success']) {
        case 'created':
            $success_msg = 'Gudang berhasil dibuat.';
            break;
        case 'updated':
            $success_msg = 'Gudang berhasil diperbarui.';
            break;
        case 'deleted':
            $success_msg = 'Gudang berhasil dihapus.';
            break;
        case 'added':
            $success_msg = 'Anggota baru berhasil ditambahkan.';
            break;
        case 'added_existing':
            $success_msg = 'Anggota berhasil ditambahkan ke gudang.';
            break;
        case 'removed':
            $success_msg = 'Anggota berhasil dikeluarkan dari gudang.';
            break;
        case 'role_updated':
            $success_msg = 'Role anggota berhasil diperbarui.';
            break;
    }
}

if (isset($_GET['error'])) {
    switch($_GET['error']) {
        case 'access_denied':
            $error_msg = 'Anda tidak memiliki akses.';
            break;
        case 'duplicate_name':
            $error_msg = 'Nama gudang sudah digunakan.';
            break;
        case 'has_items':
            $error_msg = 'Gudang tidak dapat dihapus karena masih memiliki barang.';
            break;
        case 'cannot_remove_owner':
            $error_msg = 'Tidak dapat menghapus owner dari gudang.';
            break;
        case 'cannot_change_owner':
            $error_msg = 'Tidak dapat mengubah role owner.';
            break;
        case 'invalid_role':
            $error_msg = 'Role tidak valid.';
            break;
        case 'invalid_email':
            $error_msg = 'Format email tidak valid.';
            break;
        case 'already_member':
            $error_msg = 'User sudah menjadi anggota gudang ini.';
            break;
        default:
            $error_msg = 'Terjadi kesalahan. Silakan coba lagi.';
    }
}

$show_edit_modal = isset($_GET['edit']) && $_GET['edit'] == 'true' && $gudang_detail && $is_owner;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Gudang | Goodang WMS</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include_once '../layouts/header.php'; ?>

    <?php include_once '../layouts/sidebar.php'; ?>

    <div class="main">
        <div class="page-header">
            <div>
                <h1>Manajemen Gudang</h1>
                <p>Kelola gudang dan anggota tim Anda</p>
            </div>
            <?php if ($is_admin || $is_owner): ?>
            <button class="btn-primary" onclick="openModal('tambahGudangModal')">
                <i class="fas fa-plus"></i> Tambah Gudang
            </button>
            <?php endif; ?>
        </div>

        <?php if ($success_msg): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success_msg ?></div>
        <?php endif; ?>
        <?php if ($error_msg): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error_msg ?></div>
        <?php endif; ?>

        <?php if ($show_edit_modal && $gudang_detail): ?>
        <div class="welcome-banner">
            <i class="fas fa-hand-wave"></i>
            <div class="text">
                <h3>Selamat Datang, <?= htmlspecialchars($_SESSION['nama_depan']) ?>! 🎉</h3>
                <p>Akun Anda telah berhasil dibuat. Sekarang saatnya mengatur gudang Anda.</p>
            </div>
            <button class="btn-primary" style="background:rgba(255,255,255,0.2);border:2px solid rgba(255,255,255,0.3);" onclick="openEditGudang(<?= $gudang_detail['id'] ?>, '<?= addslashes($gudang_detail['nama_gudang']) ?>', '<?= addslashes($gudang_detail['lokasi'] ?? '') ?>')">
                <i class="fas fa-edit"></i> Atur Gudang Sekarang
            </button>
        </div>
        <?php endif; ?>

        <?php if ($gudang_list && $gudang_list->num_rows > 0): ?>
        <div class="card" style="margin-bottom:20px;">
            <div class="filter-section">
                <label for="gudang_filter"><i class="fas fa-warehouse"></i> Pilih Gudang:</label>
                <select id="gudang_filter" onchange="window.location.href='?gudang_id='+this.value">
                    <?php 
                    $gudang_list->data_seek(0);
                    while($gudang = $gudang_list->fetch_assoc()): 
                    ?>
                        <option value="<?= $gudang['id'] ?>" <?= $selected_gudang_id == $gudang['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($gudang['nama_gudang']) ?> 
                            (<?= $gudang['total_barang'] ?> barang, <?= $gudang['total_anggota'] ?> anggota)
                            <?php if ($gudang['user_role'] == 'owner'): ?>
                                <span class="owner-badge">Owner</span>
                            <?php endif; ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <?php if ($selected_gudang_id > 0): ?>
                    <span style="color:#999;font-size:13px;margin-left:auto;">
                        <i class="fas fa-check-circle" style="color:#28a745;"></i> 
                        Gudang aktif: <strong><?= htmlspecialchars($gudang_detail['nama_gudang'] ?? '') ?></strong>
                        <?php if ($is_owner): ?>
                            <span class="owner-badge">Owner</span>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($selected_gudang_id > 0 && $gudang_detail): ?>
        <?php
        $stat_barang = 0;
        $stat_anggota = 0;
        $gudang_list->data_seek(0);
        while($g = $gudang_list->fetch_assoc()) {
            if($g['id'] == $selected_gudang_id) {
                $stat_barang = $g['total_barang'];
                $stat_anggota = $g['total_anggota'];
                break;
            }
        }
        ?>
        <div class="stat-box">
            <div class="stat-item">
                <div class="number"><?= $stat_barang ?></div>
                <div class="label"><i class="fas fa-boxes"></i> Total Barang</div>
            </div>
            <div class="stat-item">
                <div class="number"><?= $anggota_list ? $anggota_list->num_rows : 0 ?></div>
                <div class="label"><i class="fas fa-users"></i> Total Anggota</div>
            </div>
            <div class="stat-item">
                <div class="number"><?= date('d/m/Y', strtotime($gudang_detail['created_at'])) ?></div>
                <div class="label"><i class="fas fa-calendar"></i> Dibuat Pada</div>
            </div>
        </div>

        <div class="grid-2">
            <div class="card">
                <h5><i class="fas fa-warehouse"></i> Informasi Gudang</h5>
                <div style="margin-bottom:15px;">
                    <label style="font-size:12px;color:#999;">Nama Gudang</label>
                    <p style="font-size:16px;font-weight:600;"><?= htmlspecialchars($gudang_detail['nama_gudang']) ?></p>
                </div>
                <div style="margin-bottom:15px;">
                    <label style="font-size:12px;color:#999;">Lokasi</label>
                    <p><?= htmlspecialchars($gudang_detail['lokasi'] ?: '-') ?></p>
                </div>
                <div style="margin-bottom:15px;">
                    <label style="font-size:12px;color:#999;">Pemilik</label>
                    <p><?= htmlspecialchars($gudang_detail['nama_depan'] . ' ' . $gudang_detail['nama_belakang']) ?> (<?= htmlspecialchars($gudang_detail['owner_email']) ?>)</p>
                </div>
                <?php if ($is_admin || $is_owner): ?>
                <div style="margin-top:15px;display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="btn-warning-lg" onclick="openEditGudang(<?= $gudang_detail['id'] ?>, '<?= addslashes($gudang_detail['nama_gudang']) ?>', '<?= addslashes($gudang_detail['lokasi'] ?? '') ?>')">
                        <i class="fas fa-edit"></i> Edit Gudang
                    </button>
                    <?php if ($is_admin): ?>
                    <a href="hapus_gudang.php?id=<?= $gudang_detail['id'] ?>" 
                       class="btn-danger-lg" 
                       onclick="return confirm('Yakin hapus gudang ini? Semua data terkait akan hilang!')">
                        <i class="fas fa-trash"></i> Hapus Gudang
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h5>
                    <i class="fas fa-users"></i> Anggota Tim 
                    <?php if ($is_admin || $is_owner): ?>
                    <button class="btn-primary-sm" style="float:right;" onclick="openModal('tambahAnggotaModal')">
                        <i class="fas fa-user-plus"></i> Tambah
                    </button>
                    <?php endif; ?>
                </h5>
                <div style="overflow-x:auto;">
                    <?php if ($anggota_list && $anggota_list->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Role</th>
                                <?php if ($is_admin || $is_owner): ?>
                                <th>Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($anggota = $anggota_list->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($anggota['nama_depan'] . ' ' . $anggota['nama_belakang']) ?></strong>
                                    <?php if ($anggota['id'] == $user_id): ?>
                                        <span class="text-muted">(Anda)</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($anggota['email']) ?></td>
                                <td>
                                    <?php if ($anggota['role'] == 'owner'): ?>
                                        <span class="badge badge-owner">Owner</span>
                                    <?php elseif ($anggota['id'] != $user_id && ($is_admin || $is_owner)): ?>
                                        <select class="role-select" 
                                                onchange="updateRole(this, <?= $anggota['id'] ?>, <?= $selected_gudang_id ?>)" 
                                                data-old-value="<?= $anggota['role'] ?>">
                                            <option value="manager" <?= $anggota['role'] == 'manager' ? 'selected' : '' ?>>Manager</option>
                                            <option value="staff" <?= $anggota['role'] == 'staff' ? 'selected' : '' ?>>Staff</option>
                                        </select>
                                    <?php else: ?>
                                        <span class="badge badge-<?= $anggota['role'] ?>"><?= ucfirst($anggota['role']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($is_admin || $is_owner): ?>
                                <td>
                                    <div class="action-group">
                                        <?php if ($anggota['id'] != $user_id && $anggota['role'] != 'owner'): ?>
                                            <a href="hapus_anggota.php?user_id=<?= $anggota['id'] ?>&gudang_id=<?= $selected_gudang_id ?>" 
                                               class="btn-danger" onclick="return confirm('Yakin hapus anggota ini dari gudang?')">
                                                <i class="fas fa-user-minus"></i>
                                            </a>
                                        <?php elseif ($anggota['id'] == $user_id): ?>
                                            <span class="text-muted">Owner</span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                        <p class="text-center">Belum ada anggota di gudang ini. <br>Klik tombol <strong>Tambah</strong> untuk menambahkan anggota.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php elseif ($gudang_list && $gudang_list->num_rows > 0): ?>
            <div class="card">
                <div class="text-center" style="padding:30px;">
                    <i class="fas fa-arrow-up" style="font-size:36px;color:#ddd;margin-bottom:10px;"></i>
                    <p style="font-size:16px;color:#666;">Silakan pilih gudang dari dropdown di atas.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="text-center" style="padding:40px;">
                    <i class="fas fa-warehouse" style="font-size:48px;color:#ddd;margin-bottom:15px;"></i>
                    <p style="font-size:16px;color:#666;">Anda belum memiliki gudang.</p>
                    <?php if ($is_admin): ?>
                    <button class="btn-primary" style="margin-top:15px;" onclick="openModal('tambahGudangModal')">
                        <i class="fas fa-plus"></i> Buat Gudang Pertama
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($is_admin || $is_owner): ?>
    <div id="tambahGudangModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-warehouse"></i> Tambah Gudang Baru</h3>
                <span class="close" onclick="closeModal('tambahGudangModal')">&times;</span>
            </div>
            <form method="POST" action="tambah_gudang.php">
                <div class="form-group">
                    <label>Nama Gudang <span class="required">*</span></label>
                    <input type="text" name="nama_gudang" placeholder="Contoh: Gudang Pusat" required>
                </div>
                <div class="form-group">
                    <label>Lokasi</label>
                    <input type="text" name="lokasi" placeholder="Alamat atau lokasi gudang">
                </div>
                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Buat Gudang</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <div id="editGudangModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Edit Gudang</h3>
                <span class="close" onclick="closeModal('editGudangModal')">&times;</span>
            </div>
            <form method="POST" action="edit_gudang.php">
                <input type="hidden" name="gudang_id" id="edit_gudang_id">
                <div class="form-group">
                    <label>Nama Gudang <span class="required">*</span></label>
                    <input type="text" name="nama_gudang" id="edit_nama_gudang" required>
                </div>
                <div class="form-group">
                    <label>Lokasi</label>
                    <input type="text" name="lokasi" id="edit_lokasi">
                </div>
                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Simpan Perubahan</button>
            </form>
        </div>
    </div>

    <?php if ($is_admin || $is_owner): ?>
    <div id="tambahAnggotaModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Tambah Anggota</h3>
                <span class="close" onclick="closeModal('tambahAnggotaModal')">&times;</span>
            </div>
            <form method="POST" action="tambah_anggota.php">
                <input type="hidden" name="gudang_id" value="<?= $selected_gudang_id ?>">
                <div class="form-group">
                    <label>Nama Depan <span class="required">*</span></label>
                    <input type="text" name="nama_depan" placeholder="Nama depan" required>
                </div>
                <div class="form-group">
                    <label>Nama Belakang</label>
                    <input type="text" name="nama_belakang" placeholder="Nama belakang">
                </div>
                <div class="form-group">
                    <label>Perusahaan <span class="required">*</span></label>
                    <input type="text" name="perusahaan" value="<?= $_SESSION['perusahaan'] ?? '' ?>" readonly>
                </div>
                <div class="form-group">
                    <label>Nomor HP</label>
                    <input type="text" name="no_hp" placeholder="Nomor telepon">
                </div>
                <div class="form-group">
                    <label>Alamat Email <span class="required">*</span></label>
                    <input type="email" name="email" placeholder="Email anggota" required>
                </div>
                <div class="form-group">
                    <label>Kata Sandi <span class="required">*</span></label>
                    <input type="password" name="password" placeholder="Minimal 6 karakter" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Role <span class="required">*</span></label>
                    <select name="role" required>
                        <option value="">Pilih Role</option>
                        <option value="manager">Manager</option>
                        <option value="staff">Staff</option>
                    </select>
                </div>
                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Tambah Anggota</button>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }

        function openModal(id) {
            document.getElementById(id).style.display = 'block';
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }

        function openEditGudang(id, nama, lokasi) {
            document.getElementById('edit_gudang_id').value = id;
            document.getElementById('edit_nama_gudang').value = nama;
            document.getElementById('edit_lokasi').value = lokasi || '';
            openModal('editGudangModal');
        }

        function updateRole(selectElement, userId, gudangId) {
            var role = selectElement.value;
            var oldValue = selectElement.dataset.oldValue;
            
            if (confirm('Ubah role anggota ini menjadi ' + role.toUpperCase() + '?')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = 'edit_anggota.php';
                
                var input1 = document.createElement('input');
                input1.type = 'hidden';
                input1.name = 'user_id';
                input1.value = userId;
                
                var input2 = document.createElement('input');
                input2.type = 'hidden';
                input2.name = 'gudang_id';
                input2.value = gudangId;
                
                var input3 = document.createElement('input');
                input3.type = 'hidden';
                input3.name = 'role';
                input3.value = role;
                
                form.appendChild(input1);
                form.appendChild(input2);
                form.appendChild(input3);
                document.body.appendChild(form);
                form.submit();
            } else {
                selectElement.value = oldValue;
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.role-select').forEach(function(select) {
                select.addEventListener('focus', function() {
                    this.dataset.oldValue = this.value;
                });
            });
            
            <?php if ($show_edit_modal && $gudang_detail): ?>
                setTimeout(function() {
                    openEditGudang(
                        <?= $gudang_detail['id'] ?>, 
                        '<?= addslashes($gudang_detail['nama_gudang']) ?>', 
                        '<?= addslashes($gudang_detail['lokasi'] ?? '') ?>'
                    );
                }, 500);
            <?php endif; ?>
        });

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }

        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>


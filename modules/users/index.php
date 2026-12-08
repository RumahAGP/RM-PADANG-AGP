<?php
require_once '../../config/rbac.php';
requirePermission('manage_users');

// 1. CREATE & UPDATE USER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_user'])) {
    $id       = $_POST['id'] ?? '';
    $nama     = trim($_POST['nama_lengkap']);
    $username = trim($_POST['username']);
    $role_id  = (int)$_POST['role_id'];
    $password = $_POST['password'] ?? '';

    // Cek duplikasi username
    if ($id === '') {
        $cekStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($cekStmt, "s", $username);
    } else {
        $cekStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? AND id != ?");
        mysqli_stmt_bind_param($cekStmt, "si", $username, $id);
    }
    mysqli_stmt_execute($cekStmt);
    mysqli_stmt_store_result($cekStmt);

    if (mysqli_stmt_num_rows($cekStmt) > 0) {
        header("Location: index.php?msg=duplicate");
        exit;
    }

    if ($id === '') {
        if (empty($password)) {
            header("Location: index.php?msg=pass_required");
            exit;
        }
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (nama_lengkap, username, password, role_id) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssi", $nama, $username, $hash, $role_id);
        mysqli_stmt_execute($stmt);
    } else {
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap=?, username=?, password=?, role_id=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "sssii", $nama, $username, $hash, $role_id, $id);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET nama_lengkap=?, username=?, role_id=? WHERE id=?");
            mysqli_stmt_bind_param($stmt, "ssii", $nama, $username, $role_id, $id);
        }
        mysqli_stmt_execute($stmt);
    }

    header("Location: index.php?msg=saved");
    exit;
}

// 2. DELETE USER (Proteksi agar tidak bisa menghapus akun sendiri)
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    if ($delId !== (int)$_SESSION['user_id']) {
        mysqli_query($conn, "DELETE FROM users WHERE id = $delId");
    }
    header("Location: index.php?msg=deleted");
    exit;
}

$usersQuery = mysqli_query($conn, "SELECT u.id, u.nama_lengkap, u.username, u.role_id, r.role_name FROM users u JOIN roles r ON u.role_id = r.id ORDER BY u.role_id ASC, u.nama_lengkap ASC");
$userList   = [];
while ($row = mysqli_fetch_assoc($usersQuery)) {
    $userList[] = $row;
}

$roles = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM roles ORDER BY id ASC"), MYSQLI_ASSOC);

require_once '../../layout/header.php';
?>

<style>
    .user-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 14px;
        transition: transform 0.12s ease, box-shadow 0.12s ease;
    }
    .user-card:hover {
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
    }
    .user-avatar-circle {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 0.95rem;
        flex-shrink: 0;
        letter-spacing: 0.5px;
    }
    .fab-add-user {
        position: fixed;
        bottom: 24px;
        right: 22px;
        height: 56px;
        padding: 0 22px;
        border-radius: 50rem;
        z-index: 1045;
        box-shadow: 0 10px 25px rgba(29, 78, 216, 0.45);
    }
</style>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-1">Manajemen Pengguna</h4>
        <p class="text-muted small mb-0">
            Kelola akun Admin, Kasir, & Pelanggan beserta cetak laporan daftar pengguna
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 text-nowrap">
            <i class="bi bi-people-fill me-1"></i> <?= count($userList) ?> Akun
        </span>
        <a id="btnCetakPdfUser" href="laporan_pdf.php?role=all" target="_blank" class="btn btn-danger btn-sm rounded-pill px-3 text-nowrap shadow-sm fw-semibold">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> Cetak / PDF Laporan
        </a>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success rounded-3 border-0 shadow-sm small">
        <i class="bi bi-check-circle-fill me-1"></i> Data pengguna berhasil disimpan!
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-warning rounded-3 border-0 shadow-sm small">
        <i class="bi bi-trash-fill me-1"></i> Akun pengguna berhasil dihapus.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'duplicate'): ?>
    <div class="alert alert-danger rounded-3 border-0 shadow-sm small">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> Gagal menyimpan! <strong>Username</strong> sudah digunakan oleh akun lain.
    </div>
<?php endif; ?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'pass_required'): ?>
    <div class="alert alert-danger rounded-3 border-0 shadow-sm small">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> Password wajib diisi saat membuat akun pengguna baru.
    </div>
<?php endif; ?>

<!-- Bar Pencarian & Filter Role -->
<div class="card border-0 shadow-sm rounded-4 mb-3">
    <div class="card-body p-2 p-md-3">
        <div class="row g-2 align-items-center">
            <div class="col-7 col-md-8">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="searchUser" class="form-control border-start-0" placeholder="Cari nama lengkap atau username..." onkeyup="filterUsers()">
                </div>
            </div>
            <div class="col-5 col-md-4">
                <select id="filterRoleSelect" class="form-select form-select-sm rounded-pill fw-semibold text-primary border-primary" onchange="filterUsers()">
                    <option value="all">Semua Role (<?= count($userList) ?>)</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= htmlspecialchars(strtolower($r['role_name'])) ?>">
                            <?= htmlspecialchars($r['role_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Pesan Jika Pencarian Kosong -->
<div id="emptyUserAlert" class="alert alert-light border text-center text-muted py-4 rounded-4 d-none">
    <i class="bi bi-person-x fs-3 d-block mb-1"></i>
    Pengguna yang Anda cari tidak ditemukan.
</div>

<!-- Daftar Kartu Pengguna -->
<div class="row g-2 pb-5" id="userGridContainer">
    <?php foreach ($userList as $u):
        $isSelf    = ((int)$u['id'] === (int)$_SESSION['user_id']);
        $roleLower = strtolower($u['role_name']);

        // Ambil 2 huruf inisial dari nama lengkap
        $words   = preg_split('/\s+/', trim($u['nama_lengkap']));
        $inisial = strtoupper(substr($words[0] ?? 'U', 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));

        // Warna avatar & badge sesuai role
        if ($roleLower === 'admin') {
            $avatarClass = 'bg-danger-subtle text-danger';
            $badgeClass  = 'bg-danger';
        } elseif ($roleLower === 'kasir') {
            $avatarClass = 'bg-primary-subtle text-primary';
            $badgeClass  = 'bg-primary';
        } else {
            $avatarClass = 'bg-secondary-subtle text-secondary';
            $badgeClass  = 'bg-dark';
        }
    ?>
    <div class="col-12 col-md-6 user-item"
         data-search="<?= htmlspecialchars(strtolower($u['nama_lengkap'] . ' ' . $u['username'])) ?>"
         data-role="<?= htmlspecialchars($roleLower) ?>">
        <div class="user-card d-flex align-items-center justify-content-between gap-3 <?= $isSelf ? 'border-primary-subtle bg-light' : '' ?>">
            <!-- Bagian Kiri: Klik untuk Edit -->
            <div class="d-flex align-items-center gap-3 flex-grow-1 overflow-hidden"
                 style="cursor: pointer;"
                 onclick='bukaModalEditUser(<?= json_encode($u) ?>, <?= $isSelf ? "true" : "false" ?>)'>
                <div class="user-avatar-circle <?= $avatarClass ?>">
                    <?= htmlspecialchars($inisial) ?>
                </div>
                <div class="overflow-hidden">
                    <div class="d-flex align-items-center gap-1">
                        <span class="fw-bold text-dark text-truncate" style="font-size: 0.95rem;">
                            <?= htmlspecialchars($u['nama_lengkap']) ?>
                        </span>
                        <?php if ($isSelf): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 0.65rem;">
                                Akun Anda
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="text-muted small text-truncate">
                        @<?= htmlspecialchars($u['username']) ?>
                    </div>
                    <div class="mt-1">
                        <span class="badge rounded-pill <?= $badgeClass ?>" style="font-size: 0.68rem;">
                            <?= htmlspecialchars($u['role_name']) ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Bagian Kanan: Tombol Edit & Hapus -->
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <button type="button"
                        class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
                        onclick='bukaModalEditUser(<?= json_encode($u) ?>, <?= $isSelf ? "true" : "false" ?>)'>
                    <i class="bi bi-pencil-square me-1"></i>Edit
                </button>
                <?php if (!$isSelf): ?>
                    <a href="?delete=<?= $u['id'] ?>"
                       class="btn btn-outline-danger btn-sm rounded-circle"
                       style="width: 31px; height: 31px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"
                       onclick="return confirm('Yakin ingin menghapus akun <?= htmlspecialchars(addslashes($u['nama_lengkap'])) ?>?')"
                       title="Hapus User">
                        <i class="bi bi-trash"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Tombol Melayang + Tambah User di Pojok Kanan Bawah -->
<button type="button" class="btn btn-primary fab-add-user d-flex align-items-center gap-2 fw-bold" onclick="bukaModalTambahUser()">
    <i class="bi bi-person-plus-fill fs-5"></i>
    <span>Tambah User</span>
</button>

<!-- Modal Form Tambah / Edit User -->
<div class="modal fade" id="modalFormUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" autocomplete="off" class="modal-content border-0 rounded-4 overflow-hidden shadow">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title fw-bold" id="modalUserTitle">
                    <i class="bi bi-person-plus me-2"></i>Tambah User Baru
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" name="save_user" value="1">
                <input type="hidden" name="id" id="userId">

                <div class="mb-2">
                    <label class="form-label small fw-bold">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" name="nama_lengkap" id="userNama" class="form-control" placeholder="Contoh: Budi Santoso" required>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">Username Login <span class="text-danger">*</span></label>
                    <input type="text" name="username" id="userUsername" class="form-control" autocomplete="off" placeholder="Contoh: budi_kasir" required>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-bold">
                        Password <span class="text-danger" id="passRequiredStar">*</span>
                        <small class="text-muted fw-normal d-none" id="passOptionalHint">(Kosongkan jika tidak ingin mengubah password)</small>
                    </label>
                    <div class="input-group">
                        <input type="password" name="password" id="userPassword" class="form-control" autocomplete="new-password" placeholder="Masukkan password">
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePassVisibility()">
                            <i class="bi bi-eye" id="iconTogglePass"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-1">
                    <label class="form-label small fw-bold">Role / Hak Akses <span class="text-danger">*</span></label>
                    <select name="role_id" id="userRole" class="form-select" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= htmlspecialchars($r['role_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer justify-content-between bg-light">
                <a href="#" id="btnDeleteUserModal" class="btn btn-outline-danger btn-sm d-none" onclick="return confirm('Yakin ingin menghapus akun pengguna ini?')">
                    <i class="bi bi-trash me-1"></i> Hapus Akun
                </a>
                <div class="d-flex gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold">Simpan User</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
function filterUsers() {
    const keyword = document.getElementById('searchUser').value.toLowerCase().trim();
    const role    = document.getElementById('filterRoleSelect').value;
    let visible   = 0;

    // Sinkronkan link tombol Cetak PDF dengan filter yang sedang aktif
    const btnPdf = document.getElementById('btnCetakPdfUser');
    if (btnPdf) {
        const params = new URLSearchParams({ role: role, q: keyword });
        btnPdf.href = 'laporan_pdf.php?' + params.toString();
    }

    document.querySelectorAll('.user-item').forEach(item => {
        const text     = item.getAttribute('data-search');
        const itemRole = item.getAttribute('data-role');

        const matchText = text.includes(keyword);
        const matchRole = (role === 'all' || itemRole === role);

        if (matchText && matchRole) {
            item.style.display = '';
            visible++;
        } else {
            item.style.display = 'none';
        }
    });

    const emptyAlert = document.getElementById('emptyUserAlert');
    if (emptyAlert) {
        emptyAlert.classList.toggle('d-none', visible > 0);
    }
}

function togglePassVisibility() {
    const input = document.getElementById('userPassword');
    const icon  = document.getElementById('iconTogglePass');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('bi-eye', 'bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('bi-eye-slash', 'bi-eye');
    }
}

function bukaModalTambahUser() {
    document.getElementById('modalUserTitle').innerHTML = '<i class="bi bi-person-plus me-2"></i>Tambah User Baru';
    document.getElementById('userId').value = '';
    document.getElementById('userNama').value = '';
    document.getElementById('userUsername').value = '';
    document.getElementById('userPassword').value = '';
    document.getElementById('userPassword').type = 'password';
    document.getElementById('userPassword').required = true;
    document.getElementById('userPassword').placeholder = 'Masukkan password minimal 4 karakter';

    document.getElementById('passRequiredStar').classList.remove('d-none');
    document.getElementById('passOptionalHint').classList.add('d-none');
    document.getElementById('btnDeleteUserModal').classList.add('d-none');

    new bootstrap.Modal(document.getElementById('modalFormUser')).show();
}

function bukaModalEditUser(u, isSelf) {
    document.getElementById('modalUserTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Akun Pengguna';
    document.getElementById('userId').value = u.id;
    document.getElementById('userNama').value = u.nama_lengkap;
    document.getElementById('userUsername').value = u.username;
    document.getElementById('userPassword').value = '';
    document.getElementById('userPassword').type = 'password';
    document.getElementById('userPassword').required = false;
    document.getElementById('userPassword').placeholder = 'Biarkan kosong jika tidak diganti';
    document.getElementById('userRole').value = u.role_id;

    document.getElementById('passRequiredStar').classList.add('d-none');
    document.getElementById('passOptionalHint').classList.remove('d-none');

    const btnDel = document.getElementById('btnDeleteUserModal');
    if (!isSelf) {
        btnDel.href = '?delete=' + u.id;
        btnDel.classList.remove('d-none');
    } else {
        btnDel.classList.add('d-none');
    }

    new bootstrap.Modal(document.getElementById('modalFormUser')).show();
}
</script>

<?php require_once '../../layout/footer.php'; ?>
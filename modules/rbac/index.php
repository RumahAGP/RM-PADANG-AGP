<?php
require_once '../../config/rbac.php';
requirePermission('manage_rbac');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    mysqli_query($conn, "DELETE FROM role_permissions");
    if (!empty($_POST['perms'])) {
        $stmt = mysqli_prepare($conn, "INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)");
        foreach ($_POST['perms'] as $role_id => $perm_ids) {
            foreach ($perm_ids as $perm_id) {
                $r = (int)$role_id;
                $p = (int)$perm_id;
                mysqli_stmt_bind_param($stmt, "ii", $r, $p);
                mysqli_stmt_execute($stmt);
            }
        }
    }
    loadRolePermissions($conn, $_SESSION['role_id']);
    $success = "Konfigurasi hak akses (RBAC) berhasil diperbarui!";
}

$roles = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM roles ORDER BY id"), MYSQLI_ASSOC);
$permissions = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM permissions ORDER BY module, id"), MYSQLI_ASSOC);

$activeMap = [];
$rpRes = mysqli_query($conn, "SELECT * FROM role_permissions");
while ($row = mysqli_fetch_assoc($rpRes)) {
    $activeMap[$row['role_id']][$row['permission_id']] = true;
}

require_once '../../layout/header.php';
?>
<h3 class="fw-bold mb-3">Pengaturan RBAC (Role-Based Access Control)</h3>
<p class="text-muted">Centang hak akses di bawah ini untuk mengatur fitur dan menu yang dapat diakses oleh masing-masing role secara dinamis.</p>

<?php if (!empty($success)): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<form method="POST" class="card shadow-sm border-0">
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Modul</th>
                    <th>Hak Akses (Permission)</th>
                    <?php foreach ($roles as $role): ?>
                        <th class="text-center"><?= htmlspecialchars($role['role_name']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($permissions as $perm): ?>
                <tr>
                    <td><span class="badge bg-info text-dark"><?= htmlspecialchars($perm['module']) ?></span></td>
                    <td>
                        <strong><?= htmlspecialchars($perm['permission_label']) ?></strong><br>
                        <small class="text-muted"><code><?= htmlspecialchars($perm['permission_key']) ?></code></small>
                    </td>
                    <?php foreach ($roles as $role): ?>
                        <td class="text-center">
                            <input type="checkbox" class="form-check-input" style="transform: scale(1.3);"
                                   name="perms[<?= $role['id'] ?>][]" value="<?= $perm['id'] ?>"
                                   <?= isset($activeMap[$role['id']][$perm['id']]) ? 'checked' : '' ?>>
                        </td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <button type="submit" class="btn btn-danger fw-bold"><i class="bi bi-save me-1"></i> Simpan Perubahan RBAC</button>
    </div>
</form>
<?php require_once '../../layout/footer.php'; ?>
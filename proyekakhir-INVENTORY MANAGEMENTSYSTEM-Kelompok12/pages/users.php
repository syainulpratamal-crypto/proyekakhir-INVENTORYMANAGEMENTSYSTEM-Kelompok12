<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';
requireAdmin();
$page_title = 'Kelola User';

$error = ''; $success = '';

// Cek apakah user yang login adalah admin utama
$current_user = $conn->query("SELECT is_main_admin FROM users WHERE id=" . (int)$_SESSION['user_id'])->fetch_assoc();
$is_main_admin = (bool)($current_user['is_main_admin'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $role     = $_POST['role'];
    $password = $_POST['password'];
    $edit_id  = (int)($_POST['edit_id'] ?? 0);

    // Validasi password minimal 8 karakter
    if (!empty($password) && strlen($password) < 8) {
        $error = 'Password minimal harus 8 karakter.';
    } elseif (empty($username) || empty($email)) {
        $error = 'Username dan email wajib diisi.';
    } elseif ($edit_id) {
        // Cek apakah target edit adalah admin utama & yang edit bukan admin utama
        $target = $conn->query("SELECT is_main_admin FROM users WHERE id=$edit_id")->fetch_assoc();
        if ($target['is_main_admin'] && !$is_main_admin) {
            $error = 'Tidak bisa mengedit akun Admin Utama.';
        } else {
            if (!empty($password)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=?, password=? WHERE id=?");
                $stmt->bind_param('ssssi', $username, $email, $role, $hash, $edit_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username=?, email=?, role=? WHERE id=?");
                $stmt->bind_param('sssi', $username, $email, $role, $edit_id);
            }
            $stmt->execute();
            $success = 'User berhasil diperbarui.';
        }
    } else {
        if (empty($password)) {
            $error = 'Password wajib diisi untuk user baru.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, role) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $username, $email, $hash, $role);
            if ($stmt->execute()) $success = 'User berhasil ditambahkan.';
            else $error = 'Username atau email sudah digunakan.';
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Cek target yang akan dihapus
    $target = $conn->query("SELECT is_main_admin FROM users WHERE id=$id")->fetch_assoc();
    if ($target && $target['is_main_admin']) {
        $error = 'Admin Utama tidak bisa dihapus.';
    } elseif ($id == $_SESSION['user_id']) {
        $error = 'Tidak bisa menghapus akun sendiri.';
    } else {
        $conn->query("DELETE FROM users WHERE id=$id");
        $success = 'User berhasil dihapus.';
    }
}

$edit_data = null;
if (isset($_GET['edit'])) {
    $edit_data = $conn->query("SELECT * FROM users WHERE id=" . (int)$_GET['edit'])->fetch_assoc();
}

$users = $conn->query("SELECT * FROM users ORDER BY is_main_admin DESC, role, username");
require_once __DIR__ . '/../includes/header.php';
?>

<?php if ($success): ?>
<div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i><?= $success ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-circle-exclamation me-2"></i><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><i class="fas fa-user-plus me-2 text-primary"></i><?= $edit_data ? 'Edit' : 'Tambah' ?> User</div>
            <div class="card-body p-4">
                <form method="POST" id="userForm" novalidate>
                    <?php if ($edit_data): ?>
                    <input type="hidden" name="edit_id" value="<?= $edit_data['id'] ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($edit_data['username'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($edit_data['email'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Role</label>
                        <select name="role" class="form-select">
                            <option value="staff" <?= (($edit_data['role'] ?? '') === 'staff') ? 'selected' : '' ?>>Staff</option>
                            <option value="admin" <?= (($edit_data['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            Password <?= $edit_data ? '<small class="text-muted">(kosongkan jika tidak diubah)</small>' : '<span class="text-danger">*</span>' ?>
                        </label>
                        <input type="password" name="password" id="passwordField" class="form-control"
                               placeholder="<?= $edit_data ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>">
                        <div class="mt-1" id="passHint" style="display:none">
                            <small class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i>Password minimal 8 karakter.</small>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Simpan</button>
                        <?php if ($edit_data): ?>
                        <a href="users.php" class="btn btn-outline-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card">
            <div class="card-header"><i class="fas fa-users me-2 text-primary"></i>Daftar User</div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr><th>#</th><th>Username</th><th>Email</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php $no=1; while ($u = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:32px;height:32px;background:#1a56db;border-radius:8px;display:flex;align-items:center;justify-content:center;color:white;font-size:13px;font-weight:700"><?= strtoupper(substr($u['username'],0,1)) ?></div>
                                    <div>
                                        <strong><?= htmlspecialchars($u['username']) ?></strong>
                                        <?php if ($u['id'] == $_SESSION['user_id']): ?>
                                        <span class="badge bg-secondary ms-1" style="font-size:10px">Saya</span>
                                        <?php endif; ?>
                                        <?php if ($u['is_main_admin']): ?>
                                        <span class="badge ms-1" style="font-size:10px;background:#7c3aed;color:white"><i class="fas fa-crown me-1"></i>Admin Utama</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                <span class="badge badge-admin px-2 py-1"><i class="fas fa-shield me-1"></i>Admin</span>
                                <?php else: ?>
                                <span class="badge badge-staff px-2 py-1"><i class="fas fa-user me-1"></i>Staff</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php
                                // Sembunyikan tombol edit jika target adalah admin utama dan yang login bukan admin utama
                                $can_edit   = !($u['is_main_admin'] && !$is_main_admin);
                                $can_delete = !$u['is_main_admin'] && ($u['id'] != $_SESSION['user_id']);
                                ?>
                                <?php if ($can_edit): ?>
                                <a href="?edit=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-pen"></i></a>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-secondary me-1" disabled title="Admin Utama tidak bisa diedit oleh admin lain"><i class="fas fa-lock"></i></button>
                                <?php endif; ?>
                                <?php if ($can_delete): ?>
                                <a href="?delete=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus user ini?')"><i class="fas fa-trash"></i></a>
                                <?php else: ?>
                                <button class="btn btn-sm btn-outline-secondary" disabled title="<?= $u['is_main_admin'] ? 'Admin Utama tidak bisa dihapus' : 'Tidak bisa hapus akun sendiri' ?>"><i class="fas fa-ban"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('userForm').addEventListener('submit', function(e) {
    const pass = document.getElementById('passwordField');
    const hint = document.getElementById('passHint');
    if (pass.value.length > 0 && pass.value.length < 8) {
        e.preventDefault();
        hint.style.display = 'block';
        pass.classList.add('is-invalid');
    }
});
document.getElementById('passwordField').addEventListener('input', function() {
    const hint = document.getElementById('passHint');
    if (this.value.length === 0 || this.value.length >= 8) {
        hint.style.display = 'none';
        this.classList.remove('is-invalid');
    } else {
        hint.style.display = 'block';
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

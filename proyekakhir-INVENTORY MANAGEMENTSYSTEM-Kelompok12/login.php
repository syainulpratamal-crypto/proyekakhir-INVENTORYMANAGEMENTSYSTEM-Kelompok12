<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/pages/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['username']);
    $password    = $_POST['password'];

    if (empty($login_input) || empty($password)) {
        $error = 'Username/Email dan password wajib diisi.';
    } else {
        // Cek login pakai username ATAU email
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->bind_param('ss', $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();
        $user   = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];
            header('Location: ' . BASE_URL . '/pages/dashboard.php');
            exit;
        } else {
            $error = 'Username/Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body {
            min-height: 100vh;
            background: #0f172a;
            display: flex; align-items: center; justify-content: center;
            position: relative; overflow: hidden;
        }
        body::before {
            content: '';
            position: absolute; inset: 0;
            background: radial-gradient(ellipse at 20% 50%, rgba(26,86,219,0.3) 0%, transparent 60%),
                        radial-gradient(ellipse at 80% 20%, rgba(14,159,110,0.2) 0%, transparent 50%);
        }
        .login-card {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 48px 40px;
            width: 100%; max-width: 420px;
            position: relative; z-index: 1;
        }
        .login-logo {
            width: 56px; height: 56px;
            background: #1a56db;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; color: white;
            margin-bottom: 24px;
        }
        .login-title { font-size: 26px; font-weight: 800; color: white; margin-bottom: 4px; }
        .login-sub { font-size: 14px; color: #64748b; margin-bottom: 32px; }
        .form-label { font-size: 13px; font-weight: 600; color: #94a3b8; margin-bottom: 6px; }
        .form-control {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 10px; color: white;
            padding: 12px 16px; font-size: 14px;
        }
        .form-control:focus {
            background: rgba(255,255,255,0.08);
            border-color: #1a56db;
            box-shadow: 0 0 0 3px rgba(26,86,219,0.2);
            color: white;
        }
        .form-control::placeholder { color: #475569; }
        .btn-login {
            background: #1a56db; border: none;
            border-radius: 10px; padding: 13px;
            font-weight: 700; font-size: 15px;
            width: 100%; color: white;
            transition: all 0.2s;
        }
        .btn-login:hover { background: #1e429f; transform: translateY(-1px); }
        .alert-danger {
            background: rgba(224,36,36,0.1); border: 1px solid rgba(224,36,36,0.2);
            color: #fca5a5; border-radius: 10px; font-size: 13px;
        }
        .hint-box {
            background: rgba(26,86,219,0.1);
            border: 1px solid rgba(26,86,219,0.2);
            border-radius: 10px; padding: 12px 16px;
            font-size: 12px; color: #93c5fd; margin-top: 20px;
        }
        .invalid-feedback { color: #fca5a5; font-size: 12px; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="login-logo"><i class="fas fa-boxes-stacked"></i></div>
    <div class="login-title">Selamat Datang</div>
    <div class="login-sub">Masuk ke <?= APP_NAME ?></div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-circle-exclamation me-2"></i><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm" novalidate>
        <div class="mb-3">
            <label class="form-label">Username atau Email</label>
            <input type="text" name="username" id="usernameInput" class="form-control"
                   placeholder="Masukkan username atau email"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            <div class="invalid-feedback">Username atau email wajib diisi.</div>
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" id="passwordInput" class="form-control"
                   placeholder="Masukkan password" required minlength="8">
            <div class="invalid-feedback" id="passError">Password minimal 8 karakter.</div>
        </div>
        <div class="mb-4" id="passWarning" style="display:none">
            <div class="alert alert-danger py-2 mb-0" style="font-size:12px">
                <i class="fas fa-exclamation-triangle me-1"></i>Password minimal 8 karakter.
            </div>
        </div>
        <button type="submit" class="btn-login">
            <i class="fas fa-right-to-bracket me-2"></i>Masuk
        </button>
    </form>

    <div class="hint-box">
        <i class="fas fa-circle-info me-1"></i>
        <strong>Demo:</strong> admin / password &nbsp;|&nbsp; staff1 / password<br>
        <span style="opacity:.7">Bisa login pakai username <em>atau</em> email</span>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
    const pass = document.getElementById('passwordInput');
    const warn = document.getElementById('passWarning');
    if (pass.value.length > 0 && pass.value.length < 8) {
        e.preventDefault();
        warn.style.display = 'block';
        pass.classList.add('is-invalid');
    } else {
        warn.style.display = 'none';
        pass.classList.remove('is-invalid');
    }
});
document.getElementById('passwordInput').addEventListener('input', function() {
    if (this.value.length >= 8 || this.value.length === 0) {
        document.getElementById('passWarning').style.display = 'none';
        this.classList.remove('is-invalid');
    }
});
</script>
</body>
</html>

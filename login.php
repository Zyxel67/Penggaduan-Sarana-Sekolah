<?php
include 'config.php';
include 'auth.php';
require_guest();
$error = '';
$lockout_seconds = 300; // 5 menit
$max_attempts = 15;
$locked = false;
$remaining = 0;
if (!empty($_SESSION['login_locked_until']) && $_SESSION['login_locked_until'] > time()) {
    $locked = true;
    $remaining = (int)($_SESSION['login_locked_until'] - time());
}
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}
if (isset($_POST['login'])) {
    if ($locked) {
        $error = "Akun terkunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam $remaining detik.";
    } else {
        verify_csrf();
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = "Username dan password wajib diisi.";
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        } else {
            // Cek di tabel admin terlebih dahulu
            $stmt = mysqli_prepare($conn, "SELECT IDA, Username, Password, Hak FROM admin WHERE Username = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            $ok = false;
            $is_student = false;
            $siswa = null;

            if ($user) {
                // Admin user
                $stored = $user['Password'] ?? '';
                if (password_verify($password, $stored)) {
                    $ok = true;
                } elseif ($password === $stored) {
                    $ok = true;
                }
            }

            if (!$ok) {
                // Cek di tabel siswa (NIS sebagai username)
                $stmt = mysqli_prepare($conn, "SELECT NIS, Nama, Kelas, Password FROM siswa WHERE NIS = ? LIMIT 1");
                mysqli_stmt_bind_param($stmt, "s", $username);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $siswa = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if ($siswa) {
                    $stored = $siswa['Password'] ?? '';
                    if (password_verify($password, $stored)) {
                        $ok = true;
                        $is_student = true;
                    } elseif ($password === $stored) {
                        $ok = true;
                        $is_student = true;
                    }
                }
            }

            if ($ok) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $is_student ? $siswa['NIS'] : $user['IDA'];
                $_SESSION['username'] = $is_student ? $siswa['Nama'] : $user['Username'];
                $_SESSION['hak'] = $is_student ? 'Siswa' : $user['Hak'];
                $_SESSION['is_student'] = $is_student;
                $_SESSION['is_petugas'] = (!$is_student && $user['Hak'] === 'Petugas');
                $_SESSION['login_attempts'] = 0;
                $_SESSION['login_locked_until'] = 0;

                // Migrasi password plaintext ke hash
                if (!$is_student && !password_verify($password, $user['Password'] ?? '') && ($password === ($user['Password'] ?? ''))) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = mysqli_prepare($conn, "UPDATE admin SET Password = ? WHERE IDA = ?");
                    mysqli_stmt_bind_param($stmt, "si", $hash, $user['IDA']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                header("Location: " . ($is_student ? "index.php" : ($_SESSION['is_petugas'] ? "petugas_reports.php" : "admin/dashboard.php")));
                exit();
            } else {
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                if ($_SESSION['login_attempts'] >= $max_attempts) {
                    $_SESSION['login_locked_until'] = time() + $lockout_seconds;
                    $_SESSION['login_attempts'] = 0;
                    $error = "Terlalu banyak percobaan gagal. Akun dikunci selama 5 menit.";
                } else {
                    $error = "Username atau password salah!";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Pengaduan Sekolah Gibran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261221-night-mode">
    <style>
        .login-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, var(--color-primary) 0%, var(--color-secondary) 100%); padding: var(--space-4); }
        .login-card { background: var(--color-bg-secondary); border: 1px solid var(--color-border); border-radius: var(--radius-xl); box-shadow: var(--shadow-xl); width: 100%; max-width: 420px; padding: var(--space-8); }
        .login-header { text-align: center; margin-bottom: var(--space-6); }
        .login-header h2 { font-size: var(--text-2xl); font-weight: var(--font-bold); color: var(--color-text-primary); margin-bottom: var(--space-1); }
        .login-header p { color: var(--color-text-muted); font-size: var(--text-sm); }
        .form-group { margin-bottom: var(--space-4); }
        .form-group label { display: block; margin-bottom: var(--space-1); font-size: var(--text-sm); font-weight: var(--font-medium); color: var(--color-text-secondary); }
        .form-control { width: 100%; padding: var(--space-3) var(--space-4); border: 1px solid var(--color-border); border-radius: var(--radius-md); font-size: var(--text-base); background: var(--color-bg-secondary); color: var(--color-text-primary); transition: border-color var(--transition-fast), box-shadow var(--transition-fast); }
        .form-control:focus { outline: none; border-color: var(--color-border-focus); box-shadow: 0 0 0 3px rgb(79 70 229 / 0.1); }
        .btn-login { width: 100%; padding: var(--space-3) var(--space-4); background: var(--color-primary); color: var(--color-white); border: none; border-radius: var(--radius-md); font-size: var(--text-base); font-weight: var(--font-semibold); transition: all var(--transition-fast); }
        .btn-login:hover { background: var(--color-primary-hover); }
        .btn-login:active { transform: translateY(0); }
        .alert { padding: var(--space-3) var(--space-4); border-radius: var(--radius-md); font-size: var(--text-sm); margin-bottom: var(--space-4); border: 1px solid transparent; }
        .alert-error { background: var(--color-danger-light); color: var(--color-danger-hover); border-color: rgb(239 68 68 / 0.2); }
        .alert-warning { background: var(--color-warning-light); color: var(--color-warning-hover); border-color: rgb(245 158 11 / 0.2); }
        .login-footer { text-align: center; margin-top: var(--space-6); padding-top: var(--space-4); border-top: 1px solid var(--color-border); color: var(--color-text-muted); font-size: var(--text-sm); }
        .login-footer a { color: var(--color-primary); font-weight: var(--font-medium); }
    </style>
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-header">
            <h2>🔐 Masuk</h2>
            <p>Selamat datang kembali ke sistem pengaduan sekolah</p>
        </div>

        <?php if ($locked): ?>
            <div class="alert alert-warning"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
            <?php csrf_field(); ?>
            <div class="form-group">
                <label for="username">Username / NIS</label>
                <input id="username" type="text" name="username" required class="form-control" placeholder="Masukkan username atau NIS" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required class="form-control" placeholder="Masukkan password">
            </div>
            <button type="submit" name="login" class="btn btn-login btn-lg">Masuk</button>
        </form>

        <div class="login-footer">
            <p>Sesi berakhir saat tutup browser. Akses ke semua halaman memerlukan login.</p>
            <a href="index.php">← Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>

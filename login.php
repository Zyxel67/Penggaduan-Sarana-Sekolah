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

            if ($user) {
                // Admin user
                $stored = $user['Password'] ?? '';
                if (password_verify($password, $stored)) {
                    $ok = true;
                } elseif ($password === $stored) {
                    $ok = true;
                }
            } else {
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
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-container { background: rgba(255,255,255,0.95); padding: 40px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); width: 100%; max-width: 400px; backdrop-filter: blur(10px); }
        .login-container h2 { text-align: center; color: #333; margin-bottom: 30px; font-size: 1.8rem; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-group input { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s; }
        .form-group input:focus { outline: none; border-color: #667eea; }
        .btn-login { width: 100%; padding: 12px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-login:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .error-msg { background: #ffe6e6; color: #cc0000; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; text-align: center; }
        .lockout-msg { background: #fff3cd; color: #856404; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; text-align: center; border: 1px solid #ffeeba; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #667eea; text-decoration: none; }
        .back-link a:hover { text-decoration: underline; }
        .hint { font-size: 0.85rem; color: #666; text-align: center; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="login-container">
        <h2>🔐 Login</h2>
        <?php if ($locked): ?>
            <div class="lockout-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST" action="" autocomplete="off">
            <?php csrf_field(); ?>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Masukkan NIS" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Masukkan password">
            </div>
            <button type="submit" name="login" class="btn-login">Masuk</button>
        </form>
        <div class="hint">Sesi berakhir saat tutup browser. Akses ke semua halaman memerlukan login.</div>
        <div class="login-link">
            Belum punya akun siswa? <a href="register.php">Daftar di sini</a>
        </div>
        <div class="back-link">
            <a href="index.php">← Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
</write_to_file>
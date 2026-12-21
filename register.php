<?php
include 'config.php';
include 'auth.php';
require_guest();
$success = '';
$error = '';
if (isset($_POST['register'])) {
    verify_csrf();
    $nis = trim($_POST['nis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $password = $_POST['password'] ?? '';
    $tgl_lahir = $_POST['tgl_lahir'] ?? '';
    if ($nis === '' || $nama === '' || $kelas === '' || $telepon === '' || $password === '') {
        $error = "Semua field wajib diisi (NIS, Nama, Kelas, Telepon, Password).";
    } elseif (!ctype_digit($nis)) {
        $error = "NIS hanya boleh berisi angka.";
    } elseif (!ctype_digit($telepon)) {
        $error = "Telepon hanya boleh berisi angka.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT NIS FROM siswa WHERE NIS = ?");
        mysqli_stmt_bind_param($stmt, "s", $nis);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if (mysqli_num_rows($result) > 0) {
            $error = "NIS sudah terdaftar. Silakan login langsung.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "INSERT INTO siswa (NIS, Nama, Telepon, TglLahir, Kelas, Password) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssss", $nis, $nama, $telepon, $tgl_lahir, $kelas, $password_hash);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Registrasi berhasil! Silakan <a href='login.php'>login</a> untuk mengajukan pengaduan.";
            } else {
                $error = "Gagal mendaftar: " . mysqli_error($conn);
            }
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Siswa - Sistem Pengaduan Sekolah Gibran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261221-night-mode">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .register-container { background: rgba(255,255,255,0.95); padding: 40px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); width: 100%; max-width: 450px; backdrop-filter: blur(10px); }
        .register-container h2 { text-align: center; color: #333; margin-bottom: 10px; font-size: 1.8rem; }
        .register-container p { text-align: center; color: #666; margin-bottom: 30px; font-size: 0.95rem; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-group input { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s; }
        .form-group input:focus { outline: none; border-color: #667eea; }
        .btn-register { width: 100%; padding: 12px; background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-register:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(39,174,96,0.4); }
        .success-msg { background: #e6ffe6; color: #006600; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #00cc00; font-size: 0.9rem; }
        .success-msg a { color: #006600; font-weight: 600; text-decoration: underline; }
        .error-msg { background: #ffe6e6; color: #cc0000; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; text-align: center; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #667eea; text-decoration: none; }
        .back-link a:hover { text-decoration: underline; }
        .login-link { text-align: center; margin-top: 15px; color: #666; }
        .login-link a { color: #667eea; font-weight: 600; text-decoration: none; }
        .login-link a:hover { text-decoration: underline; }
    </style>
</head>
<body class="register-page">
    <div class="register-container">
        <h2>📝 Registrasi Siswa</h2>
        <p>Daftarkan NIS Anda untuk menggunakan sistem pengaduan sarana sekolah.</p>
        
        <?php if ($success): ?>
            <div class="success-msg"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
            <?php csrf_field(); ?>
            <div class="form-group">
                <label>NIS (Nomor Induk Siswa)</label>
                <input type="text" name="nis" required placeholder="Masukkan NIS Anda" value="<?php echo htmlspecialchars($_POST['nis'] ?? ''); ?>" pattern="[0-9]+" title="Hanya angka yang diperbolehkan">
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" required placeholder="Masukkan nama lengkap" value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Kelas</label>
                <input type="text" name="kelas" required placeholder="Contoh: 10A, 11B, 12IPA1" value="<?php echo htmlspecialchars($_POST['kelas'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Nomor Telepon</label>
                <input type="text" name="telepon" required placeholder="Contoh: 08xxxxxxxxxx" value="<?php echo htmlspecialchars($_POST['telepon'] ?? ''); ?>" pattern="[0-9]+" title="Hanya angka yang diperbolehkan">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Minimal 6 karakter" minlength="6">
            </div>
            <div class="form-group">
                <label>Tanggal Lahir (Opsional)</label>
                <input type="date" name="tgl_lahir" value="<?php echo htmlspecialchars($_POST['tgl_lahir'] ?? ''); ?>">
            </div>
            <button type="submit" name="register" class="btn-register">Daftar</button>
        </form>
        
        <div class="login-link">
            Sudah punya akun? <a href="login.php">Login di sini</a>
        </div>
        <div class="back-link">
            <a href="index.php">← Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
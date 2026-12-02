<?php
include 'config.php';
include 'auth.php';

// Seluruh aplikasi wajib login
require_login();

$success = '';
$error = '';

// Ambil kategori untuk dropdown (prepared statement)
$kategori_stmt = mysqli_prepare($conn, "SELECT * FROM kategori ORDER BY IDK ASC");
mysqli_stmt_execute($kategori_stmt);
$kategori_result = mysqli_stmt_get_result($kategori_stmt);

if (isset($_POST['submit_laporan'])) {
    verify_csrf();

    $nis = trim($_POST['nis'] ?? '');
    $idk = trim($_POST['idk'] ?? '');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $ket = trim($_POST['ket'] ?? '');

    // Handle file upload
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        $foto = time() . '_' . basename($_FILES['foto']['name']);
        $target_file = $upload_dir . $foto;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Cek tipe file
        $allowed = array('jpg', 'jpeg', 'png', 'gif');
        if (in_array($imageFileType, $allowed)) {
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                $foto = $target_file;
            } else {
                $error = "Gagal mengupload foto.";
            }
        } else {
            $error = "Hanya file JPG, JPEG, PNG & GIF yang diizinkan.";
        }
    }

    if (empty($error)) {
        $query = "INSERT INTO inputaspirasi (NIS, IDK, Lokasi, Ket, Status, Foto) 
                  VALUES ('$nis', '$idk', '$lokasi', '$ket', 'Menunggu', '$foto')";
// Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "INSERT INTO inputaspirasi (NIS, IDK, Lokasi, Ket, Status, Foto) VALUES (?, ?, ?, ?, 'Menunggu', ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $nis, $idk, $lokasi, $ket, $foto);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Pengaduan berhasil diajukan! Status: Menunggu verifikasi.";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal mengajukan pengaduan: " . mysqli_error($conn);
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Pengaduan - Sistem Pengaduan Sekolah Gibran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        header { background: rgba(255,255,255,0.1); padding: 20px; border-radius: 10px; margin-bottom: 30px; color: white; text-align: center; backdrop-filter: blur(10px); }
        header h1 { font-size: 1.8rem; margin-bottom: 10px; }
        header a { color: white; text-decoration: none; margin-top: 10px; display: inline-block; }
        .form-card { background: rgba(255,255,255,0.95); padding: 30px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); backdrop-filter: blur(10px); }
        .form-card h2 { color: #333; margin-bottom: 25px; font-size: 1.5rem; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 1rem; transition: border-color 0.3s; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #667eea; }
        .form-group textarea { height: 100px; resize: vertical; }
        .btn-submit { width: 100%; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-submit:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .success-msg { background: #e6ffe6; color: #006600; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #00cc00; }
        .error-msg { background: #ffe6e6; color: #cc0000; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #cc0000; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #667eea; text-decoration: none; }
        .back-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="user-bar">
            Hallo, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></strong> |
            <a href="logout.php">🚪 Keluar</a>
        </div>
        <header>
            <h1>📝 Ajukan Pengaduan</h1>
            <a href="index.php">← Kembali ke Beranda</a>
        </header>

        <div class="form-card">
            <h2>Formulir Pengaduan Sarana Sekolah</h2>
            
            <?php if ($success): ?>
                <div class="success-msg"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <?php csrf_field(); ?>
                <div class="form-group">
                    <label>NIS (Nomor Induk Siswa)</label>
                    <input type="text" name="nis" required placeholder="Masukkan NIS Anda" value="<?php echo isset($_POST['nis']) ? htmlspecialchars($_POST['nis']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Kategori Masalah</label>
                    <select name="idk" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php while ($kat = mysqli_fetch_assoc($kategori_result)): ?>
                            <option value="<?php echo $kat['IDK']; ?>"><?php echo htmlspecialchars($kat['Ket_Kategori']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Lokasi Kerusakan/Masalah</label>
                    <input type="text" name="lokasi" required placeholder="Contoh: Ruang Kelas 10A, Kantin, Toilet, dll" value="<?php echo isset($_POST['lokasi']) ? htmlspecialchars($_POST['lokasi']) : ''; ?>">
                </div>
                <div class="form-group">
                    <label>Keterangan / Deskripsi Masalah</label>
                    <textarea name="ket" required placeholder="Jelaskan masalah yang Anda alami..."><?php echo isset($_POST['ket']) ? htmlspecialchars($_POST['ket']) : ''; ?></textarea>
                </div>
                <div class="form-group">
                    <label>Foto Bukti (Opsional)</label>
                    <input type="file" name="foto" accept="image/*">
                </div>
                <button type="submit" name="submit_laporan" class="btn-submit">Ajukan Pengaduan</button>
            </form>
        </div>

        <div class="back-link">
            <a href="index.php">← Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
<?php mysqli_stmt_close($kategori_stmt); ?>
</write_to_file>
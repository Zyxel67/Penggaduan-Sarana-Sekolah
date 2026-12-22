<?php
include 'config.php';
include 'auth.php';

require_login();
$is_student = !empty($_SESSION['is_student']);
$student_nis = (string)($_SESSION['user_id'] ?? '');
$success = '';
$error = '';

$kategori_stmt = mysqli_prepare($conn, "SELECT * FROM kategori ORDER BY IDK ASC");
mysqli_stmt_execute($kategori_stmt);
$kategori_result = mysqli_stmt_get_result($kategori_stmt);

if (isset($_POST['submit_laporan'])) {
    verify_csrf();

    $nis = $is_student ? $student_nis : trim($_POST['nis'] ?? '');
    $idk = trim($_POST['idk'] ?? '');
    $urgensi = trim($_POST['urgensi'] ?? 'Sedang');
    $lokasi = trim($_POST['lokasi'] ?? '');
    $ket = trim($_POST['ket'] ?? '');

    if ($nis === '' || $idk === '' || $lokasi === '' || $ket === '') {
        $error = 'NIS, kategori, lokasi, dan keterangan wajib diisi.';
    } elseif (!in_array($urgensi, ['Rendah', 'Sedang', 'Tinggi'], true)) {
        $error = 'Tingkat urgensi tidak valid.';
    }

    $foto = '';
    if ($error === '' && isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
            $error = 'Gagal mengupload foto.';
        } else {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                $error = 'Folder upload tidak dapat dibuat.';
            } else {
                $extension = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                if (!in_array($extension, $allowed, true)) {
                    $error = 'Hanya file JPG, JPEG, PNG, dan GIF yang diizinkan.';
                } else {
                    $filename = bin2hex(random_bytes(8)) . '.' . $extension;
                    $target_file = $upload_dir . $filename;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $target_file)) {
                        $foto = $target_file;
                    } else {
                        $error = 'Gagal menyimpan foto yang diupload.';
                    }
                }
            }
        }
    }

    if ($error === '') {
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO inputaspirasi (NIS, IDK, Lokasi, Ket, Status, Urgensi, Foto, TanggalLaporan)
             VALUES (?, ?, ?, ?, 'Menunggu', ?, ?, ?)"
        );
        if (!$stmt) {
            $error = 'Gagal menyiapkan penyimpanan pengaduan: ' . mysqli_error($conn);
        } else {
            $report_date = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d H:i:s');
            if (!mysqli_stmt_bind_param($stmt, 'sssssss', $nis, $idk, $lokasi, $ket, $urgensi, $foto, $report_date)) {
                $error = 'Gagal menyiapkan data pengaduan: ' . mysqli_stmt_error($stmt);
            } elseif (!mysqli_stmt_execute($stmt)) {
                $error = 'Gagal mengajukan pengaduan: ' . mysqli_stmt_error($stmt);
            } else {
                mysqli_stmt_close($stmt);
                $_SESSION['report_submitted'] = true;
                $destination = $is_student
                    ? 'lihat_laporan.php'
                    : ((($_SESSION['hak'] ?? '') === 'Admin') ? 'admin/manage_reports.php' : 'petugas_reports.php');
                header('Location: ' . $destination);
                exit();
            }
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
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261221-night-mode">
</head>
<body class="pg">
    <header class="app-header">
        <div class="cont">
            <div class="brand">
                <span>🏫</span>
                <div><div>Sistem Pengaduan Sarana Sekolah</div><small>SMP/SMA Gibran</small></div>
            </div>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="user-badge"><?php echo htmlspecialchars($_SESSION['hak'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </div>
    </header>

    <main class="pmn flex-1">
        <div class="cont">
            <div class="flex flex-col gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-primary">Ajukan Pengaduan</h1>
                    <p class="text-muted text-sm">Laporkan kerusakan atau masalah pada sarana dan prasarana sekolah Anda.</p>
                </div>
                <a href="index.php" class="btn btn-gh">← Kembali ke Beranda</a>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-hdr"><div class="card-ttl">Formulir Pengaduan Sarana Sekolah</div></div>
                <div class="card-bd">
                    <form method="POST" action="" enctype="multipart/form-data" class="form-row">
                        <?php csrf_field(); ?>
                        <div class="form-group">
                            <label for="nis">NIS (Nomor Induk Siswa)</label>
                            <input id="nis" type="text" name="nis" required class="form-control" placeholder="Masukkan NIS Anda" value="<?php echo $is_student ? htmlspecialchars($student_nis, ENT_QUOTES, 'UTF-8') : (isset($_POST['nis']) ? htmlspecialchars($_POST['nis'], ENT_QUOTES, 'UTF-8') : ''); ?>" <?php echo $is_student ? 'readonly' : ''; ?>>
                            <?php if ($is_student): ?><small class="text-muted">NIS diambil otomatis dari akun yang sedang masuk.</small><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="idk">Kategori Masalah</label>
                            <select id="idk" name="idk" required class="form-control">
                                <option value="">-- Pilih Kategori --</option>
                                <?php while ($kat = mysqli_fetch_assoc($kategori_result)): ?>
                                    <option value="<?php echo htmlspecialchars($kat['IDK'], ENT_QUOTES, 'UTF-8'); ?>" <?php echo (isset($_POST['idk']) && (string)$_POST['idk'] === (string)$kat['IDK']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($kat['Ket_Kategori'], ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="urgensi">Tingkat Urgensi</label>
                            <select id="urgensi" name="urgensi" required class="form-control">
                                <?php foreach (['Rendah', 'Sedang', 'Tinggi'] as $urgensi_option): ?>
                                    <option value="<?php echo $urgensi_option; ?>" <?php echo (($_POST['urgensi'] ?? 'Sedang') === $urgensi_option) ? 'selected' : ''; ?>><?php echo $urgensi_option; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Pilih Tinggi untuk masalah yang berisiko atau mengganggu kegiatan belajar.</small>
                        </div>
                        <div class="form-group">
                            <label for="lokasi">Lokasi Kerusakan / Masalah</label>
                            <input id="lokasi" type="text" name="lokasi" required class="form-control" placeholder="Contoh: Ruang Kelas 10A, Kantin, Toilet, dll" value="<?php echo isset($_POST['lokasi']) ? htmlspecialchars($_POST['lokasi'], ENT_QUOTES, 'UTF-8') : ''; ?>">
                        </div>
                        <div class="form-group w-full">
                            <label for="ket">Keterangan / Deskripsi Masalah</label>
                            <textarea id="ket" name="ket" required class="form-control" placeholder="Jelaskan masalah yang Anda alami..."><?php echo isset($_POST['ket']) ? htmlspecialchars($_POST['ket'], ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                        </div>
                        <div class="form-group">
                            <label for="foto">Foto Bukti (Opsional)</label>
                            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/gif" class="form-control">
                        </div>
                        <div class="form-group w-full">
                            <button type="submit" name="submit_laporan" class="btn btn-pri btn-lg">Ajukan Pengaduan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
<?php mysqli_stmt_close($kategori_stmt); ?>
?<?php
include '../config.php';
include '../auth.php';

require_petugas();
$is_admin = ($_SESSION['hak'] ?? '') === 'Admin';

$success = '';
$error = '';

if (isset($_GET['success']) && $_GET['success'] === 'deleted') {
    $success = 'Siswa berhasil dihapus!';
}

// Tambah siswa
if (isset($_POST['add_siswa'])) {
    verify_csrf();
    $nis = trim($_POST['nis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $password = $_POST['password'] ?? '';
    $tgl_lahir = trim($_POST['tgl_lahir'] ?? '');

    if ($nis === '' || $nama === '' || $kelas === '' || $telepon === '' || $password === '') {
        $error = 'Semua field wajib diisi kecuali tanggal lahir.';
    } elseif (!ctype_digit($nis) || (int)$nis <= 0) {
        $error = 'NIS hanya boleh berisi angka dan harus lebih dari 0.';
    } elseif (!ctype_digit($telepon)) {
        $error = 'Telepon hanya boleh berisi angka.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($tgl_lahir !== '' && !valid_birth_date($tgl_lahir)) {
        $error = 'Tanggal lahir tidak valid.';
    } else {
        $stmt = mysqli_prepare($conn, 'SELECT NIS FROM siswa WHERE NIS = ?');
        mysqli_stmt_bind_param($stmt, 's', $nis);
        mysqli_stmt_execute($stmt);
        $existing = mysqli_stmt_get_result($stmt);
        $nis_exists = mysqli_num_rows($existing) > 0;
        mysqli_stmt_close($stmt);

        if ($nis_exists) {
            $error = 'NIS sudah terdaftar. Silakan gunakan NIS lain.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            if ($tgl_lahir === '') {
                $stmt = mysqli_prepare($conn, 'INSERT INTO siswa (NIS, Nama, Kelas, Telepon, Password) VALUES (?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($stmt, 'sssss', $nis, $nama, $kelas, $telepon, $password_hash);
            } else {
                $stmt = mysqli_prepare($conn, 'INSERT INTO siswa (NIS, Nama, Kelas, Telepon, TglLahir, Password) VALUES (?, ?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($stmt, 'ssssss', $nis, $nama, $kelas, $telepon, $tgl_lahir, $password_hash);
            }

            if (mysqli_stmt_execute($stmt)) {
                $success = 'Siswa berhasil ditambahkan!';
            } else {
                $error = 'Gagal menambahkan siswa: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Edit siswa
if (isset($_POST['edit_siswa'])) {
    if (!$is_admin) {
        http_response_code(403);
        exit('Petugas hanya diizinkan menambahkan data siswa.');
    }
    verify_csrf();
    $nis = trim($_POST['nis'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kelas = trim($_POST['kelas'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $password = $_POST['password'] ?? '';
    $tgl_lahir = trim($_POST['tgl_lahir'] ?? '');

    if (!ctype_digit($nis) || (int)$nis <= 0 || $nama === '' || $kelas === '' || $telepon === '') {
        $error = 'Data siswa tidak valid.';
    } elseif (!ctype_digit($telepon)) {
        $error = 'Telepon hanya boleh berisi angka.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($tgl_lahir !== '' && !valid_birth_date($tgl_lahir)) {
        $error = 'Tanggal lahir tidak valid.';
    } else {
        $password_hash = $password === '' ? '' : password_hash($password, PASSWORD_DEFAULT);
        if ($tgl_lahir !== '' && $password !== '') {
            $stmt = mysqli_prepare($conn, 'UPDATE siswa SET Nama = ?, Kelas = ?, Telepon = ?, TglLahir = ?, Password = ? WHERE NIS = ?');
            mysqli_stmt_bind_param($stmt, 'ssssss', $nama, $kelas, $telepon, $tgl_lahir, $password_hash, $nis);
        } elseif ($tgl_lahir !== '') {
            $stmt = mysqli_prepare($conn, 'UPDATE siswa SET Nama = ?, Kelas = ?, Telepon = ?, TglLahir = ? WHERE NIS = ?');
            mysqli_stmt_bind_param($stmt, 'sssss', $nama, $kelas, $telepon, $tgl_lahir, $nis);
        } elseif ($password !== '') {
            $stmt = mysqli_prepare($conn, 'UPDATE siswa SET Nama = ?, Kelas = ?, Telepon = ?, Password = ? WHERE NIS = ?');
            mysqli_stmt_bind_param($stmt, 'sssss', $nama, $kelas, $telepon, $password_hash, $nis);
        } else {
            $stmt = mysqli_prepare($conn, 'UPDATE siswa SET Nama = ?, Kelas = ?, Telepon = ? WHERE NIS = ?');
            mysqli_stmt_bind_param($stmt, 'ssss', $nama, $kelas, $telepon, $nis);
        }

        if (mysqli_stmt_execute($stmt)) {
            $success = 'Data siswa berhasil diperbarui!';
        } else {
            $error = 'Gagal memperbarui siswa: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// Hapus siswa
if (isset($_POST['delete_siswa'])) {
    if (!$is_admin) {
        http_response_code(403);
        exit('Petugas tidak diizinkan menghapus data siswa.');
    }
    verify_csrf();
    $nis = trim($_POST['nis'] ?? '');

    if (!ctype_digit($nis) || (int)$nis <= 0) {
        $error = 'NIS siswa tidak valid.';
    } else {
        $stmt = mysqli_prepare($conn, 'DELETE FROM siswa WHERE NIS = ?');
        mysqli_stmt_bind_param($stmt, 's', $nis);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header('Location: manage_siswa.php?success=deleted');
            exit();
        }
        $error = 'Gagal menghapus siswa: ' . mysqli_error($conn);
        mysqli_stmt_close($stmt);
    }
}

function valid_birth_date($date) {
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    return $parsed !== false && $parsed->format('Y-m-d') === $date;
}

$result = mysqli_query($conn, 'SELECT * FROM siswa ORDER BY NIS ASC');

$edit_data = null;
if ($is_admin && isset($_GET['edit'])) {
    $nis = trim($_GET['edit']);
    if (ctype_digit($nis) && (int)$nis > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM siswa WHERE NIS = ?');
        mysqli_stmt_bind_param($stmt, 's', $nis);
        mysqli_stmt_execute($stmt);
        $edit_result = mysqli_stmt_get_result($stmt);
        $edit_data = mysqli_fetch_assoc($edit_result);
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Siswa - <?php echo $is_admin ? 'Admin' : 'Petugas'; ?> Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="../assets/js/theme.js"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=20261221-night-mode">
</head>
<body class="workspace-layout admin-workspace">
    <aside class="workspace-sidebar">
        <a href="<?php echo $is_admin ? 'dashboard.php' : '../petugas_reports.php'; ?>" class="workspace-brand">
            <span class="workspace-logo">🏫</span>
            <span><strong>Ruang Sarana</strong><small><?php echo $is_admin ? 'Panel Administrasi' : 'Panel Petugas'; ?></small></span>
        </a>
        <nav class="workspace-nav" aria-label="Navigasi <?php echo $is_admin ? 'admin' : 'petugas'; ?>">
            <?php if ($is_admin): ?>
            <div class="workspace-section-label">RUANG KERJA</div>
            <a href="dashboard.php" class="workspace-link"><span class="workspace-link-icon">▦</span><span>Dashboard</span></a>
            <a href="manage_reports.php" class="workspace-link"><span class="workspace-link-icon">☷</span><span>Kelola Pengaduan</span></a>
            <div class="workspace-section-label">DATA SEKOLAH</div>
            <a href="manage_kategori.php" class="workspace-link"><span class="workspace-link-icon">◇</span><span>Kelola Kategori</span></a>
            <a href="manage_siswa.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">♙</span><span>Kelola Siswa</span></a>
            <a href="manage_admin.php" class="workspace-link"><span class="workspace-link-icon">♧</span><span>Kelola Admin</span></a>
            <a href="manage_status.php" class="workspace-link"><span class="workspace-link-icon">◷</span><span>Status Pengaduan</span></a>
            <?php else: ?>
            <div class="workspace-section-label">RUANG KERJA</div>
            <a href="../petugas_reports.php" class="workspace-link"><span class="workspace-link-icon">☷</span><span>Kelola Pengaduan</span></a>
            <a href="manage_siswa.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">♙</span><span>Tambah Siswa</span></a>
            <?php endif; ?>
            <div class="workspace-section-label">PINTASAN</div>
            <a href="../index.php" class="workspace-link"><span class="workspace-link-icon">⌂</span><span>Lihat Aplikasi</span></a>
        </nav>
        <div class="workspace-profile">
            <span class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($_SESSION['username'] ?? ($is_admin ? 'A' : 'P'), 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="profile-copy"><strong><?php echo htmlspecialchars($_SESSION['username'] ?? ($is_admin ? 'Admin' : 'Petugas'), ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($_SESSION['hak'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></small></span>
            <a class="profile-logout" href="../logout.php" aria-label="Keluar" title="Keluar" onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang <?php echo $is_admin ? 'Admin' : 'Petugas'; ?> <span>/</span> Data Sekolah</div>
                <h1><?php echo $is_admin ? 'Kelola Data Siswa' : 'Tambah Siswa'; ?></h1>
            </div>
        </header>

        <div class="workspace-content">
            <section class="section-heading">
                <div>
                    <span class="eyebrow muted-eyebrow">DATA SEKOLAH</span>
                    <h2><?php echo $is_admin ? 'Manajemen Siswa' : 'Tambah Siswa'; ?></h2>
                    <p class="section-caption"><?php echo $is_admin ? 'Tambahkan, perbarui, dan kelola akun siswa sekolah.' : 'Tambahkan akun siswa baru ke sistem.'; ?></p>
                </div>
                <a href="#form-siswa" class="btn btn-pri">＋ Tambah Siswa</a>
            </section>

        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

            <section class="card mb-6" id="form-siswa">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl"><?php echo $edit_data ? 'Edit Siswa' : 'Tambah Siswa'; ?></div>
                        <p class="text-sm text-muted"><?php echo $edit_data ? 'Perbarui informasi akun siswa yang dipilih.' : 'Isi informasi siswa untuk membuat akun baru.'; ?></p>
                    </div>
                </div>
                <div class="card-bd">
                    <form method="POST" action="" class="form-row">
                        <?php csrf_field(); ?>
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="nis" value="<?php echo htmlspecialchars($edit_data['NIS'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="nis">NIS</label>
                            <input id="nis" type="text" name="nis" required inputmode="numeric" pattern="[0-9]+" class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['NIS'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Masukkan NIS" <?php echo $edit_data ? 'readonly' : ''; ?>>
                        </div>
                        <div class="form-group">
                            <label for="nama">Nama Lengkap</label>
                            <input id="nama" type="text" name="nama" required class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['Nama'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Masukkan nama lengkap">
                        </div>
                        <div class="form-group">
                            <label for="kelas">Kelas</label>
                            <input id="kelas" type="text" name="kelas" required class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['Kelas'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Contoh: 10A, 11B, 12IPA1">
                        </div>
                        <div class="form-group">
                            <label for="telepon">Nomor Telepon</label>
                            <input id="telepon" type="text" name="telepon" required inputmode="numeric" pattern="[0-9]+" class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['Telepon'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Masukkan nomor telepon">
                        </div>
                        <div class="form-group">
                            <label for="tgl_lahir">Tanggal Lahir <span class="text-muted text-xs">(opsional)</span></label>
                            <input id="tgl_lahir" type="date" name="tgl_lahir" class="form-control" value="<?php echo $edit_data && $edit_data['TglLahir'] ? htmlspecialchars(date('Y-m-d', strtotime($edit_data['TglLahir'])), ENT_QUOTES, 'UTF-8') : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="password">Password <?php echo $edit_data ? '<span class="text-muted text-xs">(opsional)</span>' : ''; ?></label>
                            <input id="password" type="password" name="password" class="form-control" <?php echo $edit_data ? '' : 'required'; ?> minlength="6" placeholder="<?php echo $edit_data ? 'Kosongkan jika tidak ingin mengubah password' : 'Minimal 6 karakter'; ?>">
                        </div>
                        <div class="form-group w-full">
                            <button type="submit" name="<?php echo $edit_data ? 'edit_siswa' : 'add_siswa'; ?>" class="btn btn-pri btn-lg">
                                <?php echo $edit_data ? 'Simpan Perubahan' : 'Simpan Siswa'; ?>
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="manage_siswa.php" class="btn btn-gh btn-lg ml-3">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card dashboard-table-card">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Daftar Siswa</div>
                        <p class="text-sm text-muted">Data siswa yang terdaftar di sistem.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>NIS</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Telepon</th>
                                <?php if ($is_admin): ?><th>Aksi</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) === 0): ?>
                                <tr><td class="empty-table" colspan="<?php echo $is_admin ? '5' : '4'; ?>"><div class="empty-state"><span class="empty-state-icon" aria-hidden="true">&#127891;</span><strong>Belum ada data siswa</strong><small>Tambahkan siswa agar mereka dapat mengajukan pengaduan.</small></div></td></tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="report-id"><?php echo htmlspecialchars($row['NIS'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Nama'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Kelas'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Telepon'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <?php if ($is_admin): ?><td>
                                        <a href="manage_siswa.php?edit=<?php echo urlencode($row['NIS']); ?>" class="btn btn-sm btn-out">Edit</a>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Yakin ingin menghapus siswa ini?')">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="nis" value="<?php echo htmlspecialchars($row['NIS'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" name="delete_siswa" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td><?php endif; ?>
                                </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <footer class="workspace-footer">© <?php echo date('Y'); ?> Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
        </div>
    </main>
</body>
</html>

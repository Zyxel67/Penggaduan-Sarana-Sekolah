<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

$success = '';
$error = '';

// Tambah kategori
if (isset($_POST['add_kategori'])) {
    verify_csrf();
    $ket_kategori = trim($_POST['ket_kategori'] ?? '');

    if ($ket_kategori === '') {
        $error = "Nama kategori wajib diisi.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "INSERT INTO kategori (Ket_Kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $ket_kategori);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Kategori berhasil ditambahkan!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal menambahkan kategori: " . mysqli_error($conn);
        }
    }
}

// Edit kategori
if (isset($_POST['edit_kategori'])) {
    verify_csrf();
    $idk = (int)($_POST['idk'] ?? 0);
    $ket_kategori = trim($_POST['ket_kategori'] ?? '');

    if ($idk <= 0 || $ket_kategori === '') {
        $error = "Data kategori tidak valid.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "UPDATE kategori SET Ket_Kategori = ? WHERE IDK = ?");
        mysqli_stmt_bind_param($stmt, "si", $ket_kategori, $idk);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Kategori berhasil diperbarui!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal memperbarui kategori: " . mysqli_error($conn);
        }
    }
}

// Hapus kategori
if (isset($_GET['delete'])) {
    $idk = (int)($_GET['delete'] ?? 0);

    if ($idk <= 0) {
        $error = "ID kategori tidak valid.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "DELETE FROM kategori WHERE IDK = ?");
        mysqli_stmt_bind_param($stmt, "i", $idk);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Kategori berhasil dihapus!";
            mysqli_stmt_close($stmt);
            header("Location: manage_kategori.php?success=1");
            exit();
        } else {
            $error = "Gagal menghapus kategori: " . mysqli_error($conn);
        }
    }
}

// Ambil semua kategori
$query = "SELECT * FROM kategori ORDER BY IDK ASC";
$result = mysqli_query($conn, $query);

// Data untuk edit (prepared statement)
$edit_data = null;
if (isset($_GET['edit'])) {
    $idk = (int)($_GET['edit'] ?? 0);
    if ($idk > 0) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM kategori WHERE IDK = ?");
        mysqli_stmt_bind_param($stmt, "i", $idk);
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
    <title>Kelola Kategori - Admin Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
        .sidebar { background: #2c3e50; color: white; height: 100vh; position: fixed; width: 250px; padding: 20px; }
        .sidebar h2 { font-size: 1.5rem; margin-bottom: 30px; text-align: center; }
        .sidebar ul { list-style: none; }
        .sidebar ul li { margin-bottom: 15px; }
        .sidebar ul li a { color: #bdc3c7; text-decoration: none; padding: 10px; display: block; border-radius: 8px; transition: all 0.3s; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background: #34495e; color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        header { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { color: #333; font-size: 1.5rem; }
        .user-info { color: #666; font-size: 0.9rem; }
        .success-msg { background: #e6ffe6; color: #006600; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #00cc00; }
        .error-msg { background: #ffe6e6; color: #cc0000; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #cc0000; }
        .form-card, .table-container { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 30px; margin-bottom: 30px; }
        .form-card h2, .table-container h2 { color: #333; margin-bottom: 20px; font-size: 1.5rem; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-group input { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 1rem; }
        .btn-submit { padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .btn-cancel { padding: 12px 25px; background: #95a5a6; color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-block; margin-left: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #667eea; color: white; padding: 15px; text-align: left; font-weight: 600; }
        td { padding: 15px; border-bottom: 1px solid #e1e5e9; }
        tr:hover { background: #f5f5f5; }
        .btn-action { padding: 6px 12px; border: none; border-radius: 6px; color: white; cursor: pointer; font-size: 0.85rem; text-decoration: none; margin-right: 5px; }
        .btn-edit { background: #3498db; }
        .btn-delete { background: #e74c3c; }
        .back-btn { background: #667eea; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        .back-btn:hover { background: #5568d3; }
        .logout-btn { background: #e74c3c; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .logout-btn:hover { background: #c0392b; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>🏫 Admin Panel</h2>
        <ul>
            <li><a href="dashboard.php">📊 Dashboard</a></li>
            <li><a href="manage_reports.php">📋 Kelola Pengaduan</a></li>
            <li><a href="manage_kategori.php" class="active">🏷️ Kelola Kategori</a></li>
            <li><a href="manage_admin.php">👥 Kelola Admin</a></li>
            <li><a href="../logout.php" class="logout-btn" style="display:block; text-align:center; margin-top:30px;">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <header>
            <h1>Kelola Kategori</h1>
            <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
        </header>

        <?php if ($success): ?>
            <div class="success-msg"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="form-card">
            <h2><?php echo $edit_data ? 'Edit Kategori' : 'Tambah Kategori'; ?></h2>
            <form method="POST" action="">
                <?php csrf_field(); ?>
                <?php if ($edit_data): ?>
                    <input type="hidden" name="idk" value="<?php echo $edit_data['IDK']; ?>">
                <?php endif; ?>
                <div class="form-group">
                    <label>Nama Kategori</label>
                    <input type="text" name="ket_kategori" required 
                           value="<?php echo $edit_data ? htmlspecialchars($edit_data['Ket_Kategori']) : ''; ?>" 
                           placeholder="Masukkan nama kategori">
                </div>
                <button type="submit" name="<?php echo $edit_data ? 'edit_kategori' : 'add_kategori'; ?>" class="btn-submit">
                    <?php echo $edit_data ? 'Update Kategori' : 'Simpan Kategori'; ?>
                </button>
                <?php if ($edit_data): ?>
                    <a href="manage_kategori.php" class="btn-cancel">Batal</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-container">
            <h2>Daftar Kategori</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nama Kategori</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?php echo $row['IDK']; ?></td>
                        <td><?php echo htmlspecialchars($row['Ket_Kategori']); ?></td>
                        <td>
                            <a href="manage_kategori.php?edit=<?php echo $row['IDK']; ?>" class="btn-action btn-edit">Edit</a>
                            <a href="manage_kategori.php?delete=<?php echo $row['IDK']; ?>" class="btn-action btn-delete" onclick="return confirm('Yakin ingin menghapus kategori ini?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
</write_to_file>
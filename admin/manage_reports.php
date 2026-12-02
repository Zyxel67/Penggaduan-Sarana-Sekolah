<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

$success = '';
$error = '';

// Update status laporan
if (isset($_POST['update_status'])) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');

    if ($id <= 0 || $status === '') {
        $error = "Data status tidak valid.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "UPDATE inputaspirasi SET Status = ? WHERE IDPelaporan = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Status berhasil diperbarui!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal memperbarui status: " . mysqli_error($conn);
        }
    }
}

// Hapus laporan
if (isset($_GET['delete'])) {
    $id = (int)($_GET['delete'] ?? 0);

    if ($id <= 0) {
        $error = "ID laporan tidak valid.";
    } else {
        // Ambil nama foto untuk dihapus (prepared statement)
        $stmt = mysqli_prepare($conn, "SELECT Foto FROM inputaspirasi WHERE IDPelaporan = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $foto_result = mysqli_stmt_get_result($stmt);
        $foto_row = mysqli_fetch_assoc($foto_result);
        mysqli_stmt_close($stmt);

        if (!empty($foto_row['Foto']) && file_exists($foto_row['Foto'])) {
            unlink($foto_row['Foto']);
        }

        // Hapus laporan (prepared statement)
        $stmt = mysqli_prepare($conn, "DELETE FROM inputaspirasi WHERE IDPelaporan = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Laporan berhasil dihapus!";
            mysqli_stmt_close($stmt);
            header("Location: manage_reports.php?success=1");
            exit();
        } else {
            $error = "Gagal menghapus laporan: " . mysqli_error($conn);
        }
    }
}

// Ambil semua laporan
$query = "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori 
          FROM inputaspirasi ia 
          LEFT JOIN siswa s ON ia.NIS = s.NIS 
          LEFT JOIN kategori k ON ia.IDK = k.IDK 
          ORDER BY ia.IDPelaporan DESC";
$result = mysqli_query($conn, $query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengaduan - Admin Panel</title>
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
        .table-container { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #667eea; color: white; padding: 15px; text-align: left; font-weight: 600; }
        td { padding: 15px; border-bottom: 1px solid #e1e5e9; }
        tr:hover { background: #f5f5f5; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .status-Menunggu { background: #fff3cd; color: #856404; }
        .status-Proses { background: #cce5ff; color: #004085; }
        .status-Selesai { background: #d4edda; color: #155724; }
        .btn-action { padding: 6px 12px; border: none; border-radius: 6px; color: white; cursor: pointer; font-size: 0.85rem; text-decoration: none; margin-right: 5px; }
        .btn-edit { background: #3498db; }
        .btn-delete { background: #e74c3c; }
        .btn-detail { background: #27ae60; }
        .foto-thumb { max-width: 60px; max-height: 60px; border-radius: 6px; }
        .logout-btn { background: #e74c3c; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .logout-btn:hover { background: #c0392b; }
        .status-form { display: flex; gap: 10px; align-items: center; }
        .status-select { padding: 6px; border-radius: 6px; border: 1px solid #ddd; }
        .back-btn { background: #667eea; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        .back-btn:hover { background: #5568d3; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>🏫 Admin Panel</h2>
        <ul>
            <li><a href="dashboard.php">📊 Dashboard</a></li>
            <li><a href="manage_reports.php" class="active">📋 Kelola Pengaduan</a></li>
            <li><a href="manage_kategori.php">🏷️ Kelola Kategori</a></li>
            <li><a href="manage_admin.php">👥 Kelola Admin</a></li>
            <li><a href="../logout.php" class="logout-btn" style="display:block; text-align:center; margin-top:30px;">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <header>
            <h1>Kelola Pengaduan</h1>
            <a href="dashboard.php" class="back-btn">← Kembali ke Dashboard</a>
        </header>

        <?php if ($success): ?>
            <div class="success-msg"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>NIS</th>
                        <th>Nama Siswa</th>
                        <th>Kelas</th>
                        <th>Kategori</th>
                        <th>Lokasi</th>
                        <th>Keterangan</th>
                        <th>Status</th>
                        <th>Foto</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>#<?php echo $row['IDPelaporan']; ?></td>
                        <td><?php echo htmlspecialchars($row['NIS']); ?></td>
                        <td><?php echo htmlspecialchars($row['Nama'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['Kelas'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['Ket_Kategori'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['Lokasi']); ?></td>
                        <td><?php echo htmlspecialchars($row['Ket']); ?></td>
                        <td>
                            <form method="POST" action="" class="status-form">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo $row['IDPelaporan']; ?>">
                                <select name="status" class="status-select">
                                    <option value="Menunggu" <?php echo $row['Status'] == 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                    <option value="Proses" <?php echo $row['Status'] == 'Proses' ? 'selected' : ''; ?>>Proses</option>
                                    <option value="Selesai" <?php echo $row['Status'] == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                                </select>
                                <button type="submit" name="update_status" class="btn-action btn-edit" style="padding:4px 8px;">Update</button>
                            </form>
                        </td>
                        <td>
                            <?php if (!empty($row['Foto']) && file_exists($row['Foto'])): ?>
                                <img src="<?php echo htmlspecialchars($row['Foto']); ?>" alt="Foto" class="foto-thumb">
                            <?php else: ?>
                                <span style="color: #999; font-size: 0.85rem;">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="detail_laporan.php?id=<?php echo $row['IDPelaporan']; ?>" class="btn-action btn-detail">Detail</a>
                            <a href="manage_reports.php?delete=<?php echo $row['IDPelaporan']; ?>" class="btn-action btn-delete" onclick="return confirm('Yakin ingin menghapus laporan ini?')">Hapus</a>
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
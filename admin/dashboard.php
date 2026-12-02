<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

// Statistik
$total_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi"))['total'];
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi WHERE Status = 'Menunggu'"))['total'];
$proses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi WHERE Status = 'Proses'"))['total'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi WHERE Status = 'Selesai'"))['total'];

// Laporan terbaru
$recent_query = "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori 
                 FROM inputaspirasi ia 
                 LEFT JOIN siswa s ON ia.NIS = s.NIS 
                 LEFT JOIN kategori k ON ia.IDK = k.IDK 
                 ORDER BY ia.IDPelaporan DESC 
                 LIMIT 10";
$recent_result = mysqli_query($conn, $recent_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Sistem Pengaduan Sekolah Gibran</title>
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
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .stat-card h3 { font-size: 2.5rem; margin-bottom: 10px; color: #667eea; }
        .stat-card p { color: #666; font-size: 0.9rem; }
        .stat-card.menunggu h3 { color: #f39c12; }
        .stat-card.proses h3 { color: #3498db; }
        .stat-card.selesai h3 { color: #27ae60; }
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
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>🏫 Admin Panel</h2>
        <ul>
            <li><a href="dashboard.php" class="active">📊 Dashboard</a></li>
            <li><a href="manage_reports.php">📋 Kelola Pengaduan</a></li>
            <li><a href="manage_kategori.php">🏷️ Kelola Kategori</a></li>
            <li><a href="manage_admin.php">👥 Kelola Admin</a></li>
            <li><a href="../logout.php" class="logout-btn" style="display:block; text-align:center; margin-top:30px;">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <header>
            <h1>Selamat Datang, <?php echo htmlspecialchars($_SESSION['username']); ?></h1>
            <div class="user-info"><?php echo htmlspecialchars($_SESSION['hak']); ?> | <?php echo date('d M Y H:i'); ?></div>
        </header>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_laporan; ?></h3>
                <p>Total Pengaduan</p>
            </div>
            <div class="stat-card menunggu">
                <h3><?php echo $menunggu; ?></h3>
                <p>Menunggu</p>
            </div>
            <div class="stat-card proses">
                <h3><?php echo $proses; ?></h3>
                <p>Proses</p>
            </div>
            <div class="stat-card selesai">
                <h3><?php echo $selesai; ?></h3>
                <p>Selesai</p>
            </div>
        </div>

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
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = mysqli_fetch_assoc($recent_result)): ?>
                    <tr>
                        <td>#<?php echo $row['IDPelaporan']; ?></td>
                        <td><?php echo htmlspecialchars($row['NIS']); ?></td>
                        <td><?php echo htmlspecialchars($row['Nama'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['Kelas'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['Ket_Kategori'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($row['Lokasi']); ?></td>
                        <td><span class="status-badge status-<?php echo $row['Status']; ?>"><?php echo htmlspecialchars($row['Status']); ?></span></td>
                        <td>
                            <a href="manage_reports.php?edit=<?php echo $row['IDPelaporan']; ?>" class="btn-action btn-edit">Edit</a>
                            <a href="detail_laporan.php?id=<?php echo $row['IDPelaporan']; ?>" class="btn-action btn-detail">Detail</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 20px; text-align: center;">
            <a href="manage_reports.php" style="background: #667eea; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none;">Lihat Semua Pengaduan</a>
        </div>
    </div>
</body>
</html>
</write_to_file>
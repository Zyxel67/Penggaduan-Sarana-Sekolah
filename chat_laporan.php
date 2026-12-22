<?php
include 'config.php';
include 'auth.php';
require_login();

$is_student = !empty($_SESSION['is_student']);
if (!$is_student) {
    require_petugas();
}

$return_url = $is_student
    ? 'lihat_laporan.php'
    : (($_SESSION['hak'] ?? '') === 'Admin' ? 'admin/manage_reports.php' : 'petugas_reports.php');
$report_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$report_id || $report_id < 1) {
    header('Location: ' . $return_url);
    exit();
}

$sender_role = $is_student ? 'Siswa' : (($_SESSION['hak'] ?? '') === 'Admin' ? 'Admin' : 'Petugas');
$sender_id = (int)($_SESSION['user_id'] ?? 0);
$error = '';
$sent_success = !empty($_SESSION['chat_message_sent']);
unset($_SESSION['chat_message_sent']);
$report = null;
$legacy_feedback = [];
$messages = [];
$messages_loaded = false;

$report_stmt = mysqli_prepare(
    $conn,
    'SELECT ia.IDPelaporan, ia.NIS, ia.Ket, ia.Lokasi, ia.Status, ia.Foto, s.Nama, s.Kelas
     FROM inputaspirasi ia
     LEFT JOIN siswa s ON s.NIS = ia.NIS
     WHERE ia.IDPelaporan = ?'
);
if (!$report_stmt) {
    $error = 'Gagal menyiapkan data laporan: ' . mysqli_error($conn);
} else {
    mysqli_stmt_bind_param($report_stmt, 'i', $report_id);
    if (!mysqli_stmt_execute($report_stmt)) {
        $error = 'Gagal mengambil data laporan: ' . mysqli_stmt_error($report_stmt);
    } else {
        $report_result = mysqli_stmt_get_result($report_stmt);
        $report = mysqli_fetch_assoc($report_result) ?: null;
    }
    mysqli_stmt_close($report_stmt);
}

if ($report && $is_student && (string)$report['NIS'] !== (string)$_SESSION['user_id']) {
    http_response_code(404);
    $report = null;
    $error = 'Laporan tidak ditemukan.';
} elseif (!$report && $error === '') {
    http_response_code(404);
    $error = 'Laporan tidak ditemukan.';
}

if ($report && isset($_POST['send_message'])) {
    verify_csrf();
    $message = trim($_POST['message'] ?? '');
    if ($message === '') {
        $error = 'Pesan tidak boleh kosong.';
    } else {
        $message_stmt = mysqli_prepare(
            $conn,
            'INSERT INTO chat_laporan (IDPelaporan, IDPengirim, PengirimRole, Pesan) VALUES (?, ?, ?, ?)'
        );
        if (!$message_stmt) {
            $error = 'Gagal menyiapkan pesan: ' . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($message_stmt, 'iiss', $report_id, $sender_id, $sender_role, $message);
            if (mysqli_stmt_execute($message_stmt)) {
                mysqli_stmt_close($message_stmt);
                $_SESSION['chat_message_sent'] = true;
                header('Location: chat_laporan.php?id=' . urlencode((string)$report_id));
                exit();
            }
            $error = 'Gagal mengirim pesan: ' . mysqli_stmt_error($message_stmt);
            mysqli_stmt_close($message_stmt);
        }
    }
}

if ($report) {
    $feedback_stmt = mysqli_prepare(
        $conn,
        'SELECT asp.IDFeedback, asp.Feedback, a.Username AS NamaAdmin
         FROM aspirasi asp
         LEFT JOIN admin a ON a.IDA = asp.IDA
         WHERE asp.IDPelaporan = ?
         ORDER BY asp.IDFeedback ASC'
    );
    if (!$feedback_stmt) {
        $error = 'Gagal menyiapkan tanggapan sebelumnya: ' . mysqli_error($conn);
    } else {
        mysqli_stmt_bind_param($feedback_stmt, 'i', $report_id);
        if (mysqli_stmt_execute($feedback_stmt)) {
            $feedback_result = mysqli_stmt_get_result($feedback_stmt);
            while ($feedback = mysqli_fetch_assoc($feedback_result)) {
                $legacy_feedback[] = $feedback;
            }
        } else {
            $error = 'Gagal mengambil tanggapan sebelumnya: ' . mysqli_stmt_error($feedback_stmt);
        }
        mysqli_stmt_close($feedback_stmt);
    }

    $messages_stmt = mysqli_prepare(
        $conn,
        "SELECT c.IDChat, c.IDPengirim, c.PengirimRole, c.Pesan, c.DibuatPada,
                CASE
                    WHEN c.PengirimRole = 'Siswa' THEN COALESCE(s.Nama, 'Siswa')
                    ELSE COALESCE(a.Username, c.PengirimRole)
                END AS NamaPengirim
         FROM chat_laporan c
         LEFT JOIN siswa s ON c.PengirimRole = 'Siswa' AND s.NIS = c.IDPengirim
         LEFT JOIN admin a ON c.PengirimRole IN ('Admin', 'Petugas') AND a.IDA = c.IDPengirim
         WHERE c.IDPelaporan = ?
         ORDER BY c.DibuatPada ASC, c.IDChat ASC"
    );
    if (!$messages_stmt) {
        $error = 'Gagal menyiapkan percakapan: ' . mysqli_error($conn);
    } else {
        mysqli_stmt_bind_param($messages_stmt, 'i', $report_id);
        if (mysqli_stmt_execute($messages_stmt)) {
            $messages_result = mysqli_stmt_get_result($messages_stmt);
            while ($chat_message = mysqli_fetch_assoc($messages_result)) {
                $messages[] = $chat_message;
            }
            $messages_loaded = true;
        } else {
            $error = 'Gagal mengambil percakapan: ' . mysqli_stmt_error($messages_stmt);
        }
        mysqli_stmt_close($messages_stmt);
    }
}

$latest_message = $messages ? $messages[count($messages) - 1] : null;
$needs_staff_reply = !$is_student && $latest_message && $latest_message['PengirimRole'] === 'Siswa';
if (!$is_student && $messages_loaded) {
    if (!isset($_SESSION['chat_last_seen']) || !is_array($_SESSION['chat_last_seen'])) {
        $_SESSION['chat_last_seen'] = [];
    }

    $last_seen_chat_id = 0;
    foreach ($messages as $chat_message) {
        $last_seen_chat_id = max($last_seen_chat_id, (int)$chat_message['IDChat']);
    }
    $_SESSION['chat_last_seen'][$report_id] = $last_seen_chat_id;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Laporan #<?php echo htmlspecialchars((string)$report_id, ENT_QUOTES, 'UTF-8'); ?> - Sistem Pengaduan Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261222-petugas-mobile">
</head>
<body class="pg chat-page">
    <header class="app-header">
        <div class="cont">
            <div class="brand">
                <span>🏫</span>
                <div><div>Sistem Pengaduan Sarana Sekolah</div><small>SMP/SMA Gibran</small></div>
            </div>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="user-badge"><?php echo htmlspecialchars($_SESSION['hak'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                <a href="logout.php" class="btn btn-gh btn-sm">🚪 Keluar</a>
            </div>
        </div>
    </header>

    <main class="pmn flex-1 chat-main">
        <div class="cont chat-container">
            <div class="flex flex-col gap-4 mb-6 chat-page-heading">
                <div class="chat-title-copy">
                    <span class="chat-eyebrow">RUANG PENGADUAN</span>
                    <h1 class="text-2xl font-bold text-primary">Chat Pengaduan #<?php echo htmlspecialchars((string)$report_id, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="text-muted text-sm">Percakapan antara pelapor dan admin/petugas mengenai laporan ini.</p>
                </div>
                <a href="<?php echo htmlspecialchars($return_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-gh chat-back-link"><span aria-hidden="true">←</span> Kembali</a>
            </div>

            <?php if ($sent_success): ?>
                <div class="alert alert-success">Pesan berhasil dikirim.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($report): ?>
                <section class="card mb-6 chat-report-card">
                    <div class="card-hdr">
                        <div>
                            <div class="card-ttl"><?php echo htmlspecialchars($report['Nama'] ?? 'Siswa', ENT_QUOTES, 'UTF-8'); ?> · NIS <?php echo htmlspecialchars($report['NIS'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <p class="text-sm text-muted"><?php echo htmlspecialchars($report['Lokasi'], ENT_QUOTES, 'UTF-8'); ?> · Status <?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <span class="status-badge status-<?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="card-bd">
                        <p class="chat-report-description"><?php echo nl2br(htmlspecialchars($report['Ket'], ENT_QUOTES, 'UTF-8')); ?></p>
                        <?php if (!empty($report['Foto']) && file_exists($report['Foto'])): ?>
                            <img src="<?php echo htmlspecialchars($report['Foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto bukti laporan" class="chat-report-photo">
                        <?php endif; ?>
                    </div>
                </section>

                <?php if ($legacy_feedback): ?>
                    <section class="card mb-6">
                        <div class="card-hdr">
                            <div>
                                <div class="card-ttl">Tanggapan Sebelumnya</div>
                                <p class="text-sm text-muted">Tanggapan lama dari sistem feedback yang sudah ada.</p>
                            </div>
                        </div>
                        <div class="card-bd chat-thread">
                            <?php foreach ($legacy_feedback as $feedback): ?>
                                <article class="chat-message chat-message-staff">
                                    <div class="chat-message-meta">
                                        <strong><?php echo htmlspecialchars($feedback['NamaAdmin'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <span>Admin · Tanggapan sebelumnya</span>
                                    </div>
                                    <p class="chat-message-text"><?php echo nl2br(htmlspecialchars($feedback['Feedback'], ENT_QUOTES, 'UTF-8')); ?></p>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <section class="card chat-card">
                    <div class="card-hdr">
                        <div>
                            <div class="card-ttl">Percakapan</div>
                            <p class="text-sm text-muted">Balasan dari admin atau petugas akan muncul di sini.</p>
                        </div>
                    </div>
                    <div class="card-bd">
                        <?php if ($needs_staff_reply): ?>
                            <div class="chat-needs-reply-note" role="status">Pesan terbaru dari siswa ini menunggu balasan petugas.</div>
                        <?php endif; ?>
                        <div class="chat-thread" aria-live="polite">
                            <?php if (!$messages): ?>
                                <div class="chat-empty">Belum ada pesan. Mulai percakapan dengan mengirim pesan di bawah.</div>
                            <?php else: ?>
                                <?php foreach ($messages as $chat_message): ?>
                                    <?php $is_own_message = $chat_message['PengirimRole'] === $sender_role && (int)$chat_message['IDPengirim'] === $sender_id; ?>
                                    <article class="chat-message <?php echo $is_own_message ? 'chat-message-own' : 'chat-message-other'; ?>">
                                        <div class="chat-message-meta">
                                            <strong><?php echo htmlspecialchars($chat_message['NamaPengirim'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <span><?php echo htmlspecialchars($chat_message['PengirimRole'], ENT_QUOTES, 'UTF-8'); ?> · <?php echo htmlspecialchars(date('d M Y, H:i', strtotime($chat_message['DibuatPada'])), ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                        <p class="chat-message-text"><?php echo nl2br(htmlspecialchars($chat_message['Pesan'], ENT_QUOTES, 'UTF-8')); ?></p>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <form method="POST" action="chat_laporan.php?id=<?php echo urlencode((string)$report_id); ?>" class="chat-compose">
                            <?php csrf_field(); ?>
                            <label for="message">Pesan Anda</label>
                            <textarea id="message" name="message" class="form-control" rows="3" required placeholder="Tulis pesan tentang laporan ini..."><?php echo isset($_POST['message']) ? htmlspecialchars($_POST['message'], ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                            <div class="chat-compose-actions">
                                <span class="text-xs text-muted">Jangan sertakan kata sandi atau informasi rahasia.</span>
                                <button type="submit" name="send_message" class="btn btn-pri">Kirim Pesan</button>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>

<?php

function annual_report_fetch_rows($conn, $query, $types, $params, &$error)
{
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        $error = mysqli_error($conn);
        return false;
    }

    if ($types !== '') {
        $bind_arguments = [$stmt, $types];
        foreach ($params as $index => &$parameter) {
            $bind_arguments[] = &$parameter;
        }
        unset($parameter);

        if (!call_user_func_array('mysqli_stmt_bind_param', $bind_arguments)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return false;
        }
    }

    if (!mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        return false;
    }

    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        return false;
    }

    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);

    return $rows;
}

function annual_report_filter_sql()
{
    return 'ia.TanggalLaporan >= ? AND ia.TanggalLaporan < ?
            AND (? = 0 OR ia.IDK = ?)
            AND (? = \'\' OR ia.Lokasi = ?)';
}

function annual_report_filter_params($year, $category_id, $location)
{
    return [
        sprintf('%04d-01-01 00:00:00', $year),
        sprintf('%04d-01-01 00:00:00', $year + 1),
        $category_id,
        $category_id,
        $location,
        $location,
    ];
}

function annual_report_build_data($conn, $year, $category_id, $location, &$error)
{
    $months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $monthly_rows = [];
    for ($month = 1; $month <= 12; $month++) {
        $monthly_rows[$month] = [
            'month_number' => $month,
            'month_name' => $months[$month - 1],
            'total' => 0,
            'menunggu' => 0,
            'proses' => 0,
            'selesai' => 0,
            'lainnya' => 0,
            'completion' => 0.0,
        ];
    }

    $where = annual_report_filter_sql();
    $params = annual_report_filter_params($year, $category_id, $location);
    $types = 'ssiiss';

    $summary_rows = annual_report_fetch_rows(
        $conn,
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(ia.Status = 'Menunggu'), 0) AS menunggu,
                COALESCE(SUM(ia.Status = 'Proses'), 0) AS proses,
                COALESCE(SUM(ia.Status = 'Selesai'), 0) AS selesai,
                COALESCE(SUM(ia.Status = ''), 0) AS lainnya
         FROM inputaspirasi ia
         WHERE $where",
        $types,
        $params,
        $error
    );
    if ($summary_rows === false) {
        return false;
    }

    $monthly_result = annual_report_fetch_rows(
        $conn,
        "SELECT MONTH(ia.TanggalLaporan) AS month_number,
                COUNT(*) AS total,
                COALESCE(SUM(ia.Status = 'Menunggu'), 0) AS menunggu,
                COALESCE(SUM(ia.Status = 'Proses'), 0) AS proses,
                COALESCE(SUM(ia.Status = 'Selesai'), 0) AS selesai,
                COALESCE(SUM(ia.Status = ''), 0) AS lainnya
         FROM inputaspirasi ia
         WHERE $where
         GROUP BY MONTH(ia.TanggalLaporan)
         ORDER BY month_number",
        $types,
        $params,
        $error
    );
    if ($monthly_result === false) {
        return false;
    }

    foreach ($monthly_result as $row) {
        $month_number = (int)$row['month_number'];
        if (!isset($monthly_rows[$month_number])) {
            continue;
        }
        foreach (['total', 'menunggu', 'proses', 'selesai', 'lainnya'] as $key) {
            $monthly_rows[$month_number][$key] = (int)$row[$key];
        }
        $monthly_rows[$month_number]['completion'] = $monthly_rows[$month_number]['total'] > 0
            ? ($monthly_rows[$month_number]['selesai'] / $monthly_rows[$month_number]['total']) * 100
            : 0.0;
    }

    $top_category_rows = annual_report_fetch_rows(
        $conn,
        "SELECT COALESCE(k.Ket_Kategori, 'Tidak diketahui') AS label, COUNT(*) AS total
         FROM inputaspirasi ia
         LEFT JOIN kategori k ON k.IDK = ia.IDK
         WHERE $where
         GROUP BY ia.IDK, k.Ket_Kategori
         ORDER BY total DESC, label ASC
         LIMIT 1",
        $types,
        $params,
        $error
    );
    if ($top_category_rows === false) {
        return false;
    }

    $top_location_rows = annual_report_fetch_rows(
        $conn,
        "SELECT ia.Lokasi AS label, COUNT(*) AS total
         FROM inputaspirasi ia
         WHERE $where
         GROUP BY ia.Lokasi
         ORDER BY total DESC, label ASC
         LIMIT 1",
        $types,
        $params,
        $error
    );
    if ($top_location_rows === false) {
        return false;
    }

    $summary = $summary_rows[0] ?? [
        'total' => 0,
        'menunggu' => 0,
        'proses' => 0,
        'selesai' => 0,
        'lainnya' => 0,
    ];
    foreach (['total', 'menunggu', 'proses', 'selesai', 'lainnya'] as $key) {
        $summary[$key] = (int)$summary[$key];
    }
    $summary['completion'] = $summary['total'] > 0
        ? ($summary['selesai'] / $summary['total']) * 100
        : 0.0;

    return [
        'months' => array_values($monthly_rows),
        'summary' => $summary,
        'top_category' => $top_category_rows[0] ?? null,
        'top_location' => $top_location_rows[0] ?? null,
    ];
}

function annual_report_fetch_details($conn, $year, $category_id, $location, &$error)
{
    $where = annual_report_filter_sql();
    return annual_report_fetch_rows(
        $conn,
        "SELECT ia.TanggalLaporan, ia.IDPelaporan, ia.NIS,
                s.Nama AS nama_siswa, s.Kelas,
                k.Ket_Kategori AS kategori, ia.Lokasi, ia.Ket,
                ia.Status, ia.Urgensi
         FROM inputaspirasi ia
         LEFT JOIN siswa s ON s.NIS = ia.NIS
         LEFT JOIN kategori k ON k.IDK = ia.IDK
         WHERE $where
         ORDER BY ia.TanggalLaporan ASC, ia.IDPelaporan ASC",
        'ssiiss',
        annual_report_filter_params($year, $category_id, $location),
        $error
    );
}

function annual_report_format_date($date)
{
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return $date;
    }

    $months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    return (int)date('j', $timestamp) . ' ' . $months[(int)date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
}

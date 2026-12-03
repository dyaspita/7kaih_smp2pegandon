<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$nama_admin    = (string) ($_SESSION['user']['nama'] ?? 'Administrator');
$username      = (string) ($_SESSION['user']['username'] ?? '-');
$inisial_admin = strtoupper(substr($nama_admin, 0, 1));
$tahun_ajaran  = '2026/2027';

$flash_success = '';
$flash_error   = '';

$search_query     = trim($_GET['q'] ?? '');
$run_export_excel = false;

require_once __DIR__ . '/ortu_aksi.php';

$sql = "
    SELECT
        o.id_ortu,
        o.id_users,
        o.nama_ortu,
        o.no_hp,
        COALESCE(u.username, '-') AS username,
        COALESCE(u.aktif, 1) AS status_akun,
        COALESCE((
            SELECT GROUP_CONCAT(s.nama SEPARATOR ', ')
            FROM siswa s
            WHERE s.id_ortu = o.id_ortu
        ), '-') AS nama_siswa
    FROM orang_tua o
    LEFT JOIN users u ON o.id_users = u.id_users
    WHERE 1=1
";

$types  = '';
$params = [];

if ($search_query !== '') {
    $sql .= " AND (o.nama_ortu LIKE ? OR o.no_hp LIKE ? OR u.username LIKE ?)";
    $types .= 'sss';
    $like = '%' . $search_query . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY o.nama_ortu ASC";

$rows_ortu = [];
try {
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $rows_ortu[] = $row;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    $flash_error = 'Gagal memuat data orang tua: ' . $e->getMessage();
}

$jumlah_tampil = count($rows_ortu);

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $run_export_excel = true;
    require __DIR__ . '/ortu_aksi.php';
}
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

$filter_kelas     = trim($_GET['kelas'] ?? '');
$search_query     = trim($_GET['q'] ?? '');
$run_export_excel = false;

require_once __DIR__ . '/siswa_aksi.php';

$kelas_list = [];
try {
    $resK = $conn->query("SELECT id_kelas, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
    if ($resK) {
        while ($row = $resK->fetch_assoc()) {
            $kelas_list[] = $row;
        }
    }
} catch (mysqli_sql_exception $e) {
    $kelas_list = [];
}

$ortu_list = [];
try {
    $resO = $conn->query("SELECT id_ortu, nama_ortu FROM orang_tua ORDER BY nama_ortu ASC");
    if ($resO) {
        while ($row = $resO->fetch_assoc()) {
            $ortu_list[] = $row;
        }
    }
} catch (mysqli_sql_exception $e) {
    $ortu_list = [];
}

$sql = "
    SELECT
        s.id_siswa,
        s.id_users,
        s.id_kelas,
        s.id_ortu,
        s.nisn,
        s.nama,
        s.jenis_kelamin,
        COALESCE(s.aktif, 1) AS aktif,
        COALESCE(k.nama_kelas, '-') AS nama_kelas,
        COALESCE(u.username, '-') AS username
    FROM siswa s
    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas
    LEFT JOIN users u ON s.id_users = u.id_users
    WHERE 1=1
";

$types  = '';
$params = [];

if ($filter_kelas !== '' && ctype_digit($filter_kelas)) {
    $sql .= " AND s.id_kelas = ?";
    $types .= 'i';
    $params[] = (int) $filter_kelas;
}

if ($search_query !== '') {
    $sql .= " AND (s.nama LIKE ? OR s.nisn LIKE ? OR u.username LIKE ?)";
    $types .= 'sss';
    $like = '%' . $search_query . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY s.nama ASC";

$rows_siswa = [];
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $rows_siswa[] = $row;
}
$stmt->close();

$jumlah_tampil = count($rows_siswa);

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $run_export_excel = true;
    require __DIR__ . '/siswa_aksi.php';
}
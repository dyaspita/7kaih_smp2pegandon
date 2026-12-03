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

require_once __DIR__ . '/guru_aksi.php';

$sql = "
    SELECT
        g.id_guru,
        g.id_users,
        g.nip,
        g.nama_guru,
        g.no_hp,
        COALESCE(u.username, '-') AS username,
        COALESCE(u.aktif, 1) AS status_akun
    FROM guru g
    LEFT JOIN users u ON g.id_users = u.id_users
    WHERE 1=1
";

$types  = '';
$params = [];

if ($search_query !== '') {
    $sql .= " AND (g.nama_guru LIKE ? OR g.nip LIKE ? OR g.no_hp LIKE ? OR u.username LIKE ?)";
    $types .= 'ssss';
    $like = '%' . $search_query . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY g.nama_guru ASC";

$rows_guru = [];
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $rows_guru[] = $row;
}
$stmt->close();

$jumlah_tampil = count($rows_guru);

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $run_export_excel = true;
    require __DIR__ . '/guru_aksi.php';
}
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

$flash_success    = '';
$flash_error      = '';
$run_export_excel = false;

require_once __DIR__ . '/kelas_aksi.php';

$ta_list = [];
$resTa = $conn->query("SELECT id_tahun_ajaran, nama_tahun_ajaran, tanggal_mulai, tanggal_selesai, aktif FROM tahun_ajaran ORDER BY id_tahun_ajaran DESC");
if ($resTa) {
    while ($row = $resTa->fetch_assoc()) {
        $ta_list[] = $row;
    }
}

$tahun_ajaran = '2026/2027';
foreach ($ta_list as $ta) {
    if ((int) $ta['aktif'] === 1) {
        $tahun_ajaran = (string) $ta['nama_tahun_ajaran'];
        break;
    }
}

$guru_list = [];
$resGuru = $conn->query("SELECT id_guru, nama_guru FROM guru ORDER BY nama_guru ASC");
if ($resGuru) {
    while ($row = $resGuru->fetch_assoc()) {
        $guru_list[] = $row;
    }
}

$kelas_rows = [];
$sqlKelas = "
    SELECT
        k.id_kelas,
        k.id_tahun_ajaran,
        k.id_guru,
        k.nama_kelas,
        COALESCE(t.nama_tahun_ajaran, '-') AS nama_tahun_ajaran,
        COALESCE(t.aktif, 0) AS ta_aktif,
        COALESCE(g.nama_guru, '-') AS nama_guru
    FROM kelas k
    LEFT JOIN tahun_ajaran t ON k.id_tahun_ajaran = t.id_tahun_ajaran
    LEFT JOIN guru g ON k.id_guru = g.id_guru
    ORDER BY k.nama_kelas ASC
";
$resKelas = $conn->query($sqlKelas);
if ($resKelas) {
    while ($row = $resKelas->fetch_assoc()) {
        $kelas_rows[] = $row;
    }
}

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $run_export_excel = true;
    require __DIR__ . '/kelas_aksi.php';
}
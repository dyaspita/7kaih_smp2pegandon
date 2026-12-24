<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'siswa') {
    header('Location: ../login.php');
    exit;
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// id_kebiasaan => [judul, nama checkbox, nama keterangan, nama jam]
$peta_kebiasaan = [
    1 => ['Bangun Pagi',           'bangun_pagi',   'ket_bangun',        'jam_bangun'],
    2 => ['Beribadah',             'beribadah',     'ket_beribadah',     null],
    3 => ['Berolahraga',           'berolahraga',   'ket_olahraga',      null],
    4 => ['Makan Sehat & Bergizi', 'makan_sehat',   'ket_makan',         null],
    5 => ['Gemar Belajar',         'gemar_belajar', 'ket_belajar',       null],
    6 => ['Bermasyarakat',         'bermasyarakat', 'ket_bermasyarakat', null],
    7 => ['Tidur Cepat',           'tidur_cepat',   'ket_tidur',         'jam_tidur'],
];
$daftar_sholat = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

$idUsers = (int) ($_SESSION['user']['id_users'] ?? 0);
$stmt = $conn->prepare("SELECT id_siswa, nama FROM siswa WHERE id_users = ? AND aktif = 1 LIMIT 1");
$stmt->bind_param('i', $idUsers);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$siswa) {
    exit('Data siswa tidak ditemukan atau akun nonaktif.');
}
$id_siswa   = (int) $siswa['id_siswa'];
$nama_siswa = (string) $siswa['nama'];

// Jurnal harus milik siswa ini DAN berstatus ditolak
$id_jurnal = (int) ($_POST['id_jurnal'] ?? $_GET['id'] ?? 0);
$stmt = $conn->prepare("SELECT tanggal, status_ortu, catatan_ortu FROM jurnal_harian WHERE id_jurnal = ? AND id_siswa = ? LIMIT 1");
$stmt->bind_param('ii', $id_jurnal, $id_siswa);
$stmt->execute();
$jurnal = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$jurnal || $jurnal['status_ortu'] !== 'ditolak') {
    $_SESSION['flash_error'] = 'Hanya jurnal yang ditolak orang tua yang bisa diperbaiki.';
    header('Location: riwayat_semua.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    try {
        $conn->begin_transaction();

        $stmtD = $conn->prepare("UPDATE jurnal_detail SET terlaksana = ?, jam = ?, keterangan = ?, sholat = ? WHERE id_jurnal = ? AND id_kebiasaan = ?");
        foreach ($peta_kebiasaan as $id_kebiasaan => [, $nama_cb, $nama_ket, $nama_jam]) {
            $terlaksana = isset($_POST[$nama_cb]) ? 1 : 0;
            $ket = trim($_POST[$nama_ket] ?? '');
            $ket = $ket !== '' ? mb_substr($ket, 0, 255) : null;

            $sholat = null;
            if ($id_kebiasaan === 2) {
                $dipilih = array_intersect($daftar_sholat, (array) ($_POST['sholat'] ?? []));
                $sholat = $dipilih ? implode(',', $dipilih) : null;
                $terlaksana = $dipilih ? 1 : 0;
            }

            $jam = null;
            if ($nama_jam !== null && $terlaksana === 1) {
                $jam_input = trim($_POST[$nama_jam] ?? '');
                if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam_input)) {
                    $jam = $jam_input . ':00';
                }
            }

            $stmtD->bind_param('isssii', $terlaksana, $jam, $ket, $sholat, $id_jurnal, $id_kebiasaan);
            $stmtD->execute();
        }
        $stmtD->close();

        $stmtJ = $conn->prepare("UPDATE jurnal_harian SET status_ortu = 'belum', catatan_ortu = NULL, waktu_ortu = NULL, id_ortu = NULL WHERE id_jurnal = ? AND id_siswa = ? AND status_ortu = 'ditolak'");
        $stmtJ->bind_param('ii', $id_jurnal, $id_siswa);
        $stmtJ->execute();
        if ($stmtJ->affected_rows !== 1) {
            throw new RuntimeException('Status jurnal sudah berubah.');
        }
        $stmtJ->close();

        $conn->commit();
        $_SESSION['flash_success'] = 'Perbaikan jurnal berhasil dikirim ulang ke orang tua.';
    } catch (mysqli_sql_exception | RuntimeException $ex) {
        $conn->rollback();
        error_log('edit_jurnal: ' . $ex->getMessage());
        $_SESSION['flash_error'] = 'Gagal mengirim perbaikan jurnal. Coba lagi.';
    }
    header('Location: riwayat_semua.php');
    exit;
}

// Isi lama untuk ditampilkan di form
$nilai = [];
$stmt = $conn->prepare("SELECT id_kebiasaan, terlaksana, jam, keterangan, sholat FROM jurnal_detail WHERE id_jurnal = ?");
$stmt->bind_param('i', $id_jurnal);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $nilai[(int) $r['id_kebiasaan']] = $r;
}
$stmt->close();
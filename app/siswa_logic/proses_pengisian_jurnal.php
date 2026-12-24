<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';

// Penjaga halaman: hanya siswa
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

// Batas pengisian susulan (hari ke belakang). Ubah di sini kalau sekolah minta lain.
const BATAS_SUSULAN_HARI = 1;

// Peta: id_kebiasaan => [nama checkbox, nama input keterangan, nama input jam]
$peta_kebiasaan = [
    1 => ['bangun_pagi',   'ket_bangun',        'jam_bangun'],
    2 => ['beribadah',     'ket_beribadah',     null],
    3 => ['berolahraga',   'ket_olahraga',      null],
    4 => ['makan_sehat',   'ket_makan',         null],
    5 => ['gemar_belajar', 'ket_belajar',       null],
    6 => ['bermasyarakat', 'ket_bermasyarakat', null],
    7 => ['tidur_cepat',   'ket_tidur',         'jam_tidur'],
];
    $daftar_sholat = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

//mengambil id siswa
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

$hari_ini            = date('Y-m-d');
$tanggal_paling_awal = date('Y-m-d', strtotime('-' . BATAS_SUSULAN_HARI . ' days'));

// ===== PROSES SIMPAN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $tanggal = trim($_POST['tanggal_kebiasaan'] ?? '');

    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    $format_benar = $d && $d->format('Y-m-d') === $tanggal;

    if (!$format_benar) {
        $_SESSION['flash_error'] = 'Tanggal tidak valid.';
    } elseif ($tanggal > $hari_ini) {
        $_SESSION['flash_error'] = 'Tidak boleh mengisi jurnal untuk tanggal yang belum terjadi.';
    } elseif ($tanggal < $tanggal_paling_awal) {
        $_SESSION['flash_error'] = 'Batas pengisian susulan hanya ' . BATAS_SUSULAN_HARI . ' hari ke belakang.';
    } else {
        try {
            $conn->begin_transaction();

            $waktu_pengisian = date('Y-m-d H:i:s'); // dari PHP supaya zona waktunya Asia/Jakarta

            $stmtJ = $conn->prepare("INSERT INTO jurnal_harian (id_siswa, tanggal, waktu_pengisian) VALUES (?, ?, ?)");
            $stmtJ->bind_param('iss', $id_siswa, $tanggal, $waktu_pengisian);
            $stmtJ->execute();
            $id_jurnal = (int) $conn->insert_id;
            $stmtJ->close();

            $stmtD = $conn->prepare("INSERT INTO jurnal_detail (id_jurnal, id_kebiasaan, terlaksana, jam, keterangan, sholat) VALUES (?, ?, ?, ?, ?, ?)");            foreach ($peta_kebiasaan as $id_kebiasaan => [$nama_cb, $nama_ket, $nama_jam]) {
                $terlaksana = isset($_POST[$nama_cb]) ? 1 : 0;
                $ket = trim($_POST[$nama_ket] ?? '');
                $ket = $ket !== '' ? mb_substr($ket, 0, 255) : null;

                // Jam hanya disimpan kalau kebiasaannya dicentang dan formatnya benar (HH:MM)
                $jam = null;
                if ($nama_jam !== null && $terlaksana === 1) {
                    $jam_input = trim($_POST[$nama_jam] ?? '');
                    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $jam_input)) {
                        $jam = $jam_input . ':00';
                    }
                }

                $sholat = null;
                if ($id_kebiasaan === 2) {
                    $dipilih = array_intersect($daftar_sholat, (array) ($_POST['sholat'] ?? []));
                    $sholat = $dipilih ? implode(',', $dipilih) : null;
                    $terlaksana = $dipilih ? 1 : 0;
                }

                $stmtD->bind_param('iiisss', $id_jurnal, $id_kebiasaan, $terlaksana, $jam, $ket, $sholat);
                $stmtD->execute();
            }
            $stmtD->close();

            $conn->commit();
            $_SESSION['flash_success'] = 'Jurnal tanggal ' . $tanggal . ' berhasil disimpan.';
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            error_log('simpan_jurnal: ' . $e->getMessage());
            $_SESSION['flash_error'] = ((int) $e->getCode() === 1062)
                ? 'Jurnal untuk tanggal itu sudah pernah dikirim.'
                : 'Gagal menyimpan jurnal. Coba lagi.';
        }
    }

    header('Location: jurnal_harian.php'); // supaya F5 tidak mengirim ulang
    exit;
}

// ===== DATA UNTUK TAMPILAN =====
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Tanggal bawaan: dari ?tanggal= (kalender di beranda) kalau valid, kalau tidak hari ini
$tanggal_pilihan = $hari_ini;
$tgl_get = $_GET['tanggal'] ?? '';
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_get) && $tgl_get >= $tanggal_paling_awal && $tgl_get <= $hari_ini) {
    $tanggal_pilihan = $tgl_get;
}

// Status hari ini: jumlah kebiasaan yang terlaksana
$jumlah_terlaksana = 0;
$sudah_diisi       = false;

$stmtS = $conn->prepare("
    SELECT COALESCE(SUM(d.terlaksana), 0) AS jumlah
    FROM jurnal_harian j
    LEFT JOIN jurnal_detail d ON d.id_jurnal = j.id_jurnal
    WHERE j.id_siswa = ? AND j.tanggal = ?
    GROUP BY j.id_jurnal
");
$stmtS->bind_param('is', $id_siswa, $hari_ini);
$stmtS->execute();
$rowS = $stmtS->get_result()->fetch_assoc();
$stmtS->close();

if ($rowS) {
    $sudah_diisi       = true;
    $jumlah_terlaksana = (int) $rowS['jumlah'];
}

$status_hari_ini = $sudah_diisi ? $jumlah_terlaksana . '/7' : 'Belum diisi';
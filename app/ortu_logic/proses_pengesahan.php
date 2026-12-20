<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/helper_ortu.php';
require_once __DIR__ . '/../siswa_logic/helper_jurnal.php';

// Penjaga: hanya orang tua aktif. id_ortu dari sesi, BUKAN dari formulir
$ortu       = ambil_ortu($conn);
$id_ortu    = (int) $ortu['id_ortu'];
$nama_ortu  = (string) $ortu['nama_ortu'];
$inisial    = mb_strtoupper(mb_substr($nama_ortu, 0, 1));

$nama_kebiasaan = [
    1 => 'Bangun Pagi', 2 => 'Beribadah', 3 => 'Berolahraga', 4 => 'Makan Sehat & Bergizi',
    5 => 'Gemar Belajar', 6 => 'Bermasyarakat', 7 => 'Tidur Cepat',
];

// Keterangan status gabungan (ortu + guru): [teks, kelas warna]
function status_pengesahan(string $status_ortu, string $status_guru): array
{
    if ($status_ortu === 'ditolak') {
        return ['Dikembalikan ke anak untuk revisi', 'bg-red-100 text-red-700'];
    }
    if ($status_ortu === 'disahkan') {
        return match ($status_guru) {
            'valid'             => ['Sudah divalidasi guru', 'bg-green-100 text-green-700'],
            'perlu_klarifikasi' => ['Perlu klarifikasi dari guru', 'bg-amber-100 text-amber-700'],
            default             => ['Disahkan, menunggu validasi guru', 'bg-blue-100 text-blue-700'],
        };
    }
    return ['Menunggu pengesahan', 'bg-gray-100 text-gray-600'];
}

// Bulan yang ditampilkan: ?bulan=YYYY-MM (kalau valid), kalau tidak bulan ini
$bulan_ini   = date('Y-m');
$bulan_pilih = $_GET['bulan'] ?? $_POST['bulan'] ?? $bulan_ini;
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan_pilih) || $bulan_pilih > $bulan_ini) {
    $bulan_pilih = $bulan_ini;
}

// ===== PROSES SIMPAN (setuju / tolak) =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_jurnal = (int) ($_POST['id_jurnal'] ?? 0);
    $aksi      = $_POST['aksi'] ?? '';
    $catatan   = mb_substr(trim($_POST['catatan_ortu'] ?? ''), 0, 255);

    // Jurnal harus milik anak orang tua ini
    $jurnal = $id_jurnal > 0 ? ambil_jurnal_milik_ortu($conn, $id_jurnal, $id_ortu) : null;

    if (!$jurnal) {
        $_SESSION['flash_error'] = 'Jurnal tidak ditemukan.';
    } elseif (!in_array($aksi, ['setuju', 'tolak'], true)) {
        $_SESSION['flash_error'] = 'Aksi tidak valid.';
    } elseif ($jurnal['status_ortu'] !== 'belum') {
        $_SESSION['flash_error'] = 'Jurnal ini sudah ditanggapi sebelumnya.';
    } elseif ($aksi === 'tolak' && $catatan === '') {
        $_SESSION['flash_error'] = 'Catatan wajib diisi kalau menolak, supaya anak tahu apa yang perlu diperbaiki.';
    } else {
        try {
            $status_baru    = ($aksi === 'setuju') ? 'disahkan' : 'ditolak';
            $catatan_simpan = $catatan !== '' ? $catatan : null;
            $waktu_ortu     = date('Y-m-d H:i:s');

            // "AND status_ortu = 'belum'" mencegah dobel klik menimpa tanggapan
            $stmt = $conn->prepare("
                UPDATE jurnal_harian
                SET status_ortu = ?, id_ortu = ?, waktu_ortu = ?, catatan_ortu = ?
                WHERE id_jurnal = ? AND status_ortu = 'belum'
            ");
            $stmt->bind_param('sissi', $status_baru, $id_ortu, $waktu_ortu, $catatan_simpan, $id_jurnal);
            $stmt->execute();
            $terubah = $stmt->affected_rows;
            $stmt->close();

            if ($terubah === 1) {
                $_SESSION['flash_success'] = ($aksi === 'setuju')
                    ? 'Jurnal berhasil disahkan.'
                    : 'Jurnal dikembalikan ke anak untuk direvisi.';
            } else {
                $_SESSION['flash_error'] = 'Jurnal ini sudah ditanggapi sebelumnya.';
            }
        } catch (mysqli_sql_exception $e) {
            error_log('proses_pengesahan: ' . $e->getMessage());
            $_SESSION['flash_error'] = 'Gagal menyimpan tanggapan. Coba lagi.';
        }
    }

    // Kembali ke tabel di bulan yang sama (supaya F5 tidak mengirim ulang)
    header('Location: portal_pengesahan_ortu.php?bulan=' . $bulan_pilih);
    exit;
}

// ===== DATA UNTUK TAMPILAN =====
$flash_success = $_SESSION['flash_success'] ?? '';
$flash_error   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$id_jurnal = (int) ($_GET['id'] ?? 0);
$jurnal    = null;
$detail    = [];
$daftar    = [];

if ($id_jurnal > 0) {
    $jurnal = ambil_jurnal_milik_ortu($conn, $id_jurnal, $id_ortu);

    if ($jurnal) {
        $stmt = $conn->prepare("
            SELECT id_kebiasaan, terlaksana, jam, keterangan
            FROM jurnal_detail
            WHERE id_jurnal = ?
            ORDER BY id_kebiasaan
        ");
        $stmt->bind_param('i', $id_jurnal);
        $stmt->execute();
        $detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Komentar guru untuk ditampilkan di detail
        $stmt = $conn->prepare("SELECT umpan_balik FROM jurnal_harian WHERE id_jurnal = ?");
        $stmt->bind_param('i', $id_jurnal);
        $stmt->execute();
        $jurnal['umpan_balik'] = (string) ($stmt->get_result()->fetch_assoc()['umpan_balik'] ?? '');
        $stmt->close();
    } else {
        $flash_error = 'Jurnal tidak ditemukan.';
    }
}

// ===== DAFTAR JURNAL PER BULAN (semua status) =====
$tgl_awal    = $bulan_pilih . '-01';
$tgl_akhir   = date('Y-m-t', strtotime($tgl_awal));
$judul_bulan = nama_bulan_id((int) substr($bulan_pilih, 5, 2)) . ' ' . substr($bulan_pilih, 0, 4);

$bulan_sebelum  = date('Y-m', strtotime($tgl_awal . ' -1 month'));
$bulan_berikut  = date('Y-m', strtotime($tgl_awal . ' +1 month'));
$ada_berikutnya = $bulan_berikut <= $bulan_ini;

// Daftar 12 bulan terakhir untuk pilihan
$daftar_bulan = [];
for ($i = 0; $i < 12; $i++) {
    $b = date('Y-m', strtotime(date('Y-m-01') . " -$i month"));
    $daftar_bulan[$b] = nama_bulan_id((int) substr($b, 5, 2)) . ' ' . substr($b, 0, 4);
}

$menunggu_total = 0;

if (!$jurnal) {
    // Semua jurnal anak orang tua ini di bulan yang dipilih
    $stmt = $conn->prepare("
        SELECT j.id_jurnal, j.tanggal, j.waktu_pengisian,
               j.status_ortu, j.catatan_ortu, j.status_guru, j.umpan_balik,
               s.nama AS nama_siswa,
               COALESCE(SUM(d.terlaksana), 0) AS jumlah
        FROM jurnal_harian j
        JOIN siswa s ON s.id_siswa = j.id_siswa
        LEFT JOIN jurnal_detail d ON d.id_jurnal = j.id_jurnal
        WHERE s.id_ortu = ? AND j.tanggal BETWEEN ? AND ?
        GROUP BY j.id_jurnal
        ORDER BY j.tanggal DESC, s.nama
    ");
    $stmt->bind_param('iss', $id_ortu, $tgl_awal, $tgl_akhir);
    $stmt->execute();
    $daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    // Jurnal yang masih menunggu di SEMUA bulan, supaya tidak ada yang terlewat
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM jurnal_harian j
        JOIN siswa s ON s.id_siswa = j.id_siswa
        WHERE s.id_ortu = ? AND j.status_ortu = 'belum'
    ");
    $stmt->bind_param('i', $id_ortu);
    $stmt->execute();
    $menunggu_total = (int) $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();
}
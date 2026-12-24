<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'guru') {
    header('Location: ../login.php');
    exit;
}

function e(?string $value): string {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function ambil(mysqli $conn, string $sql, string $tipe = '', ...$nilai): array {
    $stmt = $conn->prepare($sql);
    if ($tipe !== '') $stmt->bind_param($tipe, ...$nilai);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// Kelas wali pada tahun ajaran aktif
$info = ambil($conn, "
    SELECT g.nama_guru, k.id_kelas, k.nama_kelas, t.nama_tahun_ajaran
    FROM guru g
    JOIN kelas k ON k.id_guru = g.id_guru
    JOIN tahun_ajaran t ON t.id_tahun_ajaran = k.id_tahun_ajaran AND t.aktif = 1
    WHERE g.id_users = ?
    LIMIT 1
", 'i', (int) ($_SESSION['user']['id_users'] ?? 0))[0] ?? [];
$id_kelas = (int) ($info['id_kelas'] ?? 0);

// Bulan yang direkap (format YYYY-MM)
$bulan = (string) ($_GET['bulan'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) $bulan = date('Y-m');
$awal        = $bulan . '-01';
$akhir       = date('Y-m-t', strtotime($awal));
$jumlah_hari = (int) date('t', strtotime($awal));
$batas       = (int) ceil($jumlah_hari * 2 / 3);

$kebiasaan = ambil($conn, "SELECT id_kebiasaan, nama_kebiasaan FROM kebiasaan ORDER BY urutan");
$siswa = ambil($conn, "SELECT id_siswa, nisn, nama, jenis_kelamin FROM siswa WHERE id_kelas = ? AND aktif = 1 ORDER BY nama", 'i', $id_kelas);

// Hanya jurnal berstatus valid yang dihitung
$hari_valid = [];
foreach (ambil($conn, "
    SELECT j.id_siswa, COUNT(*) AS jumlah
    FROM jurnal_harian j
    JOIN siswa s ON s.id_siswa = j.id_siswa
    WHERE s.id_kelas = ? AND j.status_guru = 'valid' AND j.tanggal BETWEEN ? AND ?
    GROUP BY j.id_siswa
", 'iss', $id_kelas, $awal, $akhir) as $r) {
    $hari_valid[$r['id_siswa']] = (int) $r['jumlah'];
}

$capaian = [];
foreach (ambil($conn, "
    SELECT j.id_siswa, d.id_kebiasaan, SUM(d.terlaksana) AS jumlah
    FROM jurnal_harian j
    JOIN siswa s ON s.id_siswa = j.id_siswa
    JOIN jurnal_detail d ON d.id_jurnal = j.id_jurnal
    WHERE s.id_kelas = ? AND j.status_guru = 'valid' AND j.tanggal BETWEEN ? AND ?
    GROUP BY j.id_siswa, d.id_kebiasaan
", 'iss', $id_kelas, $awal, $akhir) as $r) {
    $capaian[$r['id_siswa']][$r['id_kebiasaan']] = (int) $r['jumlah'];
}

$terbiasa = [];
foreach ($siswa as $sw) {
    $n = 0;
    foreach ($kebiasaan as $kb) {
        if (($capaian[$sw['id_siswa']][$kb['id_kebiasaan']] ?? 0) >= $batas) $n++;
    }
    $terbiasa[$sw['id_siswa']] = $n;
}

// Tabel format RCHK, dipakai untuk cetak PDF dan unduh Excel
function tabel_rchk(array $info, array $siswa, array $kebiasaan, array $capaian, string $bulan): string {
    $nama_bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $judul_kolom = ['Bangun Pagi', 'Taat Beribadah', 'Berolahraga', 'Makan Sehat dan Bergizi', 'Gemar Belajar', 'Aktif Bermasyarakat', 'Tidur Cepat'];
    $b = (int) substr($bulan, 5, 2);
    $semester = $b >= 7 ? 1 : 2;
    $sekolah = 'SMP N 2 Pegandon (NPSN: ........)'; // isi NPSN sekolah di sini
    $g = 'style="border:1px solid #000;padding:3px 5px;text-align:center"';
    $kiri = 'style="border:1px solid #000;padding:3px 5px;text-align:left"';

    $h  = '<table style="border-collapse:collapse;width:100%;font-family:\'Times New Roman\';font-size:12px">';
    $h .= '<tr><th colspan="11" style="font-size:16px">REKAPITULASI CATATAN HARIAN KELAS (RCHK)</th></tr>';
    $h .= '<tr><td colspan="2">Nama Sekolah (NPSN)</td><td colspan="4">: ' . e($sekolah) . '</td><td colspan="2">Semester / Bulan</td><td colspan="3">: ' . $semester . ' / ' . $nama_bulan[$b] . ' ' . substr($bulan, 0, 4) . '</td></tr>';
    $h .= '<tr><td colspan="2">Kelas / Rombel</td><td colspan="4">: ' . e($info['nama_kelas'] ?? '-') . '</td><td colspan="2">Tahun Ajaran</td><td colspan="3">: ' . e($info['nama_tahun_ajaran'] ?? '-') . '</td></tr>';
    $h .= '<tr><td colspan="11">&nbsp;</td></tr>';
    $h .= "<tr><th rowspan=\"3\" $g>No</th><th rowspan=\"3\" $g>Nama Siswa</th><th rowspan=\"3\" $g>L/P</th><th rowspan=\"3\" $g>Status Siswa</th><th colspan=\"7\" $g>PEMBIASAAN</th></tr><tr>";
    foreach ($judul_kolom as $k) $h .= '<th style="border:1px solid #000;padding:3px;background:#e2efda">' . $k . '</th>';
    $h .= '</tr><tr><th colspan="7" style="border:1px solid #000;background:#d9d9d9"><i>Isian berupa angka dari jumlah validasi melakukan kegiatan</i></th></tr>';

    foreach ($siswa as $no => $sw) {
        $h .= "<tr><td $g>" . ($no + 1) . "</td><td $kiri>" . e($sw['nama']) . "</td><td $g>" . e(strtoupper($sw['jenis_kelamin'])) . "</td><td $g>Aktif</td>";
        foreach ($kebiasaan as $kb) {
            $h .= "<td $g>" . ($capaian[$sw['id_siswa']][$kb['id_kebiasaan']] ?? 0) . '</td>';
        }
        $h .= '</tr>';
    }
    return $h . '</table>';
}

// Unduh Excel
if (($_GET['ekspor'] ?? '') === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="RCHK_' . $bulan . '.xls"');
    echo "\xEF\xBB\xBF<html><head><meta charset=\"UTF-8\"></head><body>";
    echo tabel_rchk($info, $siswa, $kebiasaan, $capaian, $bulan);
    echo '</body></html>';
    exit;
}

// Rapor satu siswa
$rapor = null;
foreach ($siswa as $sw) {
    if ((int) $sw['id_siswa'] === (int) ($_GET['siswa'] ?? 0)) $rapor = $sw;
}

// Pencarian hanya menyaring tampilan layar
$cari = trim((string) ($_GET['q'] ?? ''));
$tampil = array_filter($siswa, fn($sw) => $cari === '' || stripos($sw['nama'], $cari) !== false || stripos($sw['nisn'], $cari) !== false);
$periode = date('m/Y', strtotime($awal));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi - Portal 7KAIH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .text-navy-dark { color: #0D47A1; }
        .bg-navy-dark { background-color: #0D47A1; }
        .cetak { display: none; }
        @media print {
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            @page { size: A4 landscape; margin: 10mm; }
            #sidebar, #sidebar-backdrop, .layar { display: none !important; }
            .cetak { display: block !important; }
            body, .area { display: block !important; height: auto !important; overflow: visible !important; }
        }
        table.dok { width: 100%; border-collapse: collapse; font-size: 11px; }
        table.dok th, table.dok td { border: 1px solid #555; padding: 4px 6px; text-align: center; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">

<?php include __DIR__ . '/sidebar_guru.php'; ?>
<div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

<div class="area flex-1 flex flex-col h-full overflow-y-auto w-full">
<main class="p-4 md:p-8 max-w-6xl mx-auto w-full space-y-4">

<?php if ($rapor): ?>
    <div class="layar flex justify-between">
        <a href="?bulan=<?= e($bulan) ?>" class="text-sm font-semibold text-navy-dark">&larr; Kembali</a>
        <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-navy-dark text-white text-sm font-semibold">Cetak / Simpan PDF</button>
    </div>
    <div class="bg-white p-6 rounded-xl">
        <h1 class="text-center font-bold">RAPOR 7 KEBIASAAN ANAK INDONESIA HEBAT</h1>
        <p class="text-sm mt-3">Nama: <?= e($rapor['nama']) ?><br>NISN: <?= e($rapor['nisn']) ?><br>
        Kelas: <?= e($info['nama_kelas'] ?? '-') ?><br>Periode: <?= e($periode) ?><br>
        Hari tervalidasi: <?= $hari_valid[$rapor['id_siswa']] ?? 0 ?> dari <?= $jumlah_hari ?></p>
        <table class="dok mt-3">
            <tr><th>Kebiasaan</th><th>Jumlah Hari</th><th>Keterangan</th></tr>
            <?php foreach ($kebiasaan as $kb): $n = $capaian[$rapor['id_siswa']][$kb['id_kebiasaan']] ?? 0; ?>
            <tr><td><?= e($kb['nama_kebiasaan']) ?></td><td><?= $n ?></td><td><?= $n >= $batas ? 'Sudah Terbiasa' : 'Belum Terbiasa' ?></td></tr>
            <?php endforeach; ?>
        </table>
        <p class="text-xs mt-2">Sudah Terbiasa: minimal <?= $batas ?> hari.</p>
        <div class="flex justify-between text-sm mt-8">
            <div>Orang Tua/Wali<br><br><br><br>(....................)</div>
            <div>Wali Kelas<br><br><br><br><?= e($info['nama_guru'] ?? '') ?></div>
        </div>
    </div>

<?php else: ?>
    <div class="layar space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100">&#9776;</button>
                <div>
                    <h1 class="text-xl font-bold text-navy-dark">Rekapitulasi 7 Kebiasaan</h1>
                    <p class="text-xs text-gray-500">Kelas <?= e($info['nama_kelas'] ?? '-') ?> &bull; Tahun Ajaran <?= e($info['nama_tahun_ajaran'] ?? '-') ?></p>
                </div>
            </div>
            <div class="flex gap-2">
                <button onclick="window.print()" class="px-4 py-2 rounded-lg bg-navy-dark text-white text-sm font-semibold">Cetak RCHK (PDF)</button>
                <a href="?ekspor=excel&amp;bulan=<?= e($bulan) ?>" class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold">Unduh Excel</a>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-gray-200 space-y-3">
            <form method="get" class="flex flex-wrap items-end gap-3 text-xs">
                <label class="flex-1 min-w-[200px]">Cari nama atau NISN
                    <input name="q" value="<?= e($cari) ?>" placeholder="Ketik nama / NISN..." class="block w-full border border-gray-300 rounded-lg px-3 py-2 mt-1">
                </label>
                <label>Bulan
                    <input type="month" name="bulan" value="<?= e($bulan) ?>" max="<?= date('Y-m') ?>" class="block border border-gray-300 rounded-lg px-3 py-2 mt-1">
                </label>
                <button class="px-4 py-2 rounded-lg bg-navy-dark text-white font-semibold">Tampilkan</button>
            </form>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="px-3 py-1 rounded-lg bg-blue-50 text-navy-dark">Periode: <?= e($periode) ?><?= $bulan === date('Y-m') ? ' (sementara)' : '' ?></span>
                <span class="px-3 py-1 rounded-lg bg-emerald-50 text-emerald-700">Sudah Terbiasa: minimal <?= $batas ?> dari <?= $jumlah_hari ?> hari</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 overflow-x-auto">
            <div class="flex justify-between p-4 text-sm"><b>Daftar Siswa</b><span class="text-gray-500">Total: <?= count($tampil) ?> siswa</span></div>
            <table class="w-full text-xs text-center">
                <tr class="bg-gray-50 text-gray-500"><th class="p-3 text-left">NISN &amp; Nama</th><th>JK</th><th>Hari Valid</th><th>Kebiasaan Terbiasa</th><th>Aksi</th></tr>
                <?php if (!$tampil): ?><tr><td colspan="5" class="p-6 text-gray-400">Tidak ada data siswa.</td></tr><?php endif; ?>
                <?php foreach ($tampil as $sw): ?>
                <tr class="border-t border-gray-100">
                    <td class="p-3 text-left"><b><?= e($sw['nama']) ?></b><br><span class="text-gray-400"><?= e($sw['nisn']) ?></span></td>
                    <td><?= e(strtoupper($sw['jenis_kelamin'])) ?></td>
                    <td><?= $hari_valid[$sw['id_siswa']] ?? 0 ?> / <?= $jumlah_hari ?></td>
                    <td class="font-bold text-navy-dark"><?= $terbiasa[$sw['id_siswa']] ?> dari <?= count($kebiasaan) ?></td>
                    <td><a href="?siswa=<?= (int) $sw['id_siswa'] ?>&amp;bulan=<?= e($bulan) ?>" class="inline-block px-3 py-1.5 rounded-lg bg-navy-dark text-white font-semibold">Rapor (PDF)</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <!-- Hanya muncul saat dicetak -->
    <div class="cetak">
        <?= tabel_rchk($info, $siswa, $kebiasaan, $capaian, $bulan) ?>
        <p class="text-xs mt-6 text-right">Wali Kelas<br><br><br><br><?= e($info['nama_guru'] ?? '') ?></p>
    </div>
<?php endif; ?>
</main>
</div>

<script>
    function toggleSidebar() {
        document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
        document.getElementById('sidebar-backdrop')?.classList.toggle('hidden');
    }
</script>
</body>
</html>
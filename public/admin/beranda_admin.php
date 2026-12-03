<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../../config/koneksi.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

$nama_admin   = (string) ($_SESSION['user']['nama'] ?? 'Administrator');
$username     = (string) ($_SESSION['user']['username'] ?? '-');
$tahun_ajaran = '2026/2027';

$jumlah_kelas     = 0;
$jumlah_siswa     = 0;
$jumlah_orang_tua = 0;
$jumlah_guru      = 0;
$akun_aktif       = 0;
$akun_nonaktif    = 0;
$recent_logs      = [];

function safeCount(mysqli $conn, string $sql): int
{
    try {
        $res = $conn->query($sql);
        if ($res && ($row = $res->fetch_assoc())) {
            return (int) ($row['total'] ?? 0);
        }
    } catch (mysqli_sql_exception $e) {
        return 0;
    }
    return 0;
}

if (isset($conn) && $conn instanceof mysqli) {
    $jumlah_kelas     = safeCount($conn, 'SELECT COUNT(*) AS total FROM kelas');
    $jumlah_siswa     = safeCount($conn, 'SELECT COUNT(*) AS total FROM siswa');
    $jumlah_orang_tua = safeCount($conn, 'SELECT COUNT(*) AS total FROM orang_tua');
    $jumlah_guru      = safeCount($conn, 'SELECT COUNT(*) AS total FROM guru');
    $akun_aktif       = safeCount($conn, 'SELECT COUNT(*) AS total FROM users WHERE aktif = 1');
    $akun_nonaktif    = safeCount($conn, 'SELECT COUNT(*) AS total FROM users WHERE aktif = 0');

    try {
        $checkTable = $conn->query("SHOW TABLES LIKE 'log_aktivitas'");
        if ($checkTable && $checkTable->num_rows > 0) {
            $resLog = $conn->query("
                SELECT username, role, aktivitas, waktu
                FROM log_aktivitas
                ORDER BY waktu DESC
                LIMIT 5
            ");
            if ($resLog) {
                while ($logRow = $resLog->fetch_assoc()) {
                    $recent_logs[] = $logRow;
                }
            }
        }
    } catch (mysqli_sql_exception $e) {
        $recent_logs = [];
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$inisial_admin = mb_strtoupper(mb_substr($nama_admin !== '' ? $nama_admin : 'A', 0, 1, 'UTF-8'), 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda Admin - 7KAIH</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-navy-dark { background-color: #0D47A1; }
        .text-navy-dark { color: #0D47A1; }
        .bg-primary-blue { background-color: #2196F3; }
        .border-light-blue { border-color: #90CAF9; }
        .bg-pale-blue { background-color: #E3F2FD; }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 flex h-screen overflow-hidden font-sans antialiased">

    <?php
    if (file_exists(__DIR__ . '/sidebar_admin.php')) {
        include __DIR__ . '/sidebar_admin.php';
    }
    ?>

    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden md:hidden"></div>

    <!-- KONTEN UTAMA -->
    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

        <!-- Header Atas -->
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex justify-between items-center sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleSidebar()"
                        class="md:hidden p-2 rounded-xl bg-slate-100 text-navy-dark hover:bg-slate-200 transition focus:outline-none"
                        aria-label="Buka menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div>
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">Beranda</h1>
                    <p class="text-xs text-slate-500">Sistem Pemantauan 7KAIH</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-slate-200 flex items-center justify-center text-xs font-bold text-slate-800">
                    <?= e($inisial_admin); ?>
                </div>
                <span class="text-sm font-semibold text-slate-900"><?= e($nama_admin); ?></span>
            </div>
        </header>

        <!-- Body Dashboard -->
        <main class="px-6 md:px-10 py-6 max-w-6xl mx-auto w-full space-y-6">

            <!-- Judul Manajemen Admin & Kotak Tahun Ajaran -->
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-950 tracking-tight">Manajemen Admin</h2>
                    <p class="text-xs text-slate-600 mt-1">
                        Admin : <span class="font-semibold text-slate-900"><?= e($nama_admin); ?></span>
                        <span class="text-slate-400">(@<?= e($username); ?>)</span>
                    </p>
                </div>

                <div class="bg-white border border-slate-200 px-4 py-2.5 rounded-xl shadow-xs text-xs leading-snug text-slate-800 shrink-0">
                    <div class="font-semibold text-slate-500">Tahun Ajaran</div>
                    <div class="font-bold text-slate-950 mt-0.5"><?= e($tahun_ajaran); ?></div>
                </div>
            </div>

           <!-- 4 Kartu Statistik Utama -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <!-- Jumlah Kelas -->
    <div class="bg-white border border-slate-200/90 px-5 py-4 rounded-2xl shadow-xs hover:shadow-md hover:border-light-blue transition flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-sky-100/80 text-sky-700 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 015.5 5h13A2.5 2.5 0 0121 7.5v9a2.5 2.5 0 01-2.5 2.5h-13A2.5 2.5 0 013 16.5v-9z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 9.5h8M8 13.5h5"/>
            </svg>
        </div>
        <div>
            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Jumlah Kelas</span>
            <span class="block text-2xl font-extrabold text-slate-900 leading-tight mt-0.5"><?= $jumlah_kelas; ?></span>
        </div>
    </div>

    <!-- Jumlah Siswa -->
    <div class="bg-white border border-slate-200/90 px-5 py-4 rounded-2xl shadow-xs hover:shadow-md hover:border-light-blue transition flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-sky-100/80 text-sky-700 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
            </svg>
        </div>
        <div>
            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Jumlah Siswa</span>
            <span class="block text-2xl font-extrabold text-slate-900 leading-tight mt-0.5"><?= $jumlah_siswa; ?></span>
        </div>
    </div>

    <!-- Jumlah Orang Tua -->
    <div class="bg-white border border-slate-200/90 px-5 py-4 rounded-2xl shadow-xs hover:shadow-md hover:border-light-blue transition flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-sky-100/80 text-sky-700 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z"/>
            </svg>
        </div>
        <div>
            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Jumlah Orang Tua</span>
            <span class="block text-2xl font-extrabold text-slate-900 leading-tight mt-0.5"><?= $jumlah_orang_tua; ?></span>
        </div>
    </div>

    <!-- Jumlah Guru -->
    <div class="bg-white border border-slate-200/90 px-5 py-4 rounded-2xl shadow-xs hover:shadow-md hover:border-light-blue transition flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-sky-100/80 text-sky-700 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342M6.75 15a.75.75 0 100-1.5.75.75 0 000 1.5zm0 0v-3.675A55.378 55.378 0 0112 8.443m-7.007 11.55A5.981 5.981 0 006.75 15.75v-1.5"/>
            </svg>
        </div>
        <div>
            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500">Jumlah Guru</span>
            <span class="block text-2xl font-extrabold text-slate-900 leading-tight mt-0.5"><?= $jumlah_guru; ?></span>
        </div>
    </div>
</div>
            <!-- Dashboard Bagian Bawah: Ringkasan Akun + Pintasan Menu -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Ringkasan Akun -->
                <div class="bg-white p-6 rounded-2xl shadow-xs border border-slate-200/90 flex flex-col justify-between space-y-5">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Status Akun</h3>
                            <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold border border-emerald-200">
                                Aktif
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-emerald-50/70 border border-emerald-100 p-4 rounded-2xl">
                                <span class="block text-2xl font-extrabold text-emerald-700"><?= $akun_aktif; ?></span>
                                <span class="text-xs font-medium text-emerald-800/80 mt-0.5 block">Akun Aktif</span>
                            </div>
                            <div class="bg-slate-50 border border-slate-200/80 p-4 rounded-2xl">
                                <span class="block text-2xl font-extrabold text-slate-700"><?= $akun_nonaktif; ?></span>
                                <span class="text-xs font-medium text-slate-500 mt-0.5 block">Nonaktif</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Tanggal Hari Ini</span>
                        <span class="font-semibold text-slate-700"><?= e(date('d M Y')); ?></span>
                    </div>
                </div>

                <!-- Akses Cepat Menu -->
                <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-xs border border-slate-200/90">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Menu Kelola Sistem</h3>
                        <span class="text-xs text-slate-400">6 Modul Utama</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5">
                        <a href="master_data.php" class="group p-4 rounded-2xl border border-slate-200/90 bg-slate-50/50 hover:bg-pale-blue/50 hover:border-light-blue transition">
                            <div class="text-xs font-bold text-navy-dark group-hover:text-primary-blue">1. Master Data</div>
                            <div class="text-[11px] text-slate-500 mt-1 leading-relaxed">Akun pengguna, reset sandi &amp; data acuan</div>
                        </a>

                        <a href="kelas.php" class="group p-4 rounded-2xl border border-slate-200/90 bg-slate-50/50 hover:bg-pale-blue/50 hover:border-light-blue transition">
                            <div class="text-xs font-bold text-navy-dark group-hover:text-primary-blue">2. Rombel Kelas</div>
                            <div class="text-[11px] text-slate-500 mt-1 leading-relaxed">Daftar kelas &amp; penetapan wali kelas</div>
                        </a>

                        <a href="guru.php" class="group p-4 rounded-2xl border border-slate-200/90 bg-slate-50/50 hover:bg-pale-blue/50 hover:border-light-blue transition">
                            <div class="text-xs font-bold text-navy-dark group-hover:text-primary-blue">3. Menu Guru</div>
                            <div class="text-[11px] text-slate-500 mt-1 leading-relaxed">Biodata guru &amp; akses wali kelas</div>
                        </a>

                        <a href="siswa.php" class="group p-4 rounded-2xl border border-slate-200/90 bg-slate-50/50 hover:bg-pale-blue/50 hover:border-light-blue transition">
                            <div class="text-xs font-bold text-navy-dark group-hover:text-primary-blue">4. Menu Peserta Didik</div>
                            <div class="text-[11px] text-slate-500 mt-1 leading-relaxed">Data siswa, rombel &amp; relasi ortu</div>
                        </a>

                        <a href="log_aktivitas.php" class="group p-4 rounded-2xl border border-slate-200/90 bg-slate-50/50 hover:bg-pale-blue/50 hover:border-light-blue transition">
                            <div class="text-xs font-bold text-navy-dark group-hover:text-primary-blue">5. Log Aktivitas</div>
                            <div class="text-[11px] text-slate-500 mt-1 leading-relaxed">Riwayat aktivitas &amp; perubahan data</div>
                        </a>

                        <a href="laporan.php" class="group p-4 rounded-2xl border border-slate-200/90 bg-slate-50/50 hover:bg-pale-blue/50 hover:border-light-blue transition">
                            <div class="text-xs font-bold text-navy-dark group-hover:text-primary-blue">6. Laporan</div>
                            <div class="text-[11px] text-slate-500 mt-1 leading-relaxed">Rekapitulasi pemantauan 7 kebiasaan</div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Aktivitas Terbaru -->
            <div class="bg-white p-6 rounded-2xl shadow-xs border border-slate-200/90">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-navy-dark uppercase tracking-wider">Aktivitas Terbaru</h3>
                    <a href="log_aktivitas.php" class="text-xs font-semibold text-primary-blue hover:underline">Lihat Semua &rarr;</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-500">
                                <th class="pb-3 font-semibold">Waktu</th>
                                <th class="pb-3 font-semibold">Pengguna</th>
                                <th class="pb-3 font-semibold">Role</th>
                                <th class="pb-3 font-semibold">Aktivitas</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <?php if (!empty($recent_logs)): ?>
                                <?php foreach ($recent_logs as $log): ?>
                                    <tr class="hover:bg-slate-50/80 transition">
                                        <td class="py-3 text-slate-500"><?= e((string) ($log['waktu'] ?? '-')); ?></td>
                                        <td class="py-3 font-semibold text-navy-dark"><?= e((string) ($log['username'] ?? '-')); ?></td>
                                        <td class="py-3">
                                            <span class="px-2.5 py-0.5 rounded-full bg-pale-blue text-navy-dark font-semibold">
                                                <?= e((string) ($log['role'] ?? '-')); ?>
                                            </span>
                                        </td>
                                        <td class="py-3"><?= e((string) ($log['aktivitas'] ?? '-')); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-slate-400">
                                        Belum ada aktivitas terbaru yang tercatat.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (sidebar) {
                sidebar.classList.toggle('-translate-x-full');
            }
            if (backdrop) {
                backdrop.classList.toggle('hidden');
            }
        }
    </script>
</body>
</html>
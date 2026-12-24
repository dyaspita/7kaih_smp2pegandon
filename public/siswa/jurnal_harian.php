<?php
require_once __DIR__ . '/../../app/siswa_logic/proses_pengisian_jurnal.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Jurnal Harian 7KAIH - Portal Siswa</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-navy-dark { background-color: #0D47A1; }
        .text-navy-dark { color: #0D47A1; }
        .bg-primary-blue { background-color: #2196F3; }
        .border-light-blue { border-color: #90CAF9; }
        .bg-pale-blue { background-color: #E3F2FD; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">

   <?php include __DIR__ . '/sidebar.php'; ?>

    <!-- Backdrop / Overlay Gelap saat Sidebar Terbuka di Mobile -->
    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden transition-opacity"></div>

    <!-- KONTEN UTAMA -->
    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

        <!-- Header Atas -->
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex justify-between items-center shadow-sm">
            <div class="flex items-center space-x-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base md:text-lg font-bold text-navy-dark">Input Jurnal Harian</h1>
                    <p class="text-xs text-gray-500 hidden sm:block">Gerakan 7 Kebiasaan Anak Indonesia Hebat</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-navy-dark font-bold text-xs">
                    <?= e(mb_substr($nama_siswa, 0, 1)) ?>
                </div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_siswa) ?></span>
            </div>
        </header>

        <main class="p-4 md:p-8 max-w-4xl mx-auto w-full">

            <!-- Pesan hasil simpan -->
            <?php if ($flash_error !== ''): ?>
                <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-600 text-sm"><?= e($flash_error) ?></div>
            <?php endif; ?>
            <?php if ($flash_success !== ''): ?>
                <div class="mb-4 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm"><?= e($flash_success) ?></div>
            <?php endif; ?>

            <!-- Banner: garis progres + kotak putih (live) -->
            <div class="bg-primary-blue text-white p-6 rounded-2xl shadow-md mb-8 flex flex-col md:flex-row justify-between items-center gap-6">
                <div class="flex-1 w-full">
                    <h2 class="text-xl font-bold mb-1">Selamat Datang, <?= e(explode(' ', trim($nama_siswa))[0]) ?></h2>
                    <p class="text-xs text-blue-100 mb-4">Gerakan 7 Kebiasaan Anak Indonesia Hebat</p>
                    <div class="w-full bg-white/30 rounded-full h-2.5">
                        <div id="bar-progres" class="bg-white h-2.5 rounded-full transition-all duration-300" style="width: 0%;"></div>
                    </div>
                </div>
                <div class="bg-white text-navy-dark px-6 py-4 rounded-xl shadow-sm text-center min-w-[140px]">
                    <span class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Terpilih</span>
                    <span id="teks-progres" class="text-2xl font-extrabold text-navy-dark">0/7</span>
                </div>
            </div>

            <form action="jurnal_harian.php" method="POST">

                <!-- Pilih Tanggal -->
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200 mb-6 flex flex-col md:flex-row justify-between items-center gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-navy-dark">Pilih Tanggal Aktivitas Jurnal</h3>
                        <p class="text-xs text-gray-500">Boleh mengisi sampai <?= BATAS_SUSULAN_HARI ?> hari ke belakang</p>
                    </div>
                    <div>
                        <input type="date" name="tanggal_kebiasaan" value="<?= e($tanggal_pilihan) ?>"
                            min="<?= e($tanggal_paling_awal) ?>" max="<?= e($hari_ini) ?>" required
                            class="px-4 py-2 bg-gray-50 border border-gray-300 rounded-xl text-sm font-medium focus:ring-2 focus:ring-blue-500 focus:outline-none">
                    </div>
                </div>

                <!-- 7 KARTU KEBIASAAN -->
                <div class="space-y-4 mb-8">

                    <!-- 1. BANGUN PAGI -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-pale-blue border border-light-blue flex items-center justify-center font-bold text-navy-dark text-sm">1</div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">Bangun Pagi</h4>
                                    <p class="text-xs text-gray-500">Disiplin & merapikan tempat tidur</p>
                                </div>
                            </div>
                            <input type="checkbox" name="bangun_pagi" value="1" class="w-6 h-6 rounded border-gray-300 text-primary-blue focus:ring-primary-blue cursor-pointer">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-gray-100 mb-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">PILIH JAM BANGUN</label>
                                <input type="time" name="jam_bangun" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">KETERANGAN / CATATAN KEGIATAN</label>
                            <input type="text" name="ket_bangun" maxlength="255" placeholder="Tuliskan keterangan kegiatan..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                        </div>
                    </div>

                    <!-- 2. BERIBADAH -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-pale-blue border border-light-blue flex items-center justify-center font-bold text-navy-dark text-sm">2</div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">Beribadah</h4>
                                    <p class="text-xs text-gray-500">Spiritualitas & Doa harian</p>
                                </div>
                            </div>
                            <div class="pt-3 pb-3 border-t border-gray-100">
                            <span class="block text-[11px] font-semibold text-gray-600 mb-2">SHOLAT YANG DIKERJAKAN</span>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                <?php foreach ($daftar_sholat as $s): ?>
                                    <label class="flex items-center space-x-2 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm cursor-pointer">
                                        <input type="checkbox" name="sholat[]" value="<?= e($s) ?>" class="w-4 h-4">
                                        <span><?= e(ucfirst($s)) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        </div>
                        <div class="pt-2 border-t border-gray-100">
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">KETERANGAN / CATATAN KEGIATAN</label>
                            <input type="text" name="ket_beribadah" maxlength="255" placeholder="Tuliskan keterangan kegiatan..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                        </div>
                    </div>

                    <!-- 3. BEROLAHRAGA -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-pale-blue border border-light-blue flex items-center justify-center font-bold text-navy-dark text-sm">3</div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">Berolahraga</h4>
                                    <p class="text-xs text-gray-500">Menjaga kebugaran jasmani</p>
                                </div>
                            </div>
                            <input type="checkbox" name="berolahraga" value="1" class="w-6 h-6 rounded border-gray-300 text-primary-blue focus:ring-primary-blue cursor-pointer">
                        </div>
                        <div class="pt-2 border-t border-gray-100">
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">KETERANGAN / CATATAN KEGIATAN</label>
                            <input type="text" name="ket_olahraga" maxlength="255" placeholder="Tuliskan keterangan kegiatan..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                        </div>
                    </div>

                    <!-- 4. MAKAN SEHAT & BERGIZI -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-pale-blue border border-light-blue flex items-center justify-center font-bold text-navy-dark text-sm">4</div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">Makan Sehat & Bergizi</h4>
                                    <p class="text-xs text-gray-500">Konsumsi makanan bergizi seimbang</p>
                                </div>
                            </div>
                            <input type="checkbox" name="makan_sehat" value="1" class="w-6 h-6 rounded border-gray-300 text-primary-blue focus:ring-primary-blue cursor-pointer">
                        </div>
                        <div class="pt-2 border-t border-gray-100">
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">KETERANGAN / CATATAN KEGIATAN</label>
                            <input type="text" name="ket_makan" maxlength="255" placeholder="Tuliskan keterangan kegiatan..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                        </div>
                    </div>

                    <!-- 5. GEMAR BELAJAR -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-pale-blue border border-light-blue flex items-center justify-center font-bold text-navy-dark text-sm">5</div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">Gemar Belajar</h4>
                                    <p class="text-xs text-gray-500">Membaca buku atau belajar mandiri</p>
                                </div>
                            </div>
                            <input type="checkbox" name="gemar_belajar" value="1" class="w-6 h-6 rounded border-gray-300 text-primary-blue focus:ring-primary-blue cursor-pointer">
                        </div>
                        <div class="pt-2 border-t border-gray-100">
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">KETERANGAN / CATATAN KEGIATAN</label>
                            <input type="text" name="ket_belajar" maxlength="255" placeholder="Tuliskan keterangan kegiatan..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                        </div>
                    </div>

                    <!-- 6. BERMASYARAKAT -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-pale-blue border border-light-blue flex items-center justify-center font-bold text-navy-dark text-sm">6</div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">Bermasyarakat</h4>
                                    <p class="text-xs text-gray-500">Bersosialisasi & membantu sesama</p>
                                </div>
                            </div>
                            <input type="checkbox" name="bermasyarakat" value="1" class="w-6 h-6 rounded border-gray-300 text-primary-blue focus:ring-primary-blue cursor-pointer">
                        </div>
                        <div class="pt-2 border-t border-gray-100">
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">KETERANGAN / CATATAN KEGIATAN</label>
                            <input type="text" name="ket_bermasyarakat" maxlength="255" placeholder="Tuliskan keterangan kegiatan..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                        </div>
                    </div>

                    <!-- 7. TIDUR CEPAT -->
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                        <div class="flex justify-between items-start mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-xl bg-pale-blue border border-light-blue flex items-center justify-center font-bold text-navy-dark text-sm">7</div>
                                <div>
                                    <h4 class="text-sm font-bold text-gray-800">Tidur Cepat</h4>
                                    <p class="text-xs text-gray-500">Istirahat cukup di malam hari</p>
                                </div>
                            </div>
                            <input type="checkbox" name="tidur_cepat" value="1" class="w-6 h-6 rounded border-gray-300 text-primary-blue focus:ring-primary-blue cursor-pointer">
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-gray-100 mb-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">PILIH JAM TIDUR MALAM</label>
                                <input type="time" name="jam_tidur" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-600 mb-1">KETERANGAN / CATATAN KEGIATAN</label>
                            <input type="text" name="ket_tidur" maxlength="255" placeholder="Tuliskan keterangan kegiatan..." class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                        </div>
                    </div>

                </div>

                <!-- Tombol Submit -->
                <button type="submit" name="simpan"
                    class="w-full bg-navy-dark text-white py-3.5 rounded-xl font-medium text-sm hover:bg-blue-900 transition duration-200 shadow-md">
                    Simpan & Kirim Jurnal Harian
                </button>

            </form>

        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (sidebar && backdrop) {
                sidebar.classList.toggle('-translate-x-full');
                backdrop.classList.toggle('hidden');
            }
        }

        // Progres: 6 kebiasaan biasa + 1 Beribadah 
            const kotakCentang = document.querySelectorAll('form input[type="checkbox"]');
            const bar  = document.getElementById('bar-progres');
            const teks = document.getElementById('teks-progres');

            function perbaruiProgres() {
                const biasa = document.querySelectorAll('form input[type="checkbox"]:not([name="sholat[]"]):checked').length;
                const ibadah = document.querySelector('form input[name="sholat[]"]:checked') ? 1 : 0;
                const n = biasa + ibadah;
                bar.style.width = (n / 7 * 100) + '%';
                teks.textContent = n + '/7';
            }

            kotakCentang.forEach(c => c.addEventListener('change', perbaruiProgres));
            perbaruiProgres();
    </script>
</body>
</html>
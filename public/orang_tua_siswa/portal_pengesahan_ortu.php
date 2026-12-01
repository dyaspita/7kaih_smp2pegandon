<?php
session_start();

// Simulasi data yang nantinya ditarik dari database di file terpisah atau controller
$nama_orang_tua = "Wahyu Dyas Puspitasari";
$nama_anak = "Ahmad Fauzi";
$tanggal_jurnal = "Friday, 04 September 2026";
$nisn = "0011223344";
$id_jurnal = 105; // ID unik jurnal harian untuk dikirim ke backend

// Contoh data kebiasaan (nanti bisa dari perulangan database/PDO/MySQLi)
$kebiasaan = [
    ["id" => 1, "nama" => "Bangun Pagi", "catatan" => "Pelaksanaan kebiasaan pilar 1 terlaksana dengan baik."],
    ["id" => 2, "nama" => "Beribadah", "catatan" => "Pelaksanaan kebiasaan pilar 2 terlaksana dengan baik."],
    ["id" => 3, "nama" => "Berolahraga", "catatan" => "Pelaksanaan kebiasaan pilar 3 terlaksana dengan baik."],
    ["id" => 4, "nama" => "Makan Sehat & Bergizi", "catatan" => "Pelaksanaan kebiasaan pilar 4 terlaksana dengan baik."],
    ["id" => 5, "nama" => "Gemar Belajar", "catatan" => "Pelaksanaan kebiasaan pilar 5 terlaksana dengan baik."],
    ["id" => 6, "nama" => "Bermasyarakat", "catatan" => "Pelaksanaan kebiasaan pilar 6 terlaksana dengan baik."],
    ["id" => 7, "nama" => "Tidur Tepat Waktu", "catatan" => "Pelaksanaan kebiasaan pilar 7 terlaksana dengan baik."]
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengesahan 7 Kebiasaan - Portal Orang Tua</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .bg-navy-dark { background-color: #0D47A1; }
        .text-navy-dark { color: #0D47A1; }
        .bg-primary-blue { background-color: #2196F3; }
        .border-light-blue { border-color: #90CAF9; }
    </style>
</head>
<body class="bg-gray-50 flex h-screen overflow-hidden font-sans">

    <?php include 'sidebar_ortu.php'; ?>

    <!-- KONTEN UTAMA -->
    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
        
        <!-- Header Atas -->
        <header class="bg-white border-b border-gray-200 px-4 md:px-6 py-4 flex justify-between items-center shadow-sm">
            <div class="flex items-center space-x-3">
                <button onclick="toggleSidebar()" class="md:hidden p-2 rounded-xl bg-gray-100 text-navy-dark focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                </button>
                <div>
                    <h1 class="text-base md:text-lg font-bold text-navy-dark">Portal Pengesahan</h1>
                    <p class="text-xs text-gray-500">Validasi Aktivitas Jurnal Harian Anak</p>
                </div>
            </div>
        
            <!-- Profil Header -->
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 font-bold text-xs">
                    <?php echo substr($nama_orang_tua, 0, 1); ?>
                </div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?php echo $nama_orang_tua; ?></span>
            </div>
        </header>

        <!-- Body Dashboard -->
        <main class="p-4 md:p-8 max-w-4xl mx-auto w-full space-y-6">
            
            <!-- Bagian Atas: Info Anak -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold mb-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        Menunggu Pengesahan Orang Tua
                    </div>
                    <h2 class="text-xl md:text-2xl font-bold text-navy-dark">
                        Pengesahan 7 Kebiasaan: <span class="text-gray-800"><?php echo $nama_anak; ?></span>
                    </h2>
                    <p class="text-xs text-gray-500 mt-1">
                        Tanggal Jurnal: <span class="font-medium text-gray-700"><?php echo $tanggal_jurnal; ?></span> • NISN: <span class="font-medium text-gray-700"><?php echo $nisn; ?></span>
                    </p>
                </div>

                <a href="beranda_ortu.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-xs font-semibold shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Kembali
                </a>
            </div>

            <!-- FORM UTAMA UNTUK DILEMPAR KE FILE LOGIC / BACKEND -->
            <form action="proses_pengesahan.php" method="POST" class="space-y-6">
                <!-- Kirim ID Jurnal secara hidden agar terbaca di file logic -->
                <input type="hidden" name="id_jurnal" value="<?php echo $id_jurnal; ?>">

                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider pt-2">
                    TINJAU BUKTI & CATATAN AKTIVITAS ANANDA:
                </p>

                <!-- List 7 Kotak Kebiasaan -->
                <div class="space-y-4">
                    <?php foreach($kebiasaan as $index => $item): ?>
                    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
                        <div class="flex justify-between items-center mb-3">
                            <div class="flex items-center space-x-3">
                                <span class="w-7 h-7 rounded-lg bg-blue-50 text-primary-blue flex items-center justify-center font-bold text-xs">
                                    <?php echo ($index + 1); ?>
                                </span>
                                <h3 class="text-sm font-bold text-navy-dark"><?php echo $item['nama']; ?></h3>
                            </div>
                            <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"></path></svg>
                                Terisi
                            </span>
                        </div>

                        <hr class="border-gray-100 my-3">

                        <div>
                            <p class="text-[11px] font-medium text-gray-400 uppercase tracking-wide">Data & Catatan Pelaksanaan:</p>
                            <p class="text-xs text-gray-700 mt-1 font-medium"><?php echo $item['catatan']; ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Catatan Tambahan dari Orang Tua (Opsional, untuk dikirim ke backend) -->
                <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm space-y-2">
                    <label for="catatan_ortu" class="text-xs font-bold text-navy-dark uppercase tracking-wider block">Catatan / Tanggapan Orang Tua (Opsional)</label>
                    <textarea name="catatan_ortu" id="catatan_ortu" rows="3" class="w-full text-xs p-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-blue" placeholder="Tulis catatan atau pesan untuk anak..."></textarea>
                </div>

                <!-- Tombol Aksi Pengesahan (Mengirim aksi POST) -->
                <div class="pt-2 flex flex-col sm:flex-row gap-3 justify-end">
                    <button type="submit" name="aksi" value="tolak" class="w-full sm:w-auto px-6 py-3 rounded-xl border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 font-medium text-xs shadow-sm transition">
                        Tolak / Minta Revisi
                    </button>
                    <button type="submit" name="aksi" value="setuju" class="w-full sm:w-auto px-8 py-3 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 font-semibold text-xs shadow-md transition">
                        Setujui & Sahkan Jurnal Hari Ini
                    </button>
                </div>
            </form>

        </main>
    </div>

    <!-- Script Sidebar Mobile -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('-translate-x-full');
        }
    </script>

</body>
</html>
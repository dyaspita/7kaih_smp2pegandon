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
<!-- SIDEBAR NAVIGASI (Responsif Mobile & Desktop) -->
<aside id="sidebar" class="w-64 bg-navy-dark text-white flex flex-col justify-between fixed md:static inset-y-0 left-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out shadow-lg">
    <div>
        <!-- Bagian Logo & Judul yang Bersih & Rapi -->
        <div class="p-6 flex items-center space-x-3">
            <img src="assets/logo.jpg" alt="Logo" class="w-16 h-16 object-contain flex-shrink-0 rounded-md">
            <div>
                <span class="font-bold text-lg tracking-wide block leading-tight">Portal Siswa</span>
            </div>
        </div>

        <!-- Menu Navigasi -->
        <nav class="mt-2 px-4 space-y-2">
            <a href="beranda_admin.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl <?php echo basename($_SERVER['PHP_SELF']) == 'beranda_siswa.php' ? 'bg-primary-blue text-white shadow-sm' : 'text-blue-100 hover:bg-blue-950/50'; ?> text-sm font-medium transition">
                <span class="w-2 h-2 <?php echo basename($_SERVER['PHP_SELF']) == 'beranda_admin.php' ? 'bg-white' : 'bg-blue-300'; ?> rounded-full"></span>
                <span>Beranda</span>
            </a>
            <a href="data_kelas.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl <?php echo basename($_SERVER['PHP_SELF']) == 'data_kelas.php' ? 'bg-primary-blue text-white shadow-sm' : 'text-blue-100 hover:bg-blue-950/50'; ?> text-sm font-medium transition">
                <span class="w-2 h-2 <?php echo basename($_SERVER['PHP_SELF']) == 'data_kelas.php' ? 'bg-white' : 'bg-blue-300'; ?> rounded-full"></span>
                <span>Data Kelas</span>
            </a>
            <a href="data_siswa.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl <?php echo basename($_SERVER['PHP_SELF']) == 'data_siswa.php' ? 'bg-primary-blue text-white shadow-sm' : 'text-blue-100 hover:bg-blue-950/50'; ?> text-sm font-medium transition">
                <span class="w-2 h-2 <?php echo basename($_SERVER['PHP_SELF']) == 'data_siswa.php' ? 'bg-white' : 'bg-blue-300'; ?> rounded-full"></span>
                <span>Data Siswa</span>
            </a>
            </a><a href="data_guru.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl <?php echo basename($_SERVER['PHP_SELF']) == 'data_guru.php' ? 'bg-primary-blue text-white shadow-sm' : 'text-blue-100 hover:bg-blue-950/50'; ?> text-sm font-medium transition">
                <span class="w-2 h-2 <?php echo basename($_SERVER['PHP_SELF']) == 'data_guru.php' ? 'bg-white' : 'bg-blue-300'; ?> rounded-full"></span>
                <span>Data Guru</span>
            </a><a href="data_ortu.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl <?php echo basename($_SERVER['PHP_SELF']) == 'data_ortu.php' ? 'bg-primary-blue text-white shadow-sm' : 'text-blue-100 hover:bg-blue-950/50'; ?> text-sm font-medium transition">
                <span class="w-2 h-2 <?php echo basename($_SERVER['PHP_SELF']) == 'data_ortu.php' ? 'bg-white' : 'bg-blue-300'; ?> rounded-full"></span>
                <span>Data Orang Tua</span>
            </a>
            </a><a href="profil.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl <?php echo basename($_SERVER['PHP_SELF']) == 'profil_siswa.php' ? 'bg-primary-blue text-white shadow-sm' : 'text-blue-100 hover:bg-blue-950/50'; ?> text-sm font-medium transition">
                <span class="w-2 h-2 <?php echo basename($_SERVER['PHP_SELF']) == 'profil_siswa.php' ? 'bg-white' : 'bg-blue-300'; ?> rounded-full"></span>
                <span>Rekapitulasi Kebiasaan</span>
            </a>
        </nav>
    </div>

    <!-- Tombol Logout di Bawah -->
    <div class="p-4 border-t border-blue-900/50">
        <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-500/10 text-sm font-medium transition">
            <span class="w-2 h-2 bg-red-400 rounded-full"></span>
            <span>Logout</span>
        </a>
    </div>
</aside>

<!-- Backdrop / Overlay Gelap saat Sidebar Terbuka di Mobile -->
<div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden transition-opacity"></div>

<!-- Script JavaScript untuk Toggle Sidebar Mobile -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            
            // Membuka/menutup sidebar dengan menggeser posisinya
            sidebar.classList.toggle('-translate-x-full');
            
            // Menampilkan/menyembunyikan latar belakang gelap (backdrop)
            backdrop.classList.toggle('hidden');
        }
    </script>
</body>
</html>
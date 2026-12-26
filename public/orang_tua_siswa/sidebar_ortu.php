<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$menu_ortu = [
    ['beranda_ortu.php', 'Beranda'],
    ['portal_pengesahan_ortu.php', 'Portal Pengesahan'],
    ['refleksi_bulanan.php', 'Refleksi Bulanan'],
    ['profil_ortu.php',  'Profil'],
];
?>
<!-- SIDEBAR NAVIGASI (Responsif Mobile & Desktop) -->
<aside id="sidebar" class="w-64 bg-navy-dark text-white flex flex-col justify-between fixed md:static inset-y-0 left-0 z-50 transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out shadow-lg">
    <div>
        <div class="p-6 flex items-center space-x-3">
            <img src="../assets/logo.jpg" alt="Logo" class="w-16 h-16 object-contain flex-shrink-0 rounded-md">
            <div>
                <span class="font-bold text-lg tracking-wide block leading-tight">Portal Orang Tua</span>
            </div>
        </div>

        <nav class="mt-2 px-4 space-y-2">
            <?php foreach ($menu_ortu as [$file, $label]): ?>
                <?php $aktif = ($halaman_aktif === $file); ?>
                <a href="<?= $file ?>" class="flex items-center space-x-3 px-4 py-3 rounded-xl <?= $aktif ? 'bg-primary-blue text-white shadow-sm' : 'text-blue-100 hover:bg-blue-950/50' ?> text-sm font-medium transition">
                    <span class="w-2 h-2 <?= $aktif ? 'bg-white' : 'bg-blue-300' ?> rounded-full"></span>
                    <span><?= $label ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>

    <div class="p-4 border-t border-blue-900/50">
        <a href="../logout.php" class="flex items-center space-x-3 px-4 py-3 rounded-xl text-red-200 hover:bg-red-500/10 text-sm font-medium transition">
            <span class="w-2 h-2 bg-red-400 rounded-full"></span>
            <span>Logout</span>
        </a>
    </div>
</aside>
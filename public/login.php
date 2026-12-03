<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

// Jika sudah login, langsung arahkan ke beranda sesuai role (dari dalam folder public/)
if (isset($_SESSION['user'])) {
    $role = (string) ($_SESSION['user']['role'] ?? '');
    $tujuan = match ($role) {
        'siswa'     => 'siswa/beranda_siswa.php',
        'orang_tua' => 'orang_tua_siswa/beranda_ortu.php',
        'guru'      => 'guru/beranda_guru.php',
        'admin'     => 'admin/beranda_admin.php',
        default     => '',
    };
    if ($tujuan !== '') {
        header('Location: ' . $tujuan);
        exit;
    }
}

$error = $_SESSION['login_error'] ?? ($_GET['error'] ?? null);
$oldUsername = $_SESSION['old_username'] ?? '';
unset($_SESSION['login_error'], $_SESSION['old_username']);
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal 7KAIH</title>
    <!-- Menggunakan Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .text-navy-dark { color: #0D47A1; }
        .bg-primary-blue { background-color: #2196F3; }
        .bg-primary-blue:hover { background-color: #1976D2; }
    </style>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen font-sans">

    <!-- Kotak Card Login Tengah -->
    <div class="w-full max-w-md bg-white p-8 rounded-3xl shadow-xl border border-gray-100 mx-4">

        <!-- Logo / Ikon Tiga Oval Sesuai Wireframe -->
        <div class="flex justify-center mb-4">
            <div class="flex space-x-1.5">
                <div class="w-3 h-8 bg-black rounded-full transform -rotate-12"></div>
                <div class="w-3 h-8 bg-black rounded-full transform -rotate-12"></div>
                <div class="w-3 h-8 bg-black rounded-full transform -rotate-12"></div>
            </div>
        </div>

        <!-- Judul Login -->
        <h2 class="text-xl font-bold text-center text-gray-800 mb-6 tracking-wide">Login Portal 7KAIH</h2>

        <!-- Pesan Error Jika Login Gagal -->
        <?php if ($error !== null && $error !== ''): ?>
            <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-600 text-xs font-medium">
                <?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Form Login -->
        <form action="../app/proses_login.php" method="POST">

            <!-- Input Username / NISN / NIP / No. HP -->
            <div class="mb-4">
                <input
                    type="text"
                    name="username"
                    value="<?= htmlspecialchars((string) $oldUsername, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="NISN / NIP / No. HP"
                    autocomplete="username"
                    required
                    class="w-full px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
            </div>

            <!-- Input Password -->
            <div class="mb-6 relative">
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Password"
                    autocomplete="current-password"
                    required
                    class="w-full px-4 py-3 pr-11 bg-gray-50 border border-gray-200 rounded-xl text-sm text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                <!-- Ikon Mata / Toggle Password Sesuai Wireframe -->
                <button
                    type="button"
                    onclick="togglePasswordVisibility()"
                    aria-label="Tampilkan atau sembunyikan password"
                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-gray-600 cursor-pointer"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                    </svg>
                </button>
            </div>

            <!-- Tombol Login Biru Sesuai Wireframe -->
            <button
                type="submit"
                name="login"
                class="w-full bg-primary-blue text-white py-3 rounded-xl font-semibold text-sm transition duration-200 shadow-md"
            >
                Login
            </button>

        </form>

    </div>

    <script>
        function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            if (!passwordInput) return;
            passwordInput.type = passwordInput.type === 'password' ? 'text' : 'password';
        }
    </script>

</body>
</html>
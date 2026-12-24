<?php require_once __DIR__ . '/../../app/siswa_logic/proses_edit_jurnal.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perbaiki Jurnal - Portal Siswa</title>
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
    <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-black/50 z-40 hidden md:hidden"></div>

    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">
        <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center space-x-3 shadow-sm">
            <button type="button" onclick="toggleSidebar()" class="md:hidden px-3 py-2 rounded-xl bg-gray-100 text-[#0D47A1]">&#9776;</button>
            <div>
                <h1 class="text-lg font-bold text-[#0D47A1]">Perbaiki Jurnal</h1>
                <p class="text-xs text-gray-500">Tanggal <?= e(date('d-m-Y', strtotime($jurnal['tanggal']))) ?></p>
            </div>
        </header>

        <main class="p-4 md:p-8 max-w-4xl mx-auto w-full">
            <div class="mb-6 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                <strong>Catatan orang tua:</strong>
                <?= e($jurnal['catatan_ortu'] ?: 'Tidak ada catatan.') ?>
            </div>

            <form action="edit_jurnal.php" method="POST">
                <input type="hidden" name="id_jurnal" value="<?= (int) $id_jurnal ?>">

                <?php $no = 1; foreach ($peta_kebiasaan as $id => [$judul, $nama_cb, $nama_ket, $nama_jam]):
                    $lama = $nilai[$id] ?? []; ?>
                    <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200 mb-4">
                        <label class="flex justify-between items-center mb-3">
                            <span class="text-sm font-bold text-gray-800"><?= $no++ ?>. <?= e($judul) ?></span>
                            <?php if ($id !== 2): ?>
                                <input type="checkbox" name="<?= e($nama_cb) ?>" value="1" class="w-6 h-6" <?= !empty($lama['terlaksana']) ? 'checked' : '' ?>>
                            <?php endif; ?>
                        </label>

                        <?php if ($id === 2):
                            $sholat_lama = explode(',', (string) ($lama['sholat'] ?? '')); ?>
                            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2 mb-3">
                                <?php foreach ($daftar_sholat as $s): ?>
                                    <label class="flex items-center space-x-2 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                                        <input type="checkbox" name="sholat[]" value="<?= e($s) ?>" class="w-4 h-4" <?= in_array($s, $sholat_lama, true) ? 'checked' : '' ?>>
                                        <span><?= e(ucfirst($s)) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($nama_jam !== null): ?>
                            <label class="block text-xs text-gray-600 mb-3">Jam
                                <input type="time" name="<?= e($nama_jam) ?>" value="<?= e(substr((string) ($lama['jam'] ?? ''), 0, 5)) ?>" class="block mt-1 px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                            </label>
                        <?php endif; ?>

                        <input type="text" name="<?= e($nama_ket) ?>" maxlength="255" value="<?= e($lama['keterangan'] ?? '') ?>" placeholder="Keterangan kegiatan" class="w-full px-3 py-2 bg-gray-50 border border-gray-200 rounded-xl text-sm">
                    </div>
                <?php endforeach; ?>

                <button type="submit" name="simpan" class="w-full bg-[#0D47A1] text-white py-3.5 rounded-xl font-medium text-sm mb-3">Kirim ulang ke orang tua</button>
                <a href="riwayat_semua.php" class="block text-center text-sm text-gray-500">Batal</a>
            </form>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar')?.classList.toggle('-translate-x-full');
            document.getElementById('sidebar-backdrop').classList.toggle('hidden');
        }
    </script>
</body>
</html>
<?php
require_once __DIR__ . '/../../app/siswa_logic/data_siswa_logic.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - 7KAIH</title>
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
                    <h1 class="text-lg font-bold text-slate-900 leading-tight">Data Siswa</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-full bg-slate-200 flex items-center justify-center text-xs font-bold text-slate-800">
                    <?= e($inisial_admin); ?>
                </div>
                <span class="text-sm font-semibold text-slate-900"><?= e($nama_admin); ?></span>
            </div>
        </header>

        <!-- Konten Halaman -->
        <main class="px-6 md:px-10 py-6 max-w-6xl mx-auto w-full space-y-6">

            <?php if ($flash_success !== ''): ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                    <?= e($flash_success); ?>
                </div>
            <?php endif; ?>

            <?php if ($flash_error !== ''): ?>
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold">
                    <?= e($flash_error); ?>
                </div>
            <?php endif; ?>

            <!-- Judul, Badge Info & Tombol Aksi -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-slate-950 tracking-tight">Data Siswa</h2>
                    <div class="flex flex-wrap items-center gap-2 mt-2.5">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                            Jumlah Siswa : <?= $jumlah_tampil; ?>
                        </span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <a href="?kelas=<?= urlencode($filter_kelas); ?>&q=<?= urlencode($search_query); ?>&export=excel"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-white text-slate-700 border border-slate-300 hover:bg-slate-50 shadow-xs transition">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Export Excel
                    </a>

                    <button type="button" onclick="openModal('modal-tambah')"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-navy-dark hover:bg-[#0B3C87] text-white shadow-xs transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        Tambah Siswa
                    </button>
                </div>
            </div>

            <!-- Card Tabel Data Siswa -->
            <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Daftar Siswa</h3>
                        <p class="text-xs text-slate-400">Daftar siswa yang terdaftar di database 7KAIH</p>
                    </div>

                    <form method="GET" action="" class="flex flex-wrap items-center gap-2">
                        <select name="kelas" onchange="this.form.submit()"
                                class="text-xs rounded-xl border border-slate-300 bg-white px-3 py-2 text-slate-700 focus:outline-none focus:border-primary-blue">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($kelas_list as $k): ?>
                                <option value="<?= e((string) $k['id_kelas']); ?>" <?= $filter_kelas === (string) $k['id_kelas'] ? 'selected' : ''; ?>>
                                    <?= e((string) $k['nama_kelas']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <input type="text" name="q" value="<?= e($search_query); ?>" placeholder="Cari nama / NISN / username..."
                               class="text-xs rounded-xl border border-slate-300 bg-white px-3 py-2 text-slate-700 w-48 focus:outline-none focus:border-primary-blue">

                        <button type="submit" class="px-3 py-2 rounded-xl text-xs font-semibold bg-pale-blue text-navy-dark hover:bg-blue-100 transition">
                            Filter
                        </button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-5 font-bold w-14">No</th>
                                <th class="py-3.5 px-5 font-bold">NISN</th>
                                <th class="py-3.5 px-5 font-bold">Nama Siswa</th>
                                <th class="py-3.5 px-5 font-bold">Username</th>
                                <th class="py-3.5 px-5 font-bold">Kelas</th>
                                <th class="py-3.5 px-5 font-bold">Password</th>
                                <th class="py-3.5 px-5 font-bold">Status</th>
                                <th class="py-3.5 px-5 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <?php if (!empty($rows_siswa)): ?>
                                <?php foreach ($rows_siswa as $index => $siswa): ?>
                                    <?php $isAktif = (int) ($siswa['aktif'] ?? 1) === 1; ?>
                                    <tr class="hover:bg-slate-50/90 transition">
                                        <td class="py-3.5 px-5 font-semibold text-slate-500"><?= $index + 1; ?></td>
                                        <td class="py-3.5 px-5 font-mono text-slate-700"><?= e((string) ($siswa['nisn'] ?? '-')); ?></td>
                                        <td class="py-3.5 px-5 font-bold text-slate-900"><?= e((string) ($siswa['nama'] ?? '-')); ?></td>
                                        <td class="py-3.5 px-5 font-mono text-slate-700"><?= e((string) ($siswa['username'] ?? '-')); ?></td>
                                        <td class="py-3.5 px-5">
                                            <span class="px-2.5 py-1 rounded-lg bg-pale-blue text-navy-dark font-semibold">
                                                <?= e((string) ($siswa['nama_kelas'] ?? '-')); ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-5 font-mono text-slate-400">••••••••</td>
                                        <td class="py-3.5 px-5">
                                            <?php if ($isAktif): ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                    Aktif
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                    Nonaktif
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                        onclick="openEditSiswa(this)"
                                                        data-id="<?= e((string) $siswa['id_siswa']); ?>"
                                                        data-nisn="<?= e((string) ($siswa['nisn'] ?? '')); ?>"
                                                        data-nama="<?= e((string) ($siswa['nama'] ?? '')); ?>"
                                                        data-kelas="<?= e((string) ($siswa['id_kelas'] ?? '0')); ?>"
                                                        data-ortu="<?= e((string) ($siswa['id_ortu'] ?? '0')); ?>"
                                                        data-jk="<?= e((string) ($siswa['jenis_kelamin'] ?? 'l')); ?>"
                                                        data-aktif="<?= $isAktif ? '1' : '0'; ?>"
                                                        title="Edit Siswa"
                                                        aria-label="Edit Siswa"
                                                        class="p-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </button>

                                                <form method="POST" action="" onsubmit="return confirm('Hapus data siswa ini?');" class="inline">
                                                    <input type="hidden" name="action" value="hapus_siswa">
                                                    <input type="hidden" name="id_siswa" value="<?= e((string) $siswa['id_siswa']); ?>">
                                                    <button type="submit"
                                                            title="Hapus Siswa"
                                                            aria-label="Hapus Siswa"
                                                            class="p-1.5 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200 transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="py-8 px-5 text-center text-slate-400">
                                        Belum ada data siswa yang cocok dengan filter atau tersimpan di database.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal Tambah Siswa -->
    <div id="modal-tambah" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-navy-dark">Tambah Data Siswa</h3>
                <button type="button" onclick="closeModal('modal-tambah')" class="text-slate-400 hover:text-slate-700 text-lg leading-none">&times;</button>
            </div>

            <form method="POST" action="" class="p-6 space-y-4 text-xs">
                <input type="hidden" name="action" value="tambah_siswa">

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">NISN <span class="text-rose-500">*</span></label>
                    <input type="text" name="nisn" required placeholder="Contoh: 0081234567"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap Siswa <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_siswa" required placeholder="Masukkan nama siswa"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas</label>
                    <select name="id_kelas" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($kelas_list as $k): ?>
                            <option value="<?= e((string) $k['id_kelas']); ?>"><?= e((string) $k['nama_kelas']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!empty($ortu_list)): ?>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Orang Tua / Wali</label>
                    <select name="id_orang_tua" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                        <option value="">-- Pilih Orang Tua --</option>
                        <?php foreach ($ortu_list as $o): ?>
                            <option value="<?= e((string) $o['id_ortu']); ?>"><?= e((string) $o['nama_ortu']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                        <option value="l">Laki-laki (L)</option>
                        <option value="p">Perempuan (P)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Password Awal</label>
                    <input type="text" name="password" placeholder="Kosongkan untuk pakai default: siswa123"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                </div>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeModal('modal-tambah')"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-navy-dark text-white font-bold hover:bg-[#0B3C87]">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Siswa -->
    <div id="modal-edit" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-50 hidden items-center justify-center p-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-navy-dark">Edit Data Siswa</h3>
                <button type="button" onclick="closeModal('modal-edit')" class="text-slate-400 hover:text-slate-700 text-lg leading-none">&times;</button>
            </div>

            <form method="POST" action="" class="p-6 space-y-4 text-xs">
                <input type="hidden" name="action" value="edit_siswa">
                <input type="hidden" name="id_siswa" id="edit-siswa-id">

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">NISN <span class="text-rose-500">*</span></label>
                    <input type="text" name="nisn" id="edit-siswa-nisn" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap Siswa <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama_siswa" id="edit-siswa-nama" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Kelas</label>
                    <select name="id_kelas" id="edit-siswa-kelas" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                        <option value="0">-- Pilih Kelas --</option>
                        <?php foreach ($kelas_list as $k): ?>
                            <option value="<?= e((string) $k['id_kelas']); ?>"><?= e((string) $k['nama_kelas']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if (!empty($ortu_list)): ?>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Orang Tua / Wali</label>
                    <select name="id_orang_tua" id="edit-siswa-ortu" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                        <option value="0">-- Pilih Orang Tua --</option>
                        <?php foreach ($ortu_list as $o): ?>
                            <option value="<?= e((string) $o['id_ortu']); ?>"><?= e((string) $o['nama_ortu']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Jenis Kelamin</label>
                    <select name="jenis_kelamin" id="edit-siswa-jk" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                        <option value="l">Laki-laki (L)</option>
                        <option value="p">Perempuan (P)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Password Baru</label>
                    <input type="text" name="password_baru" id="edit-siswa-pass" placeholder="Kosongkan jika tidak ingin mengubah password"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-slate-900 focus:outline-none focus:border-primary-blue">
                </div>

                <label class="inline-flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="aktif" id="edit-siswa-aktif" value="1" class="rounded border-slate-300">
                    Siswa & akun aktif
                </label>

                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" onclick="closeModal('modal-edit')"
                            class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-semibold hover:bg-slate-50">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-navy-dark text-white font-bold hover:bg-[#0B3C87]">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (backdrop) backdrop.classList.toggle('hidden');
        }

        function openModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
        }

        function closeModal(id) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function openEditSiswa(btn) {
            document.getElementById('edit-siswa-id').value = btn.dataset.id || '';
            document.getElementById('edit-siswa-nisn').value = btn.dataset.nisn || '';
            document.getElementById('edit-siswa-nama').value = btn.dataset.nama || '';
            document.getElementById('edit-siswa-kelas').value = btn.dataset.kelas || '0';
            const ortuEl = document.getElementById('edit-siswa-ortu');
            if (ortuEl) ortuEl.value = btn.dataset.ortu || '0';
            document.getElementById('edit-siswa-jk').value = (btn.dataset.jk || 'l').toLowerCase();
            document.getElementById('edit-siswa-pass').value = '';
            document.getElementById('edit-siswa-aktif').checked = btn.dataset.aktif === '1';
            openModal('modal-edit');
        }
    </script>
</body>
</html>
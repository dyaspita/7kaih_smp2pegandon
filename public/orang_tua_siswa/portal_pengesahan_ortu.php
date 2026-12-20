<?php require_once __DIR__ . '/../../app/ortu_logic/proses_pengesahan.php'; ?>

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

    <?php include __DIR__ . '/sidebar_ortu.php'; ?>

    <div class="flex-1 flex flex-col h-full overflow-y-auto w-full">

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
            <div class="flex items-center space-x-2">
                <div class="w-8 h-8 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 font-bold text-xs"><?= e($inisial) ?></div>
                <span class="text-xs md:text-sm font-semibold text-gray-700"><?= e($nama_ortu) ?></span>
            </div>
        </header>

        <main class="p-4 md:p-8 max-w-6xl mx-auto w-full space-y-6">

<?php if (!$jurnal): ?>

            <!-- ===== PILIH BULAN ===== -->
            <div class="bg-white p-5 rounded-2xl shadow-sm border border-gray-200">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-navy-dark"><?= e($judul_bulan) ?></h2>
                        <p class="text-xs text-gray-500"><?= count($daftar) ?> jurnal tercatat di bulan ini</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <form method="GET">
                            <select name="bulan" onchange="this.form.submit()"
                                    class="px-3 py-2 bg-gray-50 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500 focus:outline-none">
                                <option value="" disabled selected hidden>Pilih Bulan</option>
                                <?php foreach ($daftar_bulan as $nilai => $label): ?>
                                    <option value="<?= e($nilai) ?>"><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                </div>

                <?php if ($menunggu_total > 0): ?>
                    <div class="mt-4 px-4 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs">
                        Ada <span class="font-bold"><?= $menunggu_total ?></span> jurnal yang menunggu pengesahan Anda (dari semua bulan).
                    </div>
                <?php endif; ?>
            </div>

            <!-- ===== TABEL JURNAL PER BULAN ===== -->
            <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs min-w-[820px]">
                        <thead>
                            <tr class="border-b border-gray-200 text-gray-500">
                                <th class="pb-3 px-2 font-semibold">Anak</th>
                                <th class="pb-3 px-2 font-semibold">Tanggal</th>
                                <th class="pb-3 px-2 font-semibold">Terlaksana</th>
                                <th class="pb-3 px-2 font-semibold">Status</th>
                                <th class="pb-3 px-2 font-semibold">Catatan Orang Tua</th>
                                <th class="pb-3 px-2 font-semibold">Komentar Guru</th>
                                <th class="pb-3 px-2 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-gray-700 align-top">
                            <?php if (empty($daftar)): ?>
                                <tr><td colspan="7" class="py-8 text-center text-gray-400">Belum ada jurnal di bulan ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($daftar as $j): ?>
                                    <?php [$teks_status, $kelas_status] = status_pengesahan((string) $j['status_ortu'], (string) $j['status_guru']); ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-3 px-2 font-medium"><?= e($j['nama_siswa']) ?></td>
                                        <td class="py-3 px-2">
                                            <?= e(tanggal_indo($j['tanggal'])) ?>
                                            <?php if (is_susulan($j['tanggal'], $j['waktu_pengisian'])): ?>
                                                <span class="block text-[10px] font-semibold text-amber-600">Diisi susulan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-2"><?= badge((int) $j['jumlah'] . '/7', 'bg-blue-100 text-blue-700') ?></td>
                                        <td class="py-3 px-2"><?= badge($teks_status, $kelas_status) ?></td>
                                        <td class="py-3 px-2 text-gray-600"><?= !empty($j['catatan_ortu']) ? e($j['catatan_ortu']) : '-' ?></td>
                                        <td class="py-3 px-2 text-gray-600"><?= !empty($j['umpan_balik']) ? e($j['umpan_balik']) : '-' ?></td>
                                        <td class="py-3 px-2 text-right">
                                            <?php if ($j['status_ortu'] === 'belum'): ?>
                                                <a href="portal_pengesahan_ortu.php?id=<?= (int) $j['id_jurnal'] ?>&bulan=<?= e($bulan_pilih) ?>"
                                                   class="inline-block px-4 py-2 rounded-xl bg-primary-blue text-white font-semibold hover:bg-blue-600 transition">Tinjau</a>
                                            <?php else: ?>
                                                <a href="portal_pengesahan_ortu.php?id=<?= (int) $j['id_jurnal'] ?>&bulan=<?= e($bulan_pilih) ?>"
                                                   class="inline-block px-4 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 font-semibold hover:bg-gray-50 transition">Lihat</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

<?php else: ?>

            <!-- ===== DETAIL SATU JURNAL ===== -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 max-w-4xl mx-auto w-full">
                <div>
                    <div class="mb-2"><?= badge_ortu((string) $jurnal['status_ortu']) ?></div>
                    <h2 class="text-xl md:text-2xl font-bold text-navy-dark">
                        Pengesahan 7 Kebiasaan: <span class="text-gray-800"><?= e($jurnal['nama_siswa']) ?></span>
                    </h2>
                    <p class="text-xs text-gray-500 mt-1">
                        Tanggal Jurnal: <span class="font-medium text-gray-700"><?= e(tanggal_indo($jurnal['tanggal'])) ?></span>
                        • NISN: <span class="font-medium text-gray-700"><?= e($jurnal['nisn']) ?></span>
                    </p>
                </div>
                <a href="portal_pengesahan_ortu.php?bulan=<?= e(substr($jurnal['tanggal'], 0, 7)) ?>" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 text-xs font-semibold shadow-sm transition">
                    &larr; Kembali
                </a>
            </div>

            <form action="portal_pengesahan_ortu.php" method="POST" class="space-y-6 max-w-4xl mx-auto w-full" id="form-pengesahan">
                <input type="hidden" name="id_jurnal" value="<?= (int) $jurnal['id_jurnal'] ?>">
                <input type="hidden" name="bulan" value="<?= e(substr($jurnal['tanggal'], 0, 7)) ?>">

                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider pt-2">Tinjau catatan aktivitas ananda:</p>

                <div class="space-y-4">
                    <?php foreach ($detail as $d): ?>
                        <?php $ok = ((int) $d['terlaksana'] === 1); ?>
                        <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
                            <div class="flex justify-between items-center mb-3">
                                <div class="flex items-center space-x-3">
                                    <span class="w-7 h-7 rounded-lg bg-blue-50 text-primary-blue flex items-center justify-center font-bold text-xs"><?= (int) $d['id_kebiasaan'] ?></span>
                                    <h3 class="text-sm font-bold text-navy-dark"><?= e($nama_kebiasaan[(int) $d['id_kebiasaan']] ?? 'Kebiasaan') ?></h3>
                                </div>
                                <?php if ($ok): ?>
                                    <span class="text-xs font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-100">Terlaksana</span>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-gray-500 bg-gray-50 px-3 py-1 rounded-full border border-gray-200">Tidak terlaksana</span>
                                <?php endif; ?>
                            </div>

                            <hr class="border-gray-100 my-3">

                            <p class="text-[11px] font-medium text-gray-400 uppercase tracking-wide">Data & Catatan Pelaksanaan:</p>
                            <?php if (!empty($d['jam'])): ?>
                                <p class="text-xs text-gray-700 mt-1">Jam: <span class="font-medium"><?= e(substr((string) $d['jam'], 0, 5)) ?></span></p>
                            <?php endif; ?>
                            <p class="text-xs text-gray-700 mt-1 font-medium"><?= !empty($d['keterangan']) ? e($d['keterangan']) : '-' ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($jurnal['status_ortu'] === 'belum'): ?>

                    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm space-y-2">
                        <label for="catatan_ortu" class="text-xs font-bold text-navy-dark uppercase tracking-wider block">
                            Catatan / Tanggapan Orang Tua
                            <span class="font-normal text-gray-400 normal-case">(wajib diisi kalau menolak)</span>
                        </label>
                        <textarea name="catatan_ortu" id="catatan_ortu" rows="3" maxlength="255"
                                  class="w-full text-xs p-3 border border-gray-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-primary-blue"
                                  placeholder="Tulis catatan atau pesan untuk anak..."></textarea>
                    </div>

                    <div class="pt-2 flex flex-col sm:flex-row gap-3 justify-end">
                        <button type="submit" name="aksi" value="tolak" id="btn-tolak"
                                class="w-full sm:w-auto px-6 py-3 rounded-xl border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 font-medium text-xs shadow-sm transition">
                            Tolak / Minta Revisi
                        </button>
                        <button type="submit" name="aksi" value="setuju"
                                class="w-full sm:w-auto px-8 py-3 rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 font-semibold text-xs shadow-md transition">
                            Setujui & Sahkan Jurnal
                        </button>
                    </div>

                <?php else: ?>

                    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm text-xs text-gray-600 space-y-2">
                        <p>Jurnal ini sudah ditanggapi.</p>
                        <?php if (!empty($jurnal['catatan_ortu'])): ?>
                            <p><span class="font-semibold">Catatan orang tua:</span> <?= e($jurnal['catatan_ortu']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($jurnal['umpan_balik'])): ?>
                            <p><span class="font-semibold">Komentar guru:</span> <?= e($jurnal['umpan_balik']) ?></p>
                        <?php endif; ?>
                    </div>

                <?php endif; ?>
            </form>

<?php endif; ?>

        </main>
    </div>

    <!-- POP UP NOTIFIKASI -->
    <div id="popup" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/50 p-4"
         onclick="if (event.target === this) tutupPopup()">
        <div class="bg-white rounded-2xl shadow-xl max-w-sm w-full p-6 text-center">
            <div id="popup-ikon" class="mx-auto mb-4 w-14 h-14 rounded-full flex items-center justify-center text-2xl font-bold"></div>
            <h3 id="popup-judul" class="text-base font-bold text-gray-800 mb-1"></h3>
            <p id="popup-pesan" class="text-sm text-gray-600 mb-5"></p>
            <button type="button" id="popup-tombol" onclick="tutupPopup()"
                    class="w-full py-2.5 rounded-xl text-white text-sm font-semibold transition">Tutup</button>
        </div>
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

    // POP UP
    const gaya = {
        sukses:     { ikon: '✓', warnaIkon: 'bg-emerald-100 text-emerald-600', warnaTombol: 'bg-emerald-600 hover:bg-emerald-700' },
        gagal:      { ikon: '✕', warnaIkon: 'bg-red-100 text-red-600',         warnaTombol: 'bg-red-600 hover:bg-red-700' },
        peringatan: { ikon: '!', warnaIkon: 'bg-amber-100 text-amber-600',     warnaTombol: 'bg-amber-500 hover:bg-amber-600' }
    };

    function tampilkanPopup(tipe, judul, pesan, aksiTutup) {
        const g = gaya[tipe] || gaya.peringatan;
        const ikon = document.getElementById('popup-ikon');
        const tombol = document.getElementById('popup-tombol');

        ikon.className = 'mx-auto mb-4 w-14 h-14 rounded-full flex items-center justify-center text-2xl font-bold ' + g.warnaIkon;
        ikon.textContent = g.ikon;
        tombol.className = 'w-full py-2.5 rounded-xl text-white text-sm font-semibold transition ' + g.warnaTombol;
        document.getElementById('popup-judul').textContent = judul;
        document.getElementById('popup-pesan').textContent = pesan;

        const popup = document.getElementById('popup');
        popup.dataset.aksi = aksiTutup || '';
        popup.classList.remove('hidden');
        popup.classList.add('flex');
    }

    function tutupPopup() {
        const popup = document.getElementById('popup');
        popup.classList.add('hidden');
        popup.classList.remove('flex');
        if (popup.dataset.aksi === 'fokus-catatan') {
            document.getElementById('catatan_ortu').focus();
        }
    }

    // Pesan dari server (setelah sahkan / tolak)
    <?php
    $popup = null;
    if ($flash_success !== '') {
        $judul = str_contains($flash_success, 'direvisi') ? 'Berhasil Meminta Revisi' : 'Berhasil Disahkan';
        $popup = ['sukses', $judul, $flash_success];
    } elseif ($flash_error !== '') {
        $popup = ['gagal', 'Gagal', $flash_error];
    }
    if ($popup !== null): ?>
    tampilkanPopup(
        <?= json_encode($popup[0]) ?>,
        <?= json_encode($popup[1], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
        <?= json_encode($popup[2], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>
    );
    <?php endif; ?>

    // Kemudahan di layar: catatan wajib kalau menolak (pemeriksaan sebenarnya di server)
    const btnTolak = document.getElementById('btn-tolak');
    if (btnTolak) {
        btnTolak.addEventListener('click', function (ev) {
            const catatan = document.getElementById('catatan_ortu');
            if (catatan.value.trim() === '') {
                ev.preventDefault();
                tampilkanPopup('peringatan', 'Catatan Belum Diisi',
                    'Tulis catatan dulu supaya anak tahu apa yang perlu diperbaiki.', 'fokus-catatan');
            }
        });
    }
    </script>
</body>
</html>
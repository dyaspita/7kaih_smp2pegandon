<?php
if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

// Batas susulan (hari ke belakang). Harus sama dengan di proses_pengisian_jurnal.php
defined('BATAS_SUSULAN_HARI') or define('BATAS_SUSULAN_HARI', 7);

function nama_bulan_id(int $n): string
{
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    return $bulan[$n] ?? '';
}

function tanggal_indo(string $ymd): string
{
    $t = strtotime($ymd);
    return date('d', $t) . ' ' . nama_bulan_id((int) date('n', $t)) . ' ' . date('Y', $t);
}

// Susulan = tanggal kegiatan berbeda dengan tanggal pengisian
function is_susulan(string $tanggal, string $waktu_pengisian): bool
{
    return substr($waktu_pengisian, 0, 10) !== $tanggal;
}

function badge(string $teks, string $kelas): string
{
    return '<span class="px-2.5 py-1 text-xs font-bold rounded-full ' . $kelas . '">' . e($teks) . '</span>';
}

function badge_ortu(string $status): string
{
    return match ($status) {
        'disahkan' => badge('Disahkan', 'bg-green-100 text-green-700'),
        'ditolak'  => badge('Ditolak', 'bg-red-100 text-red-700'),
        default    => badge('Menunggu', 'bg-gray-100 text-gray-600'),
    };
}

function badge_guru(string $status): string
{
    return match ($status) {
        'valid'             => badge('Valid', 'bg-green-100 text-green-700'),
        'perlu_klarifikasi' => badge('Perlu klarifikasi', 'bg-amber-100 text-amber-700'),
        default             => badge('Belum', 'bg-gray-100 text-gray-600'),
    };
}
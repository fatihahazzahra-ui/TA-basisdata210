<?php
/**
 * ============================================================
 *  PLANtera SAGELY — Kumpulan fungsi bantu umum
 * ============================================================
 */

const HARI_INDO = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];

const BULAN_INDO = [
    1 => 'Januari',   2 => 'Februari', 3 => 'Maret',     4 => 'April',
    5 => 'Mei',       6 => 'Juni',     7 => 'Juli',      8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];

/** Ubah "2026-11-30" menjadi "30 November 2026" (opsional dengan nama hari) */
function tanggal_indo(?string $tanggal, bool $denganHari = false): string
{
    if (!$tanggal) return '-';
    $ts    = strtotime($tanggal);
    $hasil = date('j', $ts) . ' ' . BULAN_INDO[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($denganHari) {
        $hasil = HARI_INDO[(int) date('N', $ts)] . ', ' . $hasil;
    }
    return $hasil;
}

/** Ubah timestamp menjadi waktu relatif: "2 jam lalu", "kemarin", dst. */
function waktu_relatif(string $waktu): string
{
    $selisih = time() - strtotime($waktu);
    if ($selisih < 60)     return 'baru saja';
    if ($selisih < 3600)   return floor($selisih / 60) . ' menit lalu';
    if ($selisih < 86400)  return floor($selisih / 3600) . ' jam lalu';
    if ($selisih < 172800) return 'kemarin';
    if ($selisih < 604800) return floor($selisih / 86400) . ' hari lalu';
    return floor($selisih / 604800) . ' minggu lalu';
}

/** Sisa hari menuju deadline (positif = masih ada waktu, 0 = hari ini, negatif = terlambat) */
function selisih_hari(string $deadline): int
{
    $hariIni   = strtotime(date('Y-m-d'));
    $hariTarget = strtotime(date('Y-m-d', strtotime($deadline)));
    return (int) round(($hariTarget - $hariIni) / 86400);
}

/**
 * Label + kelas warna untuk deadline tugas.
 * return: ['label' => string, 'kelas' => 'aman|segera|hari-ini|terlambat']
 */
function label_deadline(string $deadline): array
{
    $hari = selisih_hari($deadline);
    if ($hari > 7)  return ['label' => $hari . ' hari lagi', 'kelas' => 'aman'];
    if ($hari > 3)  return ['label' => $hari . ' hari lagi', 'kelas' => 'segera'];
    if ($hari > 1)  return ['label' => $hari . ' hari lagi', 'kelas' => 'segera'];
    if ($hari === 1) return ['label' => 'Besok', 'kelas' => 'segera'];
    if ($hari === 0) return ['label' => 'Hari ini', 'kelas' => 'hari-ini'];
    return ['label' => 'Terlambat ' . abs($hari) . ' hari', 'kelas' => 'terlambat'];
}

/** Ubah menit menjadi "1 jam 15 mnt" */
function format_durasi(int $menit): string
{
    if ($menit < 60) return $menit . ' mnt';
    $jam = intdiv($menit, 60);
    $sisa = $menit % 60;
    return $jam . ' jam' . ($sisa > 0 ? ' ' . $sisa . ' mnt' : '');
}

/** Ubah "08:30" menjadi 8.5 (untuk perhitungan posisi timetable) */
function jam_ke_desimal(string $jam): float
{
    [$h, $m] = array_map('intval', explode(':', $jam));
    return $h + ($m / 60);
}

/** Ambil inisial nama, mis. "Sarah Amelia" => "SA" */
function inisial(string $nama): string
{
    $bagian = preg_split('/\s+/', trim($nama));
    $hasil  = '';
    foreach ($bagian as $b) {
        if ($b !== '') $hasil .= strtoupper($b[0]);
        if (strlen($hasil) >= 2) break;
    }
    return $hasil ?: 'S';
}

/** Sapaan sesuai waktu Indonesia */
function sapaan(): string
{
    $jam = (int) date('G');
    if ($jam < 11) return 'Selamat pagi';
    if ($jam < 15) return 'Selamat siang';
    if ($jam < 19) return 'Selamat sore';
    return 'Selamat malam';
}
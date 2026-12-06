<?php
/**
 * ============================================================
 *  PLANTERA SAGELY — Kumpulan fungsi bantu umum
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
    $ts = strtotime($tanggal);
    if ($ts === false) return '-';
    $hasil = date('j', $ts) . ' ' . BULAN_INDO[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    if ($denganHari) {
        $hasil = HARI_INDO[(int) date('N', $ts)] . ', ' . $hasil;
    }
    return $hasil;
}

/** Ubah timestamp menjadi waktu relatif: "2 jam lalu", "kemarin", dst. */
function waktu_relatif(?string $waktu): string
{
    if (!$waktu) return '-';
    $ts = strtotime($waktu);
    if ($ts === false) return '-';
    $selisih = time() - $ts;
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
    $hariIni    = strtotime(date('Y-m-d'));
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
    $parts = explode(':', $jam);
    $h = (int) ($parts[0] ?? 0);
    $m = (int) ($parts[1] ?? 0);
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
    return $hasil ?: 'U';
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

/** Palet warna mata kuliah (konsisten di seluruh halaman) */
function warna_matkul_palette(): array
{
    return [
        ['warna' => '#4C6B3F', 'warna_soft' => '#EDF1E3'],
        ['warna' => '#6E8F86', 'warna_soft' => '#EAF1EE'],
        ['warna' => '#A98A4E', 'warna_soft' => '#F5EEDA'],
        ['warna' => '#8D7896', 'warna_soft' => '#F1ECF4'],
        ['warna' => '#B36D53', 'warna_soft' => '#F8EAE4'],
        ['warna' => '#6C7F9B', 'warna_soft' => '#EBEFF5'],
    ];
}

/** Ikon & warna untuk tiap jenis materi (mendukung mode demo & enum MySQL) */
function info_jenis_materi(string $jenis): array
{
    $peta = [
        'pdf'     => ['label' => 'PDF',     'ikon' => 'fa-file-pdf',        'warna' => '#B36D53'],
        'ppt'     => ['label' => 'Slide',   'ikon' => 'fa-file-powerpoint', 'warna' => '#A98A4E'],
        'docx'    => ['label' => 'Dokumen', 'ikon' => 'fa-file-word',       'warna' => '#6C7F9B'],
        'doc'     => ['label' => 'Dokumen', 'ikon' => 'fa-file-word',       'warna' => '#6C7F9B'],
        'video'   => ['label' => 'Video',   'ikon' => 'fa-file-video',      'warna' => '#6E8F86'],
        'link'    => ['label' => 'Tautan',  'ikon' => 'fa-link',            'warna' => '#4C6B3F'],
        'file'    => ['label' => 'File',    'ikon' => 'fa-file-csv',        'warna' => '#8D7896'],
        'lainnya' => ['label' => 'Lainnya', 'ikon' => 'fa-file-lines',      'warna' => '#8D7896'],
    ];
    return $peta[$jenis] ?? $peta['lainnya'];
}

/** Hitung streak belajar harian berturut-turut dari daftar tanggal YYYY-MM-DD */
function hitung_streak(array $tanggalBelajar): int
{
    $tanggalBelajar = array_values(array_unique(array_filter($tanggalBelajar)));
    rsort($tanggalBelajar);

    if (!$tanggalBelajar || $tanggalBelajar[0] < date('Y-m-d', strtotime('-1 day'))) {
        return 0;
    }

    $streak = 0;
    $cek = new DateTime($tanggalBelajar[0]);

    foreach ($tanggalBelajar as $tanggal) {
        if ($tanggal === $cek->format('Y-m-d')) {
            $streak++;
            $cek->modify('-1 day');
        } elseif ($tanggal < $cek->format('Y-m-d')) {
            break;
        }
    }

    return $streak;
}

/** Tentukan status semester database berdasarkan rentang tanggal */
function status_semester_db(array $sem): string
{
    $today   = date('Y-m-d');
    $mulai   = $sem['tanggal_mulai'] ?? '';
    $selesai = $sem['tanggal_selesai'] ?? '';

    if ($mulai !== '' && $today < $mulai) {
        return 'belum';
    }
    if ($selesai !== '' && $today > $selesai) {
        return 'selesai';
    }
    return 'aktif';
}

/** Lengkapi struktur baris semester dari database agar seragam dengan tampilan */
function format_semester_row(array $row): array
{
    $ke = (int) ($row['semester_ke'] ?? 1);
    return [
        'id'              => (int) $row['id_semester'],
        'id_semester'     => (int) $row['id_semester'],
        'nama'            => 'Semester ' . $ke,
        'semester_ke'     => $ke,
        'tahun'           => $row['tahun_ajaran'] ?? '',
        'tahun_ajaran'    => $row['tahun_ajaran'] ?? '',
        'periode'         => ($ke % 2 === 1) ? 'Ganjil' : 'Genap',
        'tanggal_mulai'   => $row['tanggal_mulai'] ?? '',
        'tanggal_selesai' => $row['tanggal_selesai'] ?? '',
        'status'          => status_semester_db($row),
        'ip'              => null,
        'sks'             => (int) ($row['total_sks'] ?? 0),
    ];
}

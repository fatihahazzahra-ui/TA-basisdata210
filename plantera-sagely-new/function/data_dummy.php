<?php
/**
 * ============================================================
 *  PLANtera SAGELY — Data Dummy (sementara, belum terhubung DB)
 *  Seluruh halaman membaca data dari file ini.
 *  Nantinya fungsi-fungsi di bawah akan diganti query ke
 *  14 tabel database Anda tanpa mengubah struktur tabel.
 * ============================================================
 */

/** Data profil mahasiswa yang sedang login */
function data_user(): array
{
    return [
        'nama'      => 'Sarah Amelia',
        'inisial'   => 'SA',
        'npm'       => '2410512045',
        'prodi'     => 'S1 Informatika',
        'fakultas'  => 'Fakultas Teknologi Informasi',
        'universitas' => 'Universitas Nusantara',
        'angkatan'  => 2024,
        'ipk'       => 3.72,
        'email'     => 'sarah.amelia@student.unnus.ac.id',
    ];
}

/** Daftar semester (riwayat + berjalan) */
function data_semesters(): array
{
    return [
        ['id' => 1, 'nama' => 'Semester 1', 'tahun' => '2024/2025', 'periode' => 'Ganjil', 'ip' => 3.60, 'sks' => 20, 'status' => 'selesai'],
        ['id' => 2, 'nama' => 'Semester 2', 'tahun' => '2024/2025', 'periode' => 'Genap',  'ip' => 3.68, 'sks' => 20, 'status' => 'selesai'],
        ['id' => 3, 'nama' => 'Semester 3', 'tahun' => '2025/2026', 'periode' => 'Ganjil', 'ip' => 3.75, 'sks' => 19, 'status' => 'selesai'],
        ['id' => 4, 'nama' => 'Semester 4', 'tahun' => '2025/2026', 'periode' => 'Genap',  'ip' => 3.78, 'sks' => 18, 'status' => 'selesai'],
        ['id' => 5, 'nama' => 'Semester 5', 'tahun' => '2026/2027', 'periode' => 'Ganjil', 'ip' => null, 'sks' => 17, 'status' => 'aktif'],
        ['id' => 6, 'nama' => 'Semester 6', 'tahun' => '2026/2027', 'periode' => 'Genap',  'ip' => null, 'sks' => 0,  'status' => 'belum'],
    ];
}

/** Semester yang sedang berjalan */
function data_semester_aktif(): array
{
    foreach (data_semesters() as $s) {
        if ($s['status'] === 'aktif') return $s;
    }
    return data_semesters()[0];
}

/**
 * Mata kuliah per semester.
 * Field "jadwal" hanya diisi untuk semester aktif (dipakai halaman Jadwal).
 */
function data_matkul(int $semester = 5): array
{
    $semua = [
        5 => [
            ['id' => 51, 'kode' => 'IF305', 'nama' => 'Kecerdasan Buatan', 'sks' => 3,
             'dosen' => 'Dr. Budi Santoso, M.Kom', 'warna' => '#4C6B3F', 'warna_soft' => '#EDF1E3',
             'progres' => 68, 'kehadiran' => 96,
             'jadwal' => [
                 ['hari' => 'Senin', 'mulai' => '08:00', 'selesai' => '10:30', 'ruang' => 'R. 301', 'tipe' => 'Teori'],
                 ['hari' => 'Rabu',  'mulai' => '14:00', 'selesai' => '16:00', 'ruang' => 'Lab. AI', 'tipe' => 'Praktikum'],
             ]],
            ['id' => 52, 'kode' => 'IF306', 'nama' => 'Sistem Operasi', 'sks' => 3,
             'dosen' => 'Rina Wijaya, M.Kom', 'warna' => '#6E8F86', 'warna_soft' => '#EAF1EE',
             'progres' => 72, 'kehadiran' => 92,
             'jadwal' => [
                 ['hari' => 'Selasa', 'mulai' => '08:00', 'selesai' => '10:30', 'ruang' => 'R. 302', 'tipe' => 'Teori'],
             ]],
            ['id' => 53, 'kode' => 'IF307', 'nama' => 'Pemrograman Web', 'sks' => 3,
             'dosen' => 'Andi Pratama, M.T', 'warna' => '#A98A4E', 'warna_soft' => '#F5EEDA',
             'progres' => 81, 'kehadiran' => 98,
             'jadwal' => [
                 ['hari' => 'Rabu',  'mulai' => '10:00', 'selesai' => '12:30', 'ruang' => 'R. 303', 'tipe' => 'Teori'],
                 ['hari' => 'Jumat', 'mulai' => '13:00', 'selesai' => '15:00', 'ruang' => 'Lab. Komputer 1', 'tipe' => 'Praktikum'],
             ]],
            ['id' => 54, 'kode' => 'IF308', 'nama' => 'Analisis & Desain Sistem Informasi', 'sks' => 3,
             'dosen' => 'Dewi Lestari, M.Kom', 'warna' => '#8D7896', 'warna_soft' => '#F1ECF4',
             'progres' => 60, 'kehadiran' => 90,
             'jadwal' => [
                 ['hari' => 'Kamis', 'mulai' => '08:00', 'selesai' => '10:30', 'ruang' => 'R. 401', 'tipe' => 'Teori'],
             ]],
            ['id' => 55, 'kode' => 'IF309', 'nama' => 'Teori Bahasa & Automata', 'sks' => 3,
             'dosen' => 'Prof. Dr. Sari Melati, M.Si', 'warna' => '#B36D53', 'warna_soft' => '#F8EAE4',
             'progres' => 55, 'kehadiran' => 88,
             'jadwal' => [
                 ['hari' => 'Kamis', 'mulai' => '13:00', 'selesai' => '15:30', 'ruang' => 'R. 402', 'tipe' => 'Teori'],
             ]],
            ['id' => 56, 'kode' => 'IF310', 'nama' => 'Interaksi Manusia & Komputer', 'sks' => 2,
             'dosen' => 'Hendra Gunawan, M.T', 'warna' => '#6C7F9B', 'warna_soft' => '#EBEFF5',
             'progres' => 74, 'kehadiran' => 100,
             'jadwal' => [
                 ['hari' => 'Senin', 'mulai' => '13:00', 'selesai' => '15:30', 'ruang' => 'R. 205', 'tipe' => 'Teori'],
             ]],
        ],
        4 => [
            ['id' => 41, 'kode' => 'IF208', 'nama' => 'Struktur Data & Algoritma', 'sks' => 4, 'dosen' => 'Dr. Budi Santoso, M.Kom', 'warna' => '#4C6B3F', 'warna_soft' => '#EDF1E3', 'progres' => 100, 'kehadiran' => 95, 'nilai' => 'A'],
            ['id' => 42, 'kode' => 'IF209', 'nama' => 'Basis Data', 'sks' => 3, 'dosen' => 'Rina Wijaya, M.Kom', 'warna' => '#6E8F86', 'warna_soft' => '#EAF1EE', 'progres' => 100, 'kehadiran' => 98, 'nilai' => 'A-'],
            ['id' => 43, 'kode' => 'IF210', 'nama' => 'Pemrograman Berorientasi Objek', 'sks' => 3, 'dosen' => 'Andi Pratama, M.T', 'warna' => '#A98A4E', 'warna_soft' => '#F5EEDA', 'progres' => 100, 'kehadiran' => 100, 'nilai' => 'A'],
            ['id' => 44, 'kode' => 'MA201', 'nama' => 'Statistika & Probabilitas', 'sks' => 3, 'dosen' => 'Dr. Wulan Sari, M.Si', 'warna' => '#8D7896', 'warna_soft' => '#F1ECF4', 'progres' => 100, 'kehadiran' => 90, 'nilai' => 'B+'],
            ['id' => 45, 'kode' => 'IF211', 'nama' => 'Jaringan Komputer Dasar', 'sks' => 3, 'dosen' => 'Hendra Gunawan, M.T', 'warna' => '#6C7F9B', 'warna_soft' => '#EBEFF5', 'progres' => 100, 'kehadiran' => 93, 'nilai' => 'A-'],
        ],
        3 => [
            ['id' => 31, 'kode' => 'IF105', 'nama' => 'Algoritma & Pemrograman', 'sks' => 4, 'dosen' => 'Andi Pratama, M.T', 'warna' => '#4C6B3F', 'warna_soft' => '#EDF1E3', 'progres' => 100, 'kehadiran' => 97, 'nilai' => 'A'],
            ['id' => 32, 'kode' => 'MA101', 'nama' => 'Kalkulus 1', 'sks' => 3, 'dosen' => 'Dr. Wulan Sari, M.Si', 'warna' => '#8D7896', 'warna_soft' => '#F1ECF4', 'progres' => 100, 'kehadiran' => 88, 'nilai' => 'B+'],
            ['id' => 33, 'kode' => 'IF106', 'nama' => 'Matematika Diskrit', 'sks' => 3, 'dosen' => 'Prof. Dr. Sari Melati, M.Si', 'warna' => '#B36D53', 'warna_soft' => '#F8EAE4', 'progres' => 100, 'kehadiran' => 92, 'nilai' => 'A-'],
            ['id' => 34, 'kode' => 'IF107', 'nama' => 'Arsitektur & Organisasi Komputer', 'sks' => 3, 'dosen' => 'Hendra Gunawan, M.T', 'warna' => '#6C7F9B', 'warna_soft' => '#EBEFF5', 'progres' => 100, 'kehadiran' => 90, 'nilai' => 'B+'],
        ],
        2 => [
            ['id' => 21, 'kode' => 'IF102', 'nama' => 'Dasar-Dasar Pemrograman', 'sks' => 4, 'dosen' => 'Andi Pratama, M.T', 'warna' => '#4C6B3F', 'warna_soft' => '#EDF1E3', 'progres' => 100, 'kehadiran' => 100, 'nilai' => 'A'],
            ['id' => 22, 'kode' => 'MA102', 'nama' => 'Kalkulus 2', 'sks' => 3, 'dosen' => 'Dr. Wulan Sari, M.Si', 'warna' => '#8D7896', 'warna_soft' => '#F1ECF4', 'progres' => 100, 'kehadiran' => 85, 'nilai' => 'B'],
            ['id' => 23, 'kode' => 'IF103', 'nama' => 'Logika Informatika', 'sks' => 3, 'dosen' => 'Prof. Dr. Sari Melati, M.Si', 'warna' => '#B36D53', 'warna_soft' => '#F8EAE4', 'progres' => 100, 'kehadiran' => 95, 'nilai' => 'A-'],
            ['id' => 24, 'kode' => 'UW102', 'nama' => 'Bahasa Inggris Akademik', 'sks' => 2, 'dosen' => 'Maria Kusuma, M.Hum', 'warna' => '#A98A4E', 'warna_soft' => '#F5EEDA', 'progres' => 100, 'kehadiran' => 96, 'nilai' => 'A'],
        ],
        1 => [
            ['id' => 11, 'kode' => 'IF101', 'nama' => 'Pengantar Teknologi Informasi', 'sks' => 3, 'dosen' => 'Dewi Lestari, M.Kom', 'warna' => '#4C6B3F', 'warna_soft' => '#EDF1E3', 'progres' => 100, 'kehadiran' => 98, 'nilai' => 'A'],
            ['id' => 12, 'kode' => 'MA101', 'nama' => 'Aljabar Linear', 'sks' => 3, 'dosen' => 'Dr. Wulan Sari, M.Si', 'warna' => '#8D7896', 'warna_soft' => '#F1ECF4', 'progres' => 100, 'kehadiran' => 90, 'nilai' => 'B+'],
            ['id' => 13, 'kode' => 'UW101', 'nama' => 'Pancasila & Kewarganegaraan', 'sks' => 2, 'dosen' => 'Bambang Wirawan, M.Si', 'warna' => '#B36D53', 'warna_soft' => '#F8EAE4', 'progres' => 100, 'kehadiran' => 93, 'nilai' => 'A-'],
            ['id' => 14, 'kode' => 'IF104', 'nama' => 'Praktikum Dasar Komputer', 'sks' => 2, 'dosen' => 'Rina Wijaya, M.Kom', 'warna' => '#6E8F86', 'warna_soft' => '#EAF1EE', 'progres' => 100, 'kehadiran' => 100, 'nilai' => 'A'],
        ],
        6 => [],
    ];

    return $semua[$semester] ?? [];
}

/** Cari satu mata kuliah berdasarkan id (seluruh semester) */
function data_matkul_by_id(int $id): ?array
{
    foreach ([5, 4, 3, 2, 1] as $sem) {
        foreach (data_matkul($sem) as $mk) {
            if ($mk['id'] === $id) return $mk;
        }
    }
    return null;
}

/** Materi perkuliahan (perpustakaan file) */
function data_materi(): array
{
    return [
        ['id' => 1,  'judul' => 'Latihan CFG, CNF & Pushdown Automata', 'matkul_id' => 55, 'jenis' => 'pdf',   'ukuran' => '890 KB',  'tanggal' => '2026-11-28', 'oleh' => 'Prof. Dr. Sari Melati', 'favorit' => false, 'baru' => true],
        ['id' => 2,  'judul' => 'Slide Pertemuan 12 — Knowledge Representation', 'matkul_id' => 51, 'jenis' => 'ppt', 'ukuran' => '6,8 MB', 'tanggal' => '2026-11-27', 'oleh' => 'Dr. Budi Santoso', 'favorit' => false, 'baru' => true],
        ['id' => 3,  'judul' => 'Modul 6 — Responsive Design & Flexbox', 'matkul_id' => 53, 'jenis' => 'pdf',  'ukuran' => '2,4 MB',  'tanggal' => '2026-11-26', 'oleh' => 'Andi Pratama', 'favorit' => true,  'baru' => true],
        ['id' => 4,  'judul' => 'Video: Demo Layout Plant Shop (Bagian 2)', 'matkul_id' => 53, 'jenis' => 'video', 'ukuran' => '128 MB', 'tanggal' => '2026-11-25', 'oleh' => 'Andi Pratama', 'favorit' => false, 'baru' => false],
        ['id' => 5,  'judul' => 'Dataset latihan: iris_clean.csv', 'matkul_id' => 51, 'jenis' => 'file', 'ukuran' => '44 KB',  'tanggal' => '2026-11-24', 'oleh' => 'Dr. Budi Santoso', 'favorit' => false, 'baru' => false],
        ['id' => 6,  'judul' => 'Slide — Process Scheduling & Thread', 'matkul_id' => 52, 'jenis' => 'ppt',  'ukuran' => '4,2 MB',  'tanggal' => '2026-11-24', 'oleh' => 'Rina Wijaya', 'favorit' => false, 'baru' => false],
        ['id' => 7,  'judul' => 'Contoh Use Case Diagram — Sistem Rumah Sakit', 'matkul_id' => 54, 'jenis' => 'pdf', 'ukuran' => '1,1 MB',  'tanggal' => '2026-11-22', 'oleh' => 'Dewi Lestari', 'favorit' => true,  'baru' => false],
        ['id' => 8,  'judul' => 'Checklist Heuristic Evaluation (Nielsen)', 'matkul_id' => 56, 'jenis' => 'pdf',  'ukuran' => '640 KB',  'tanggal' => '2026-11-21', 'oleh' => 'Hendra Gunawan', 'favorit' => true,  'baru' => false],
        ['id' => 9,  'judul' => 'Referensi: MDN — Panduan CSS Grid', 'matkul_id' => 53, 'jenis' => 'link', 'ukuran' => '—',      'tanggal' => '2026-11-20', 'oleh' => 'Andi Pratama', 'favorit' => false, 'baru' => false],
        ['id' => 10, 'judul' => 'Slide — User Centered Design Process', 'matkul_id' => 56, 'jenis' => 'ppt',  'ukuran' => '3,9 MB',  'tanggal' => '2026-11-19', 'oleh' => 'Hendra Gunawan', 'favorit' => false, 'baru' => false],
        ['id' => 11, 'judul' => 'Template Laporan Praktikum Sistem Operasi', 'matkul_id' => 52, 'jenis' => 'docx', 'ukuran' => '310 KB', 'tanggal' => '2026-11-18', 'oleh' => 'Rina Wijaya', 'favorit' => false, 'baru' => false],
        ['id' => 12, 'judul' => 'Bank Soal UTS Teori Bahasa & Automata', 'matkul_id' => 55, 'jenis' => 'pdf',  'ukuran' => '1,4 MB',  'tanggal' => '2026-11-15', 'oleh' => 'Prof. Dr. Sari Melati', 'favorit' => true,  'baru' => false],
    ];
}

/** Ikon & warna untuk tiap jenis materi */
if (!function_exists('info_jenis_materi')) {
    function info_jenis_materi(string $jenis): array
    {
        $peta = [
            'pdf'   => ['label' => 'PDF',   'ikon' => 'fa-file-pdf',    'warna' => '#B36D53'],
            'ppt'   => ['label' => 'Slide', 'ikon' => 'fa-file-powerpoint', 'warna' => '#A98A4E'],
            'docx'  => ['label' => 'Dokumen', 'ikon' => 'fa-file-word', 'warna' => '#6C7F9B'],
            'video' => ['label' => 'Video', 'ikon' => 'fa-file-video',  'warna' => '#6E8F86'],
            'link'  => ['label' => 'Tautan', 'ikon' => 'fa-link',       'warna' => '#4C6B3F'],
            'file'  => ['label' => 'File',  'ikon' => 'fa-file-csv',    'warna' => '#8D7896'],
        ];
        return $peta[$jenis] ?? $peta['file'];
    }
}

/** Tugas & deadline */
function data_tugas(): array
{
    return [
        ['id' => 1, 'judul' => 'Laporan Praktikum PBW #6 — Responsive Layout', 'matkul_id' => 53,
         'deskripsi' => 'Implementasi layout responsive menggunakan flexbox & grid, dikumpulkan dalam bentuk tautan repositori.',
         'deadline' => date('Y-m-d', strtotime('+0 day')) . ' 23:59', 'prioritas' => 'tinggi', 'status' => 'aktif'],
        ['id' => 2, 'judul' => 'Klasifikasi dataset dengan K-NN + laporan', 'matkul_id' => 51,
         'deskripsi' => 'Gunakan dataset iris_clean.csv, bandingkan 3 nilai k, sertakan confusion matrix.',
         'deadline' => date('Y-m-d', strtotime('+2 day')) . ' 23:59', 'prioritas' => 'tinggi', 'status' => 'aktif'],
        ['id' => 3, 'judul' => 'Latihan CFG & bentuk normal CNF', 'matkul_id' => 55,
         'deskripsi' => 'Kerjakan 10 soal pada berkas latihan, tuliskan langkah derivasinya.',
         'deadline' => date('Y-m-d', strtotime('+1 day')) . ' 20:00', 'prioritas' => 'sedang', 'status' => 'aktif'],
        ['id' => 4, 'judul' => 'Use Case Diagram Sistem Akademik', 'matkul_id' => 54,
         'deskripsi' => 'Buat use case diagram lengkap dengan aktor mahasiswa, dosen, dan admin beserta relasi include/extend.',
         'deadline' => date('Y-m-d', strtotime('+5 day')) . ' 23:59', 'prioritas' => 'sedang', 'status' => 'aktif'],
        ['id' => 5, 'judul' => 'Review jurnal HCI (2 paper)', 'matkul_id' => 56,
         'deskripsi' => 'Ringkas metode, temuan, dan keterbatasan dari 2 paper pilihan, maksimal 2 halaman.',
         'deadline' => date('Y-m-d', strtotime('+7 day')) . ' 23:59', 'prioritas' => 'rendah', 'status' => 'aktif'],
        ['id' => 6, 'judul' => 'Prototipe UI aplikasi resep (Figma)', 'matkul_id' => 56,
         'deskripsi' => 'Prototipe medium-fidelity 5 layar dengan komponen design system sendiri.',
         'deadline' => date('Y-m-d', strtotime('+12 day')) . ' 23:59', 'prioritas' => 'sedang', 'status' => 'aktif'],
        ['id' => 7, 'judul' => 'Analisis algoritma scheduling di Linux', 'matkul_id' => 52,
         'deskripsi' => 'Amati perilaku CFS melalui percobaan sederhana dan buat laporan 3 halaman.',
         'deadline' => date('Y-m-d', strtotime('-3 day')) . ' 23:59', 'prioritas' => 'tinggi', 'status' => 'selesai'],
        ['id' => 8, 'judul' => 'Evaluasi heuristic website kampus', 'matkul_id' => 56,
         'deskripsi' => 'Nilai 5 halaman website kampus dengan 10 heuristik Nielsen.',
         'deadline' => date('Y-m-d', strtotime('-5 day')) . ' 23:59', 'prioritas' => 'sedang', 'status' => 'selesai'],
        ['id' => 9, 'judul' => 'Bukti formal automata (tugas penyempurnaan)', 'matkul_id' => 55,
         'deskripsi' => 'Lengkapi pembuktian ekuivalensi DFA dan NFA pada soal nomor 3.',
         'deadline' => date('Y-m-d', strtotime('-6 day')) . ' 23:59', 'prioritas' => 'sedang', 'status' => 'terlambat'],
        ['id' => 10, 'judul' => 'Instalasi & konfigurasi dual-boot', 'matkul_id' => 52,
         'deskripsi' => 'Dokumentasikan langkah instalasi dan tangkapan layar partisi.',
         'deadline' => date('Y-m-d', strtotime('-10 day')) . ' 23:59', 'prioritas' => 'rendah', 'status' => 'selesai'],
    ];
}

/** Study goals / target belajar */
function data_goals(): array
{
    return [
        ['id' => 1, 'judul' => 'IPK minimal 3,80 semester ini',
         'kategori' => 'Akademik', 'ikon' => 'fa-graduation-cap',
         'deskripsi' => 'Naikkan IPK dari 3,72 ke 3,80 dengan fokus pada TBA dan ADSI.',
         'progres' => 62, 'target' => '2027-02-06',
         'milestones' => [['Rata-rata kuis TBA minimal 80', true], ['Nilai UTS ADSI minimal 85', true], ['Semua tugas tepat waktu', false]]],
        ['id' => 2, 'judul' => 'Sertifikasi HTML & CSS (SKM)',
         'kategori' => 'Sertifikasi', 'ikon' => 'fa-certificate',
         'deskripsi' => 'Lulus ujian sertifikasi kompetensi dasar web sebelum akhir Desember.',
         'progres' => 45, 'target' => '2026-12-20',
         'milestones' => [['Modul 1-8 selesai', true], ['Simulasi ujian minimal 85', false], ['Ikut ujian resmi', false]]],
        ['id' => 3, 'judul' => 'Kebiasaan belajar 20 jam per minggu',
         'kategori' => 'Kebiasaan', 'ikon' => 'fa-seedling',
         'deskripsi' => 'Jaga konsistensi sesi belajar minimal 20 jam setiap minggu.',
         'progres' => 75, 'target' => '2027-01-31', 'milestones' => []],
        ['id' => 4, 'judul' => 'Menang kompetisi UI/UX tingkat kampus',
         'kategori' => 'Prestasi', 'ikon' => 'fa-trophy',
         'deskripsi' => 'Ikuti IT Fest 2027 kategori UI/UX dengan tim dari himpunan.',
         'progres' => 30, 'target' => '2027-03-15',
         'milestones' => [['Bentuk tim 3 orang', true], ['Riset & wireframe', false], ['Submit karya', false]]],
        ['id' => 5, 'judul' => 'Baca 12 buku non-akademik tahun ini',
         'kategori' => 'Pribadi', 'ikon' => 'fa-book-open',
         'deskripsi' => 'Sudah 7 dari 12 buku selesai dibaca. Sedang membaca "Deep Work".',
         'progres' => 58, 'target' => '2026-12-31', 'milestones' => []],
        ['id' => 6, 'judul' => 'CV & portofolio siap lamar magang',
         'kategori' => 'Karier', 'ikon' => 'fa-briefcase',
         'deskripsi' => 'Susun CV rapi lewat CV Builder dan siapkan 3 proyek portofolio.',
         'progres' => 80, 'target' => '2026-12-31',
         'milestones' => [['CV selesai dibuat', true], ['Portofolio 3 proyek', true], ['Kirim 5 lamaran', false]]],
    ];
}

/** Riwayat study session */
function data_sessions(): array
{
    return [
        ['id' => 1, 'tanggal' => date('Y-m-d', strtotime('-1 day')) . ' 20:00', 'matkul_id' => 53, 'durasi' => 75, 'fokus' => 4, 'catatan' => 'Menyelesaikan modul responsive design'],
        ['id' => 2, 'tanggal' => date('Y-m-d', strtotime('-1 day')) . ' 09:00', 'matkul_id' => 51, 'durasi' => 50, 'fokus' => 5, 'catatan' => 'Latihan soal backpropagation'],
        ['id' => 3, 'tanggal' => date('Y-m-d', strtotime('-2 day')) . ' 19:30', 'matkul_id' => 55, 'durasi' => 90, 'fokus' => 3, 'catatan' => 'Latihan CFG, cukup terdistraksi'],
        ['id' => 4, 'tanggal' => date('Y-m-d', strtotime('-2 day')) . ' 08:00', 'matkul_id' => 53, 'durasi' => 60, 'fokus' => 4, 'catatan' => 'Deploy proyek Plant Shop'],
        ['id' => 5, 'tanggal' => date('Y-m-d', strtotime('-3 day')) . ' 16:00', 'matkul_id' => 54, 'durasi' => 45, 'fokus' => 4, 'catatan' => 'Membaca bab use case diagram'],
        ['id' => 6, 'tanggal' => date('Y-m-d', strtotime('-4 day')) . ' 20:00', 'matkul_id' => 51, 'durasi' => 80, 'fokus' => 5, 'catatan' => 'Klasifikasi & evaluasi model'],
        ['id' => 7, 'tanggal' => date('Y-m-d', strtotime('-4 day')) . ' 07:30', 'matkul_id' => 52, 'durasi' => 40, 'fokus' => 3, 'catatan' => 'Ringkasan process scheduling'],
        ['id' => 8, 'tanggal' => date('Y-m-d', strtotime('-5 day')) . ' 19:00', 'matkul_id' => 56, 'durasi' => 55, 'fokus' => 4, 'catatan' => 'Contoh heuristic evaluation'],
    ];
}

/** Jam belajar per hari (minggu berjalan) */
function data_statistik_mingguan(): array
{
    return [
        ['hari' => 'Sen', 'jam' => 2.5],
        ['hari' => 'Sel', 'jam' => 1.5],
        ['hari' => 'Rab', 'jam' => 3.0],
        ['hari' => 'Kam', 'jam' => 2.0],
        ['hari' => 'Jum', 'jam' => 1.0],
        ['hari' => 'Sab', 'jam' => 4.0],
        ['hari' => 'Min', 'jam' => 0.5],
    ];
}

/** Notifikasi navbar */
function data_notifikasi(): array
{
    return [
        ['id' => 1, 'judul' => 'Deadline hari ini: Laporan PBW #6', 'detail' => 'Pemrograman Web — pukul 23:59', 'ikon' => 'fa-clock', 'waktu' => date('Y-m-d H:i:s', strtotime('-2 hours')), 'dibaca' => false],
        ['id' => 2, 'judul' => 'Materi baru di Teori Bahasa & Automata', 'detail' => 'Latihan CFG, CNF & Pushdown Automata', 'ikon' => 'fa-folder-open', 'waktu' => date('Y-m-d H:i:s', strtotime('-5 hours')), 'dibaca' => false],
        ['id' => 3, 'judul' => 'Nilai kuis Teori Bahasa sudah keluar', 'detail' => 'Skor kamu: 78 dari 100', 'ikon' => 'fa-star', 'waktu' => date('Y-m-d H:i:s', strtotime('-1 day')), 'dibaca' => false],
        ['id' => 4, 'judul' => 'Dr. Budi menilai tugas K-NN kamu', 'detail' => 'Penilaian: A — komentar tersedia', 'ikon' => 'fa-check', 'waktu' => date('Y-m-d H:i:s', strtotime('-2 day')), 'dibaca' => true],
        ['id' => 5, 'judul' => 'Streak belajar 12 hari', 'detail' => 'Pertahankan konsistensimu', 'ikon' => 'fa-fire', 'waktu' => date('Y-m-d H:i:s', strtotime('-3 day')), 'dibaca' => true],
    ];
}

/** Data awal CV Builder */
function data_cv(): array
{
    return [
        'nama'     => 'Sarah Amelia',
        'jabatan'  => 'Mahasiswa Informatika — Fokus Web Development',
        'email'    => 'sarah.amelia@student.unnus.ac.id',
        'telp'     => '+62 812-3456-7890',
        'alamat'   => 'Yogyakarta, DI Yogyakarta',
        'linkedin' => 'linkedin.com/in/sarahamelia',
        'github'   => 'github.com/sarahamelia',
        'tentang'  => 'Mahasiswa Informatika semester 5 dengan minat kuat pada pengembangan web. Terbiasa bekerja dalam tim, menjalankan asistensi laboratorium pemrograman, dan sedang membangun portofolio di bidang front-end development.',
        'pendidikan' => [
            ['jenjang' => 'S1 Teknik Informatika', 'institusi' => 'Universitas Nusantara', 'tahun' => '2024 — Sekarang', 'detail' => 'IPK 3,72 · Asisten Lab. Pemrograman Web'],
            ['jenjang' => 'SMA — Jurusan IPA', 'institusi' => 'SMA Negeri 3 Yogyakarta', 'tahun' => '2021 — 2024', 'detail' => 'Lulus dengan nilai akhir 88,5'],
        ],
        'keahlian' => [
            ['nama' => 'HTML & CSS', 'level' => 'Mahir'],
            ['nama' => 'JavaScript', 'level' => 'Menengah'],
            ['nama' => 'PHP & MySQL', 'level' => 'Menengah'],
            ['nama' => 'Figma', 'level' => 'Mahir'],
            ['nama' => 'Git & GitHub', 'level' => 'Menengah'],
        ],
        'pengalaman' => [
            ['posisi' => 'Asisten Lab. Pemrograman Web', 'tempat' => 'Universitas Nusantara', 'tahun' => '2026 — Sekarang', 'detail' => 'Mendampingi 2 kelas praktikum, menyusun modul latihan, dan menilai tugas mahasiswa.'],
            ['posisi' => 'Staff Divisi IT', 'tempat' => 'HIMA Informatika', 'tahun' => '2025 — 2026', 'detail' => 'Mengelola website himpunan dan dokumentasi acara.'],
            ['posisi' => 'Panitia IT Fest 2026', 'tempat' => 'Fakultas Teknologi Informasi', 'tahun' => '2026', 'detail' => 'Membangun sistem pendaftaran peserta berbasis web.'],
        ],
        'prestasi' => [
            ['judul' => 'Juara 2 Lomba UI/UX Design — IT Fest 2026', 'tahun' => '2026'],
            ['judul' => 'Sertifikasi "Belajar Dasar Web"', 'tahun' => '2025'],
            ['judul' => 'Beasiswa Prestasi Akademik', 'tahun' => '2025'],
        ],
    ];
}

/** Kutipan motivasi untuk dashboard */
function data_kutipan(): array
{
    $daftar = [
        ['teks' => 'Disiplin adalah jembatan antara tujuan dan pencapaian.', 'oleh' => 'Jim Rohn'],
        ['teks' => 'Apa yang kamu tanam hari ini, kamu panen di kemudian hari.', 'oleh' => 'Pepatah'],
        ['teks' => 'Konsistensi kecil setiap hari mengalahkan usaha besar sesekali.', 'oleh' => 'Anonymous'],
        ['teks' => 'Belajar tanpa berpikir itu sia-sia; berpikir tanpa belajar itu berbahaya.', 'oleh' => 'Konfusius'],
        ['teks' => 'Waktu yang kamu investasi hari ini menentukan hasil di masa depan.', 'oleh' => 'Anonymous'],
    ];
    return $daftar[array_rand($daftar)];
}

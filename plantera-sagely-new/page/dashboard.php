<?php
/**
 * PLANtera SAGELY — Dashboard
 * Akun pengguna mengambil data dari MySQL berdasarkan session id_user.
 * Mode demo tetap menggunakan data_dummy.php.
 */

require_once __DIR__ . '/../function/app_context.php';

// --- Simpan IPK manual (diisi sendiri oleh pengguna) ---
$ipkPesan = $_SESSION['ipk_pesan'] ?? null;
unset($_SESSION['ipk_pesan']);
if (empty($_SESSION['csrf_ipk'])) {
    $_SESSION['csrf_ipk'] = bin2hex(random_bytes(16));
}
if (!$modeDemo && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_ipk') {
    $token = (string) ($_POST['csrf'] ?? '');
    $input = trim((string) ($_POST['ipk'] ?? ''));
    $input = str_replace(',', '.', $input);

    if (!hash_equals($_SESSION['csrf_ipk'], $token)) {
        $_SESSION['ipk_pesan'] = 'Permintaan tidak valid, coba lagi.';
    } elseif ($input === '') {
        // Kosong = hapus IPK.
        $stmt = mysqli_prepare($conn, 'UPDATE users SET ipk = NULL WHERE id_user = ?');
        mysqli_stmt_bind_param($stmt, 'i', $idUser);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['ipk_pesan'] = 'IPK dihapus.';
    } elseif (!is_numeric($input) || (float) $input < 0 || (float) $input > 4) {
        $_SESSION['ipk_pesan'] = 'IPK harus berupa angka 0 sampai 4.';
    } else {
        $ipkBaru = round((float) $input, 2);
        $stmt = mysqli_prepare($conn, 'UPDATE users SET ipk = ? WHERE id_user = ?');
        mysqli_stmt_bind_param($stmt, 'di', $ipkBaru, $idUser);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $_SESSION['ipk_pesan'] = 'IPK tersimpan.';
    }
    header('Location: ' . base_url('page/dashboard.php'));
    exit;
}

$page_title    = 'Dashboard';
$page_subtitle = 'Ringkasan aktivitas akademik kamu';
$active_page   = 'dashboard';
$extra_css     = ['dashboard.css'];

$warnaMatkul = [
    '#78927D', '#C49A54', '#B87968', '#7D8FA8',
    '#9B86A8', '#6F9C9A', '#B28B62', '#87966B'
];

$hariIni     = HARI_INDO[(int) date('N')];
$jamSekarang = (int) date('G') + ((int) date('i')) / 60;

function kumpulkan_jadwal_hari(string $hari, array $matkul): array
{
    $hasil = [];
    foreach ($matkul as $mk) {
        foreach (($mk['jadwal'] ?? []) as $j) {
            if (($j['hari'] ?? '') === $hari) {
                $j['mk'] = $mk;
                $hasil[] = $j;
            }
        }
    }

    usort($hasil, fn($a, $b) => strcmp($a['mulai'], $b['mulai']));
    return $hasil;
}

if ($modeDemo) {
    // MODE DEMO: pertahankan sumber data dummy yang sudah ada.
    require_once __DIR__ . '/../function/data_dummy.php';

    $user     = data_user();
    // Nama ini hanya untuk tampilan demo; identitas akun database tetap dihapus.
    $_SESSION['nama'] = $user['nama'];
    $semAktif = data_semester_aktif();
    $matkul   = data_matkul($semAktif['id']);
    $tugas    = data_tugas();
    $kutipan  = data_kutipan();

    $tugasAktif = array_values(array_filter($tugas, fn($t) => $t['status'] === 'aktif'));
    $tugasSelesai = array_values(array_filter($tugas, fn($t) => $t['status'] === 'selesai'));
    $tugasTerlambat = array_values(array_filter($tugas, fn($t) => $t['status'] === 'terlambat'));
    $totalSks = array_sum(array_column($matkul, 'sks'));

    $tugasUrut = $tugasAktif;
    usort($tugasUrut, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));
    $deadlineTerdekat = array_slice($tugasUrut, 0, 4);

    $jadwalHariIni = kumpulkan_jadwal_hari($hariIni, $matkul);
    $judulJadwal = 'Jadwal Hari Ini · ' . $hariIni;

    if (!$jadwalHariIni) {
        $urutanHari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $n = (int) date('N');
        for ($i = 1; $i <= 7; $i++) {
            $kandidat = $urutanHari[(($n - 1 + $i) % 7) + 1];
            $jadwalBerikutnya = kumpulkan_jadwal_hari($kandidat, $matkul);
            if ($jadwalBerikutnya) {
                $jadwalHariIni = $jadwalBerikutnya;
                $judulJadwal = 'Jadwal ' . $kandidat . ' (hari ini libur)';
                break;
            }
        }
    }

    $statMinggu = data_statistik_mingguan();
    $totalJam = array_sum(array_column($statMinggu, 'jam'));
    $daftarJam = array_column($statMinggu, 'jam');
    $maxJam = $daftarJam ? max($daftarJam) : 0;
    $idxHariIni = (int) date('N');
    $petaHariDemo = ['Sen' => 'Senin', 'Sel' => 'Selasa', 'Rab' => 'Rabu',
        'Kam' => 'Kamis', 'Jum' => 'Jumat', 'Sab' => 'Sabtu', 'Min' => 'Minggu'];
    $hariTerproduktif = array_reduce(
        $statMinggu,
        fn($a, $b) => $b['jam'] > $a['jam']
            ? ['hari' => ($petaHariDemo[$b['hari']] ?? $b['hari']), 'jam' => $b['jam']]
            : $a,
        ['hari' => '—', 'jam' => 0]
    );
    $goals = array_slice(data_goals(), 0, 3);
    $ipkTampilan = isset($user['ipk']) ? number_format((float) $user['ipk'], 2) : '—';
    $ipkNilai = $user['ipk'] ?? null;
    $streak = 12; // Nilai demo mengikuti data contoh.
    $deadlineMingguIni = array_filter($tugasAktif, function ($t) {
        $tanggal = date('Y-m-d', strtotime($t['deadline']));
        return $tanggal >= date('Y-m-d', strtotime('monday this week'))
            && $tanggal <= date('Y-m-d', strtotime('sunday this week'));
    });
    $progresSemester = 75; // Nilai contoh khusus mode demo.
} else {
    // MODE PENGGUNA: seluruh data diambil dari database, tidak memakai data dummy.
    $matkul = [];
    $tugas = [];
    $goals = [];
    $statMinggu = [];
    $tanggalBelajar = [];
    $totalMenit = 0;

    if ($semAktif) {
        $idSemester = (int) $semAktif['id_semester'];

        $stmt = mysqli_prepare(
            $conn,
            "SELECT c.id_course, c.nama_mata_kuliah, c.sks, c.dosen,
                    cs.hari, cs.jam_mulai, cs.jam_selesai,
                    r.nama_ruangan, r.gedung
             FROM courses c
             INNER JOIN semesters s ON s.id_semester = c.id_semester
             LEFT JOIN courses_schedules cs ON cs.id_course = c.id_course
             LEFT JOIN rooms r ON r.id_room = cs.id_room
             WHERE c.id_semester = ? AND s.id_user = ?
             ORDER BY c.nama_mata_kuliah, FIELD(cs.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), cs.jam_mulai"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ii', $idSemester, $idUser);
            mysqli_stmt_execute($stmt);
            $resultCourses = mysqli_stmt_get_result($stmt);

            while ($row = mysqli_fetch_assoc($resultCourses)) {
                $idCourse = (int) $row['id_course'];
                if (!isset($matkul[$idCourse])) {
                    $matkul[$idCourse] = [
                        'id' => $idCourse,
                        'nama' => $row['nama_mata_kuliah'],
                        'kode' => 'MK-' . $idCourse,
                        'sks' => (int) $row['sks'],
                        'dosen' => $row['dosen'] ?: 'Dosen belum diisi',
                        'warna' => $warnaMatkul[count($matkul) % count($warnaMatkul)],
                        'jadwal' => []
                    ];
                }

                if ($row['hari'] !== null) {
                    $matkul[$idCourse]['jadwal'][] = [
                        'hari' => $row['hari'],
                        'mulai' => $row['jam_mulai'],
                        'selesai' => $row['jam_selesai'],
                        'tipe' => 'Kuliah',
                        'ruang' => trim(($row['nama_ruangan'] ?? 'Ruang belum diisi') .
                            (!empty($row['gedung']) ? ' · ' . $row['gedung'] : ''))
                    ];
                }
            }
            mysqli_stmt_close($stmt);
            $matkul = array_values($matkul);
        }

        $stmt = mysqli_prepare(
            $conn,
            "SELECT a.id_assignment, a.id_course, a.judul, a.deadline, a.status,
                    c.nama_mata_kuliah, c.sks
             FROM assignments a
             INNER JOIN courses c ON c.id_course = a.id_course
             INNER JOIN semesters s ON s.id_semester = c.id_semester
             WHERE s.id_user = ? AND s.id_semester = ?
             ORDER BY a.deadline ASC"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ii', $idUser, $idSemester);
            mysqli_stmt_execute($stmt);
            $resultAssignments = mysqli_stmt_get_result($stmt);

            while ($row = mysqli_fetch_assoc($resultAssignments)) {
                $status = $row['status'];
                if ($status !== 'selesai' && strtotime($row['deadline']) < time()) {
                    $statusDashboard = 'terlambat';
                } elseif ($status === 'selesai') {
                    $statusDashboard = 'selesai';
                } else {
                    $statusDashboard = 'aktif';
                }

                $tugas[] = [
                    'id' => (int) $row['id_assignment'],
                    'matkul_id' => (int) $row['id_course'],
                    'judul' => $row['judul'],
                    'deadline' => $row['deadline'],
                    'status' => $statusDashboard,
                    'status_db' => $status,
                    'kode_matkul' => 'MK-' . (int) $row['id_course'],
                    'nama_matkul' => $row['nama_mata_kuliah']
                ];
            }
            mysqli_stmt_close($stmt);
        }
    }

    $tugasAktif = array_values(array_filter($tugas, fn($t) => $t['status'] === 'aktif'));
    $tugasSelesai = array_values(array_filter($tugas, fn($t) => $t['status'] === 'selesai'));
    $tugasTerlambat = array_values(array_filter($tugas, fn($t) => $t['status'] === 'terlambat'));
    $totalSks = array_sum(array_column($matkul, 'sks'));

    $tugasUrut = $tugasAktif;
    usort($tugasUrut, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));
    $deadlineTerdekat = array_slice($tugasUrut, 0, 4);

    $jadwalHariIni = kumpulkan_jadwal_hari($hariIni, $matkul);
    $judulJadwal = 'Jadwal Hari Ini · ' . $hariIni;

    if (!$jadwalHariIni && $matkul) {
        $urutanHari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        $n = (int) date('N');
        for ($i = 1; $i <= 7; $i++) {
            $kandidat = $urutanHari[(($n - 1 + $i) % 7) + 1];
            $jadwalBerikutnya = kumpulkan_jadwal_hari($kandidat, $matkul);
            if ($jadwalBerikutnya) {
                $jadwalHariIni = $jadwalBerikutnya;
                $judulJadwal = 'Jadwal ' . $kandidat . ' (hari ini libur)';
                break;
            }
        }
    }

    // Goals dan sesi belajar hanya milik pengguna yang sedang login.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_goal, target, deadline, status
         FROM study_goals
         WHERE id_user = ?
         ORDER BY CASE status WHEN 'berjalan' THEN 0 WHEN 'tercapai' THEN 1 ELSE 2 END,
                  deadline IS NULL, deadline ASC
         LIMIT 3"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $idUser);
        mysqli_stmt_execute($stmt);
        $resultGoals = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($resultGoals)) {
            $goals[] = [
                'id' => (int) $row['id_goal'],
                'judul' => $row['target'],
                'progres' => $row['status'] === 'tercapai' ? 100 : 0,
                'status' => $row['status'],
                'deadline' => $row['deadline']
            ];
        }
        mysqli_stmt_close($stmt);
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT ss.tanggal, SUM(ss.durasi) AS total_durasi
         FROM study_sessions ss
         INNER JOIN study_goals g ON g.id_goal = ss.id_goal
         WHERE g.id_user = ?
           AND ss.tanggal BETWEEN DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
                              AND DATE_ADD(DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY), INTERVAL 6 DAY)
         GROUP BY ss.tanggal"
    );
    $jamPerHari = array_fill(1, 7, 0.0);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $idUser);
        mysqli_stmt_execute($stmt);
        $resultSessions = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($resultSessions)) {
            $nomorHari = (int) date('N', strtotime($row['tanggal']));
            // Kolom durasi diasumsikan menyimpan menit.
            $jamPerHari[$nomorHari] = ((int) $row['total_durasi']) / 60;
        }
        mysqli_stmt_close($stmt);
    }

    $statMinggu = [];
    $namaHari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    foreach ($namaHari as $nomor => $nama) {
        $statMinggu[] = ['hari' => $nama, 'jam' => $jamPerHari[$nomor]];
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT DISTINCT ss.tanggal
         FROM study_sessions ss
         INNER JOIN study_goals g ON g.id_goal = ss.id_goal
         WHERE g.id_user = ? AND ss.tanggal <= CURDATE()
         ORDER BY ss.tanggal DESC"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $idUser);
        mysqli_stmt_execute($stmt);
        $resultDates = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($resultDates)) {
            $tanggalBelajar[] = $row['tanggal'];
        }
        mysqli_stmt_close($stmt);
    }

    $totalJam = array_sum(array_column($statMinggu, 'jam'));
    $daftarJam = array_column($statMinggu, 'jam');
    $maxJam = $daftarJam ? max($daftarJam) : 0;
    $idxHariIni = (int) date('N');
    $hariTerproduktif = array_reduce(
        $statMinggu,
        fn($a, $b) => $b['jam'] > $a['jam'] ? $b : $a,
        ['hari' => '—', 'jam' => 0]
    );
    $streak = hitung_streak($tanggalBelajar);

    $deadlineMingguIni = array_filter($tugasAktif, function ($t) {
        $tanggal = date('Y-m-d', strtotime($t['deadline']));
        return $tanggal >= date('Y-m-d', strtotime('monday this week'))
            && $tanggal <= date('Y-m-d', strtotime('sunday this week'));
    });

    // Progres semester = tugas selesai / seluruh tugas pada semester aktif milik
    // pengguna yang login ($tugas sudah difilter id_user + id_semester di atas).
    // Jika belum ada tugas, nilainya null agar tampil "Belum ada data".
    $progresSemester = null;
    $totalTugasSemester = count($tugas);
    if ($totalTugasSemester > 0) {
        $progresSemester = (int) round(count($tugasSelesai) / $totalTugasSemester * 100);
    }

    // IPK diisi manual oleh pengguna (kolom users.ipk, boleh NULL).
    $ipkNilai = null;
    $stmt = mysqli_prepare($conn, 'SELECT ipk FROM users WHERE id_user = ?');
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $idUser);
        mysqli_stmt_execute($stmt);
        $rowIpk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        $ipkNilai = $rowIpk['ipk'] ?? null;
        mysqli_stmt_close($stmt);
    }
    $ipkTampilan = $ipkNilai !== null ? number_format((float) $ipkNilai, 2) : '—';
    $kutipan = [
        'teks' => 'Langkah kecil yang konsisten akan membawamu lebih dekat pada tujuan.',
        'oleh' => 'Plantera Sagely'
    ];
}

$jumlahKelas = count($jadwalHariIni);
?>

<?php require ROOT_PATH . '/layouts/sidebar.php'; ?>
<?php require ROOT_PATH . '/layouts/navbar.php'; ?>

<div class="page-content">

    <section class="dash-hero mb-3">
        <div class="hero-teks">
            <span class="badge"><i class="fa-regular fa-calendar"></i> <?= e(tanggal_indo(date('Y-m-d'), true)) ?></span>
            <h2><?= e(sapaan()) ?>, <em><?= e(explode(' ', trim($user['nama']))[0] ?? 'Mahasiswa') ?></em></h2>
            <p>
                <?php if ($modeDemo && !empty($semAktif)): ?>
                    <?= e($semAktif['nama']) ?>
                    · <?= e($semAktif['periode']) ?> <?= e($semAktif['tahun']) ?>
                <?php elseif (!empty($semAktif)): ?>
                    Semester <?= e($semAktif['semester_ke'] ?? '-') ?>
                    · <?= e($semAktif['tahun_ajaran'] ?? '-') ?>
                <?php else: ?>
                    Belum ada semester aktif
                <?php endif; ?>
            </p>
            <div class="hero-aksi">
                <a href="<?= base_url('page/sessions.php') ?>" class="btn btn-putih"><i class="fa-solid fa-play"></i> Mulai sesi belajar</a>
                <a href="<?= base_url('page/tugas.php') ?>" class="btn btn-garis"><i class="fa-solid fa-list-check"></i> Lihat semua tugas</a>
            </div>
        </div>
        <?php
            $adaProgres = $progresSemester !== null;
            $persenRing = $adaProgres ? max(0, min(100, (int) $progresSemester)) : 0;
        ?>
        <div class="hero-ring"
             style="background: conic-gradient(#c9a96a 0 <?= $persenRing ?>%, rgba(255,255,255,.12) <?= $persenRing ?>% 100%);"
             role="img"
             aria-label="<?= $adaProgres ? 'Progres semester ' . $persenRing . ' persen' : 'Progres semester belum ada data' ?>">
            <div class="ring-inner">
                <?php if ($adaProgres): ?>
                    <b><?= $persenRing ?>%</b>
                    <span>Progres<br>semester</span>
                <?php else: ?>
                    <b>&mdash;</b>
                    <span>Belum ada<br>data</span>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="grid grid-4 mb-3">
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--sage-100); color: var(--sage-700);"><i class="fa-solid fa-graduation-cap"></i></span>
            <div>
                <div class="s-nilai"><?= e($ipkTampilan) ?></div>
                <div class="s-label">IPK</div>
                <?php if ($modeDemo): ?>
                    <span class="s-trend netral"><i class="fa-solid fa-circle-info"></i> Data demo</span>
                <?php else: ?>
                    <button type="button" id="btnIpk" class="s-trend netral" style="border:0;cursor:pointer;font:inherit;">
                        <i class="fa-solid fa-pen"></i> <?= $ipkNilai === null ? 'Isi IPK' : 'Ubah IPK' ?>
                    </button>
                    <form method="post" id="formIpk" style="display:none;margin-top:8px;gap:6px;align-items:center;">
                        <input type="hidden" name="aksi" value="simpan_ipk">
                        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf_ipk']) ?>">
                        <input type="text" name="ipk" inputmode="decimal" placeholder="0.00 - 4.00"
                               value="<?= $ipkNilai !== null ? e(number_format((float) $ipkNilai, 2)) : '' ?>"
                               style="width:104px;padding:6px 12px;border:1px solid rgba(0,0,0,.15);border-radius:999px;font:inherit;">
                        <button type="submit" class="btn" style="padding:6px 14px;">Simpan</button>
                    </form>
                    <?php if ($ipkPesan): ?>
                        <div style="margin-top:6px;font-size:12px;color:var(--muted);"><?= e($ipkPesan) ?></div>
                    <?php endif; ?>
                    <script>
                        document.getElementById('btnIpk').addEventListener('click', function () {
                            var f = document.getElementById('formIpk');
                            f.style.display = (f.style.display === 'none') ? 'flex' : 'none';
                            if (f.style.display === 'flex') f.elements['ipk'].focus();
                        });
                    </script>
                <?php endif; ?>
            </div>
        </div>
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-book-open"></i></span>
            <div>
                <div class="s-nilai"><?= (int) $totalSks ?> <small style="font-size:14px;color:var(--muted);font-weight:600;">SKS</small></div>
                <div class="s-label"><?= count($matkul) ?> mata kuliah</div>
                <span class="s-trend netral"><i class="fa-solid fa-circle-info"></i> Semester terpilih</span>
            </div>
        </div>
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-list-check"></i></span>
            <div>
                <div class="s-nilai"><?= count($tugasAktif) ?></div>
                <div class="s-label">Tugas belum selesai</div>
                <span class="s-trend <?= count($deadlineMingguIni) ? 'down' : 'netral' ?>"><i class="fa-solid fa-clock"></i> <?= count($deadlineMingguIni) ?> deadline minggu ini</span>
            </div>
        </div>
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--amber-soft); color: var(--amber);"><i class="fa-solid fa-fire"></i></span>
            <div>
                <div class="s-nilai"><?= (int) $streak ?> <small style="font-size:14px;color:var(--muted);font-weight:600;">hari</small></div>
                <div class="s-label">Streak belajar</div>
                <span class="s-trend <?= $streak > 0 ? 'up' : 'netral' ?>"><i class="fa-solid fa-award"></i> <?= $streak > 0 ? 'Terus pertahankan!' : 'Mulai catat sesi belajar' ?></span>
            </div>
        </div>
    </section>

    <div class="dash-grid">
        <div class="dash-kolom">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Fokus Minggu Ini</h3>
                        <p class="sub">Total jam belajar tercatat per hari</p>
                    </div>
                    <div class="right"><span class="badge badge-sage"><i class="fa-solid fa-stopwatch"></i> <?= number_format($totalJam, 1, ',', '.') ?> jam</span></div>
                </div>
                <div class="bar-chart">
                    <?php foreach ($statMinggu as $i => $s): ?>
                        <?php $tinggiBar = $maxJam > 0 ? max(4, round($s['jam'] / $maxJam * 100)) : 4; ?>
                        <div class="bar-col <?= $s['hari'] === $hariTerproduktif['hari'] && $s['jam'] > 0 ? 'tertinggi' : '' ?> <?= $i + 1 === $idxHariIni ? 'hari-ini' : '' ?>">
                            <span class="bar-nilai"><?= number_format($s['jam'], 1, ',', '.') ?></span>
                            <div class="bar" style="height: <?= $tinggiBar ?>%" title="<?= e($s['hari']) ?>: <?= number_format($s['jam'], 1) ?> jam"></div>
                            <span class="bar-label"><?= e($s['hari']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="chart-foot">
                    <div class="cf-item"><b><?= number_format($totalJam, 1, ',', '.') ?> jam</b><span>Total minggu ini</span></div>
                    <div class="cf-item"><b><?= number_format($totalJam / 7, 1, ',', '.') ?> jam</b><span>Rata-rata per hari</span></div>
                    <div class="cf-item"><b><?= $hariTerproduktif['jam'] > 0 ? e($hariTerproduktif['hari']) . ' · ' . number_format($hariTerproduktif['jam'], 1, ',', '.') . ' jam' : '—' ?></b><span>Hari paling produktif</span></div>
                </div>
            </section>

            <section class="card">
                <div class="card-head">
                    <div>
                        <h3><?= e($judulJadwal) ?></h3>
                        <p class="sub"><?= count($jadwalHariIni) ?> sesi kelas pada jadwal yang ditampilkan</p>
                    </div>
                    <div class="right"><a href="<?= base_url('page/jadwal.php') ?>" class="link-arrow">Jadwal penuh <i class="fa-solid fa-arrow-right"></i></a></div>
                </div>
                <?php if (!$jadwalHariIni): ?>
                    <div class="empty">
                        <div class="e-ico"><i class="fa-solid fa-calendar-plus"></i></div>
                        <h4>Belum ada jadwal kuliah</h4>
                        <p>Tambahkan mata kuliah dan atur jadwalnya agar aktivitas akademikmu muncul di sini.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($jadwalHariIni as $j): ?>
                        <?php
                            $mulai = jam_ke_desimal($j['mulai']);
                            $selesai = jam_ke_desimal($j['selesai']);
                            $tampilkanHariIni = str_contains($judulJadwal, 'Hari Ini');
                            $status = !$tampilkanHariIni ? null : ($jamSekarang < $mulai ? 'akan' : ($jamSekarang <= $selesai ? 'berlangsung' : 'selesai'));
                        ?>
                        <div class="today-row <?= $status === 'berlangsung' ? 'berlangsung' : '' ?>">
                            <span class="today-jam"><?= e(substr($j['mulai'], 0, 5)) ?><br><?= e(substr($j['selesai'], 0, 5)) ?></span>
                            <span class="deadline-garis" style="background: <?= e($j['mk']['warna']) ?>;"></span>
                            <div class="today-info">
                                <b><?= e($j['mk']['nama']) ?></b>
                                <span><?= e($j['tipe']) ?> · <?= e($j['ruang']) ?> · <?= e($j['mk']['dosen']) ?></span>
                            </div>
                            <?php if ($status === 'berlangsung'): ?>
                                <span class="badge badge-dark"><i class="fa-solid fa-circle-play"></i> Berlangsung</span>
                            <?php elseif ($status === 'selesai'): ?>
                                <span class="badge badge-cream"><i class="fa-solid fa-check"></i> Selesai</span>
                            <?php elseif ($status === 'akan'): ?>
                                <span class="badge badge-amber">Akan datang</span>
                            <?php else: ?>
                                <span class="badge badge-outline"><?= e($j['hari']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

        <div class="dash-kolom">
            <section class="card">
                <div class="card-head">
                    <div><h3>Deadline Terdekat</h3><p class="sub">Jangan sampai terlewat</p></div>
                    <div class="right"><a href="<?= base_url('page/tugas.php') ?>" class="link-arrow">Semua <i class="fa-solid fa-arrow-right"></i></a></div>
                </div>
                <?php if (!$deadlineTerdekat): ?>
                    <div class="empty">
                        <div class="e-ico"><i class="fa-solid fa-circle-check"></i></div>
                        <h4>Belum ada tugas aktif</h4>
                        <p>Tugas yang kamu tambahkan akan muncul di bagian ini.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($deadlineTerdekat as $t): ?>
                        <?php
                            if ($modeDemo) {
                                $mk = data_matkul_by_id($t['matkul_id']);
                                $warna = $mk['warna'];
                                $kodeMk = $mk['kode'];
                                $namaMk = $mk['nama'];
                            } else {
                                $mk = null;
                                foreach ($matkul as $itemMk) {
                                    if ($itemMk['id'] === $t['matkul_id']) { $mk = $itemMk; break; }
                                }
                                $warna = $mk['warna'] ?? '#78927D';
                                $kodeMk = $t['kode_matkul'];
                                $namaMk = $t['nama_matkul'];
                            }
                            $dl = label_deadline($t['deadline']);
                        ?>
                        <div class="deadline-row">
                            <span class="deadline-garis" style="background: <?= e($warna) ?>;"></span>
                            <div class="deadline-info">
                                <b class="clamp-2"><?= e($t['judul']) ?></b>
                                <span class="d-mk"><?= e($kodeMk) ?> · <?= e($namaMk) ?></span>
                                <span class="d-tenggat"><i class="fa-regular fa-clock"></i> <?= e(tanggal_indo(date('Y-m-d', strtotime($t['deadline'])))) ?> · <?= e(date('H:i', strtotime($t['deadline']))) ?></span>
                            </div>
                            <span class="badge dl-<?= e($dl['kelas']) ?>"><?= e($dl['label']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <section class="card">
                <div class="card-head">
                    <div><h3>Target & Goals</h3><p class="sub">Progres target belajar</p></div>
                    <div class="right"><a href="<?= base_url('page/goals.php') ?>" class="link-arrow">Detail <i class="fa-solid fa-arrow-right"></i></a></div>
                </div>
                <?php if (!$goals): ?>
                    <div class="empty">
                        <div class="e-ico"><i class="fa-solid fa-bullseye"></i></div>
                        <h4>Belum ada target belajar</h4>
                        <p>Buat target pertamamu agar perjalanan belajarmu lebih terarah.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($goals as $g): ?>
                        <div class="target-item">
                            <div class="t-head">
                                <b><?= e($g['judul']) ?></b>
                                <span class="t-persen"><?= (int) $g['progres'] ?>%</span>
                            </div>
                            <div class="progress"><div class="progress-bar" style="width: <?= max(0, min(100, (int) $g['progres'])) ?>%"></div></div>
                            <?php if (!$modeDemo && $g['status'] !== 'tercapai'): ?>
                                <small class="sub"><?= $g['status'] === 'dibatalkan' ? 'Target dibatalkan' : 'Sedang berjalan' ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>
    </div>

    <section class="quote-banner mt-3">
        <span class="q-iko"><i class="fa-solid fa-quote-left"></i></span>
        <div>
            <blockquote>“<?= e($kutipan['teks']) ?>”</blockquote>
            <cite>— <?= e($kutipan['oleh']) ?> · Sumber motivasi hari ini</cite>
        </div>
    </section>
</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>

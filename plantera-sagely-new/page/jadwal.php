<?php
/**
 * page/jadwal.php — jadwal kuliah mingguan (timetable)
 */
require_once __DIR__ . '/../function/app_context.php';

$palette   = warna_matkul_palette();
$flashMsg  = '';
$flashType = 'success';

if ($modeDemo) {
    $semAktif = data_semester_aktif();
    $matkul   = data_matkul($semAktif['id']);
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah_jadwal') {
            $idCourse    = (int) ($_POST['id_course'] ?? 0);
            $hari        = trim($_POST['hari'] ?? '');
            $jamMulai    = trim($_POST['jam_mulai'] ?? '');
            $jamSelesai  = trim($_POST['jam_selesai'] ?? '');
            $namaRuangan = trim($_POST['nama_ruangan'] ?? '');
            $gedung      = trim($_POST['gedung'] ?? '');

            $hariValid = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

            // Pastikan mata kuliah milik user login
            $cek = mysqli_prepare(
                $conn,
                "SELECT c.id_course
                 FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE c.id_course = ? AND s.id_user = ?
                 LIMIT 1"
            );
            $validCourse = false;
            if ($cek) {
                mysqli_stmt_bind_param($cek, 'ii', $idCourse, $idUser);
                mysqli_stmt_execute($cek);
                mysqli_stmt_store_result($cek);
                $validCourse = mysqli_stmt_num_rows($cek) > 0;
                mysqli_stmt_close($cek);
            }

            if (!$validCourse) {
                $flashMsg  = 'Mata kuliah tidak valid.';
                $flashType = 'warning';
            } elseif (!in_array($hari, $hariValid, true) || $jamMulai === '' || $jamSelesai === '' || $jamSelesai <= $jamMulai) {
                $flashMsg  = 'Hari dan rentang jam kuliah harus valid.';
                $flashType = 'warning';
            } else {
                $idRoom = null;
                if ($namaRuangan !== '') {
                    $cekRoom = mysqli_prepare(
                        $conn,
                        "SELECT id_room FROM rooms WHERE nama_ruangan = ? AND COALESCE(gedung, '') = ? LIMIT 1"
                    );
                    if ($cekRoom) {
                        mysqli_stmt_bind_param($cekRoom, 'ss', $namaRuangan, $gedung);
                        mysqli_stmt_execute($cekRoom);
                        $resRoom = mysqli_stmt_get_result($cekRoom);
                        $rowRoom = mysqli_fetch_assoc($resRoom);
                        mysqli_stmt_close($cekRoom);
                        if ($rowRoom) {
                            $idRoom = (int) $rowRoom['id_room'];
                        }
                    }
                    if ($idRoom === null) {
                        $gedungVal = $gedung !== '' ? $gedung : null;
                        $insRoom = mysqli_prepare($conn, "INSERT INTO rooms (nama_ruangan, gedung) VALUES (?, ?)");
                        if ($insRoom) {
                            mysqli_stmt_bind_param($insRoom, 'ss', $namaRuangan, $gedungVal);
                            if (mysqli_stmt_execute($insRoom)) {
                                $idRoom = mysqli_insert_id($conn);
                            }
                            mysqli_stmt_close($insRoom);
                        }
                    }
                }

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO courses_schedules (id_course, id_room, hari, jam_mulai, jam_selesai)
                     VALUES (?, ?, ?, ?, ?)"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'iisss', $idCourse, $idRoom, $hari, $jamMulai, $jamSelesai);
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: ' . base_url('page/jadwal.php?msg=ok'));
                        exit;
                    }
                    mysqli_stmt_close($stmt);
                }
                $flashMsg  = 'Gagal menyimpan jadwal kuliah.';
                $flashType = 'warning';
            }
        } elseif ($aksi === 'hapus_jadwal') {
            $idSched = (int) ($_POST['id_schedule'] ?? 0);
            $stmt = mysqli_prepare(
                $conn,
                "DELETE cs FROM courses_schedules cs
                 INNER JOIN courses c ON c.id_course = cs.id_course
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE cs.id_schedule = ? AND s.id_user = ?"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $idSched, $idUser);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header('Location: ' . base_url('page/jadwal.php?msg=del'));
                exit;
            }
        }
    }

    if (isset($_GET['msg'])) {
        $flashMsg = $_GET['msg'] === 'ok' ? 'Jadwal kuliah berhasil ditambahkan.' : ($_GET['msg'] === 'del' ? 'Jadwal berhasil dihapus.' : '');
    }

    $matkul = [];
    if ($semAktif) {
        $idSem = (int) $semAktif['id_semester'];
        $stmt = mysqli_prepare(
            $conn,
            "SELECT c.id_course, c.nama_mata_kuliah, c.sks, c.dosen,
                    cs.id_schedule, cs.hari, cs.jam_mulai, cs.jam_selesai,
                    r.nama_ruangan, r.gedung
             FROM courses c
             INNER JOIN semesters s ON s.id_semester = c.id_semester
             LEFT JOIN courses_schedules cs ON cs.id_course = c.id_course
             LEFT JOIN rooms r ON r.id_room = cs.id_room
             WHERE c.id_semester = ? AND s.id_user = ?
             ORDER BY c.id_course ASC, FIELD(cs.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), cs.jam_mulai ASC"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ii', $idSem, $idUser);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $idx = 0;
            while ($row = mysqli_fetch_assoc($res)) {
                $cid = (int) $row['id_course'];
                if (!isset($matkul[$cid])) {
                    $pal = $palette[$idx % count($palette)];
                    $idx++;
                    $matkul[$cid] = [
                        'id'         => $cid,
                        'kode'       => 'MK-' . $cid,
                        'nama'       => $row['nama_mata_kuliah'],
                        'sks'        => (int) $row['sks'],
                        'dosen'      => $row['dosen'] ?: 'Dosen belum diisi',
                        'warna'      => $pal['warna'],
                        'warna_soft' => $pal['warna_soft'],
                        'jadwal'     => [],
                    ];
                }
                if ($row['hari'] !== null) {
                    $matkul[$cid]['jadwal'][] = [
                        'id_schedule' => (int) $row['id_schedule'],
                        'hari'        => $row['hari'],
                        'mulai'       => $row['jam_mulai'],
                        'selesai'     => $row['jam_selesai'],
                        'tipe'        => 'Kuliah',
                        'ruang'       => trim(($row['nama_ruangan'] ?? 'Ruang belum diisi') . (!empty($row['gedung']) ? ' · ' . $row['gedung'] : '')),
                    ];
                }
            }
            mysqli_stmt_close($stmt);
            $matkul = array_values($matkul);
        }
    }
}

$hariList    = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
$hariIni     = HARI_INDO[(int) date('N')];
$jamSekarang = (int) date('G') + ((int) date('i')) / 60;

/* Kumpulkan seluruh sesi kelas mingguan */
$semuaSesi = [];
foreach ($matkul as $mk) {
    foreach (($mk['jadwal'] ?? []) as $j) {
        $j['mk'] = $mk;
        $semuaSesi[] = $j;
    }
}
usort($semuaSesi, fn($a, $b) => strcmp($a['mulai'], $b['mulai']));

/* Statistik */
$jumlahSesi = count($semuaSesi);
$totalJam   = 0.0;
$jamPerHari = array_fill_keys($hariList, 0.0);
foreach ($semuaSesi as $s) {
    $durasi = max(0.0, jam_ke_desimal($s['selesai']) - jam_ke_desimal($s['mulai']));
    $totalJam += $durasi;
    $jamPerHari[$s['hari']] = ($jamPerHari[$s['hari']] ?? 0.0) + $durasi;
}
$jamTerpadatVal = $jamPerHari ? max($jamPerHari) : 0.0;
$hariTerpadat   = '—';
if ($jamTerpadatVal > 0) {
    $salin = $jamPerHari;
    arsort($salin);
    $hariTerpadat = (string) array_key_first($salin);
}
$totalSks = array_sum(array_column($matkul, 'sks'));

/* Kelas berikutnya */
$kelasBerikut = null;
if (in_array($hariIni, $hariList, true)) {
    foreach ($semuaSesi as $s) {
        if ($s['hari'] === $hariIni && jam_ke_desimal($s['mulai']) > $jamSekarang) {
            $kelasBerikut = $s;
            break;
        }
    }
}
if (!$kelasBerikut && $semuaSesi) {
    foreach ($semuaSesi as $s) {
        if ($s['hari'] !== $hariIni) {
            $kelasBerikut = $s;
            $kelasBerikut['besok'] = true;
            break;
        }
    }
}

/* Posisi blok */
const JAM_AWAL   = 7;   // jam mulai grid
const TINGGI_JAM = 56;  // px per jam

$page_title = 'Jadwal Kuliah';
if ($semAktif) {
    $page_subtitle = ($semAktif['nama'] ?? 'Semester') . ' · ' . ($semAktif['periode'] ?? '') . ' ' . ($semAktif['tahun'] ?? '');
} else {
    $page_subtitle = 'Belum ada semester aktif';
}
$active_page = 'jadwal';
$extra_css   = ['jadwal.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Jadwal Kuliah</h2>
            <p class="sub">Timetable mingguan untuk <?= count($matkul) ?> mata kuliah semester ini.</p>
        </div>
        <div class="actions">
            <div class="tabs" data-tabs>
                <button type="button" class="tab-btn active" data-tab-target="#viewMingguan">Mingguan</button>
                <button type="button" class="tab-btn" data-tab-target="#viewHari">Hari Ini</button>
            </div>
            <?php if ($modeDemo): ?>
                <button type="button" class="btn btn-outline" data-demo="Sinkronisasi jadwal ke Google Calendar menyusul">
                    <i class="fa-regular fa-calendar-plus"></i> Sinkron kalender
                </button>
            <?php elseif ($matkul): ?>
                <button type="button" class="btn btn-primary" data-modal-open="#modalTambahJadwal">
                    <i class="fa-solid fa-plus"></i> Tambah Jadwal
                </button>
            <?php else: ?>
                <a href="<?= base_url('page/semester.php') ?>" class="btn btn-primary">
                    <i class="fa-solid fa-book-open"></i> Kelola Mata Kuliah
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Kelas berikutnya -->
    <?php if ($kelasBerikut): ?>
        <section class="next-class mb-3">
            <span class="nc-ikon"><i class="fa-solid fa-chalkboard"></i></span>
            <div>
                <div class="nc-label"><?= isset($kelasBerikut['besok']) ? 'Kelas terjadwal berikutnya' : 'Kelas berikutnya hari ini' ?></div>
                <b><?= e($kelasBerikut['mk']['nama']) ?></b>
                <span><?= e($kelasBerikut['hari']) ?> · <?= e(substr($kelasBerikut['mulai'], 0, 5)) ?>–<?= e(substr($kelasBerikut['selesai'], 0, 5)) ?> · <?= e($kelasBerikut['ruang']) ?></span>
            </div>
            <span class="badge"><?= e($kelasBerikut['tipe']) ?></span>
        </section>
    <?php endif; ?>

    <!-- Konten tab -->
    <div>
        <!-- ======== TAMPILAN MINGGUAN ======== -->
        <div class="tab-pane active jadwal-view-mingguan" id="viewMingguan" data-tabs>
            <section class="card tt-wrap-grid">
                <div class="card-head">
                    <div>
                        <h3>Timetable Mingguan</h3>
                        <p class="sub">Senin – Jumat · pukul 07.00 – 17.00 WIB</p>
                    </div>
                    <div class="right">
                        <span class="badge badge-sage"><i class="fa-regular fa-clock"></i> <?= number_format($totalJam, 1) ?> jam/minggu</span>
                    </div>
                </div>

                <div class="tt-scroll">
                    <div class="tt-grid">
                        <div class="tt-corner"></div>
                        <?php foreach ($hariList as $h): ?>
                            <div class="tt-day-head">
                                <?php if ($h === $hariIni): ?><span class="hari-ini-dot"></span><?php endif; ?>
                                <div>
                                    <b><?= e($h) ?></b>
                                    <span><?= $h === $hariIni ? 'Hari ini' : number_format($jamPerHari[$h] ?? 0, 1) . ' jam kelas' ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="tt-times">
                            <?php for ($jam = JAM_AWAL; $jam <= 16; $jam++): ?>
                                <div class="tt-time"><?= str_pad((string) $jam, 2, '0', STR_PAD_LEFT) ?>:00</div>
                            <?php endfor; ?>
                        </div>

                        <?php foreach ($hariList as $h): ?>
                            <div class="tt-col <?= $h === $hariIni ? 'hari-ini-col' : '' ?>">
                                <?php foreach ($semuaSesi as $s): if ($s['hari'] !== $h) continue; ?>
                                    <?php
                                        $top    = max(0, (jam_ke_desimal($s['mulai']) - JAM_AWAL) * TINGGI_JAM + 3);
                                        $tinggi = max(24, (jam_ke_desimal($s['selesai']) - jam_ke_desimal($s['mulai'])) * TINGGI_JAM - 6);
                                    ?>
                                    <div class="tt-block <?= ($s['tipe'] ?? '') === 'Praktikum' ? 'praktikum' : '' ?>"
                                         style="top: <?= $top ?>px; height: <?= $tinggi ?>px; --bc: <?= e($s['mk']['warna']) ?>; --bs: <?= e($s['mk']['warna_soft']) ?>;"
                                         title="<?= e($s['mk']['nama']) ?> — <?= e($s['mk']['dosen']) ?>"
                                         <?= $modeDemo ? 'data-demo="Detail sesi kelas menyusul setelah backend selesai"' : '' ?>>
                                        <div class="tb-kode">
                                            <i class="fa-solid <?= ($s['tipe'] ?? '') === 'Praktikum' ? 'fa-flask' : 'fa-chalkboard' ?>"></i>
                                            <?= e($s['mk']['kode']) ?>
                                        </div>
                                        <div class="tb-nama"><?= e($s['mk']['nama']) ?></div>
                                        <div class="tb-meta"><?= e(substr($s['mulai'], 0, 5)) ?> · <?= e($s['ruang']) ?></div>
                                    </div>
                                <?php endforeach; ?>

                                <?php if ($h === $hariIni && $jamSekarang >= JAM_AWAL && $jamSekarang <= 17): ?>
                                    <div class="tt-now" style="top: <?= ($jamSekarang - JAM_AWAL) * TINGGI_JAM ?>px;"></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="tt-legenda">
                    <?php foreach ($matkul as $mk): ?>
                        <span class="lg-item"><span class="lg-dot" style="background: <?= e($mk['warna']) ?>"></span> <?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></span>
                    <?php endforeach; ?>
                    <?php if ($modeDemo): ?>
                        <span class="lg-item"><span class="lg-strip"></span> Praktikum</span>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Daftar jadwal ringkas -->
            <section class="tt-list">
                <?php foreach ($hariList as $h): ?>
                    <?php $sesiHari = array_filter($semuaSesi, fn($s) => $s['hari'] === $h); ?>
                    <div class="card" style="padding: 18px;">
                        <h4 class="tt-list-hari">
                            <?= e($h) ?>
                            <?php if ($h === $hariIni): ?><span class="badge badge-dark">Hari ini</span><?php endif; ?>
                            <span class="badge badge-cream"><?= count($sesiHari) ?> kelas</span>
                        </h4>
                        <?php if (!$sesiHari): ?>
                            <p class="text-muted text-sm">Tidak ada kelas terjadwal.</p>
                        <?php else: ?>
                            <?php foreach ($sesiHari as $s): ?>
                                <div class="today-row" <?= $modeDemo ? 'data-demo="Detail sesi kelas menyusul setelah backend selesai"' : '' ?>>
                                    <span class="today-jam"><?= e(substr($s['mulai'], 0, 5)) ?><br><?= e(substr($s['selesai'], 0, 5)) ?></span>
                                    <span class="deadline-garis" style="background: <?= e($s['mk']['warna']) ?>;"></span>
                                    <div class="today-info">
                                        <b><?= e($s['mk']['nama']) ?></b>
                                        <span><?= e($s['tipe']) ?> · <?= e($s['ruang']) ?></span>
                                    </div>
                                    <span class="badge badge-outline"><?= e($s['mk']['kode']) ?></span>
                                    <?php if (!$modeDemo && !empty($s['id_schedule'])): ?>
                                        <form method="POST" action="" onsubmit="return confirm('Hapus jadwal ini?');" style="margin:0;">
                                            <input type="hidden" name="aksi" value="hapus_jadwal">
                                            <input type="hidden" name="id_schedule" value="<?= (int) $s['id_schedule'] ?>">
                                            <button type="submit" class="btn btn-ghost btn-ico" aria-label="Hapus jadwal"><i class="fa-regular fa-trash-can"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>

        <!-- ======== TAMPILAN HARI INI ======== -->
        <div class="tab-pane jadwal-view-hari" id="viewHari">
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Jadwal <?= e($hariIni) ?></h3>
                        <p class="sub"><?= e(tanggal_indo(date('Y-m-d'))) ?></p>
                    </div>
                    <div class="right">
                        <span class="badge badge-sage"><?= count(array_filter($semuaSesi, fn($s) => $s['hari'] === $hariIni)) ?> sesi</span>
                    </div>
                </div>
                <?php $sesiHariIni = array_filter($semuaSesi, fn($s) => $s['hari'] === $hariIni); ?>
                <?php if (!$sesiHariIni): ?>
                    <div class="empty">
                        <div class="e-ico"><i class="fa-solid fa-mug-hot"></i></div>
                        <h4>Hari ini tidak ada kelas</h4>
                        <p>Gunakan waktu ini untuk mengerjakan tugas atau sesi belajar mandiri.</p>
                        <a href="<?= base_url('page/sessions.php') ?>" class="btn btn-soft"><i class="fa-solid fa-play"></i> Mulai sesi belajar</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($sesiHariIni as $s): ?>
                        <?php
                            $mulai   = jam_ke_desimal($s['mulai']);
                            $selesai = jam_ke_desimal($s['selesai']);
                            $status  = $jamSekarang < $mulai ? 'akan' : ($jamSekarang <= $selesai ? 'berlangsung' : 'selesai');
                        ?>
                        <div class="today-row <?= $status === 'berlangsung' ? 'berlangsung' : '' ?>">
                            <span class="today-jam"><?= e(substr($s['mulai'], 0, 5)) ?><br><?= e(substr($s['selesai'], 0, 5)) ?></span>
                            <span class="deadline-garis" style="background: <?= e($s['mk']['warna']) ?>;"></span>
                            <div class="today-info">
                                <b><?= e($s['mk']['nama']) ?></b>
                                <span><?= e($s['tipe']) ?> · <?= e($s['ruang']) ?> · <?= e($s['mk']['dosen']) ?></span>
                            </div>
                            <?php if ($status === 'berlangsung'): ?>
                                <span class="badge badge-dark"><i class="fa-solid fa-circle-play"></i> Berlangsung</span>
                            <?php elseif ($status === 'selesai'): ?>
                                <span class="badge badge-cream"><i class="fa-solid fa-check"></i> Selesai</span>
                            <?php else: ?>
                                <span class="badge badge-amber">Akan datang</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- Ringkasan beban tiap hari -->
            <section class="card mt-3">
                <div class="card-head">
                    <div>
                        <h3>Beban Kelas per Hari</h3>
                        <p class="sub">Total jam kelas dalam seminggu</p>
                    </div>
                </div>
                <?php foreach ($hariList as $h): ?>
                    <?php $persenBar = $jamTerpadatVal > 0 ? round(($jamPerHari[$h] ?? 0) / $jamTerpadatVal * 100) : 0; ?>
                    <div class="target-item">
                        <div class="t-head">
                            <b><?= e($h) ?><?= $h === $hariTerpadat ? ' <span class="badge badge-clay">Terpadat</span>' : '' ?></b>
                            <span class="t-persen"><?= number_format($jamPerHari[$h] ?? 0, 1) ?> jam</span>
                        </div>
                        <div class="progress"><div class="progress-bar <?= $h === $hariTerpadat ? 'clay' : '' ?>" style="width: <?= $persenBar ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>
    </div>

    <!-- Statistik singkat -->
    <section class="grid grid-4 mt-3">
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--sage-100); color: var(--sage-700);"><i class="fa-solid fa-book-open"></i></span>
            <div><div class="s-nilai"><?= (int) $totalSks ?> <small style="font-size:13px;color:var(--muted);">SKS</small></div><div class="s-label">Diambil semester ini</div></div>
        </div>
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-layer-group"></i></span>
            <div><div class="s-nilai"><?= (int) $jumlahSesi ?></div><div class="s-label">Sesi kelas per minggu</div></div>
        </div>
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--teal-soft); color: var(--teal);"><i class="fa-regular fa-clock"></i></span>
            <div><div class="s-nilai"><?= number_format($totalJam, 1) ?> jam</div><div class="s-label">Total jam kelas mingguan</div></div>
        </div>
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-fire-flame-curved"></i></span>
            <div>
                <div class="s-nilai" style="font-size:19px;"><?= e($hariTerpadat) ?></div>
                <div class="s-label">Hari paling padat<?= $jamTerpadatVal > 0 ? ' (' . number_format($jamTerpadatVal, 1) . ' jam)' : '' ?></div>
            </div>
        </div>
    </section>
</div>

<?php if (!$modeDemo && $matkul): ?>
<!-- Modal tambah jadwal -->
<div class="modal-backdrop" id="modalTambahJadwal">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Jadwal Kuliah</h3>
                <p>Jadwal akan ditampilkan di timetable mingguan</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="aksi" value="tambah_jadwal">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Mata Kuliah <span class="req">*</span></label>
                    <select name="id_course" class="form-control" required>
                        <option value="">Pilih mata kuliah</option>
                        <?php foreach ($matkul as $mk): ?>
                            <option value="<?= (int) $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Hari <span class="req">*</span></label>
                        <select name="hari" class="form-control" required>
                            <option value="Senin">Senin</option>
                            <option value="Selasa">Selasa</option>
                            <option value="Rabu">Rabu</option>
                            <option value="Kamis">Kamis</option>
                            <option value="Jumat">Jumat</option>
                            <option value="Sabtu">Sabtu</option>
                            <option value="Minggu">Minggu</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ruangan</label>
                        <input type="text" name="nama_ruangan" class="form-control" placeholder="cth. R. 301">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jam Mulai <span class="req">*</span></label>
                        <input type="time" name="jam_mulai" class="form-control" value="08:00" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam Selesai <span class="req">*</span></label>
                        <input type="time" name="jam_selesai" class="form-control" value="10:30" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Gedung (opsional)</label>
                    <input type="text" name="gedung" class="form-control" placeholder="cth. Gedung A">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Simpan Jadwal</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<?php if ($flashMsg !== ''): ?>
<script>
if (typeof showToast === 'function') {
    showToast(<?= json_encode($flashMsg) ?>, <?= json_encode($flashType) ?>);
}
</script>
<?php endif; ?>
</body>
</html>

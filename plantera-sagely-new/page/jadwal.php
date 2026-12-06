<?php
/**
 * page/jadwal.php — jadwal kuliah mingguan (timetable)
 */
require_once __DIR__ . '/../function/app_context.php';
require_once __DIR__ . '/../function/excel_helper.php';

$palette   = warna_matkul_palette();
$flashMsg  = '';
$flashType = 'success';

// Handle Download Template & Export Excel
if (isset($_GET['export'])) {
    $exp = $_GET['export'];
    if ($exp === 'template_jadwal') {
        $headers = ['nama_mata_kuliah', 'hari', 'jam_mulai', 'jam_selesai', 'nama_ruangan', 'gedung'];
        $sample = [];
        if (!$modeDemo && $semAktif) {
            $idSemTpl = (int) $semAktif['id_semester'];
            $stTpl = mysqli_prepare(
                $conn,
                "SELECT c.nama_mata_kuliah
                 FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE c.id_semester = ? AND s.id_user = ?
                 ORDER BY c.id_course ASC LIMIT 2"
            );
            if ($stTpl) {
                mysqli_stmt_bind_param($stTpl, 'ii', $idSemTpl, $idUser);
                mysqli_stmt_execute($stTpl);
                $rTpl = mysqli_stmt_get_result($stTpl);
                $contohHari = ['Senin', 'Rabu'];
                $i = 0;
                while ($rowTpl = mysqli_fetch_assoc($rTpl)) {
                    $sample[] = [$rowTpl['nama_mata_kuliah'], $contohHari[$i % 2], '08:00', '10:30', 'R. 301', 'Gedung Utama'];
                    $i++;
                }
                mysqli_stmt_close($stTpl);
            }
        }
        if (!$sample) {
            $sample = [
                ['Pemrograman Web', 'Senin', '08:00', '10:30', 'R. 301', 'Gedung FTI'],
                ['Basis Data', 'Rabu', '13:00', '15:30', 'Lab. Komputer 1', 'Gedung FTI'],
            ];
        }
        if (($_GET['fmt'] ?? 'xlsx') === 'csv') {
            excel_output_csv('template_jadwal_kuliah', $headers, $sample);
        }
        excel_output_xlsx('template_jadwal_kuliah', $headers, $sample, 'Template Jadwal');
    } elseif ($exp === 'excel') {
        $headers = ['Hari', 'Jam Mulai', 'Jam Selesai', 'Mata Kuliah', 'SKS', 'Dosen', 'Ruangan'];
        $rowsExport = [];

        if ($modeDemo) {
            $semDemo = data_semester_aktif();
            $sesiDemo = [];
            foreach (data_matkul($semDemo['id']) as $mk) {
                foreach (($mk['jadwal'] ?? []) as $j) {
                    $j['mk'] = $mk;
                    $sesiDemo[] = $j;
                }
            }
            $hariOrder = ['Senin' => 1, 'Selasa' => 2, 'Rabu' => 3, 'Kamis' => 4, 'Jumat' => 5, 'Sabtu' => 6, 'Minggu' => 7];
            usort($sesiDemo, fn($a, $b) => (($hariOrder[$a['hari']] ?? 9) <=> ($hariOrder[$b['hari']] ?? 9)) ?: strcmp($a['mulai'], $b['mulai']));
            foreach ($sesiDemo as $s) {
                $rowsExport[] = [
                    $s['hari'],
                    $s['mulai'],
                    $s['selesai'],
                    $s['mk']['nama'],
                    (string) $s['mk']['sks'],
                    $s['mk']['dosen'],
                    $s['ruang'],
                ];
            }
        } elseif ($semAktif) {
            $idSemExp = (int) $semAktif['id_semester'];
            $stExp = mysqli_prepare(
                $conn,
                "SELECT cs.hari, cs.jam_mulai, cs.jam_selesai, c.nama_mata_kuliah, c.sks, c.dosen, r.nama_ruangan, r.gedung
                 FROM courses_schedules cs
                 INNER JOIN courses c ON c.id_course = cs.id_course
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 LEFT JOIN rooms r ON r.id_room = cs.id_room
                 WHERE c.id_semester = ? AND s.id_user = ?
                 ORDER BY FIELD(cs.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), cs.jam_mulai ASC"
            );
            if ($stExp) {
                mysqli_stmt_bind_param($stExp, 'ii', $idSemExp, $idUser);
                mysqli_stmt_execute($stExp);
                $resExp = mysqli_stmt_get_result($stExp);
                while ($r = mysqli_fetch_assoc($resExp)) {
                    $ruang = trim(($r['nama_ruangan'] ?? '-') . (!empty($r['gedung']) ? ' · ' . $r['gedung'] : ''));
                    $rowsExport[] = [
                        $r['hari'],
                        substr($r['jam_mulai'], 0, 5),
                        substr($r['jam_selesai'], 0, 5),
                        $r['nama_mata_kuliah'],
                        (string) $r['sks'],
                        $r['dosen'] ?: '-',
                        $ruang,
                    ];
                }
                mysqli_stmt_close($stExp);
            }
        }
        excel_output_xlsx('jadwal_kuliah', $headers, $rowsExport, 'Jadwal Kuliah');
    }
}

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
        } elseif ($aksi === 'preview_import_jadwal') {
            header('Content-Type: application/json');

            // Peta seluruh mata kuliah user (prioritaskan semester aktif)
            $courseByName = [];
            $courseById   = [];
            $stC = mysqli_prepare(
                $conn,
                "SELECT c.id_course, c.nama_mata_kuliah, c.id_semester
                 FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE s.id_user = ?
                 ORDER BY CASE WHEN s.id_semester = ? THEN 0 ELSE 1 END, s.semester_ke DESC, c.id_course ASC"
            );
            $idSemCur = $semAktif ? (int) $semAktif['id_semester'] : 0;
            if ($stC) {
                mysqli_stmt_bind_param($stC, 'ii', $idUser, $idSemCur);
                mysqli_stmt_execute($stC);
                $resC = mysqli_stmt_get_result($stC);
                while ($rc = mysqli_fetch_assoc($resC)) {
                    $cid  = (int) $rc['id_course'];
                    $key  = mb_strtolower(trim($rc['nama_mata_kuliah']));
                    if (!isset($courseByName[$key])) {
                        $courseByName[$key] = ['id' => $cid, 'nama' => $rc['nama_mata_kuliah']];
                    }
                    $courseById[$cid] = ['id' => $cid, 'nama' => $rc['nama_mata_kuliah']];
                }
                mysqli_stmt_close($stC);
            }

            if (empty($courseById)) {
                echo json_encode(['ok' => false, 'error' => 'Belum ada mata kuliah. Tambahkan mata kuliah terlebih dahulu sebelum mengimpor jadwal.']);
                exit;
            }

            $aliases = [
                'nama_mata_kuliah' => ['nama_mata_kuliah', 'mata_kuliah', 'matkul', 'nama_mk', 'course'],
                'hari'             => ['hari', 'day'],
                'jam_mulai'        => ['jam_mulai', 'mulai', 'start_time'],
                'jam_selesai'      => ['jam_selesai', 'selesai', 'end_time'],
                'nama_ruangan'     => ['nama_ruangan', 'ruangan', 'ruang', 'room'],
                'gedung'           => ['gedung', 'building'],
            ];

            $parsed = excel_map_uploaded_table($_FILES['file_import'] ?? [], $aliases);
            if (!$parsed['ok']) {
                echo json_encode(['ok' => false, 'error' => $parsed['error']]);
                exit;
            }

            $previewRows   = [];
            $validPayloads = [];
            $validCount    = 0;
            $invalidCount  = 0;

            foreach ($parsed['rows'] as $item) {
                $d    = $item['data'];
                $errs = [];

                $mkRaw = trim($d['nama_mata_kuliah']);
                $matchedCourse = null;
                if ($mkRaw !== '') {
                    $mkKey = mb_strtolower($mkRaw);
                    if (isset($courseByName[$mkKey])) {
                        $matchedCourse = $courseByName[$mkKey];
                    } elseif (preg_match('/^(?:MK-)?(\d+)$/i', $mkRaw, $mId) && isset($courseById[(int) $mId[1]])) {
                        $matchedCourse = $courseById[(int) $mId[1]];
                    }
                }
                if (!$matchedCourse) {
                    $errs[] = 'Mata kuliah tidak ditemukan pada akun Anda';
                }

                $hariNorm = excel_normalize_hari($d['hari']);
                $jmNorm   = excel_parse_time($d['jam_mulai']);
                $jsNorm   = excel_parse_time($d['jam_selesai']);
                $ruangRaw = trim($d['nama_ruangan']);
                $gedRaw   = trim($d['gedung']);

                if (!$hariNorm) {
                    $errs[] = 'Hari tidak valid (Senin–Minggu)';
                }
                if (!$jmNorm || !$jsNorm) {
                    $errs[] = 'Jam mulai/selesai harus format HH:MM';
                } elseif ($jsNorm <= $jmNorm) {
                    $errs[] = 'Jam selesai harus lebih besar dari jam mulai';
                }
                if (mb_strlen($ruangRaw) > 50 || mb_strlen($gedRaw) > 50) {
                    $errs[] = 'Ruangan/gedung maks. 50 karakter';
                }

                $isValid = empty($errs);
                if ($isValid) {
                    $validCount++;
                    $validPayloads[] = [
                        'id_course'    => $matchedCourse['id'],
                        'hari'         => $hariNorm,
                        'jam_mulai'    => $jmNorm,
                        'jam_selesai'  => $jsNorm,
                        'nama_ruangan' => $ruangRaw,
                        'gedung'       => $gedRaw,
                    ];
                } else {
                    $invalidCount++;
                }

                $previewRows[] = [
                    'row_num' => $item['row_num'],
                    'valid'   => $isValid,
                    'errors'  => $errs,
                    'data'    => [
                        'nama_mata_kuliah' => $matchedCourse ? $matchedCourse['nama'] : $mkRaw,
                        'hari'             => $hariNorm ?: $d['hari'],
                        'waktu'            => ($jmNorm && $jsNorm) ? substr($jmNorm, 0, 5) . '–' . substr($jsNorm, 0, 5) : ($d['jam_mulai'] . '–' . $d['jam_selesai']),
                        'ruang'            => trim($ruangRaw . ($gedRaw !== '' ? ' · ' . $gedRaw : '')) ?: '—',
                    ],
                ];
            }

            $token = bin2hex(random_bytes(16));
            $_SESSION['import_preview']['jadwal'] = [
                'token'   => $token,
                'id_user' => $idUser,
                'rows'    => $validPayloads,
            ];

            echo json_encode([
                'ok'      => true,
                'token'   => $token,
                'summary' => [
                    'total'   => count($previewRows),
                    'valid'   => $validCount,
                    'invalid' => $invalidCount,
                ],
                'columns' => ['nama_mata_kuliah', 'hari', 'waktu', 'ruang'],
                'rows'    => $previewRows,
            ]);
            exit;
        } elseif ($aksi === 'confirm_import_jadwal') {
            $token = $_POST['import_token'] ?? '';
            $sess  = $_SESSION['import_preview']['jadwal'] ?? null;

            if (!$sess || !hash_equals($sess['token'], $token) || (int) $sess['id_user'] !== $idUser || empty($sess['rows'])) {
                $flashMsg  = 'Sesi preview import tidak valid atau sudah kedaluwarsa.';
                $flashType = 'warning';
            } else {
                mysqli_begin_transaction($conn);
                try {
                    $cekCourse = mysqli_prepare($conn, "SELECT c.id_course FROM courses c INNER JOIN semesters s ON s.id_semester = c.id_semester WHERE c.id_course = ? AND s.id_user = ? LIMIT 1");
                    $cekRoom   = mysqli_prepare($conn, "SELECT id_room FROM rooms WHERE nama_ruangan = ? AND COALESCE(gedung, '') = ? LIMIT 1");
                    $insRoom   = mysqli_prepare($conn, "INSERT INTO rooms (nama_ruangan, gedung) VALUES (?, ?)");
                    $insSched  = mysqli_prepare($conn, "INSERT INTO courses_schedules (id_course, id_room, hari, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)");

                    $inserted = 0;
                    foreach ($sess['rows'] as $row) {
                        mysqli_stmt_bind_param($cekCourse, 'ii', $row['id_course'], $idUser);
                        mysqli_stmt_execute($cekCourse);
                        mysqli_stmt_store_result($cekCourse);
                        if (mysqli_stmt_num_rows($cekCourse) === 0) {
                            continue;
                        }

                        $idRoom = null;
                        if ($row['nama_ruangan'] !== '') {
                            mysqli_stmt_bind_param($cekRoom, 'ss', $row['nama_ruangan'], $row['gedung']);
                            mysqli_stmt_execute($cekRoom);
                            $resR = mysqli_stmt_get_result($cekRoom);
                            $rRow = mysqli_fetch_assoc($resR);
                            if ($rRow) {
                                $idRoom = (int) $rRow['id_room'];
                            } else {
                                $gedVal = $row['gedung'] !== '' ? $row['gedung'] : null;
                                mysqli_stmt_bind_param($insRoom, 'ss', $row['nama_ruangan'], $gedVal);
                                mysqli_stmt_execute($insRoom);
                                $idRoom = mysqli_insert_id($conn);
                            }
                        }

                        mysqli_stmt_bind_param($insSched, 'iisss', $row['id_course'], $idRoom, $row['hari'], $row['jam_mulai'], $row['jam_selesai']);
                        mysqli_stmt_execute($insSched);
                        $inserted++;
                    }

                    if ($cekCourse) mysqli_stmt_close($cekCourse);
                    if ($cekRoom) mysqli_stmt_close($cekRoom);
                    if ($insRoom) mysqli_stmt_close($insRoom);
                    if ($insSched) mysqli_stmt_close($insSched);

                    mysqli_commit($conn);
                    unset($_SESSION['import_preview']['jadwal']);
                    header('Location: ' . base_url('page/jadwal.php?msg=import_ok&cnt=' . $inserted));
                    exit;
                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    $flashMsg  = 'Terjadi kesalahan saat menyimpan jadwal import.';
                    $flashType = 'warning';
                }
            }
        }
    }

    if (isset($_GET['msg'])) {
        if ($_GET['msg'] === 'ok') {
            $flashMsg = 'Jadwal kuliah berhasil ditambahkan.';
        } elseif ($_GET['msg'] === 'del') {
            $flashMsg = 'Jadwal berhasil dihapus.';
        } elseif ($_GET['msg'] === 'import_ok') {
            $flashMsg = ((int) ($_GET['cnt'] ?? 0)) . ' jadwal kuliah berhasil diimpor.';
        }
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
            <a href="?export=excel" class="btn btn-outline">
                <i class="fa-solid fa-file-excel"></i> Export Excel
            </a>
            <?php if ($modeDemo): ?>
                <button type="button" class="btn btn-soft" data-demo="Import massal tersedia pada akun pengguna (login)">
                    <i class="fa-solid fa-file-import"></i> Import Excel/CSV
                </button>
            <?php elseif ($matkul): ?>
                <button type="button" class="btn btn-soft" data-modal-open="#modalImportJadwal">
                    <i class="fa-solid fa-file-import"></i> Import Excel/CSV
                </button>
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

<?php if (!$modeDemo && $matkul): ?>
<!-- Modal import jadwal kuliah Excel/CSV -->
<div class="modal-backdrop" id="modalImportJadwal" data-import-modal>
    <div class="modal-panel modal-lg">
        <div class="modal-head">
            <div>
                <h3>Import Jadwal Kuliah dari Excel / CSV</h3>
                <p>Cocokkan nama mata kuliah dengan mata kuliah yang sudah terdaftar di akunmu</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <div class="flex between wrap gap-2 mb-3">
                <div class="flex gap-2 wrap">
                    <a href="?export=template_jadwal&fmt=xlsx" class="btn btn-soft btn-sm">
                        <i class="fa-solid fa-file-excel"></i> Download Template (.xlsx)
                    </a>
                    <a href="?export=template_jadwal&fmt=csv" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-file-csv"></i> Template (.csv)
                    </a>
                </div>
                <span class="badge badge-cream">Kolom: nama_mata_kuliah*, hari*, jam_mulai*, jam_selesai*, nama_ruangan, gedung</span>
            </div>

            <form data-import-preview-form enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="preview_import_jadwal">
                <div class="form-group">
                    <label class="form-label">File Excel (.xlsx / .csv) <span class="req">*</span></label>
                    <input type="file" name="file_import" accept=".xlsx,.csv,.xls" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-soft btn-sm">
                    <i class="fa-solid fa-magnifying-glass"></i> Unggah &amp; Preview Data
                </button>
            </form>

            <div class="mt-3" data-import-error hidden style="background:var(--clay-soft);color:var(--clay);padding:12px 14px;border-radius:12px;font-size:13px;font-weight:600;"></div>

            <div class="mt-3" data-import-preview-box hidden>
                <div class="flex between wrap gap-2 mb-2">
                    <strong style="font-size:14px;">Preview Data Import</strong>
                    <div class="flex gap-1 wrap" data-import-summary></div>
                </div>
                <div class="table-wrap" style="max-height:260px;overflow:auto;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Baris</th>
                                <th>Mata Kuliah</th>
                                <th>Hari</th>
                                <th>Waktu</th>
                                <th>Ruang</th>
                                <th>Status Validasi</th>
                            </tr>
                        </thead>
                        <tbody data-import-tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
            <form method="POST" action="" style="margin:0;">
                <input type="hidden" name="aksi" value="confirm_import_jadwal">
                <input type="hidden" name="import_token" data-import-token value="">
                <button type="submit" class="btn btn-primary" data-import-confirm-btn disabled>
                    <i class="fa-solid fa-check"></i> Konfirmasi Import
                </button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/import_export.js') ?>"></script>
<?php if ($flashMsg !== ''): ?>
<script>
if (typeof showToast === 'function') {
    showToast(<?= json_encode($flashMsg) ?>, <?= json_encode($flashType) ?>);
}
</script>
<?php endif; ?>
</body>
</html>

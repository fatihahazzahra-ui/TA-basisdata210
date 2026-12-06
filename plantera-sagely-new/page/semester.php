<?php
/**
 * page/semester.php — daftar semester & mata kuliah
 */
require_once __DIR__ . '/../function/app_context.php';
require_once __DIR__ . '/../function/excel_helper.php';

$palette   = warna_matkul_palette();
$flashMsg  = '';
$flashType = 'success';

// Handle Download Template & Export Excel (berfungsi di Mode Demo maupun Mode User)
if (isset($_GET['export'])) {
    $exp = $_GET['export'];
    if ($exp === 'template_matkul') {
        $headers = ['nama_mata_kuliah', 'sks', 'dosen', 'hari', 'jam_mulai', 'jam_selesai', 'nama_ruangan', 'gedung'];
        $sample = [
            ['Pemrograman Web', '3', 'Andi Pratama, M.T', 'Senin', '08:00', '10:30', 'R. 301', 'Gedung FTI'],
            ['Basis Data', '3', 'Rina Wijaya, M.Kom', 'Rabu', '13:00', '15:30', 'Lab. Komputer 1', 'Gedung FTI'],
        ];
        if (($_GET['fmt'] ?? 'xlsx') === 'csv') {
            excel_output_csv('template_mata_kuliah', $headers, $sample);
        }
        excel_output_xlsx('template_mata_kuliah', $headers, $sample, 'Template Matkul');
    } elseif ($exp === 'excel') {
        $headers = ['Semester', 'Tahun Ajaran', 'Nama Mata Kuliah', 'SKS', 'Dosen', 'Jadwal'];
        $rowsExport = [];
        $semReq = (int) ($_GET['sem'] ?? 0);

        if ($modeDemo) {
            foreach (data_semesters() as $s) {
                if ($semReq > 0 && $s['id'] !== $semReq) continue;
                foreach (data_matkul($s['id']) as $mk) {
                    $jadParts = [];
                    foreach (($mk['jadwal'] ?? []) as $j) {
                        $jadParts[] = $j['hari'] . ' ' . $j['mulai'] . '-' . $j['selesai'] . ' (' . $j['ruang'] . ')';
                    }
                    $rowsExport[] = [
                        $s['nama'],
                        $s['tahun'],
                        $mk['nama'],
                        (string) $mk['sks'],
                        $mk['dosen'],
                        $jadParts ? implode('; ', $jadParts) : '-',
                    ];
                }
            }
        } else {
            $sql = "SELECT s.semester_ke, s.tahun_ajaran, c.id_course, c.nama_mata_kuliah, c.sks, c.dosen,
                           cs.hari, cs.jam_mulai, cs.jam_selesai, r.nama_ruangan, r.gedung
                    FROM courses c
                    INNER JOIN semesters s ON s.id_semester = c.id_semester
                    LEFT JOIN courses_schedules cs ON cs.id_course = c.id_course
                    LEFT JOIN rooms r ON r.id_room = cs.id_room
                    WHERE s.id_user = ?";
            if ($semReq > 0) {
                $sql .= " AND s.id_semester = ?";
            }
            $sql .= " ORDER BY s.semester_ke ASC, c.nama_mata_kuliah ASC, cs.jam_mulai ASC";

            $stmtExp = mysqli_prepare($conn, $sql);
            if ($stmtExp) {
                if ($semReq > 0) {
                    mysqli_stmt_bind_param($stmtExp, 'ii', $idUser, $semReq);
                } else {
                    mysqli_stmt_bind_param($stmtExp, 'i', $idUser);
                }
                mysqli_stmt_execute($stmtExp);
                $resExp = mysqli_stmt_get_result($stmtExp);
                $grouped = [];
                while ($r = mysqli_fetch_assoc($resExp)) {
                    $cid = (int) $r['id_course'];
                    if (!isset($grouped[$cid])) {
                        $grouped[$cid] = [
                            'sem'   => 'Semester ' . (int) $r['semester_ke'],
                            'tahun' => $r['tahun_ajaran'],
                            'nama'  => $r['nama_mata_kuliah'],
                            'sks'   => (string) $r['sks'],
                            'dosen' => $r['dosen'] ?: '-',
                            'jad'   => [],
                        ];
                    }
                    if ($r['hari'] !== null) {
                        $ruang = trim(($r['nama_ruangan'] ?? '') . (!empty($r['gedung']) ? ' · ' . $r['gedung'] : ''));
                        $grouped[$cid]['jad'][] = $r['hari'] . ' ' . substr($r['jam_mulai'], 0, 5) . '-' . substr($r['jam_selesai'], 0, 5) . ($ruang ? ' (' . $ruang . ')' : '');
                    }
                }
                mysqli_stmt_close($stmtExp);
                foreach ($grouped as $g) {
                    $rowsExport[] = [
                        $g['sem'],
                        $g['tahun'],
                        $g['nama'],
                        $g['sks'],
                        $g['dosen'],
                        $g['jad'] ? implode('; ', $g['jad']) : '-',
                    ];
                }
            }
        }
        excel_output_xlsx('data_mata_kuliah', $headers, $rowsExport, 'Mata Kuliah');
    }
}

if ($modeDemo) {
    $semesters = data_semesters();
    $semAktif  = data_semester_aktif();

    /* Semester yang dipilih (lewat ?sem=) */
    $semDipilih = (int) ($_GET['sem'] ?? $semAktif['id']);
    $infoSem = null;
    foreach ($semesters as $s) {
        if ($s['id'] === $semDipilih) {
            $infoSem = $s;
            break;
        }
    }
    if (!$infoSem) {
        $semDipilih = $semAktif['id'];
        $infoSem    = $semAktif;
    }

    $matkul       = data_matkul($semDipilih);
    $totalSks     = array_sum(array_column($matkul, 'sks'));
    $sksLulus     = 0;
    foreach ($semesters as $s) {
        if ($s['status'] === 'selesai') {
            $sksLulus += $s['sks'];
        }
    }
    $ipkKumulatif = data_user()['ipk'];
} else {
    // Proses aksi CRUD (hanya untuk user login)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah_semester') {
            $semesterKe     = (int) ($_POST['semester_ke'] ?? 0);
            $tahunAjaran    = trim($_POST['tahun_ajaran'] ?? '');
            $tanggalMulai   = trim($_POST['tanggal_mulai'] ?? '');
            $tanggalSelesai = trim($_POST['tanggal_selesai'] ?? '');

            if ($semesterKe < 1 || $semesterKe > 14 || $tahunAjaran === '' || $tanggalMulai === '' || $tanggalSelesai === '') {
                $flashMsg  = 'Lengkapi seluruh data semester dengan benar.';
                $flashType = 'warning';
            } elseif (strtotime($tanggalSelesai) < strtotime($tanggalMulai)) {
                $flashMsg  = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
                $flashType = 'warning';
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO semesters (id_user, tahun_ajaran, semester_ke, tanggal_mulai, tanggal_selesai)
                     VALUES (?, ?, ?, ?, ?)"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'isiss', $idUser, $tahunAjaran, $semesterKe, $tanggalMulai, $tanggalSelesai);
                    if (mysqli_stmt_execute($stmt)) {
                        $newSemId = mysqli_insert_id($conn);
                        mysqli_stmt_close($stmt);
                        header('Location: ' . base_url('page/semester.php?sem=' . $newSemId . '&msg=sem_ok'));
                        exit;
                    }
                    mysqli_stmt_close($stmt);
                }
                $flashMsg  = 'Gagal menambahkan semester.';
                $flashType = 'warning';
            }
        } elseif ($aksi === 'hapus_semester') {
            $idHapusSem = (int) ($_POST['id_semester'] ?? 0);
            $stmt = mysqli_prepare($conn, "DELETE FROM semesters WHERE id_semester = ? AND id_user = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $idHapusSem, $idUser);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header('Location: ' . base_url('page/semester.php?msg=sem_del'));
                exit;
            }
        } elseif ($aksi === 'tambah_matkul') {
            $idSemTarget = (int) ($_POST['id_semester'] ?? 0);
            $namaMk      = trim($_POST['nama_mata_kuliah'] ?? '');
            $sks         = (int) ($_POST['sks'] ?? 0);
            $dosen       = trim($_POST['dosen'] ?? '');
            $hari        = trim($_POST['hari'] ?? '');
            $jamMulai    = trim($_POST['jam_mulai'] ?? '');
            $jamSelesai  = trim($_POST['jam_selesai'] ?? '');
            $namaRuangan = trim($_POST['nama_ruangan'] ?? '');
            $gedung      = trim($_POST['gedung'] ?? '');

            // Pastikan semester milik user yang login
            $cekSem = mysqli_prepare($conn, "SELECT id_semester FROM semesters WHERE id_semester = ? AND id_user = ? LIMIT 1");
            $semValid = false;
            if ($cekSem) {
                mysqli_stmt_bind_param($cekSem, 'ii', $idSemTarget, $idUser);
                mysqli_stmt_execute($cekSem);
                mysqli_stmt_store_result($cekSem);
                $semValid = mysqli_stmt_num_rows($cekSem) > 0;
                mysqli_stmt_close($cekSem);
            }

            if (!$semValid) {
                $flashMsg  = 'Semester tidak ditemukan.';
                $flashType = 'warning';
            } elseif ($namaMk === '' || $sks < 1 || $sks > 12) {
                $flashMsg  = 'Nama mata kuliah dan jumlah SKS wajib diisi.';
                $flashType = 'warning';
            } else {
                $dosenVal = $dosen !== '' ? $dosen : null;
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO courses (id_semester, nama_mata_kuliah, sks, dosen) VALUES (?, ?, ?, ?)"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'isis', $idSemTarget, $namaMk, $sks, $dosenVal);
                    if (mysqli_stmt_execute($stmt)) {
                        $idCourseNew = mysqli_insert_id($conn);
                        mysqli_stmt_close($stmt);

                        // Tambahkan jadwal opsional jika hari dan jam diisi lengkap
                        $hariValid = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                        if (in_array($hari, $hariValid, true) && $jamMulai !== '' && $jamSelesai !== '' && $jamSelesai > $jamMulai) {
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
                            $insSched = mysqli_prepare(
                                $conn,
                                "INSERT INTO courses_schedules (id_course, id_room, hari, jam_mulai, jam_selesai)
                                 VALUES (?, ?, ?, ?, ?)"
                            );
                            if ($insSched) {
                                mysqli_stmt_bind_param($insSched, 'iisss', $idCourseNew, $idRoom, $hari, $jamMulai, $jamSelesai);
                                mysqli_stmt_execute($insSched);
                                mysqli_stmt_close($insSched);
                            }
                        }

                        header('Location: ' . base_url('page/semester.php?sem=' . $idSemTarget . '&msg=mk_ok'));
                        exit;
                    }
                    mysqli_stmt_close($stmt);
                }
                $flashMsg  = 'Gagal menyimpan mata kuliah.';
                $flashType = 'warning';
            }
        } elseif ($aksi === 'edit_matkul') {
            $idCourseEdit = (int) ($_POST['id_course'] ?? 0);
            $idSemReturn  = (int) ($_POST['id_semester'] ?? 0);
            $namaMk       = trim($_POST['nama_mata_kuliah'] ?? '');
            $sks          = (int) ($_POST['sks'] ?? 0);
            $dosen        = trim($_POST['dosen'] ?? '');

            if ($idCourseEdit <= 0 || $namaMk === '' || $sks < 1 || $sks > 12) {
                $flashMsg  = 'Data mata kuliah tidak valid.';
                $flashType = 'warning';
            } else {
                $dosenVal = $dosen !== '' ? $dosen : null;
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE courses c
                     INNER JOIN semesters s ON s.id_semester = c.id_semester
                     SET c.nama_mata_kuliah = ?, c.sks = ?, c.dosen = ?
                     WHERE c.id_course = ? AND s.id_user = ?"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sisii', $namaMk, $sks, $dosenVal, $idCourseEdit, $idUser);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    header('Location: ' . base_url('page/semester.php?sem=' . $idSemReturn . '&msg=mk_edit'));
                    exit;
                }
            }
        } elseif ($aksi === 'hapus_matkul') {
            $idCourseDel = (int) ($_POST['id_course'] ?? 0);
            $idSemReturn = (int) ($_POST['id_semester'] ?? 0);

            $stmt = mysqli_prepare(
                $conn,
                "DELETE c FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE c.id_course = ? AND s.id_user = ?"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $idCourseDel, $idUser);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header('Location: ' . base_url('page/semester.php?sem=' . $idSemReturn . '&msg=mk_del'));
                exit;
            }
        } elseif ($aksi === 'preview_import_matkul') {
            header('Content-Type: application/json');
            $idSemTarget = (int) ($_POST['id_semester'] ?? 0);

            $cekSem = mysqli_prepare($conn, "SELECT id_semester FROM semesters WHERE id_semester = ? AND id_user = ? LIMIT 1");
            $semValid = false;
            if ($cekSem) {
                mysqli_stmt_bind_param($cekSem, 'ii', $idSemTarget, $idUser);
                mysqli_stmt_execute($cekSem);
                mysqli_stmt_store_result($cekSem);
                $semValid = mysqli_stmt_num_rows($cekSem) > 0;
                mysqli_stmt_close($cekSem);
            }

            if (!$semValid) {
                echo json_encode(['ok' => false, 'error' => 'Pilih semester yang valid terlebih dahulu.']);
                exit;
            }

            $aliases = [
                'nama_mata_kuliah' => ['nama_mata_kuliah', 'mata_kuliah', 'matkul', 'nama_mk', 'nama'],
                'sks'              => ['sks', 'jumlah_sks', 'bobot_sks'],
                'dosen'            => ['dosen', 'nama_dosen', 'pengajar'],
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

                $namaMk = trim($d['nama_mata_kuliah']);
                $sksRaw = trim($d['sks']);
                $sks    = ctype_digit($sksRaw) ? (int) $sksRaw : (is_numeric($sksRaw) && (float) $sksRaw == (int) $sksRaw ? (int) $sksRaw : 0);
                $dosen  = trim($d['dosen']);

                if ($namaMk === '') {
                    $errs[] = 'Nama mata kuliah wajib diisi';
                } elseif (mb_strlen($namaMk) > 150) {
                    $errs[] = 'Nama mata kuliah maks. 150 karakter';
                }
                if ($sks < 1 || $sks > 12) {
                    $errs[] = 'SKS harus angka 1–12';
                }
                if (mb_strlen($dosen) > 100) {
                    $errs[] = 'Nama dosen maks. 100 karakter';
                }

                $hariRaw     = trim($d['hari']);
                $mulaiRaw    = trim($d['jam_mulai']);
                $selesaiRaw  = trim($d['jam_selesai']);
                $ruangRaw    = trim($d['nama_ruangan']);
                $gedungRaw   = trim($d['gedung']);

                $hasSched = ($hariRaw !== '' || $mulaiRaw !== '' || $selesaiRaw !== '');
                $hariNorm = null;
                $jmNorm   = null;
                $jsNorm   = null;
                $jadwalDisplay = '—';

                if ($hasSched) {
                    $hariNorm = excel_normalize_hari($hariRaw);
                    $jmNorm   = excel_parse_time($mulaiRaw);
                    $jsNorm   = excel_parse_time($selesaiRaw);
                    if (!$hariNorm) {
                        $errs[] = 'Hari tidak valid (Senin–Minggu)';
                    }
                    if (!$jmNorm || !$jsNorm) {
                        $errs[] = 'Jam mulai/selesai harus format HH:MM';
                    } elseif ($jsNorm <= $jmNorm) {
                        $errs[] = 'Jam selesai harus lebih besar dari jam mulai';
                    }
                    if (mb_strlen($ruangRaw) > 50 || mb_strlen($gedungRaw) > 50) {
                        $errs[] = 'Ruangan/gedung maks. 50 karakter';
                    }
                    if ($hariNorm && $jmNorm && $jsNorm) {
                        $jadwalDisplay = $hariNorm . ' ' . substr($jmNorm, 0, 5) . '–' . substr($jsNorm, 0, 5) . ($ruangRaw !== '' ? ' (' . $ruangRaw . ')' : '');
                    }
                }

                $isValid = empty($errs);
                if ($isValid) {
                    $validCount++;
                    $validPayloads[] = [
                        'nama_mata_kuliah' => $namaMk,
                        'sks'              => $sks,
                        'dosen'            => $dosen !== '' ? $dosen : null,
                        'has_sched'        => $hasSched,
                        'hari'             => $hariNorm,
                        'jam_mulai'        => $jmNorm,
                        'jam_selesai'      => $jsNorm,
                        'nama_ruangan'     => $ruangRaw,
                        'gedung'           => $gedungRaw,
                    ];
                } else {
                    $invalidCount++;
                }

                $previewRows[] = [
                    'row_num' => $item['row_num'],
                    'valid'   => $isValid,
                    'errors'  => $errs,
                    'data'    => [
                        'nama_mata_kuliah' => $namaMk,
                        'sks'              => $sksRaw !== '' ? $sksRaw : '0',
                        'dosen'            => $dosen,
                        'jadwal'           => $jadwalDisplay,
                    ],
                ];
            }

            $token = bin2hex(random_bytes(16));
            $_SESSION['import_preview']['matkul'] = [
                'token'       => $token,
                'id_user'     => $idUser,
                'id_semester' => $idSemTarget,
                'rows'        => $validPayloads,
            ];

            echo json_encode([
                'ok'      => true,
                'token'   => $token,
                'summary' => [
                    'total'   => count($previewRows),
                    'valid'   => $validCount,
                    'invalid' => $invalidCount,
                ],
                'columns' => ['nama_mata_kuliah', 'sks', 'dosen', 'jadwal'],
                'rows'    => $previewRows,
            ]);
            exit;
        } elseif ($aksi === 'confirm_import_matkul') {
            $token = $_POST['import_token'] ?? '';
            $sess  = $_SESSION['import_preview']['matkul'] ?? null;

            if (!$sess || !hash_equals($sess['token'], $token) || (int) $sess['id_user'] !== $idUser || empty($sess['rows'])) {
                $flashMsg  = 'Sesi preview import tidak valid atau sudah kedaluwarsa.';
                $flashType = 'warning';
            } else {
                $idSemTarget = (int) $sess['id_semester'];
                $cekSem = mysqli_prepare($conn, "SELECT id_semester FROM semesters WHERE id_semester = ? AND id_user = ? LIMIT 1");
                $semValid = false;
                if ($cekSem) {
                    mysqli_stmt_bind_param($cekSem, 'ii', $idSemTarget, $idUser);
                    mysqli_stmt_execute($cekSem);
                    mysqli_stmt_store_result($cekSem);
                    $semValid = mysqli_stmt_num_rows($cekSem) > 0;
                    mysqli_stmt_close($cekSem);
                }

                if (!$semValid) {
                    $flashMsg  = 'Semester tujuan tidak ditemukan.';
                    $flashType = 'warning';
                } else {
                    mysqli_begin_transaction($conn);
                    try {
                        $insMk = mysqli_prepare($conn, "INSERT INTO courses (id_semester, nama_mata_kuliah, sks, dosen) VALUES (?, ?, ?, ?)");
                        $cekRoom = mysqli_prepare($conn, "SELECT id_room FROM rooms WHERE nama_ruangan = ? AND COALESCE(gedung, '') = ? LIMIT 1");
                        $insRoom = mysqli_prepare($conn, "INSERT INTO rooms (nama_ruangan, gedung) VALUES (?, ?)");
                        $insSched = mysqli_prepare($conn, "INSERT INTO courses_schedules (id_course, id_room, hari, jam_mulai, jam_selesai) VALUES (?, ?, ?, ?, ?)");

                        $inserted = 0;
                        foreach ($sess['rows'] as $row) {
                            mysqli_stmt_bind_param($insMk, 'isis', $idSemTarget, $row['nama_mata_kuliah'], $row['sks'], $row['dosen']);
                            mysqli_stmt_execute($insMk);
                            $cid = mysqli_insert_id($conn);
                            $inserted++;

                            if (!empty($row['has_sched'])) {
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
                                mysqli_stmt_bind_param($insSched, 'iisss', $cid, $idRoom, $row['hari'], $row['jam_mulai'], $row['jam_selesai']);
                                mysqli_stmt_execute($insSched);
                            }
                        }

                        if ($insMk) mysqli_stmt_close($insMk);
                        if ($cekRoom) mysqli_stmt_close($cekRoom);
                        if ($insRoom) mysqli_stmt_close($insRoom);
                        if ($insSched) mysqli_stmt_close($insSched);

                        mysqli_commit($conn);
                        unset($_SESSION['import_preview']['matkul']);
                        header('Location: ' . base_url('page/semester.php?sem=' . $idSemTarget . '&msg=import_ok&cnt=' . $inserted));
                        exit;
                    } catch (Throwable $e) {
                        mysqli_rollback($conn);
                        $flashMsg  = 'Terjadi kesalahan saat menyimpan data import.';
                        $flashType = 'warning';
                    }
                }
            }
        }
    }

    if (isset($_GET['msg'])) {
        $msgMap = [
            'sem_ok'    => 'Semester baru berhasil ditambahkan.',
            'sem_del'   => 'Semester berhasil dihapus.',
            'mk_ok'     => 'Mata kuliah berhasil ditambahkan.',
            'mk_edit'   => 'Mata kuliah berhasil diperbarui.',
            'mk_del'    => 'Mata kuliah berhasil dihapus.',
            'import_ok' => ((int) ($_GET['cnt'] ?? 0)) . ' mata kuliah berhasil diimpor dari Excel/CSV.',
        ];
        $flashMsg = $msgMap[$_GET['msg']] ?? '';
    }

    // Ambil seluruh semester milik user
    $semesters = [];
    $stmt = mysqli_prepare(
        $conn,
        "SELECT s.id_semester, s.tahun_ajaran, s.semester_ke, s.tanggal_mulai, s.tanggal_selesai,
                COALESCE(SUM(c.sks), 0) AS total_sks
         FROM semesters s
         LEFT JOIN courses c ON c.id_semester = s.id_semester
         WHERE s.id_user = ?
         GROUP BY s.id_semester
         ORDER BY s.semester_ke ASC, s.tanggal_mulai ASC"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $idUser);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $semesters[] = format_semester_row($row);
        }
        mysqli_stmt_close($stmt);
    }

    $semDipilih = 0;
    $infoSem    = null;
    $matkul     = [];
    $totalSks   = 0;
    $sksLulus   = 0;
    $ipkKumulatif = null;

    foreach ($semesters as $s) {
        if ($s['status'] === 'selesai') {
            $sksLulus += (int) $s['sks'];
        }
    }

    if ($semesters) {
        $reqSem = (int) ($_GET['sem'] ?? ($semAktif['id'] ?? $semesters[0]['id']));
        foreach ($semesters as $s) {
            if ($s['id'] === $reqSem) {
                $infoSem = $s;
                break;
            }
        }
        if (!$infoSem) {
            $infoSem = $semAktif ?? $semesters[0];
        }
        $semDipilih = (int) $infoSem['id'];

        // Ambil mata kuliah beserta jadwal dan ringkasan tugas pada semester terpilih
        $stmtMk = mysqli_prepare(
            $conn,
            "SELECT c.id_course, c.nama_mata_kuliah, c.sks, c.dosen,
                    cs.hari, cs.jam_mulai, cs.jam_selesai,
                    r.nama_ruangan, r.gedung
             FROM courses c
             INNER JOIN semesters s ON s.id_semester = c.id_semester
             LEFT JOIN courses_schedules cs ON cs.id_course = c.id_course
             LEFT JOIN rooms r ON r.id_room = cs.id_room
             WHERE c.id_semester = ? AND s.id_user = ?
             ORDER BY c.id_course ASC, FIELD(cs.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'), cs.jam_mulai ASC"
        );
        if ($stmtMk) {
            mysqli_stmt_bind_param($stmtMk, 'ii', $semDipilih, $idUser);
            mysqli_stmt_execute($stmtMk);
            $resMk = mysqli_stmt_get_result($stmtMk);
            $idx = 0;
            while ($row = mysqli_fetch_assoc($resMk)) {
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
                        'dosen_raw'  => $row['dosen'] ?? '',
                        'warna'      => $pal['warna'],
                        'warna_soft' => $pal['warna_soft'],
                        'jadwal'     => [],
                        'progres'    => 0,
                        'tugas_total'=> 0,
                        'tugas_done' => 0,
                    ];
                }
                if ($row['hari'] !== null) {
                    $matkul[$cid]['jadwal'][] = [
                        'hari'    => $row['hari'],
                        'mulai'   => $row['jam_mulai'],
                        'selesai' => $row['jam_selesai'],
                        'ruang'   => trim(($row['nama_ruangan'] ?? 'Ruang belum diisi') . (!empty($row['gedung']) ? ' · ' . $row['gedung'] : '')),
                    ];
                }
            }
            mysqli_stmt_close($stmtMk);
        }

        // Hitung progres tugas per mata kuliah dari tabel assignments
        if ($matkul) {
            $stmtProg = mysqli_prepare(
                $conn,
                "SELECT a.id_course,
                        COUNT(*) AS total_tugas,
                        SUM(CASE WHEN a.status = 'selesai' THEN 1 ELSE 0 END) AS tugas_selesai
                 FROM assignments a
                 INNER JOIN courses c ON c.id_course = a.id_course
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE c.id_semester = ? AND s.id_user = ?
                 GROUP BY a.id_course"
            );
            if ($stmtProg) {
                mysqli_stmt_bind_param($stmtProg, 'ii', $semDipilih, $idUser);
                mysqli_stmt_execute($stmtProg);
                $resProg = mysqli_stmt_get_result($stmtProg);
                while ($rp = mysqli_fetch_assoc($resProg)) {
                    $cid = (int) $rp['id_course'];
                    if (isset($matkul[$cid])) {
                        $tot  = (int) $rp['total_tugas'];
                        $done = (int) $rp['tugas_selesai'];
                        $matkul[$cid]['tugas_total'] = $tot;
                        $matkul[$cid]['tugas_done']  = $done;
                        $matkul[$cid]['progres']     = $tot > 0 ? (int) round($done / $tot * 100) : 0;
                    }
                }
                mysqli_stmt_close($stmtProg);
            }
        }

        $matkul   = array_values($matkul);
        $totalSks = array_sum(array_column($matkul, 'sks'));
    }
}

$page_title    = 'Semester & Mata Kuliah';
$page_subtitle = 'Kelola mata kuliah tiap semester';
$active_page   = 'semester';
$extra_css     = ['semester.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Semester &amp; Mata Kuliah</h2>
            <p class="sub">Pantau perkuliahan, progres materi, dan riwayat nilai setiap semester.</p>
        </div>
        <div class="actions">
            <a href="?export=excel&sem=<?= (int) $semDipilih ?>" class="btn btn-outline">
                <i class="fa-solid fa-file-excel"></i> Export Excel
            </a>
            <?php if (!$modeDemo): ?>
                <?php if ($infoSem): ?>
                    <button type="button" class="btn btn-soft" data-modal-open="#modalImportMk">
                        <i class="fa-solid fa-file-import"></i> Import Excel/CSV
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-outline" data-modal-open="#modalTambahSemester">
                    <i class="fa-solid fa-calendar-plus"></i> Tambah Semester
                </button>
                <?php if ($infoSem): ?>
                    <button type="button" class="btn btn-primary" data-modal-open="#modalTambahMk">
                        <i class="fa-solid fa-plus"></i> Tambah Mata Kuliah
                    </button>
                <?php endif; ?>
            <?php else: ?>
                <button type="button" class="btn btn-soft" data-demo="Import massal tersedia pada akun pengguna (login)">
                    <i class="fa-solid fa-file-import"></i> Import Excel/CSV
                </button>
                <button type="button" class="btn btn-primary" data-modal-open="#modalTambahMk">
                    <i class="fa-solid fa-plus"></i> Tambah Mata Kuliah
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Statistik ringkas -->
    <section class="sem-strip">
        <div class="ss-item">
            <span class="ss-iko"><i class="fa-solid fa-graduation-cap"></i></span>
            <div><b><?= $ipkKumulatif !== null ? number_format((float) $ipkKumulatif, 2) : '—' ?></b><span>IPK kumulatif</span></div>
        </div>
        <div class="ss-item">
            <span class="ss-iko" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-medal"></i></span>
            <?php if ($infoSem): ?>
                <div>
                    <b><?= ($infoSem['status'] === 'selesai' && $infoSem['ip'] !== null) ? number_format((float) $infoSem['ip'], 2) : ($infoSem['status'] === 'selesai' ? 'Selesai' : ($infoSem['status'] === 'belum' ? 'Akan Datang' : 'Berjalan')) ?></b>
                    <span><?= e($infoSem['nama']) ?> · <?= e($infoSem['periode']) ?> <?= e($infoSem['tahun']) ?></span>
                </div>
            <?php else: ?>
                <div><b>—</b><span>Belum ada semester</span></div>
            <?php endif; ?>
        </div>
        <div class="ss-item">
            <span class="ss-iko" style="background: var(--teal-soft); color: var(--teal);"><i class="fa-solid fa-check-double"></i></span>
            <div><b><?= (int) $sksLulus ?> SKS</b><span>Sudah lulus (dari 144)</span></div>
        </div>
        <div class="ss-item">
            <span class="ss-iko" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-book-open"></i></span>
            <div><b><?= (int) $totalSks ?> SKS</b><span><?= count($matkul) ?> mata kuliah semester ini</span></div>
        </div>
    </section>

    <!-- Pemilih semester -->
    <?php if ($semesters): ?>
        <section class="card mb-3" style="padding: 18px;">
            <div class="flex between wrap gap-2">
                <div>
                    <h3 style="font-size:16px;">Pilih Semester</h3>
                    <p class="text-muted text-sm">Klik semester untuk melihat mata kuliahnya</p>
                </div>
                <div class="flex gap-2" style="align-items:center;">
                    <span class="badge badge-outline"><i class="fa-solid fa-circle-info"></i> <?= e($infoSem['periode']) ?> <?= e($infoSem['tahun']) ?></span>
                    <?php if (!$modeDemo && $infoSem): ?>
                        <form method="POST" action="" onsubmit="return confirm('Hapus semester ini beserta semua mata kuliah, materi, dan tugas di dalamnya?');" style="display:inline;">
                            <input type="hidden" name="aksi" value="hapus_semester">
                            <input type="hidden" name="id_semester" value="<?= (int) $infoSem['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-sm" title="Hapus semester ini">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <nav class="sem-tabs mt-2">
                <?php foreach ($semesters as $s): ?>
                    <a href="?sem=<?= (int) $s['id'] ?>" class="sem-tab <?= (int) $s['id'] === (int) $semDipilih ? 'active' : '' ?>">
                        <span class="dot-status dot-<?= e($s['status']) ?>"></span>
                        <?= e($s['nama']) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </section>
    <?php endif; ?>

    <!-- Daftar mata kuliah -->
    <?php if (!$semesters): ?>
        <div class="sem-kosong">
            <div class="e-ico" style="width:80px;height:80px;border-radius:26px;background:var(--pill);color:var(--sage-600);display:grid;place-items:center;font-size:30px;margin:0 auto 18px;">
                <i class="fa-solid fa-seedling"></i>
            </div>
            <h3 style="font-size:22px;">Belum ada semester terdaftar</h3>
            <p class="text-muted mt-1" style="max-width:420px;margin-inline:auto;">
                Mulai dengan menambahkan semester pertamamu, lalu isi daftar mata kuliah yang kamu ambil.
            </p>
            <div class="flex gap-2 mt-3" style="justify-content:center;">
                <button type="button" class="btn btn-primary" data-modal-open="#modalTambahSemester">
                    <i class="fa-solid fa-plus"></i> Tambah Semester Pertama
                </button>
            </div>
        </div>
    <?php elseif ($modeDemo && $infoSem && $infoSem['status'] === 'belum'): ?>
        <div class="sem-kosong">
            <div class="e-ico" style="width:80px;height:80px;border-radius:26px;background:var(--pill);color:var(--sage-600);display:grid;place-items:center;font-size:30px;margin:0 auto 18px;">
                <i class="fa-solid fa-seedling"></i>
            </div>
            <h3 style="font-size:22px;">Semester 6 belum dimulai</h3>
            <p class="text-muted mt-1" style="max-width:420px;margin-inline:auto;">
                Mata kuliah untuk <?= e($infoSem['periode']) ?> <?= e($infoSem['tahun']) ?> baru tersedia setelah KRS diisi.
                Coba lihat semester lain atau rencanakan target belajarmu.
            </p>
            <div class="flex gap-2 mt-3" style="justify-content:center;">
                <a href="?sem=<?= (int) $semAktif['id'] ?>" class="btn btn-soft"><i class="fa-solid fa-arrow-left"></i> Ke semester aktif</a>
                <a href="<?= base_url('page/goals.php') ?>" class="btn btn-outline"><i class="fa-solid fa-bullseye"></i> Atur target</a>
            </div>
        </div>
    <?php elseif (!$matkul): ?>
        <div class="sem-kosong">
            <h3>Belum ada mata kuliah</h3>
            <p class="text-muted mt-1">Tambahkan mata kuliah pertamamu untuk <?= e($infoSem['nama']) ?>.</p>
            <button type="button" class="btn btn-primary mt-3" data-modal-open="#modalTambahMk"><i class="fa-solid fa-plus"></i> Tambah Mata Kuliah</button>
        </div>
    <?php else: ?>
        <div class="mk-grid" data-search-scope>
            <?php foreach ($matkul as $mk): ?>
                <article class="mk-card card-hover" data-cari="<?= e($mk['kode'] . ' ' . $mk['nama'] . ' ' . $mk['dosen']) ?>">
                    <div class="mk-head">
                        <span class="mk-kode" style="--c: <?= e($mk['warna']) ?>; --cs: <?= e($mk['warna_soft']) ?>;"><?= e($mk['kode']) ?></span>
                        <div class="mk-status">
                            <?php if ($infoSem['status'] === 'aktif'): ?>
                                <span class="badge badge-sage">Berjalan</span>
                            <?php elseif (!empty($mk['nilai'])): ?>
                                <span class="badge badge-gold"><i class="fa-solid fa-star"></i> Nilai <?= e($mk['nilai']) ?></span>
                            <?php elseif ($infoSem['status'] === 'selesai'): ?>
                                <span class="badge badge-cream">Selesai</span>
                            <?php else: ?>
                                <span class="badge badge-outline">Terjadwal</span>
                            <?php endif; ?>
                            <div class="dropdown" data-dropdown>
                                <button type="button" class="mk-menu-btn" data-dropdown-toggle aria-label="Menu mata kuliah">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="dd-menu">
                                    <?php if ($modeDemo): ?>
                                        <button type="button" class="dd-item" data-demo="Detail mata kuliah menyusul setelah backend selesai"><i class="fa-solid fa-eye"></i> Detail</button>
                                        <button type="button" class="dd-item" data-demo="Edit mata kuliah menyusul setelah backend selesai"><i class="fa-solid fa-pen"></i> Edit</button>
                                        <div class="dd-sep"></div>
                                        <button type="button" class="dd-item danger" data-demo="Hapus mata kuliah menyusul setelah backend selesai"><i class="fa-solid fa-trash"></i> Hapus</button>
                                    <?php else: ?>
                                        <a href="<?= base_url('page/materi.php?mk=' . (int) $mk['id']) ?>" class="dd-item"><i class="fa-solid fa-folder-open"></i> Lihat Materi</a>
                                        <button type="button"
                                                class="dd-item"
                                                data-edit-mk
                                                data-id="<?= (int) $mk['id'] ?>"
                                                data-nama="<?= e($mk['nama']) ?>"
                                                data-sks="<?= (int) $mk['sks'] ?>"
                                                data-dosen="<?= e($mk['dosen_raw'] ?? '') ?>">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </button>
                                        <div class="dd-sep"></div>
                                        <form method="POST" action="" onsubmit="return confirm('Hapus mata kuliah ini?');" style="margin:0;">
                                            <input type="hidden" name="aksi" value="hapus_matkul">
                                            <input type="hidden" name="id_course" value="<?= (int) $mk['id'] ?>">
                                            <input type="hidden" name="id_semester" value="<?= (int) $semDipilih ?>">
                                            <button type="submit" class="dd-item danger"><i class="fa-solid fa-trash"></i> Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h3><?= e($mk['nama']) ?></h3>
                    <p class="mk-dosen"><i class="fa-solid fa-user-tie"></i> <?= e($mk['dosen']) ?></p>

                    <ul class="mk-meta">
                        <li><i class="fa-solid fa-book"></i> <?= (int) $mk['sks'] ?> SKS</li>
                        <?php if (!empty($mk['jadwal'])): ?>
                            <?php foreach ($mk['jadwal'] as $j): ?>
                                <li><i class="fa-regular fa-clock"></i> <?= e($j['hari']) ?> · <?= e(substr($j['mulai'], 0, 5)) ?>–<?= e(substr($j['selesai'], 0, 5)) ?> · <?= e($j['ruang']) ?></li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li><i class="fa-regular fa-clock"></i> <?= $infoSem['status'] === 'selesai' ? 'Riwayat semester selesai' : 'Jadwal belum diatur' ?></li>
                        <?php endif; ?>
                        <?php if ($modeDemo && $infoSem['status'] === 'aktif'): ?>
                            <li><i class="fa-solid fa-user-check"></i> Kehadiran <?= (int) ($mk['kehadiran'] ?? 0) ?>%</li>
                        <?php elseif (!$modeDemo): ?>
                            <li><i class="fa-solid fa-list-check"></i> <?= (int) ($mk['tugas_done'] ?? 0) ?>/<?= (int) ($mk['tugas_total'] ?? 0) ?> tugas selesai</li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($infoSem['status'] === 'aktif'): ?>
                        <div class="mk-progres">
                            <div class="p-head">
                                <span><?= $modeDemo ? 'Progres materi' : 'Progres tugas' ?></span>
                                <b><?= (int) ($mk['progres'] ?? 0) ?>%</b>
                            </div>
                            <div class="progress"><div class="progress-bar" style="width: <?= (int) ($mk['progres'] ?? 0) ?>%"></div></div>
                        </div>
                    <?php endif; ?>

                    <div class="mk-foot">
                        <?php if ($modeDemo): ?>
                            <button type="button" class="btn btn-cream btn-sm" data-demo="Detail lengkap mata kuliah menyusul"><i class="fa-solid fa-eye"></i> Detail</button>
                            <a href="<?= base_url('page/materi.php') ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-folder-open"></i> Materi</a>
                        <?php else: ?>
                            <a href="<?= base_url('page/jadwal.php') ?>" class="btn btn-cream btn-sm"><i class="fa-solid fa-calendar-days"></i> Jadwal</a>
                            <a href="<?= base_url('page/materi.php?mk=' . (int) $mk['id']) ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-folder-open"></i> Materi</a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (!$modeDemo): ?>
<!-- Modal tambah semester -->
<div class="modal-backdrop" id="modalTambahSemester">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Semester</h3>
                <p>Simpan periode semester akademik ke akunmu</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="aksi" value="tambah_semester">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Semester ke- <span class="req">*</span></label>
                        <input type="number" name="semester_ke" class="form-control" min="1" max="14" value="<?= count($semesters) + 1 ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tahun Ajaran <span class="req">*</span></label>
                        <input type="text" name="tahun_ajaran" class="form-control" maxlength="9" placeholder="cth. 2026/2027" value="<?= date('Y') . '/' . (date('Y') + 1) ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Mulai <span class="req">*</span></label>
                        <input type="date" name="tanggal_mulai" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Selesai <span class="req">*</span></label>
                        <input type="date" name="tanggal_selesai" class="form-control" value="<?= date('Y-m-d', strtotime('+5 months')) ?>" required>
                    </div>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Simpan Semester</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- Modal tambah mata kuliah -->
<div class="modal-backdrop" id="modalTambahMk">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Mata Kuliah</h3>
                <p><?= $modeDemo ? 'Mode demo — data belum disimpan ke database' : 'Mata kuliah akan disimpan ke ' . e($infoSem['nama'] ?? 'semester terpilih') ?></p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form <?= $modeDemo ? 'data-demo-form="Mata kuliah berhasil ditambahkan (mode dummy)"' : 'method="POST" action=""' ?>>
            <?php if (!$modeDemo): ?>
                <input type="hidden" name="aksi" value="tambah_matkul">
                <input type="hidden" name="id_semester" value="<?= (int) $semDipilih ?>">
            <?php endif; ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nama Mata Kuliah <span class="req">*</span></label>
                        <input type="text" name="nama_mata_kuliah" class="form-control" placeholder="cth. Komputasi Awan" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah SKS <span class="req">*</span></label>
                        <select name="sks" class="form-control" required>
                            <option value="">Pilih SKS</option>
                            <option value="2">2 SKS</option>
                            <option value="3">3 SKS</option>
                            <option value="4">4 SKS</option>
                            <option value="1">1 SKS</option>
                            <option value="6">6 SKS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Dosen</label>
                    <input type="text" name="dosen" class="form-control" placeholder="cth. Andi Pratama, M.T">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Hari (opsional)</label>
                        <select name="hari" class="form-control">
                            <option value="">Belum dijadwalkan</option>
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
                        <label class="form-label">Ruang (opsional)</label>
                        <input type="text" name="nama_ruangan" class="form-control" placeholder="cth. R. 301">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Jam Mulai</label>
                        <input type="time" name="jam_mulai" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam Selesai</label>
                        <input type="time" name="jam_selesai" class="form-control">
                    </div>
                </div>
                <?php if (!$modeDemo): ?>
                    <div class="form-group">
                        <label class="form-label">Gedung (opsional)</label>
                        <input type="text" name="gedung" class="form-control" placeholder="cth. Gedung FTI">
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php if (!$modeDemo): ?>
<!-- Modal edit mata kuliah -->
<div class="modal-backdrop" id="modalEditMk">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Edit Mata Kuliah</h3>
                <p>Perbarui informasi mata kuliah</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="aksi" value="edit_matkul">
            <input type="hidden" name="id_semester" value="<?= (int) $semDipilih ?>">
            <input type="hidden" name="id_course" id="editMkId" value="">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nama Mata Kuliah <span class="req">*</span></label>
                        <input type="text" name="nama_mata_kuliah" id="editMkNama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah SKS <span class="req">*</span></label>
                        <select name="sks" id="editMkSks" class="form-control" required>
                            <option value="1">1 SKS</option>
                            <option value="2">2 SKS</option>
                            <option value="3">3 SKS</option>
                            <option value="4">4 SKS</option>
                            <option value="6">6 SKS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Dosen</label>
                    <input type="text" name="dosen" id="editMkDosen" class="form-control">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (!$modeDemo && $infoSem): ?>
<!-- Modal import mata kuliah Excel/CSV -->
<div class="modal-backdrop" id="modalImportMk" data-import-modal>
    <div class="modal-panel modal-lg">
        <div class="modal-head">
            <div>
                <h3>Import Mata Kuliah dari Excel / CSV</h3>
                <p>Unduh template, unggah berkas, lalu periksa preview sebelum menyimpan ke database</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <div class="flex between wrap gap-2 mb-3">
                <div class="flex gap-2 wrap">
                    <a href="?export=template_matkul&fmt=xlsx" class="btn btn-soft btn-sm">
                        <i class="fa-solid fa-file-excel"></i> Download Template (.xlsx)
                    </a>
                    <a href="?export=template_matkul&fmt=csv" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-file-csv"></i> Template (.csv)
                    </a>
                </div>
                <span class="badge badge-cream">Kolom: nama_mata_kuliah*, sks*, dosen, hari, jam_mulai, jam_selesai, nama_ruangan, gedung</span>
            </div>

            <form data-import-preview-form enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="preview_import_matkul">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Semester Tujuan <span class="req">*</span></label>
                        <select name="id_semester" class="form-control" required>
                            <?php foreach ($semesters as $s): ?>
                                <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === (int) $semDipilih ? 'selected' : '' ?>>
                                    <?= e($s['nama']) ?> · <?= e($s['tahun']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">File Excel (.xlsx / .csv) <span class="req">*</span></label>
                        <input type="file" name="file_import" accept=".xlsx,.csv,.xls" class="form-control" required>
                    </div>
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
                                <th>SKS</th>
                                <th>Dosen</th>
                                <th>Jadwal</th>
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
                <input type="hidden" name="aksi" value="confirm_import_matkul">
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
<script>
(function () {
    document.querySelectorAll('[data-edit-mk]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const modal = document.getElementById('modalEditMk');
            if (!modal) return;
            document.getElementById('editMkId').value    = btn.dataset.id || '';
            document.getElementById('editMkNama').value  = btn.dataset.nama || '';
            document.getElementById('editMkSks').value   = btn.dataset.sks || '3';
            document.getElementById('editMkDosen').value = btn.dataset.dosen || '';
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        });
    });
    <?php if ($flashMsg !== ''): ?>
    if (typeof showToast === 'function') {
        showToast(<?= json_encode($flashMsg) ?>, <?= json_encode($flashType) ?>);
    }
    <?php endif; ?>
})();
</script>
</body>
</html>

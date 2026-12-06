<?php
/**
 * page/tugas.php — daftar tugas & deadline
 */
require_once __DIR__ . '/../function/app_context.php';
require_once __DIR__ . '/../function/excel_helper.php';

$palette   = warna_matkul_palette();
$flashMsg  = '';
$flashType = 'success';

// Handle Download Template & Export Excel
if (isset($_GET['export'])) {
    $exp = $_GET['export'];
    if ($exp === 'template_tugas') {
        $headers = ['nama_mata_kuliah', 'judul', 'deadline', 'status', 'deskripsi'];
        $sample = [];
        if (!$modeDemo) {
            $stTpl = mysqli_prepare(
                $conn,
                "SELECT c.nama_mata_kuliah
                 FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE s.id_user = ?
                 ORDER BY s.semester_ke DESC, c.id_course ASC LIMIT 2"
            );
            if ($stTpl) {
                mysqli_stmt_bind_param($stTpl, 'i', $idUser);
                mysqli_stmt_execute($stTpl);
                $rTpl = mysqli_stmt_get_result($stTpl);
                $i = 1;
                while ($rowTpl = mysqli_fetch_assoc($rTpl)) {
                    $sample[] = [
                        $rowTpl['nama_mata_kuliah'],
                        'Tugas Mingguan #' . $i,
                        date('Y-m-d', strtotime('+' . ($i * 3) . ' days')) . ' 23:59',
                        'belum',
                        'Kerjakan sesuai modul pertemuan',
                    ];
                    $i++;
                }
                mysqli_stmt_close($stTpl);
            }
        }
        if (!$sample) {
            $sample = [
                ['Pemrograman Web', 'Laporan Praktikum #6', date('Y-m-d', strtotime('+3 days')) . ' 23:59', 'belum', 'Kumpulkan tautan repositori'],
                ['Basis Data', 'Normalisasi ERD 3NF', date('Y-m-d', strtotime('+5 days')) . ' 20:00', 'dikerjakan', 'Format PDF'],
            ];
        }
        if (($_GET['fmt'] ?? 'xlsx') === 'csv') {
            excel_output_csv('template_tugas', $headers, $sample);
        }
        excel_output_xlsx('template_tugas', $headers, $sample, 'Template Tugas');
    } elseif ($exp === 'excel') {
        $headers = ['Mata Kuliah', 'Judul Tugas', 'Deadline', 'Status', 'Deskripsi'];
        $rowsExport = [];

        if ($modeDemo) {
            foreach (data_tugas() as $t) {
                $mk = data_matkul_by_id($t['matkul_id']);
                $rowsExport[] = [
                    $mk ? $mk['nama'] : '-',
                    $t['judul'],
                    $t['deadline'],
                    $t['status'],
                    $t['deskripsi'] ?? '',
                ];
            }
        } else {
            $stExp = mysqli_prepare(
                $conn,
                "SELECT c.nama_mata_kuliah, a.judul, a.deadline, a.status, a.deskripsi
                 FROM assignments a
                 INNER JOIN courses c ON c.id_course = a.id_course
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE s.id_user = ?
                 ORDER BY a.deadline ASC"
            );
            if ($stExp) {
                mysqli_stmt_bind_param($stExp, 'i', $idUser);
                mysqli_stmt_execute($stExp);
                $resExp = mysqli_stmt_get_result($stExp);
                while ($r = mysqli_fetch_assoc($resExp)) {
                    $rowsExport[] = [
                        $r['nama_mata_kuliah'],
                        $r['judul'],
                        substr($r['deadline'], 0, 16),
                        $r['status'],
                        $r['deskripsi'] ?? '',
                    ];
                }
                mysqli_stmt_close($stExp);
            }
        }
        excel_output_xlsx('daftar_tugas', $headers, $rowsExport, 'Daftar Tugas');
    }
}

if ($modeDemo) {
    $semAktif = data_semester_aktif();
    $matkul   = data_matkul($semAktif['id']);
    $tugas    = data_tugas();
} else {
    // Aksi CRUD tugas untuk user login
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'toggle_tugas') {
            $idAssignment = (int) ($_POST['id_assignment'] ?? 0);
            $newStatus    = ($_POST['status'] ?? '') === 'selesai' ? 'selesai' : 'belum';

            $cek = mysqli_prepare(
                $conn,
                "SELECT a.id_assignment
                 FROM assignments a
                 INNER JOIN courses c ON c.id_course = a.id_course
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE a.id_assignment = ? AND s.id_user = ?
                 LIMIT 1"
            );
            $valid = false;
            if ($cek) {
                mysqli_stmt_bind_param($cek, 'ii', $idAssignment, $idUser);
                mysqli_stmt_execute($cek);
                mysqli_stmt_store_result($cek);
                $valid = mysqli_stmt_num_rows($cek) > 0;
                mysqli_stmt_close($cek);
            }

            if ($valid) {
                $upd = mysqli_prepare($conn, "UPDATE assignments SET status = ? WHERE id_assignment = ?");
                if ($upd) {
                    mysqli_stmt_bind_param($upd, 'si', $newStatus, $idAssignment);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);
                }
                $hist = mysqli_prepare($conn, "INSERT INTO assignments_status_history (id_assignment, status) VALUES (?, ?)");
                if ($hist) {
                    mysqli_stmt_bind_param($hist, 'is', $idAssignment, $newStatus);
                    mysqli_stmt_execute($hist);
                    mysqli_stmt_close($hist);
                }
            }

            if (($_POST['ajax'] ?? '') === '1') {
                header('Content-Type: application/json');
                echo json_encode(['ok' => $valid, 'status' => $newStatus]);
                exit;
            }
            header('Location: ' . base_url('page/tugas.php?msg=upd'));
            exit;
        } elseif ($aksi === 'tambah_tugas') {
            $judul      = trim($_POST['judul'] ?? '');
            $idCourse   = (int) ($_POST['id_course'] ?? 0);
            $tgl        = trim($_POST['tanggal'] ?? '');
            $jam        = trim($_POST['jam'] ?? '23:59');
            $statusDb   = trim($_POST['status'] ?? 'belum');
            $deskripsi  = trim($_POST['deskripsi'] ?? '');

            if (!in_array($statusDb, ['belum', 'dikerjakan', 'selesai'], true)) {
                $statusDb = 'belum';
            }

            $cekMk = mysqli_prepare(
                $conn,
                "SELECT c.id_course
                 FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE c.id_course = ? AND s.id_user = ?
                 LIMIT 1"
            );
            $mkValid = false;
            if ($cekMk) {
                mysqli_stmt_bind_param($cekMk, 'ii', $idCourse, $idUser);
                mysqli_stmt_execute($cekMk);
                mysqli_stmt_store_result($cekMk);
                $mkValid = mysqli_stmt_num_rows($cekMk) > 0;
                mysqli_stmt_close($cekMk);
            }

            if ($judul === '' || !$mkValid || $tgl === '') {
                $flashMsg  = 'Judul, mata kuliah, dan tanggal deadline wajib diisi.';
                $flashType = 'warning';
            } else {
                $jamVal      = $jam !== '' ? $jam . ':00' : '23:59:00';
                $deadlineVal = $tgl . ' ' . substr($jamVal, 0, 8);
                $deskVal     = $deskripsi !== '' ? $deskripsi : null;

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO assignments (id_course, judul, deskripsi, deadline, status)
                     VALUES (?, ?, ?, ?, ?)"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'issss', $idCourse, $judul, $deskVal, $deadlineVal, $statusDb);
                    if (mysqli_stmt_execute($stmt)) {
                        $newId = mysqli_insert_id($conn);
                        mysqli_stmt_close($stmt);

                        $hist = mysqli_prepare($conn, "INSERT INTO assignments_status_history (id_assignment, status) VALUES (?, ?)");
                        if ($hist) {
                            mysqli_stmt_bind_param($hist, 'is', $newId, $statusDb);
                            mysqli_stmt_execute($hist);
                            mysqli_stmt_close($hist);
                        }

                        header('Location: ' . base_url('page/tugas.php?msg=ok'));
                        exit;
                    }
                    mysqli_stmt_close($stmt);
                }
                $flashMsg  = 'Gagal menyimpan tugas.';
                $flashType = 'warning';
            }
        } elseif ($aksi === 'edit_tugas') {
            $idAssignment = (int) ($_POST['id_assignment'] ?? 0);
            $judul        = trim($_POST['judul'] ?? '');
            $idCourse     = (int) ($_POST['id_course'] ?? 0);
            $tgl          = trim($_POST['tanggal'] ?? '');
            $jam          = trim($_POST['jam'] ?? '23:59');
            $statusDb     = trim($_POST['status'] ?? 'belum');
            $deskripsi    = trim($_POST['deskripsi'] ?? '');

            if (!in_array($statusDb, ['belum', 'dikerjakan', 'selesai'], true)) {
                $statusDb = 'belum';
            }

            // Pastikan assignment dan course tujuan keduanya milik user login
            $cekOwn = mysqli_prepare(
                $conn,
                "SELECT a.status
                 FROM assignments a
                 INNER JOIN courses c1 ON c1.id_course = a.id_course
                 INNER JOIN semesters s1 ON s1.id_semester = c1.id_semester
                 WHERE a.id_assignment = ? AND s1.id_user = ?
                 LIMIT 1"
            );
            $oldStatus = null;
            if ($cekOwn) {
                mysqli_stmt_bind_param($cekOwn, 'ii', $idAssignment, $idUser);
                mysqli_stmt_execute($cekOwn);
                $resOwn = mysqli_stmt_get_result($cekOwn);
                $rowOwn = mysqli_fetch_assoc($resOwn);
                mysqli_stmt_close($cekOwn);
                if ($rowOwn) {
                    $oldStatus = $rowOwn['status'];
                }
            }

            $cekMk = mysqli_prepare(
                $conn,
                "SELECT c.id_course
                 FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE c.id_course = ? AND s.id_user = ?
                 LIMIT 1"
            );
            $mkValid = false;
            if ($cekMk) {
                mysqli_stmt_bind_param($cekMk, 'ii', $idCourse, $idUser);
                mysqli_stmt_execute($cekMk);
                mysqli_stmt_store_result($cekMk);
                $mkValid = mysqli_stmt_num_rows($cekMk) > 0;
                mysqli_stmt_close($cekMk);
            }

            if ($oldStatus === null || !$mkValid || $judul === '' || $tgl === '') {
                $flashMsg  = 'Data tugas tidak valid.';
                $flashType = 'warning';
            } else {
                $jamVal      = $jam !== '' ? $jam . ':00' : '23:59:00';
                $deadlineVal = $tgl . ' ' . substr($jamVal, 0, 8);
                $deskVal     = $deskripsi !== '' ? $deskripsi : null;

                $upd = mysqli_prepare(
                    $conn,
                    "UPDATE assignments
                     SET id_course = ?, judul = ?, deskripsi = ?, deadline = ?, status = ?
                     WHERE id_assignment = ?"
                );
                if ($upd) {
                    mysqli_stmt_bind_param($upd, 'issssi', $idCourse, $judul, $deskVal, $deadlineVal, $statusDb, $idAssignment);
                    mysqli_stmt_execute($upd);
                    mysqli_stmt_close($upd);

                    if ($oldStatus !== $statusDb) {
                        $hist = mysqli_prepare($conn, "INSERT INTO assignments_status_history (id_assignment, status) VALUES (?, ?)");
                        if ($hist) {
                            mysqli_stmt_bind_param($hist, 'is', $idAssignment, $statusDb);
                            mysqli_stmt_execute($hist);
                            mysqli_stmt_close($hist);
                        }
                    }

                    header('Location: ' . base_url('page/tugas.php?msg=edit'));
                    exit;
                }
            }
        } elseif ($aksi === 'hapus_tugas') {
            $idAssignment = (int) ($_POST['id_assignment'] ?? 0);
            $del = mysqli_prepare(
                $conn,
                "DELETE a FROM assignments a
                 INNER JOIN courses c ON c.id_course = a.id_course
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE a.id_assignment = ? AND s.id_user = ?"
            );
            if ($del) {
                mysqli_stmt_bind_param($del, 'ii', $idAssignment, $idUser);
                mysqli_stmt_execute($del);
                mysqli_stmt_close($del);
                header('Location: ' . base_url('page/tugas.php?msg=del'));
                exit;
            }
        } elseif ($aksi === 'preview_import_tugas') {
            header('Content-Type: application/json');

            $courseByName = [];
            $courseById   = [];
            $stC = mysqli_prepare(
                $conn,
                "SELECT c.id_course, c.nama_mata_kuliah
                 FROM courses c
                 INNER JOIN semesters s ON s.id_semester = c.id_semester
                 WHERE s.id_user = ?
                 ORDER BY s.semester_ke DESC, c.id_course ASC"
            );
            if ($stC) {
                mysqli_stmt_bind_param($stC, 'i', $idUser);
                mysqli_stmt_execute($stC);
                $resC = mysqli_stmt_get_result($stC);
                while ($rc = mysqli_fetch_assoc($resC)) {
                    $cid = (int) $rc['id_course'];
                    $key = mb_strtolower(trim($rc['nama_mata_kuliah']));
                    if (!isset($courseByName[$key])) {
                        $courseByName[$key] = ['id' => $cid, 'nama' => $rc['nama_mata_kuliah']];
                    }
                    $courseById[$cid] = ['id' => $cid, 'nama' => $rc['nama_mata_kuliah']];
                }
                mysqli_stmt_close($stC);
            }

            if (empty($courseById)) {
                echo json_encode(['ok' => false, 'error' => 'Belum ada mata kuliah. Tambahkan mata kuliah terlebih dahulu sebelum mengimpor tugas.']);
                exit;
            }

            $aliases = [
                'nama_mata_kuliah' => ['nama_mata_kuliah', 'mata_kuliah', 'matkul', 'nama_mk', 'course'],
                'judul'            => ['judul', 'judul_tugas', 'nama_tugas', 'tugas', 'title'],
                'deadline'         => ['deadline', 'tenggat', 'batas_waktu', 'due_date'],
                'status'           => ['status', 'state'],
                'deskripsi'        => ['deskripsi', 'catatan', 'keterangan', 'description'],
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

                $judul = trim($d['judul']);
                if ($judul === '') {
                    $errs[] = 'Judul tugas wajib diisi';
                } elseif (mb_strlen($judul) > 150) {
                    $errs[] = 'Judul tugas maks. 150 karakter';
                }

                $deadlineNorm = excel_parse_datetime($d['deadline']);
                if (!$deadlineNorm) {
                    $errs[] = 'Format deadline tidak valid (gunakan YYYY-MM-DD HH:MM)';
                }

                $statusRaw  = strtolower(trim($d['status']));
                $statusNorm = $statusRaw === '' ? 'belum' : $statusRaw;
                if (!in_array($statusNorm, ['belum', 'dikerjakan', 'selesai'], true)) {
                    $errs[] = 'Status harus belum / dikerjakan / selesai';
                }

                $desk = trim($d['deskripsi']);

                $isValid = empty($errs);
                if ($isValid) {
                    $validCount++;
                    $validPayloads[] = [
                        'id_course' => $matchedCourse['id'],
                        'judul'     => $judul,
                        'deskripsi' => $desk !== '' ? $desk : null,
                        'deadline'  => $deadlineNorm,
                        'status'    => $statusNorm,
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
                        'judul'            => $judul,
                        'deadline'         => $deadlineNorm ? substr($deadlineNorm, 0, 16) : $d['deadline'],
                        'status'           => $statusNorm,
                    ],
                ];
            }

            $token = bin2hex(random_bytes(16));
            $_SESSION['import_preview']['tugas'] = [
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
                'columns' => ['nama_mata_kuliah', 'judul', 'deadline', 'status'],
                'rows'    => $previewRows,
            ]);
            exit;
        } elseif ($aksi === 'confirm_import_tugas') {
            $token = $_POST['import_token'] ?? '';
            $sess  = $_SESSION['import_preview']['tugas'] ?? null;

            if (!$sess || !hash_equals($sess['token'], $token) || (int) $sess['id_user'] !== $idUser || empty($sess['rows'])) {
                $flashMsg  = 'Sesi preview import tidak valid atau sudah kedaluwarsa.';
                $flashType = 'warning';
            } else {
                mysqli_begin_transaction($conn);
                try {
                    $cekCourse = mysqli_prepare($conn, "SELECT c.id_course FROM courses c INNER JOIN semesters s ON s.id_semester = c.id_semester WHERE c.id_course = ? AND s.id_user = ? LIMIT 1");
                    $insTugas  = mysqli_prepare($conn, "INSERT INTO assignments (id_course, judul, deskripsi, deadline, status) VALUES (?, ?, ?, ?, ?)");
                    $insHist   = mysqli_prepare($conn, "INSERT INTO assignments_status_history (id_assignment, status) VALUES (?, ?)");

                    $inserted = 0;
                    foreach ($sess['rows'] as $row) {
                        mysqli_stmt_bind_param($cekCourse, 'ii', $row['id_course'], $idUser);
                        mysqli_stmt_execute($cekCourse);
                        mysqli_stmt_store_result($cekCourse);
                        if (mysqli_stmt_num_rows($cekCourse) === 0) {
                            continue;
                        }

                        mysqli_stmt_bind_param($insTugas, 'issss', $row['id_course'], $row['judul'], $row['deskripsi'], $row['deadline'], $row['status']);
                        mysqli_stmt_execute($insTugas);
                        $newAssId = mysqli_insert_id($conn);

                        mysqli_stmt_bind_param($insHist, 'is', $newAssId, $row['status']);
                        mysqli_stmt_execute($insHist);
                        $inserted++;
                    }

                    if ($cekCourse) mysqli_stmt_close($cekCourse);
                    if ($insTugas) mysqli_stmt_close($insTugas);
                    if ($insHist) mysqli_stmt_close($insHist);

                    mysqli_commit($conn);
                    unset($_SESSION['import_preview']['tugas']);
                    header('Location: ' . base_url('page/tugas.php?msg=import_ok&cnt=' . $inserted));
                    exit;
                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    $flashMsg  = 'Terjadi kesalahan saat menyimpan data import tugas.';
                    $flashType = 'warning';
                }
            }
        }
    }

    if (isset($_GET['msg'])) {
        $msgMap = [
            'ok'        => 'Tugas baru berhasil ditambahkan.',
            'edit'      => 'Tugas berhasil diperbarui.',
            'upd'       => 'Status tugas berhasil diperbarui.',
            'del'       => 'Tugas berhasil dihapus.',
            'import_ok' => ((int) ($_GET['cnt'] ?? 0)) . ' tugas berhasil diimpor dari Excel/CSV.',
        ];
        $flashMsg = $msgMap[$_GET['msg']] ?? '';
    }

    // Ambil semua mata kuliah user untuk filter dan form
    $matkul = [];
    $matkulMap = [];
    $stmtMk = mysqli_prepare(
        $conn,
        "SELECT c.id_course, c.nama_mata_kuliah, s.semester_ke
         FROM courses c
         INNER JOIN semesters s ON s.id_semester = c.id_semester
         WHERE s.id_user = ?
         ORDER BY s.semester_ke DESC, c.nama_mata_kuliah ASC"
    );
    if ($stmtMk) {
        mysqli_stmt_bind_param($stmtMk, 'i', $idUser);
        mysqli_stmt_execute($stmtMk);
        $resMk = mysqli_stmt_get_result($stmtMk);
        $idx = 0;
        while ($row = mysqli_fetch_assoc($resMk)) {
            $cid = (int) $row['id_course'];
            $pal = $palette[$idx % count($palette)];
            $idx++;
            $item = [
                'id'         => $cid,
                'kode'       => 'MK-' . $cid,
                'nama'       => $row['nama_mata_kuliah'],
                'warna'      => $pal['warna'],
                'warna_soft' => $pal['warna_soft'],
            ];
            $matkul[] = $item;
            $matkulMap[$cid] = $item;
        }
        mysqli_stmt_close($stmtMk);
    }

    // Ambil seluruh tugas milik user
    $tugas = [];
    $stmtT = mysqli_prepare(
        $conn,
        "SELECT a.id_assignment, a.id_course, a.judul, a.deskripsi, a.deadline, a.status
         FROM assignments a
         INNER JOIN courses c ON c.id_course = a.id_course
         INNER JOIN semesters s ON s.id_semester = c.id_semester
         WHERE s.id_user = ?
         ORDER BY CASE WHEN a.status = 'selesai' THEN 1 ELSE 0 END, a.deadline ASC"
    );
    if ($stmtT) {
        mysqli_stmt_bind_param($stmtT, 'i', $idUser);
        mysqli_stmt_execute($stmtT);
        $resT = mysqli_stmt_get_result($stmtT);
        while ($row = mysqli_fetch_assoc($resT)) {
            $statusDb = $row['status'];
            if ($statusDb === 'selesai') {
                $statusUi = 'selesai';
            } elseif (strtotime($row['deadline']) < time()) {
                $statusUi = 'terlambat';
            } else {
                $statusUi = 'aktif';
            }

            $tugas[] = [
                'id'        => (int) $row['id_assignment'],
                'matkul_id' => (int) $row['id_course'],
                'judul'     => $row['judul'],
                'deskripsi' => $row['deskripsi'] ?? '',
                'deadline'  => $row['deadline'],
                'status'    => $statusUi,
                'status_db' => $statusDb,
                'prioritas' => $statusDb === 'dikerjakan' ? 'sedang' : ($statusUi === 'terlambat' ? 'tinggi' : 'rendah'),
            ];
        }
        mysqli_stmt_close($stmtT);
    }
}

/* Statistik */
$semuaTugas = $tugas;
$aktif      = array_values(array_filter($tugas, fn($t) => $t['status'] === 'aktif'));
$selesai    = array_values(array_filter($tugas, fn($t) => $t['status'] === 'selesai'));
$terlambat  = array_values(array_filter($tugas, fn($t) => $t['status'] === 'terlambat'));
$persen     = count($semuaTugas) ? round(count($selesai) / count($semuaTugas) * 100) : 0;

/* Fokus berikutnya: tugas aktif paling mendesak */
usort($aktif, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));
$fokus = $aktif[0] ?? null;

$page_title    = 'Tugas & Deadline';
$page_subtitle = 'Prioritaskan yang paling mendesak, kerjakan dengan tenang';
$active_page   = 'tugas';
$extra_css     = ['tugas.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Tugas &amp; Deadline</h2>
            <p class="sub">Kelola seluruh pekerjaan kuliah dan jangan sampai tenggat terlewat.</p>
        </div>
        <div class="actions">
            <a href="?export=excel" class="btn btn-outline">
                <i class="fa-solid fa-file-excel"></i> Export Excel
            </a>
            <?php if ($modeDemo): ?>
                <button type="button" class="btn btn-soft" data-demo="Import massal tersedia pada akun pengguna (login)">
                    <i class="fa-solid fa-file-import"></i> Import Excel/CSV
                </button>
                <button type="button" class="btn btn-primary" data-modal-open="#modalTambahTugas">
                    <i class="fa-solid fa-plus"></i> Tambah Tugas
                </button>
            <?php else: ?>
                <?php if ($matkul): ?>
                    <button type="button" class="btn btn-soft" data-modal-open="#modalImportTugas">
                        <i class="fa-solid fa-file-import"></i> Import Excel/CSV
                    </button>
                    <button type="button" class="btn btn-primary" data-modal-open="#modalTambahTugas">
                        <i class="fa-solid fa-plus"></i> Tambah Tugas
                    </button>
                <?php else: ?>
                    <a href="<?= base_url('page/semester.php') ?>" class="btn btn-primary">
                        <i class="fa-solid fa-book-open"></i> Tambah Mata Kuliah Dulu
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Fokus berikutnya -->
    <?php if ($fokus): ?>
        <?php
            if ($modeDemo) {
                $mkF = data_matkul_by_id($fokus['matkul_id']);
            } else {
                $mkF = $matkulMap[$fokus['matkul_id']] ?? ['kode' => 'MK-' . $fokus['matkul_id'], 'nama' => 'Mata Kuliah'];
            }
            $dlF = label_deadline($fokus['deadline']);
        ?>
        <section class="fokus-banner">
            <span class="fb-ikon"><i class="fa-solid fa-bolt"></i></span>
            <div>
                <div class="fb-label">Fokus berikutnya</div>
                <b><?= e($fokus['judul']) ?></b>
                <span class="fb-sub"><?= e($mkF['kode']) ?> · <?= e($mkF['nama']) ?> · tenggat <?= e(tanggal_indo(date('Y-m-d', strtotime($fokus['deadline'])))) ?> <?= e(date('H:i', strtotime($fokus['deadline']))) ?></span>
            </div>
            <span class="badge"><i class="fa-regular fa-clock"></i> <?= e($dlF['label']) ?></span>
        </section>
    <?php endif; ?>

    <!-- Ringkasan -->
    <section class="tugas-ringkas">
        <div class="flex gap-3">
            <div class="ring" style="--p: <?= (int) $persen ?>;">
                <div class="ring-inner">
                    <b><?= (int) $persen ?>%</b>
                    <span>Selesai</span>
                </div>
            </div>
            <div>
                <b style="font-size: 19px; color: var(--ink);"><?= count($selesai) ?> / <?= count($semuaTugas) ?></b>
                <div class="text-sm text-muted">tugas diselesaikan</div>
                <div class="progress mt-2" style="width: 160px;"><div class="progress-bar" style="width: <?= (int) $persen ?>%"></div></div>
            </div>
        </div>
        <div class="tr-item">
            <span class="tr-ikon" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-bolt"></i></span>
            <div><b><?= count($aktif) ?></b><span>Tugas aktif</span></div>
        </div>
        <div class="tr-item">
            <span class="tr-ikon" style="background: var(--sage-100); color: var(--sage-700);"><i class="fa-solid fa-check-double"></i></span>
            <div><b><?= count($selesai) ?></b><span>Sudah selesai</span></div>
        </div>
        <div class="tr-item">
            <span class="tr-ikon" style="background: var(--amber-soft); color: var(--amber);"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <div><b><?= count($terlambat) ?></b><span>Terlambat</span></div>
        </div>
    </section>

    <!-- Toolbar -->
    <div class="tugas-toolbar">
        <div class="tabs">
            <button type="button" class="tab-btn active" data-filter-status="semua">Semua</button>
            <button type="button" class="tab-btn" data-filter-status="aktif">Aktif</button>
            <button type="button" class="tab-btn" data-filter-status="selesai">Selesai</button>
            <button type="button" class="tab-btn" data-filter-status="terlambat">Terlambat</button>
        </div>
        <div class="input-icon">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="cariTugas" class="form-control" placeholder="Cari tugas…">
        </div>
        <select id="filterMkTugas" class="form-control">
            <option value="">Semua mata kuliah</option>
            <?php foreach ($matkul as $mk): ?>
                <option value="<?= (int) $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Daftar tugas -->
    <div class="tugas-lista" id="daftarTugas">
        <?php foreach ($tugas as $t): ?>
            <?php
                if ($modeDemo) {
                    $mk = data_matkul_by_id($t['matkul_id']) ?? ['kode' => 'MK', 'nama' => '-', 'warna' => '#4C6B3F'];
                } else {
                    $mk = $matkulMap[$t['matkul_id']] ?? ['kode' => 'MK-' . $t['matkul_id'], 'nama' => 'Mata Kuliah', 'warna' => '#4C6B3F'];
                }
                $dl = label_deadline($t['deadline']);
                $statusLabelMap = ['belum' => 'Belum dimulai', 'dikerjakan' => 'Dikerjakan', 'selesai' => 'Selesai'];
            ?>
            <article class="tugas-item <?= e($t['status']) ?>"
                     data-status="<?= e($t['status']) ?>"
                     data-mk="<?= (int) $t['matkul_id'] ?>"
                     data-cari="<?= e(mb_strtolower($t['judul'] . ' ' . $mk['nama'])) ?>">
                <?php if ($modeDemo && $t['status'] === 'selesai'): ?>
                    <span class="tr-ikon" style="background: var(--sage-100); color: var(--sage-700); width: 34px; height: 34px; border-radius: 12px; font-size: 13px; flex: none;"><i class="fa-solid fa-check"></i></span>
                <?php else: ?>
                    <label class="check check-lg" title="<?= $t['status'] === 'selesai' ? 'Kembalikan ke aktif' : 'Tandai selesai' ?>">
                        <input type="checkbox"
                               class="tugas-check"
                               <?= $t['status'] === 'selesai' ? 'checked' : '' ?>
                               <?= !$modeDemo ? 'data-tugas-id="' . (int) $t['id'] . '"' : '' ?>>
                        <i class="fa-solid fa-check"></i>
                    </label>
                <?php endif; ?>

                <span class="tugas-prio <?= e($t['prioritas']) ?>"></span>

                <div class="tugas-info">
                    <b><?= e($t['judul']) ?></b>
                    <?php if ($t['deskripsi'] !== ''): ?>
                        <span class="tugas-desc"><?= e($t['deskripsi']) ?></span>
                    <?php endif; ?>
                    <div class="tugas-meta">
                        <span class="badge badge-white">
                            <span style="width:8px;height:8px;border-radius:50%;background: <?= e($mk['warna']) ?>;"></span>
                            <?= e($mk['kode']) ?> · <?= e($mk['nama']) ?>
                        </span>
                        <?php if ($modeDemo): ?>
                            <span class="badge badge-outline"><i class="fa-solid fa-flag"></i> <?= ucfirst(e($t['prioritas'])) ?></span>
                        <?php else: ?>
                            <span class="badge badge-outline"><i class="fa-solid fa-list-check"></i> <?= e($statusLabelMap[$t['status_db']] ?? 'Belum') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="tugas-kanan">
                    <span class="tk-tgl"><?= e(tanggal_indo(date('Y-m-d', strtotime($t['deadline'])))) ?></span>
                    <span class="tk-jam"><i class="fa-regular fa-clock"></i> <?= e(date('H:i', strtotime($t['deadline']))) ?></span>
                    <?php if ($t['status'] === 'selesai'): ?>
                        <span class="badge badge-sage"><i class="fa-solid fa-check"></i> Selesai</span>
                    <?php elseif ($t['status'] === 'terlambat'): ?>
                        <span class="badge dl-terlambat"><?= e($dl['label']) ?></span>
                    <?php else: ?>
                        <span class="badge dl-<?= e($dl['kelas']) ?>"><?= e($dl['label']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="tugas-aksi">
                    <?php if ($modeDemo): ?>
                        <button type="button" class="btn btn-ghost btn-ico" data-demo="Edit tugas menyusul setelah backend selesai" aria-label="Edit"><i class="fa-solid fa-pen"></i></button>
                        <button type="button" class="btn btn-ghost btn-ico" data-demo="Tugas dihapus (mode dummy)" aria-label="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                    <?php else: ?>
                        <button type="button"
                                class="btn btn-ghost btn-ico"
                                data-edit-tugas
                                data-id="<?= (int) $t['id'] ?>"
                                data-judul="<?= e($t['judul']) ?>"
                                data-course="<?= (int) $t['matkul_id'] ?>"
                                data-tanggal="<?= e(date('Y-m-d', strtotime($t['deadline']))) ?>"
                                data-jam="<?= e(date('H:i', strtotime($t['deadline']))) ?>"
                                data-status="<?= e($t['status_db']) ?>"
                                data-deskripsi="<?= e($t['deskripsi']) ?>"
                                aria-label="Edit">
                            <i class="fa-solid fa-pen"></i>
                        </button>
                        <form method="POST" action="" onsubmit="return confirm('Hapus tugas ini?');" style="margin:0;display:inline;">
                            <input type="hidden" name="aksi" value="hapus_tugas">
                            <input type="hidden" name="id_assignment" value="<?= (int) $t['id'] ?>">
                            <button type="submit" class="btn btn-ghost btn-ico" aria-label="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Kosong -->
    <div class="empty" id="tugasKosong" <?= empty($tugas) ? '' : 'hidden' ?>>
        <div class="e-ico"><i class="fa-solid fa-mug-hot"></i></div>
        <h4><?= empty($tugas) ? 'Belum ada tugas' : 'Tidak ada tugas di sini' ?></h4>
        <p><?= empty($tugas) ? ($matkul ? 'Tambahkan tugas pertamamu agar tenggat selalu terpantau.' : 'Tambahkan mata kuliah terlebih dahulu di menu Semester & Mata Kuliah.') : 'Nikmati waktu luangmu, atau cek filter lainnya.' ?></p>
    </div>
</div>

<!-- Modal tambah tugas -->
<div class="modal-backdrop" id="modalTambahTugas">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Tugas</h3>
                <p><?= $modeDemo ? 'Mode dummy — data belum tersimpan' : 'Catat tugas dan tenggat waktunya' ?></p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form <?= $modeDemo ? 'data-demo-form="Tugas berhasil ditambahkan (mode dummy)"' : 'method="POST" action=""' ?>>
            <?php if (!$modeDemo): ?>
                <input type="hidden" name="aksi" value="tambah_tugas">
            <?php endif; ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Judul Tugas <span class="req">*</span></label>
                    <input type="text" name="judul" class="form-control" placeholder="cth. Laporan Praktikum #7" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mata Kuliah <span class="req">*</span></label>
                        <select name="id_course" class="form-control" required>
                            <option value="">Pilih</option>
                            <?php foreach ($matkul as $mk): ?>
                                <option value="<?= (int) $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= $modeDemo ? 'Prioritas' : 'Status Awal' ?></label>
                        <?php if ($modeDemo): ?>
                            <select class="form-control">
                                <option>Rendah</option>
                                <option selected>Sedang</option>
                                <option>Tinggi</option>
                            </select>
                        <?php else: ?>
                            <select name="status" class="form-control">
                                <option value="belum" selected>Belum dimulai</option>
                                <option value="dikerjakan">Sedang dikerjakan</option>
                                <option value="selesai">Selesai</option>
                            </select>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Deadline <span class="req">*</span></label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam</label>
                        <input type="time" name="jam" class="form-control" value="23:59">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" placeholder="Tulis detail tugas, format pengumpulan, catatan dosen…"></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php if (!$modeDemo): ?>
<!-- Modal edit tugas -->
<div class="modal-backdrop" id="modalEditTugas">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Edit Tugas</h3>
                <p>Perbarui detail atau status pengerjaan tugas</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="aksi" value="edit_tugas">
            <input type="hidden" name="id_assignment" id="editTugasId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Judul Tugas <span class="req">*</span></label>
                    <input type="text" name="judul" id="editTugasJudul" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mata Kuliah <span class="req">*</span></label>
                        <select name="id_course" id="editTugasCourse" class="form-control" required>
                            <?php foreach ($matkul as $mk): ?>
                                <option value="<?= (int) $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editTugasStatus" class="form-control">
                            <option value="belum">Belum dimulai</option>
                            <option value="dikerjakan">Sedang dikerjakan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Deadline <span class="req">*</span></label>
                        <input type="date" name="tanggal" id="editTugasTanggal" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam</label>
                        <input type="time" name="jam" id="editTugasJam" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="editTugasDeskripsi" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if (!$modeDemo && $matkul): ?>
<!-- Modal import tugas Excel/CSV -->
<div class="modal-backdrop" id="modalImportTugas" data-import-modal>
    <div class="modal-panel modal-lg">
        <div class="modal-head">
            <div>
                <h3>Import Tugas &amp; Deadline dari Excel / CSV</h3>
                <p>Unduh template, unggah berkas, lalu periksa preview sebelum menyimpan ke database</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body">
            <div class="flex between wrap gap-2 mb-3">
                <div class="flex gap-2 wrap">
                    <a href="?export=template_tugas&fmt=xlsx" class="btn btn-soft btn-sm">
                        <i class="fa-solid fa-file-excel"></i> Download Template (.xlsx)
                    </a>
                    <a href="?export=template_tugas&fmt=csv" class="btn btn-outline btn-sm">
                        <i class="fa-solid fa-file-csv"></i> Template (.csv)
                    </a>
                </div>
                <span class="badge badge-cream">Kolom: nama_mata_kuliah*, judul*, deadline*, status, deskripsi</span>
            </div>

            <form data-import-preview-form enctype="multipart/form-data">
                <input type="hidden" name="aksi" value="preview_import_tugas">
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
                                <th>Judul Tugas</th>
                                <th>Deadline</th>
                                <th>Status</th>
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
                <input type="hidden" name="aksi" value="confirm_import_tugas">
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
<script src="<?= asset('js/tugas.js') ?>"></script>
<script src="<?= asset('js/import_export.js') ?>"></script>
<script>
(function () {
    document.querySelectorAll('[data-edit-tugas]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const modal = document.getElementById('modalEditTugas');
            if (!modal) return;
            document.getElementById('editTugasId').value        = btn.dataset.id || '';
            document.getElementById('editTugasJudul').value     = btn.dataset.judul || '';
            document.getElementById('editTugasCourse').value    = btn.dataset.course || '';
            document.getElementById('editTugasTanggal').value   = btn.dataset.tanggal || '';
            document.getElementById('editTugasJam').value       = btn.dataset.jam || '23:59';
            document.getElementById('editTugasStatus').value    = btn.dataset.status || 'belum';
            document.getElementById('editTugasDeskripsi').value = btn.dataset.deskripsi || '';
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

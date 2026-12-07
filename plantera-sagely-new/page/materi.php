
<?php
/**
 * ============================================================
 * PLANTERA SAGELY — Materi Perkuliahan
 * Full revision: upload, link, download, delete, demo mode.
 * ============================================================
 */

require_once __DIR__ . '/../function/app_context.php';

$palette = warna_matkul_palette();
$flashMsg = '';
$flashType = 'success';
$filterMkInitial = (int) ($_GET['mk'] ?? 0);

$matkul = [];
$matkulMap = [];
$materi = [];

$materiBaru = 0;
$materiFav = 0;
$mingguIni = 0;

/**
 * Pesan berdasarkan URL.
 */
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'ok') {
        $flashMsg = 'Materi berhasil disimpan.';
    } elseif ($_GET['msg'] === 'del') {
        $flashMsg = 'Materi berhasil dihapus.';
    }
}

/**
 * ============================================================
 * MODE DEMO
 * ============================================================
 */
if ($modeDemo) {
    $semAktif = data_semester_aktif();
    $matkul = data_matkul($semAktif['id']);
    $materi = data_materi();

    $materiBaru = count(array_filter($materi, fn($m) => !empty($m['baru'])));
    $materiFav = count(array_filter($materi, fn($m) => !empty($m['favorit'])));
    $mingguIni = count(array_filter(
        $materi,
        fn($m) => strtotime($m['tanggal'] ?? '1970-01-01') >= strtotime('-7 days')
    ));

    /**
     * Buat peta mata kuliah untuk kebutuhan tampilan.
     */
    foreach ($matkul as $mk) {
        $matkulMap[(int) $mk['id']] = $mk;
    }
}

/**
 * ============================================================
 * MODE USER
 * ============================================================
 */
else {

    /**
     * --------------------------------------------------------
     * PROSES FORM
     * --------------------------------------------------------
     */
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $aksi = $_POST['aksi'] ?? '';

        /**
         * ====================================================
         * TAMBAH MATERI
         * ====================================================
         */
        if ($aksi === 'tambah_materi') {

            $judul = trim($_POST['judul'] ?? '');
            $idCourse = (int) ($_POST['id_course'] ?? 0);
            $tipe = trim($_POST['tipe'] ?? 'pdf');
            $tautan = trim($_POST['file_url'] ?? '');

            $tipeValid = ['pdf', 'ppt', 'doc', 'video', 'link', 'lainnya'];

            if (!in_array($tipe, $tipeValid, true)) {
                $tipe = 'lainnya';
            }

            if ($judul === '') {
                $flashMsg = 'Judul materi wajib diisi.';
                $flashType = 'warning';
            } elseif ($idCourse <= 0) {
                $flashMsg = 'Silakan pilih mata kuliah.';
                $flashType = 'warning';
            } elseif ($tautan !== '' && !filter_var($tautan, FILTER_VALIDATE_URL)) {
                $flashMsg = 'Format tautan tidak valid.';
                $flashType = 'warning';
            } else {

                /**
                 * Pastikan mata kuliah merupakan milik user.
                 */
                $cekMk = mysqli_prepare(
                    $conn,
                    "SELECT c.id_course
                     FROM courses c
                     INNER JOIN semesters s ON s.id_semester = c.id_semester
                     WHERE c.id_course = ?
                     AND s.id_user = ?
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

                if (!$mkValid) {
                    $flashMsg = 'Mata kuliah tidak ditemukan.';
                    $flashType = 'warning';
                } else {

                    $fileUrlDb = '';
                    $targetFile = '';
                    $fileBerhasilDiunggah = false;

                    $fileError = $_FILES['berkas']['error'] ?? UPLOAD_ERR_NO_FILE;

                    /**
                     * ------------------------------------------------
                     * UPLOAD FILE
                     * ------------------------------------------------
                     */
                    if ($fileError !== UPLOAD_ERR_NO_FILE) {

                        if ($fileError !== UPLOAD_ERR_OK) {

                            $pesanUpload = [
                                UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi batas server.',
                                UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas formulir.',
                                UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian.',
                                UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara server tidak ditemukan.',
                                UPLOAD_ERR_CANT_WRITE => 'Server gagal menulis file.',
                                UPLOAD_ERR_EXTENSION => 'Upload dihentikan oleh konfigurasi PHP.'
                            ];

                            $flashMsg = $pesanUpload[$fileError] ?? 'Upload file gagal.';
                            $flashType = 'warning';

                        } else {

                            $tmpName = $_FILES['berkas']['tmp_name'];
                            $origName = $_FILES['berkas']['name'];
                            $size = (int) $_FILES['berkas']['size'];

                            $ext = strtolower(
                                pathinfo($origName, PATHINFO_EXTENSION)
                            );

                            $allowed = [
                                'pdf', 'ppt', 'pptx',
                                'doc', 'docx',
                                'mp4', 'webm',
                                'csv', 'txt', 'zip',
                                'png', 'jpg', 'jpeg'
                            ];

                            if ($size <= 0) {
                                $flashMsg = 'File kosong atau tidak valid.';
                                $flashType = 'warning';

                            } elseif ($size > 25 * 1024 * 1024) {
                                $flashMsg = 'Ukuran file maksimal 25 MB.';
                                $flashType = 'warning';

                            } elseif (!in_array($ext, $allowed, true)) {
                                $flashMsg = 'Format file tidak didukung.';
                                $flashType = 'warning';

                            } elseif (!is_uploaded_file($tmpName)) {
                                $flashMsg = 'File upload tidak valid.';
                                $flashType = 'warning';

                            } else {

                                $uploadRelDir = 'uploads/materi/user_' . $idUser;
                                $uploadAbsDir = ROOT_PATH . '/' . $uploadRelDir;

                                if (
                                    !is_dir($uploadAbsDir) &&
                                    !mkdir($uploadAbsDir, 0755, true) &&
                                    !is_dir($uploadAbsDir)
                                ) {
                                    $flashMsg = 'Folder penyimpanan gagal dibuat.';
                                    $flashType = 'warning';
                                } else {

                                    try {
                                        $namaFile = date('YmdHis') . '_' .
                                            bin2hex(random_bytes(6)) . '.' . $ext;
                                    } catch (Throwable $e) {
                                        $namaFile = date('YmdHis') . '_' .
                                            uniqid() . '.' . $ext;
                                    }

                                    $targetFile = $uploadAbsDir . '/' . $namaFile;

                                    if (move_uploaded_file($tmpName, $targetFile)) {

                                        $fileUrlDb = $uploadRelDir . '/' . $namaFile;
                                        $fileBerhasilDiunggah = true;

                                    } else {
                                        $flashMsg = 'File gagal disimpan. Periksa izin folder uploads.';
                                        $flashType = 'warning';
                                    }
                                }
                            }
                        }
                    }

                    /**
                     * ------------------------------------------------
                     * JIKA TIDAK UPLOAD FILE, GUNAKAN TAUTAN
                     * ------------------------------------------------
                     */
                    elseif ($tautan !== '') {
                        $fileUrlDb = $tautan;
                    }

                    else {
                        $flashMsg = 'Pilih file atau masukkan tautan referensi.';
                        $flashType = 'warning';
                    }

                    /**
                     * ------------------------------------------------
                     * SIMPAN KE DATABASE
                     * ------------------------------------------------
                     */
                    if ($flashMsg === '') {

                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO materials
                             (id_course, judul, tipe, file_url)
                             VALUES (?, ?, ?, ?)"
                        );

                        $berhasil = false;

                        if ($stmt) {

                            mysqli_stmt_bind_param(
                                $stmt,
                                'isss',
                                $idCourse,
                                $judul,
                                $tipe,
                                $fileUrlDb
                            );

                            $berhasil = mysqli_stmt_execute($stmt);

                            if (!$berhasil) {
                                error_log(
                                    'Materi insert error: ' .
                                    mysqli_stmt_error($stmt)
                                );
                            }

                            mysqli_stmt_close($stmt);

                        } else {
                            error_log(
                                'Materi prepare error: ' .
                                mysqli_error($conn)
                            );
                        }

                        if ($berhasil) {

                            header(
                                'Location: ' .
                                base_url('page/materi.php?msg=ok')
                            );

                            exit;

                        } else {

                            /**
                             * Hapus file fisik jika penyimpanan database gagal.
                             */
                            if (
                                $fileBerhasilDiunggah &&
                                $targetFile !== '' &&
                                is_file($targetFile)
                            ) {
                                @unlink($targetFile);
                            }

                            $flashMsg = 'Gagal menyimpan materi ke database.';
                            $flashType = 'warning';
                        }
                    }
                }
            }
        }

        /**
         * ====================================================
         * HAPUS MATERI
         * ====================================================
         */
        elseif ($aksi === 'hapus_materi') {

            $idMat = (int) ($_POST['id_material'] ?? 0);

            if ($idMat <= 0) {
                $flashMsg = 'ID materi tidak valid.';
                $flashType = 'warning';
            } else {

                $cek = mysqli_prepare(
                    $conn,
                    "SELECT m.file_url
                     FROM materials m
                     INNER JOIN courses c ON c.id_course = m.id_course
                     INNER JOIN semesters s ON s.id_semester = c.id_semester
                     WHERE m.id_material = ?
                     AND s.id_user = ?
                     LIMIT 1"
                );

                $rowCek = null;

                if ($cek) {
                    mysqli_stmt_bind_param($cek, 'ii', $idMat, $idUser);
                    mysqli_stmt_execute($cek);

                    $res = mysqli_stmt_get_result($cek);
                    $rowCek = mysqli_fetch_assoc($res);

                    mysqli_stmt_close($cek);
                }

                if (!$rowCek) {
                    $flashMsg = 'Materi tidak ditemukan.';
                    $flashType = 'warning';
                } else {

                    $del = mysqli_prepare(
                        $conn,
                        "DELETE m
                         FROM materials m
                         INNER JOIN courses c ON c.id_course = m.id_course
                         INNER JOIN semesters s ON s.id_semester = c.id_semester
                         WHERE m.id_material = ?
                         AND s.id_user = ?"
                    );

                    $berhasilHapus = false;

                    if ($del) {
                        mysqli_stmt_bind_param($del, 'ii', $idMat, $idUser);
                        $berhasilHapus = mysqli_stmt_execute($del);
                        mysqli_stmt_close($del);
                    }

                    if ($berhasilHapus) {

                        $fileUrl = $rowCek['file_url'] ?? '';

                        if (
                            $fileUrl !== '' &&
                            str_starts_with($fileUrl, 'uploads/materi/')
                        ) {
                            $fileAbs = ROOT_PATH . '/' . $fileUrl;

                            if (is_file($fileAbs)) {
                                @unlink($fileAbs);
                            }
                        }

                        header(
                            'Location: ' .
                            base_url('page/materi.php?msg=del')
                        );

                        exit;

                    } else {
                        $flashMsg = 'Gagal menghapus materi.';
                        $flashType = 'warning';
                    }
                }
            }
        }
    }

    /**
     * --------------------------------------------------------
     * AMBIL MATA KULIAH USER
     * --------------------------------------------------------
     */
    $stmtMk = mysqli_prepare(
        $conn,
        "SELECT c.id_course,
                c.nama_mata_kuliah,
                c.dosen,
                s.semester_ke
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
                'id' => $cid,
                'kode' => 'MK-' . $cid,
                'nama' => $row['nama_mata_kuliah'],
                'dosen' => $row['dosen'] ?: 'Dosen belum diisi',
                'semester_ke' => (int) $row['semester_ke'],
                'warna' => $pal['warna'],
                'warna_soft' => $pal['warna_soft']
            ];

            $matkul[] = $item;
            $matkulMap[$cid] = $item;
        }

        mysqli_stmt_close($stmtMk);
    }

    /**
     * --------------------------------------------------------
     * AMBIL MATERI USER
     * --------------------------------------------------------
     */
    $stmtMat = mysqli_prepare(
        $conn,
        "SELECT m.id_material,
                m.id_course,
                m.judul,
                m.tipe,
                m.file_url
         FROM materials m
         INNER JOIN courses c ON c.id_course = m.id_course
         INNER JOIN semesters s ON s.id_semester = c.id_semester
         WHERE s.id_user = ?
         ORDER BY m.id_material DESC"
    );

    if ($stmtMat) {

        mysqli_stmt_bind_param($stmtMat, 'i', $idUser);
        mysqli_stmt_execute($stmtMat);

        $resMat = mysqli_stmt_get_result($stmtMat);

        while ($row = mysqli_fetch_assoc($resMat)) {

            $cid = (int) $row['id_course'];
            $mk = $matkulMap[$cid] ?? null;

            $fUrl = $row['file_url'] ?? '';
            $isLocal = str_starts_with($fUrl, 'uploads/materi/');

            $ukuranLabel = '—';

            if ($isLocal && is_file(ROOT_PATH . '/' . $fUrl)) {

                $bytes = filesize(ROOT_PATH . '/' . $fUrl);

                $ukuranLabel = $bytes >= 1048576
                    ? number_format($bytes / 1048576, 1, ',', '.') . ' MB'
                    : max(1, (int) round($bytes / 1024)) . ' KB';

            } elseif ($fUrl !== '') {
                $ukuranLabel = 'Tautan';
            }

            $materi[] = [
                'id' => (int) $row['id_material'],
                'judul' => $row['judul'],
                'matkul_id' => $cid,
                'jenis' => $row['tipe'],
                'file_url' => $fUrl,
                'is_local' => $isLocal,
                'ukuran' => $ukuranLabel,
                'oleh' => $mk['dosen'] ?? 'Dosen belum diisi',
                'tanggal' => '',
                'favorit' => false,
                'baru' => false
            ];
        }

        mysqli_stmt_close($stmtMat);
    }

    $materiBaru = 0;
    $materiFav = 0;
    $mingguIni = count($materi);
}

/**
 * ============================================================
 * PENGATURAN HALAMAN
 * ============================================================
 */
$page_title = 'Materi Perkuliahan';
$page_subtitle = 'Semua bahan belajar dalam satu perpustakaan rapi';
$active_page = 'materi';
$extra_css = ['materi.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <?php if ($flashMsg !== ''): ?>
        <div class="alert">
            <?= e($flashMsg) ?>
        </div>
    <?php endif; ?>

    <div class="page-head">
        <div>
            <h2>Materi Perkuliahan</h2>
            <p class="sub">
                Slide, modul, video, dan tautan referensi dari dosen — mudah ditemukan kembali.
            </p>
        </div>

        <div class="actions">

            <?php if ($modeDemo): ?>

                <button type="button" class="btn btn-outline"
                    data-demo="Folder arsip materi menyusul">
                    <i class="fa-solid fa-box-archive"></i> Arsip
                </button>

                <button type="button" class="btn btn-primary"
                    data-modal-open="#modalUnggah">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Materi
                </button>

            <?php else: ?>

                <?php if ($matkul): ?>

                    <button type="button" class="btn btn-primary"
                        data-modal-open="#modalUnggah">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Materi
                    </button>

                <?php else: ?>

                    <a href="<?= base_url('page/semester.php') ?>"
                        class="btn btn-primary">
                        <i class="fa-solid fa-book-open"></i> Tambah Mata Kuliah Dulu
                    </a>

                <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>

    <!-- STATISTIK -->
    <div class="materi-stats">

        <span class="ms-item">
            <i class="fa-solid fa-folder-open"></i>
            <b><?= count($materi) ?></b> materi tersimpan
        </span>

        <?php if ($modeDemo): ?>

            <span class="ms-item">
                <i class="fa-solid fa-calendar-week"></i>
                <b><?= (int) $mingguIni ?></b> ditambahkan minggu ini
            </span>

            <span class="ms-item">
                <i class="fa-solid fa-star" style="color: var(--amber);"></i>
                <b><?= (int) $materiFav ?></b> ditandai favorit
            </span>

            <span class="ms-item">
                <i class="fa-solid fa-circle-dot" style="color: var(--clay);"></i>
                <b><?= (int) $materiBaru ?></b> belum dibuka
            </span>

        <?php else: ?>

            <span class="ms-item">
                <i class="fa-solid fa-book-open"></i>
                <b><?= count($matkul) ?></b> mata kuliah tersedia
            </span>

        <?php endif; ?>

    </div>

    <!-- FILTER -->
    <section class="card mb-3" style="padding: 18px;">

        <div class="materi-toolbar" style="margin-bottom: 0;">

            <div class="input-icon">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="cariMateri"
                    class="form-control"
                    placeholder="Cari judul materi, dosen…">
            </div>

            <select id="filterMk" class="form-control">
                <option value="">Semua mata kuliah</option>

                <?php foreach ($matkul as $mk): ?>
                    <option value="<?= (int) $mk['id'] ?>"
                        <?= $filterMkInitial === (int) $mk['id'] ? 'selected' : '' ?>>
                        <?= e($mk['kode']) ?> — <?= e($mk['nama']) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <select id="filterJenis" class="form-control">
                <option value="">Semua jenis</option>
                <option value="pdf">PDF</option>
                <option value="ppt">Slide</option>
                <option value="<?= $modeDemo ? 'docx' : 'doc' ?>">Dokumen</option>
                <option value="video">Video</option>
                <option value="link">Tautan</option>
                <option value="<?= $modeDemo ? 'file' : 'lainnya' ?>">
                    <?= $modeDemo ? 'File' : 'Lainnya' ?>
                </option>
            </select>

            <select id="sortBy" class="form-control">
                <option value="terbaru">Urutkan: Terbaru</option>
                <option value="terlama">Urutkan: Terlama</option>
                <option value="az">Urutkan: Judul A–Z</option>
            </select>

        </div>
    </section>

    <!-- GRID MATERI -->
    <div class="materi-grid" id="gridMateri" data-search-scope>

        <?php if ($modeDemo || $matkul): ?>

            <button type="button" class="materi-tambah"
                data-modal-open="#modalUnggah">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <b>Unggah materi baru</b>
                <span>Slide, modul PDF, video, atau tautan</span>
            </button>

        <?php endif; ?>

        <?php foreach ($materi as $m): ?>

            <?php

            if ($modeDemo) {
                $mk = data_matkul_by_id($m['matkul_id']) ?? [
                    'kode' => 'MK',
                    'nama' => '-',
                    'warna' => '#4C6B3F',
                    'warna_soft' => '#EDF1E3'
                ];
            } else {
                $mk = $matkulMap[$m['matkul_id']] ?? [
                    'kode' => 'MK-' . $m['matkul_id'],
                    'nama' => 'Mata Kuliah',
                    'warna' => '#4C6B3F',
                    'warna_soft' => '#EDF1E3'
                ];
            }

            $info = info_jenis_materi($m['jenis']);

            $hrefMateri = '';

            if (!$modeDemo && !empty($m['file_url'])) {
                $hrefMateri = !empty($m['is_local'])
                    ? base_url($m['file_url'])
                    : $m['file_url'];
            }

            ?>

            <article class="materi-card card-hover"
                data-mk="<?= (int) $m['matkul_id'] ?>"
                data-jenis="<?= e($m['jenis']) ?>"
                data-tanggal="<?= e($m['tanggal'] ?: str_pad((string) $m['id'], 8, '0', STR_PAD_LEFT)) ?>"
                data-cari="<?= e(mb_strtolower($m['judul'] . ' ' . $mk['nama'] . ' ' . $m['oleh'])) ?>">

                <div class="materi-top">

                    <span class="materi-ikon bayangan"
                        style="--mc: <?= e($info['warna']) ?>; --mcs: <?= e($info['warna']) ?>1E;">
                        <i class="fa-solid <?= e($info['ikon']) ?>"></i>
                    </span>

                    <div class="materi-badges">

                        <?php if (!empty($m['baru'])): ?>
                            <span class="badge badge-clay">Baru</span>
                        <?php endif; ?>

                        <span class="badge badge-white">
                            <?= e($info['label']) ?>
                        </span>

                    </div>
                </div>

                <h3 class="materi-judul"><?= e($m['judul']) ?></h3>

                <a href="#" onclick="return false;"
                    class="badge badge-outline"
                    style="align-self: flex-start; border-color: <?= e($mk['warna_soft']) ?>; color: <?= e($mk['warna']) ?>;">

                    <span style="width:8px;height:8px;border-radius:50%;background: <?= e($mk['warna']) ?>;"></span>

                    <?= e($mk['kode']) ?> · <?= e($mk['nama']) ?>

                </a>

                <div class="materi-meta">

                    <span>
                        <i class="fa-regular fa-user"></i>
                        <?= e($m['oleh']) ?>
                    </span>

                    <?php if (!empty($m['tanggal'])): ?>
                        <span>
                            <i class="fa-regular fa-calendar"></i>
                            <?= e(tanggal_indo($m['tanggal'])) ?>
                        </span>
                    <?php endif; ?>

                    <span>
                        <i class="fa-solid fa-database"></i>
                        <?= e($m['ukuran']) ?>
                    </span>

                </div>

                <div class="materi-foot">

                    <?php if ($modeDemo): ?>

                        <button type="button" class="btn btn-soft btn-sm"
                            data-demo="Mengunduh <?= e($m['judul']) ?> (mode dummy)">
                            <i class="fa-solid fa-download"></i> Unduh
                        </button>

                        <button type="button"
                            class="btn btn-ghost btn-ico btn-fav <?= !empty($m['favorit']) ? 'aktif' : '' ?>"
                            data-fav aria-label="Favorit">
                            <i class="fa-<?= !empty($m['favorit']) ? 'solid' : 'regular' ?> fa-star"></i>
                        </button>

                    <?php else: ?>

                        <?php if ($hrefMateri !== ''): ?>

                            <a href="<?= e($hrefMateri) ?>"
                                target="_blank"
                                rel="noopener"
                                class="btn btn-soft btn-sm">

                                <i class="fa-solid <?= !empty($m['is_local']) ? 'fa-download' : 'fa-arrow-up-right-from-square' ?>"></i>

                                <?= !empty($m['is_local']) ? 'Unduh' : 'Buka' ?>

                            </a>

                        <?php else: ?>

                            <span class="text-xs text-muted">Tanpa berkas</span>

                        <?php endif; ?>

                    <?php endif; ?>

                    <div class="dropdown" data-dropdown style="margin-left: auto;">

                        <button type="button"
                            class="btn btn-ghost btn-ico"
                            data-dropdown-toggle
                            aria-label="Menu materi">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>

                        <div class="dd-menu">

                            <?php if ($modeDemo): ?>

                                <button type="button" class="dd-item"
                                    data-demo="Membuka materi (mode dummy)">
                                    <i class="fa-solid fa-eye"></i> Buka
                                </button>

                                <button type="button" class="dd-item"
                                    data-demo="Tautan disalin ke papan klip">
                                    <i class="fa-solid fa-share-nodes"></i> Bagikan
                                </button>

                                <div class="dd-sep"></div>

                                <button type="button" class="dd-item danger"
                                    data-demo="Materi dihapus (mode dummy)">
                                    <i class="fa-solid fa-trash"></i> Hapus
                                </button>

                            <?php else: ?>

                                <?php if ($hrefMateri !== ''): ?>

                                    <a href="<?= e($hrefMateri) ?>"
                                        target="_blank"
                                        rel="noopener"
                                        class="dd-item">
                                        <i class="fa-solid fa-eye"></i> Buka
                                    </a>

                                    <div class="dd-sep"></div>

                                <?php endif; ?>

                                <form method="POST" action=""
                                    onsubmit="return confirm('Hapus materi ini?');"
                                    style="margin:0;">

                                    <input type="hidden" name="aksi" value="hapus_materi">

                                    <input type="hidden" name="id_material"
                                        value="<?= (int) $m['id'] ?>">

                                    <button type="submit" class="dd-item danger">
                                        <i class="fa-solid fa-trash"></i> Hapus
                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>
                    </div>

                </div>
            </article>

        <?php endforeach; ?>

    </div>

    <?php if (!$modeDemo && !$materi): ?>

        <div class="empty" id="materiBelumAda">
            <div class="e-ico">
                <i class="fa-solid fa-folder-open"></i>
            </div>

            <h4>Belum ada materi perkuliahan</h4>

            <p>
                <?= $matkul
                    ? 'Unggah slide, modul PDF, atau simpan tautan materi pertamamu.'
                    : 'Tambahkan semester dan mata kuliah terlebih dahulu sebelum mengunggah materi.' ?>
            </p>
        </div>

    <?php endif; ?>

    <div class="empty" id="materiKosong" hidden>

        <div class="e-ico">
            <i class="fa-solid fa-magnifying-glass"></i>
        </div>

        <h4>Tidak ada materi yang cocok</h4>

        <p>Coba ubah kata kunci atau filter mata kuliah dan jenis materi.</p>

        <button type="button" class="btn btn-soft" id="resetFilter">
            <i class="fa-solid fa-rotate-left"></i> Reset filter
        </button>

    </div>

</div>

<!-- =========================================================
     MODAL UNGGAH MATERI
========================================================= -->

<div class="modal-backdrop" id="modalUnggah">

    <div class="modal-panel">

        <div class="modal-head">

            <div>
                <h3>Unggah Materi</h3>

                <p>
                    <?= $modeDemo
                        ? 'Mode dummy — berkas belum benar-benar tersimpan'
                        : 'Simpan file atau tautan referensi ke mata kuliahmu' ?>
                </p>
            </div>

            <button type="button" class="modal-close" data-modal-close>
                <i class="fa-solid fa-xmark"></i>
            </button>

        </div>

        <form
    id="formUnggahMateri"
    <?= $modeDemo
        ? 'data-demo-form="Materi berhasil diunggah (mode dummy)"'
        : 'method="POST" action="" enctype="multipart/form-data" novalidate' ?>
>

            <?php if (!$modeDemo): ?>
                <input type="hidden" name="aksi" value="tambah_materi">
            <?php endif; ?>

            <div class="modal-body">

                <label class="upload-zone">

                    <i class="fa-solid fa-cloud-arrow-up"></i>

                    <b>Tarik berkas ke sini atau klik untuk memilih</b>

                    <span>
                        PDF, PPT, DOCX, MP4 maks. 25 MB
                        (opsional jika pakai tautan)
                    </span>

                    <input type="file"
                        name="berkas"
                        accept=".pdf,.ppt,.pptx,.doc,.docx,.mp4,.webm,.csv,.txt,.zip,.png,.jpg,.jpeg">

                </label>

                <div class="form-group mt-3">

                    <label class="form-label">
                        Judul Materi <span class="req">*</span>
                    </label>

                    <input type="text"
                    name="judul"
                    class="form-control"
                    placeholder="cth. Modul 7 — CSS Grid Layout"
                    maxlength="255">

                </div>

                <div class="form-row">

                    <div class="form-group">

                        <label class="form-label">
                            Mata Kuliah <span class="req">*</span>
                        </label>

                <select name="id_course" class="form-control">

                            <option value="">Pilih</option>

                            <?php foreach ($matkul as $mk): ?>

                                <option value="<?= (int) $mk['id'] ?>">
                                    <?= e($mk['kode']) ?> — <?= e($mk['nama']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label class="form-label">Jenis</label>

                        <select name="tipe" class="form-control">
                            <option value="pdf">PDF</option>
                            <option value="ppt">Slide</option>
                            <option value="doc">Dokumen</option>
                            <option value="video">Video</option>
                            <option value="link">Tautan</option>
                            <option value="lainnya">Lainnya</option>
                        </select>

                    </div>

                </div>

                <div class="form-group">

                    <label class="form-label">Tautan Referensi (opsional)</label>

                    <input type="url"
                        name="file_url"
                        class="form-control"
                        placeholder="https://...">

                </div>

            </div>

            <div class="modal-foot">

                <button type="button"
                    class="btn btn-ghost"
                    data-modal-close>
                    Batal
                </button>

                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    Unggah
                </button>

            </div>

        </form>

    </div>

</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>

<script src="<?= asset('js/main.js') ?>?v=<?= filemtime(ROOT_PATH . '/js/main.js') ?>"></script>
<script src="<?= asset('js/materi.js') ?>?v=<?= filemtime(ROOT_PATH . '/js/materi.js') ?>"></script>

<script>
(function () {

    const fMk = document.getElementById('filterMk');

    if (fMk && fMk.value) {
        fMk.dispatchEvent(new Event('change'));
    }

    <?php if ($flashMsg !== ''): ?>

        if (typeof showToast === 'function') {
            showToast(
                <?= json_encode($flashMsg) ?>,
                <?= json_encode($flashType) ?>
            );
        }

    <?php endif; ?>

})();
</script>

</body>
</html>

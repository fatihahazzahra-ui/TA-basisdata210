<?php
/**
 * ============================================================
 *  PLANTERA SAGELY — Konteks Mode Aplikasi (Demo vs User)
 *  Memastikan pemisahan penuh antara mode demo (data_dummy.php)
 *  dan mode user (MySQL berdasarkan $_SESSION['id_user']).
 * ============================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

$modeDemo = (($_SESSION['mode'] ?? '') === 'demo');
$isDemoMode = $modeDemo;

if ($modeDemo) {
    require_once ROOT_PATH . '/function/data_dummy.php';

    $idUser = 0;
    $user = data_user();
    $_SESSION['nama'] = $user['nama'];

    $semAktif = data_semester_aktif();
    $jumlahTugasAktif = count(array_filter(
        data_tugas(),
        fn($t) => ($t['status'] ?? '') === 'aktif'
    ));
    $streakSidebar = 12;
    $notifNavbar = function_exists('data_notifikasi') ? data_notifikasi() : [];
} else {
    require_once ROOT_PATH . '/db/koneksi.php';
    $conn = $conn ?? ($GLOBALS['conn'] ?? null);
    if (!($conn instanceof mysqli)) {
        die('Koneksi database $conn belum tersedia!');
    }

    if (empty($_SESSION['id_user'])) {
        header('Location: ' . base_url('page/login.php'));
        exit;
    }

    $idUser = (int) $_SESSION['id_user'];

    $stmtUser = mysqli_prepare(
        $conn,
        "SELECT id_user, nama, email, role, npm
         FROM users
         WHERE id_user = ?
         LIMIT 1"
    );
    if (!$stmtUser) {
        die('Gagal menyiapkan query pengguna.');
    }
    mysqli_stmt_bind_param($stmtUser, 'i', $idUser);
    mysqli_stmt_execute($stmtUser);
    $resUser = mysqli_stmt_get_result($stmtUser);
    $rowUser = mysqli_fetch_assoc($resUser);
    mysqli_stmt_close($stmtUser);

    if (!$rowUser) {
        $_SESSION = [];
        session_destroy();
        header('Location: ' . base_url('page/login.php'));
        exit;
    }

    $user = [
        'id_user' => (int) $rowUser['id_user'],
        'nama'    => $rowUser['nama'],
        'inisial' => inisial($rowUser['nama']),
        'email'   => $rowUser['email'],
        'role'    => $rowUser['role'],
        'npm'     => $rowUser['npm'] ?? '',
        'prodi'   => 'Mahasiswa',
        'ipk'     => null,
    ];

    $_SESSION['nama']  = $user['nama'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role']  = $user['role'];
    $_SESSION['npm']   = $user['npm'];
    $_SESSION['mode']  = 'user';

    // Ambil semester aktif / terbaru milik user untuk sidebar & footer
    $semAktif = null;
    $stmtSem = mysqli_prepare(
        $conn,
        "SELECT id_semester, tahun_ajaran, semester_ke, tanggal_mulai, tanggal_selesai
         FROM semesters
         WHERE id_user = ?
         ORDER BY
           CASE WHEN CURDATE() BETWEEN tanggal_mulai AND tanggal_selesai THEN 0 ELSE 1 END,
           tanggal_mulai DESC
         LIMIT 1"
    );
    if ($stmtSem) {
        mysqli_stmt_bind_param($stmtSem, 'i', $idUser);
        mysqli_stmt_execute($stmtSem);
        $resSem = mysqli_stmt_get_result($stmtSem);
        $rowSem = mysqli_fetch_assoc($resSem);
        mysqli_stmt_close($stmtSem);
        if ($rowSem) {
            $semAktif = format_semester_row($rowSem);
        }
    }

    // Hitung jumlah tugas aktif user (status != 'selesai')
    $jumlahTugasAktif = 0;
    $stmtTgs = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM assignments a
         INNER JOIN courses c ON c.id_course = a.id_course
         INNER JOIN semesters s ON s.id_semester = c.id_semester
         WHERE s.id_user = ? AND a.status <> 'selesai'"
    );
    if ($stmtTgs) {
        mysqli_stmt_bind_param($stmtTgs, 'i', $idUser);
        mysqli_stmt_execute($stmtTgs);
        $resTgs = mysqli_stmt_get_result($stmtTgs);
        $rowTgs = mysqli_fetch_assoc($resTgs);
        mysqli_stmt_close($stmtTgs);
        $jumlahTugasAktif = (int) ($rowTgs['total'] ?? 0);
    }

    // Hitung streak belajar user dari study_sessions
    $tanggalBelajarCtx = [];
    $stmtStrk = mysqli_prepare(
        $conn,
        "SELECT DISTINCT ss.tanggal
         FROM study_sessions ss
         INNER JOIN study_goals g ON g.id_goal = ss.id_goal
         WHERE g.id_user = ? AND ss.tanggal <= CURDATE()
         ORDER BY ss.tanggal DESC"
    );
    if ($stmtStrk) {
        mysqli_stmt_bind_param($stmtStrk, 'i', $idUser);
        mysqli_stmt_execute($stmtStrk);
        $resStrk = mysqli_stmt_get_result($stmtStrk);
        while ($rStrk = mysqli_fetch_assoc($resStrk)) {
            $tanggalBelajarCtx[] = $rStrk['tanggal'];
        }
        mysqli_stmt_close($stmtStrk);
    }
    $streakSidebar = hitung_streak($tanggalBelajarCtx);

    // Notifikasi dinamis dari tugas user yang mendekati deadline / terlambat (kosong jika user baru)
    $notifNavbar = [];
    $stmtNotif = mysqli_prepare(
        $conn,
        "SELECT a.id_assignment, a.judul, a.deadline, c.nama_mata_kuliah
         FROM assignments a
         INNER JOIN courses c ON c.id_course = a.id_course
         INNER JOIN semesters s ON s.id_semester = c.id_semester
         WHERE s.id_user = ?
           AND a.status <> 'selesai'
           AND a.deadline <= DATE_ADD(NOW(), INTERVAL 3 DAY)
         ORDER BY a.deadline ASC
         LIMIT 5"
    );
    if ($stmtNotif) {
        mysqli_stmt_bind_param($stmtNotif, 'i', $idUser);
        mysqli_stmt_execute($stmtNotif);
        $resNotif = mysqli_stmt_get_result($stmtNotif);
        while ($rn = mysqli_fetch_assoc($resNotif)) {
            $terlambat = strtotime($rn['deadline']) < time();
            $notifNavbar[] = [
                'id'     => (int) $rn['id_assignment'],
                'judul'  => ($terlambat ? 'Terlambat: ' : 'Deadline dekat: ') . $rn['judul'],
                'detail' => $rn['nama_mata_kuliah'] . ' · ' . date('d M H:i', strtotime($rn['deadline'])),
                'ikon'   => $terlambat ? 'fa-triangle-exclamation' : 'fa-clock',
                'waktu'  => $rn['deadline'],
                'dibaca' => false,
            ];
        }
        mysqli_stmt_close($stmtNotif);
    }
}

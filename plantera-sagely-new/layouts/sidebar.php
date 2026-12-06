<?php
/**
 * layouts/sidebar.php — navigasi samping
 */

$active_page = $active_page ?? '';
$isDemoMode  = (($_SESSION['mode'] ?? '') === 'demo');

if ($isDemoMode) {
    require_once ROOT_PATH . '/function/data_dummy.php';

    $userSidebar     = $user ?? data_user();
    $semAktifSidebar = $semAktif ?? data_semester_aktif();
    $jumlahTugasAktif = (int) ($jumlahTugasAktif ?? count(array_filter(
        data_tugas(),
        fn($t) => ($t['status'] ?? '') === 'aktif'
    )));
    $streakSidebar = (int) ($streakSidebar ?? 12);
} else {
    $namaUser = $user['nama'] ?? ($_SESSION['nama'] ?? 'Pengguna');
    $userSidebar = [
        'nama'    => $namaUser,
        'inisial' => $user['inisial'] ?? inisial($namaUser),
        'prodi'   => $user['prodi'] ?? 'Mahasiswa',
    ];
    $semAktifSidebar  = $semAktif ?? ['nama' => 'Belum ada semester'];
    $jumlahTugasAktif = (int) ($jumlahTugasAktif ?? 0);
    $streakSidebar    = (int) ($streakSidebar ?? ($streak ?? 0));
}

$nav_groups = [
    ['label' => 'Menu Utama', 'items' => [
        ['id' => 'dashboard', 'ikon' => 'fa-house', 'text' => 'Dashboard', 'href' => base_url('page/dashboard.php')],
    ]],
    ['label' => 'Akademik', 'items' => [
        ['id' => 'semester', 'ikon' => 'fa-book-open', 'text' => 'Semester & Mata Kuliah', 'href' => base_url('page/semester.php')],
        ['id' => 'jadwal', 'ikon' => 'fa-calendar-days', 'text' => 'Jadwal Kuliah', 'href' => base_url('page/jadwal.php')],
        ['id' => 'materi', 'ikon' => 'fa-folder-open', 'text' => 'Materi Perkuliahan', 'href' => base_url('page/materi.php')],
    ]],
    ['label' => 'Produktivitas', 'items' => [
        ['id' => 'tugas', 'ikon' => 'fa-list-check', 'text' => 'Tugas & Deadline', 'href' => base_url('page/tugas.php'), 'count' => $jumlahTugasAktif],
        ['id' => 'goals', 'ikon' => 'fa-bullseye', 'text' => 'Study Goals', 'href' => base_url('page/goals.php')],
        ['id' => 'sessions', 'ikon' => 'fa-stopwatch', 'text' => 'Study Sessions', 'href' => base_url('page/sessions.php')],
    ]],
    ['label' => 'Karier', 'items' => [
        ['id' => 'cv', 'ikon' => 'fa-file-lines', 'text' => 'CV Builder', 'href' => base_url('page/cv-builder.php')],
    ]],
];
?>

<!DOCTYPE html>
<html lang="id">
<?php include ROOT_PATH . '/layouts/head.php'; ?>
<body>
<div class="app-layout">

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <a href="<?= base_url('page/dashboard.php') ?>" class="brand-logo" aria-label="Beranda Plantera Sagely">
            <img src="<?= asset('img/logo.svg') ?>" alt="Logo Plantera Sagely">
        </a>
        <a href="<?= base_url('page/dashboard.php') ?>">
            <div class="brand-nama">Plantera <em>Sagely</em></div>
            <div class="brand-tag">Academic Planner</div>
        </a>
        <button type="button" class="sidebar-close" data-sidebar-close aria-label="Tutup menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <nav class="sidebar-body">
        <?php foreach ($nav_groups as $grup): ?>
            <div class="nav-label"><?= e($grup['label']) ?></div>
            <?php foreach ($grup['items'] as $item): $navAktif = $active_page === $item['id']; ?>
                <a href="<?= e($item['href']) ?>" class="nav-link <?= $navAktif ? 'active' : '' ?>">
                    <span class="nav-ico"><i class="fa-solid <?= e($item['ikon']) ?>"></i></span>
                    <span class="nav-text"><?= e($item['text']) ?></span>
                    <?php if (!empty($item['count'])): ?>
                        <span class="nav-count"><?= (int) $item['count'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="streak-card">
            <span class="streak-ico"><i class="fa-solid fa-fire"></i></span>
            <div>
                <?php if ($isDemoMode): ?>
                    <b>Streak <?= (int) $streakSidebar ?> hari</b>
                    <span>Belajar konsisten sejak 18 Nov</span>
                <?php else: ?>
                    <b>Streak <?= (int) $streakSidebar ?> hari</b>
                    <span><?= $streakSidebar > 0 ? 'Pertahankan konsistensimu!' : 'Mulai perjalanan belajarmu!' ?></span>
                <?php endif; ?>
            </div>
        </div>
        <a href="<?= base_url('page/cv-builder.php') ?>" class="sidebar-user">
            <span class="avatar avatar-44"><?= e($userSidebar['inisial']) ?></span>
            <span>
                <span class="u-nama block"><?= e($userSidebar['nama']) ?></span>
                <span class="u-role"><?= e($userSidebar['prodi']) ?> · <?= e($semAktifSidebar['nama'] ?? 'Belum ada semester') ?></span>
            </span>
            <span class="btn-logout" role="button" data-logout data-logout-url="<?= e(base_url('page/logout.php')) ?>" title="Keluar">
                <i class="fa-solid fa-arrow-right-from-bracket"></i>
            </span>
        </a>
    </div>
</aside>
<div class="sidebar-overlay" data-sidebar-overlay></div>

<main class="main">

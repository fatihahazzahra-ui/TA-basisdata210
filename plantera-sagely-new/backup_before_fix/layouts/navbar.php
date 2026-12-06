
<?php
/**
 * layouts/navbar.php — bilah atas
 * Variabel: $page_title, $page_subtitle (opsional)
 */

$isDemoMode = ($_SESSION['mode'] ?? '') === 'demo';

if ($isDemoMode) {
    // MODE DEMO: gunakan data dummy
    require_once ROOT_PATH . '/function/data_dummy.php';

    $user = data_user();

    $notif = function_exists('data_notifikasi')
        ? data_notifikasi()
        : [];

} else {
    // MODE USER: gunakan data dari session login
    $namaUser = $_SESSION['nama'] ?? 'Pengguna';
    $emailUser = $_SESSION['email'] ?? '';

    // Membuat inisial nama pengguna
    $namaBagian = preg_split('/\s+/', trim($namaUser));
    $inisial = '';

    foreach (array_slice($namaBagian, 0, 2) as $bagian) {
        $inisial .= strtoupper(substr($bagian, 0, 1));
    }

    $user = [
        'nama' => $namaUser,
        'inisial' => $inisial ?: 'U',
        'email' => $emailUser,
        'npm' => $_SESSION['npm'] ?? 'Mahasiswa'
    ];

    // Pengguna baru belum memiliki notifikasi
    $notif = [];
}

// Pastikan notifikasi berbentuk array
if (!is_array($notif)) {
    $notif = [];
}

$belumDibaca = count(array_filter(
    $notif,
    fn($n) => empty($n['dibaca'])
));
?>

<header class="navbar">
    <button type="button" class="btn-hamburger" data-sidebar-open aria-label="Buka menu">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="navbar-title">
        <h1><?= e($page_title ?? 'Dashboard') ?></h1>

        <?php if (!empty($page_subtitle)): ?>
            <p><?= e($page_subtitle) ?></p>
        <?php endif; ?>
    </div>

    <div class="navbar-actions">

        <label class="nav-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input
                type="text"
                placeholder="Cari mata kuliah, tugas, materi…"
                data-nav-search
            >
        </label>

        <!-- Dropdown notifikasi -->
        <div class="dropdown" data-dropdown>
            <button
                type="button"
                class="nav-ico-btn"
                data-dropdown-toggle
                aria-label="Notifikasi"
            >
                <i class="fa-regular fa-bell"></i>

                <?php if ($belumDibaca > 0): ?>
                    <span class="dot"></span>
                <?php endif; ?>
            </button>

            <div class="dd-menu dd-notif">
                <div class="flex between" style="padding: 10px 12px 6px;">
                    <strong style="font-size: 14px;">Notifikasi</strong>

                    <button
                        type="button"
                        class="btn btn-ghost btn-sm"
                        data-demo="Semua notifikasi ditandai sudah dibaca"
                    >
                        Tandai dibaca
                    </button>
                </div>

                <div class="dd-sep"></div>

                <div class="dd-notif-list">
                    <?php if (empty($notif)): ?>

                        <div style="padding: 18px 12px; text-align: center;">
                            <i class="fa-regular fa-bell-slash"></i>
                            <p>Belum ada notifikasi.</p>
                        </div>

                    <?php else: ?>

                        <?php foreach ($notif as $n): ?>
                            <a
                                href="#"
                                class="dd-notif-item <?= !empty($n['dibaca']) ? '' : 'belum' ?>"
                                onclick="return false;"
                            >
                                <span class="n-ico">
                                    <i class="fa-solid <?= e($n['ikon'] ?? 'fa-bell') ?>"></i>
                                </span>

                                <span>
                                    <span class="n-judul block">
                                        <?= e($n['judul'] ?? 'Notifikasi') ?>
                                    </span>

                                    <span class="n-detail block">
                                        <?= e($n['detail'] ?? '') ?>
                                    </span>

                                    <span class="n-waktu block">
                                        <?php
                                        if (function_exists('waktu_relatif')) {
                                            echo e(waktu_relatif($n['waktu'] ?? ''));
                                        }
                                        ?>
                                    </span>
                                </span>
                            </a>
                        <?php endforeach; ?>

                    <?php endif; ?>
                </div>

                <div class="dd-sep"></div>

                <button
                    type="button"
                    class="dd-item"
                    data-demo="Halaman semua notifikasi tersedia setelah backend selesai"
                >
                    <i class="fa-solid fa-inbox"></i>
                    Lihat semua notifikasi
                </button>
            </div>
        </div>

        <!-- Dropdown profil -->
        <div class="dropdown" data-dropdown>

            <button type="button" class="nav-user" data-dropdown-toggle>
                <span class="avatar avatar-40">
                    <?= e($user['inisial'] ?? 'U') ?>
                </span>

                <span class="u-info" style="text-align: left;">
                    <span class="u-nama block">
                        <?= e($user['nama'] ?? 'Pengguna') ?>
                    </span>

                    <span class="u-role">
                        <?= e($user['npm'] ?? 'Mahasiswa') ?>
                    </span>
                </span>

                <i class="fa-solid fa-chevron-down"></i>
            </button>

            <div class="dd-menu">
                <div class="dd-head">
                    <?= e($user['email'] ?? '') ?>
                </div>

                <button
                    type="button"
                    class="dd-item"
                    data-demo="Halaman profil menyusul setelah backend selesai"
                >
                    <i class="fa-regular fa-user"></i>
                    Profil Saya
                </button>

                <button
                    type="button"
                    class="dd-item"
                    data-demo="Halaman pengaturan menyusul setelah backend selesai"
                >
                    <i class="fa-solid fa-gear"></i>
                    Pengaturan
                </button>

                <div class="dd-sep"></div>

                <a href="<?= base_url('page/login.php') ?>" class="dd-item danger">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    Keluar
                </a>
            </div>

        </div>
    </div>
</header>
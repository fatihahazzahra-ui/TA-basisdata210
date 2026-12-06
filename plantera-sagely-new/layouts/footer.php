<?php
/**
 * layouts/footer.php — kaki halaman
 */

$isDemoMode = (($_SESSION['mode'] ?? '') === 'demo');

if ($isDemoMode) {
    require_once ROOT_PATH . '/function/data_dummy.php';

    $semFooter = $semAktif ?? (function_exists('data_semester_aktif') ? data_semester_aktif() : []);

    $infoSemester = trim(
        ($semFooter['periode'] ?? '') . ' ' .
        ($semFooter['tahun'] ?? '')
    );
    if ($infoSemester === '') {
        $infoSemester = 'Mode Demo';
    }
} else {
    $semFooter = $semAktif ?? [];

    if (!empty($semFooter)) {
        $semesterKe  = $semFooter['semester_ke'] ?? '';
        $tahunAjaran = $semFooter['tahun_ajaran'] ?? ($semFooter['tahun'] ?? '');

        $infoSemester = trim(
            ($semesterKe !== '' ? 'Semester ' . $semesterKe . ' · ' : '') .
            $tahunAjaran
        );

        if ($infoSemester === '') {
            $infoSemester = 'Semester belum lengkap';
        }
    } else {
        $infoSemester = 'Belum ada semester';
    }
}
?>

<footer class="app-footer">
    <span>
        <span class="f-brand">Plantera Sagely</span>
        · <?= e(defined('APP_TAGLINE') ? APP_TAGLINE : 'Academic Planner') ?>
        · v<?= e(defined('APP_VERSION') ? APP_VERSION : '1.0') ?>
    </span>

    <span class="text-xs">
        <?= e($infoSemester) ?>
    </span>

    <nav class="f-links">
        <a href="#" onclick="return false;" data-demo="Halaman bantuan menyusul">
            Bantuan
        </a>

        <a href="#" onclick="return false;" data-demo="Halaman kebijakan menyusul">
            Kebijakan Privasi
        </a>

        <a href="#" onclick="return false;" data-demo="Halaman tentang menyusul">
            Tentang
        </a>
    </nav>
</footer>
</main>
</div><!-- /.app-layout -->
</body>
</html>

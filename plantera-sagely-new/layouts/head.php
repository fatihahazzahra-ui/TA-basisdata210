<?php
/**
 * layouts/head.php — bagian <head> bersama seluruh halaman
 * Variabel yang dibutuhkan : $page_title
 * Variabel opsional        : $extra_css (array path css tambahan)
 */
$extra_css = $extra_css ?? [];
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Plantera Sagely — Personal Academic Planner Mahasiswa. Kelola jadwal, tugas, target belajar, dan CV kamu dalam satu tempat.">
    <title><?= e($page_title ?? 'Dashboard') ?> · <?= APP_NAME ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('img/logo.svg') ?>">

    <!-- Font: Playfair Display (judul) + DM Sans (body) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">

    <!-- Ikon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- CSS utama + css halaman -->
    <link rel="stylesheet" href="<?= asset('style/style.css') ?>">
    <?php foreach ($extra_css as $css): ?>
    <link rel="stylesheet" href="<?= asset('style/' . $css) ?>">
    <?php endforeach; ?>
</head>

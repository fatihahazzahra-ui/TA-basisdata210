<?php
/**
 * page/jadwal.php — jadwal kuliah mingguan (timetable)
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$semAktif = data_semester_aktif();
$matkul   = data_matkul($semAktif['id']);

$hariList   = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
$hariIni    = HARI_INDO[(int) date('N')];
$jamSekarang = (int) date('G') + ((int) date('i')) / 60;

/* Kumpulkan seluruh sesi kelas mingguan */
$semuaSesi = [];
foreach ($matkul as $mk) {
    foreach ($mk['jadwal'] as $j) {
        $j['mk'] = $mk;
        $semuaSesi[] = $j;
    }
}
usort($semuaSesi, fn($a, $b) => strcmp($a['mulai'], $b['mulai']));

/* Statistik */
$jumlahSesi = count($semuaSesi);
$totalJam   = 0;
$jamPerHari = array_fill_keys($hariList, 0);
foreach ($semuaSesi as $s) {
    $durasi = jam_ke_desimal($s['selesai']) - jam_ke_desimal($s['mulai']);
    $totalJam += $durasi;
    $jamPerHari[$s['hari']] = ($jamPerHari[$s['hari']] ?? 0) + $durasi;
}
arsort($jamPerHari);
$hariTerpadat = array_key_first($jamPerHari);
$totalSks = array_sum(array_column($matkul, 'sks'));

/* Kelas berikutnya */
$kelasBerikut = null;
if (in_array($hariIni, $hariList, true)) {
    foreach ($semuaSesi as $s) {
        if ($s['hari'] === $hariIni && jam_ke_desimal($s['mulai']) > $jamSekarang) { $kelasBerikut = $s; break; }
    }
}
if (!$kelasBerikut) {
    foreach ($semuaSesi as $s) { if ($s['hari'] !== $hariIni) { $kelasBerikut = $s; $kelasBerikut['besok'] = true; break; } }
}

/* Posisi blok */
const JAM_AWAL = 7;   // jam mulai grid
const TINGGI_JAM = 56; // px per jam

$page_title    = 'Jadwal Kuliah';
$page_subtitle = 'Semester ' . $semAktif['periode'] . ' ' . $semAktif['tahun'] . ' · minggu berjalan';
$active_page   = 'jadwal';
$extra_css     = ['jadwal.css'];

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
            <button type="button" class="btn btn-outline" data-demo="Sinkronisasi jadwal ke Google Calendar menyusul">
                <i class="fa-regular fa-calendar-plus"></i> Sinkron kalender
            </button>
        </div>
    </div>

    <!-- Kelas berikutnya -->
    <?php if ($kelasBerikut): ?>
        <section class="next-class mb-3">
            <span class="nc-ikon"><i class="fa-solid fa-chalkboard"></i></span>
            <div>
                <div class="nc-label"><?= isset($kelasBerikut['besok']) ? 'Kelas pertama besok' : 'Kelas berikutnya hari ini' ?></div>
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
                                <div class="tt-time"><?= str_pad($jam, 2, '0', STR_PAD_LEFT) ?>:00</div>
                            <?php endfor; ?>
                        </div>

                        <?php foreach ($hariList as $h): ?>
                            <div class="tt-col <?= $h === $hariIni ? 'hari-ini-col' : '' ?>">
                                <?php foreach ($semuaSesi as $s): if ($s['hari'] !== $h) continue; ?>
                                    <?php
                                        $top    = (jam_ke_desimal($s['mulai']) - JAM_AWAL) * TINGGI_JAM + 3;
                                        $tinggi = (jam_ke_desimal($s['selesai']) - jam_ke_desimal($s['mulai'])) * TINGGI_JAM - 6;
                                    ?>
                                    <div class="tt-block <?= $s['tipe'] === 'Praktikum' ? 'praktikum' : '' ?>"
                                         style="top: <?= $top ?>px; height: <?= $tinggi ?>px; --bc: <?= e($s['mk']['warna']) ?>; --bs: <?= e($s['mk']['warna_soft']) ?>;"
                                         title="<?= e($s['mk']['nama']) ?> — <?= e($s['mk']['dosen']) ?>"
                                         data-demo="Detail sesi kelas menyusul setelah backend selesai">
                                        <div class="tb-kode">
                                            <i class="fa-solid <?= $s['tipe'] === 'Praktikum' ? 'fa-flask' : 'fa-chalkboard' ?>"></i>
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
                    <span class="lg-item"><span class="lg-strip"></span> Praktikum</span>
                </div>
            </section>

            <!-- List ringkas untuk mobile -->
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
                                <div class="today-row" data-demo="Detail sesi kelas menyusul setelah backend selesai">
                                    <span class="today-jam"><?= e(substr($s['mulai'], 0, 5)) ?><br><?= e(substr($s['selesai'], 0, 5)) ?></span>
                                    <span class="deadline-garis" style="background: <?= e($s['mk']['warna']) ?>;"></span>
                                    <div class="today-info">
                                        <b><?= e($s['mk']['nama']) ?></b>
                                        <span><?= e($s['tipe']) ?> · <?= e($s['ruang']) ?></span>
                                    </div>
                                    <span class="badge badge-outline"><?= e($s['mk']['kode']) ?></span>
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
                            $mulai = jam_ke_desimal($s['mulai']); $selesai = jam_ke_desimal($s['selesai']);
                            $status = $jamSekarang < $mulai ? 'akan' : ($jamSekarang <= $selesai ? 'berlangsung' : 'selesai');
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
                    <div class="target-item">
                        <div class="t-head">
                            <b><?= e($h) ?><?= $h === $hariTerpadat ? ' <span class="badge badge-clay">Terpadat</span>' : '' ?></b>
                            <span class="t-persen"><?= number_format($jamPerHari[$h] ?? 0, 1) ?> jam</span>
                        </div>
                        <div class="progress"><div class="progress-bar <?= $h === $hariTerpadat ? 'clay' : '' ?>" style="width: <?= round(($jamPerHari[$h] ?? 0) / max($jamPerHari) * 100) ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>
    </div>

    <!-- Statistik singkat -->
    <section class="grid grid-4 mt-3">
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--sage-100); color: var(--sage-700);"><i class="fa-solid fa-book-open"></i></span>
            <div><div class="s-nilai"><?= $totalSks ?> <small style="font-size:13px;color:var(--muted);">SKS</small></div><div class="s-label">Diambil semester ini</div></div>
        </div>
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-layer-group"></i></span>
            <div><div class="s-nilai"><?= $jumlahSesi ?></div><div class="s-label">Sesi kelas per minggu</div></div>
        </div>
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--teal-soft); color: var(--teal);"><i class="fa-regular fa-clock"></i></span>
            <div><div class="s-nilai"><?= number_format($totalJam, 1) ?> jam</div><div class="s-label">Total jam kelas mingguan</div></div>
        </div>
        <div class="card stat-card">
            <span class="stat-ico" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-fire-flame-curved"></i></span>
            <div><div class="s-nilai" style="font-size:19px;"><?= e($hariTerpadat) ?></div><div class="s-label">Hari paling padat (<?= number_format($jamPerHari[$hariTerpadat], 1) ?> jam)</div></div>
        </div>
    </section>
</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
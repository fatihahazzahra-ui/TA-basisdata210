<?php
/**
 * page/dashboard.php — ringkasan aktivitas akademik
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$page_title    = 'Dashboard';
$page_subtitle = 'Ringkasan semester kamu hari ini';
$active_page   = 'dashboard';
$extra_css     = ['dashboard.css'];

$user     = data_user();
$semAktif = data_semester_aktif();
$matkul   = data_matkul($semAktif['id']);
$tugas    = data_tugas();
$kutipan  = data_kutipan();

/* --- Statistik --- */
$tugasAktif    = array_values(array_filter($tugas, fn($t) => $t['status'] === 'aktif'));
$tugasSelesai  = array_values(array_filter($tugas, fn($t) => $t['status'] === 'selesai'));
$tugasTerlambat= array_values(array_filter($tugas, fn($t) => $t['status'] === 'terlambat'));
$totalSks      = array_sum(array_column($matkul, 'sks'));

/* --- Deadline terdekat --- */
$tugasUrut = $tugasAktif;
usort($tugasUrut, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));
$deadlineTerdekat = array_slice($tugasUrut, 0, 4);

/* --- Jadwal hari ini --- */
$hariIni     = HARI_INDO[(int) date('N')];
$jamSekarang = (int) date('G') + ((int) date('i')) / 60;

function kumpulkan_jadwal_hari(string $hari, array $matkul): array
{
    $hasil = [];
    foreach ($matkul as $mk) {
        foreach ($mk['jadwal'] as $j) {
            if ($j['hari'] === $hari) {
                $j['mk'] = $mk;
                $hasil[] = $j;
            }
        }
    }
    usort($hasil, fn($a, $b) => strcmp($a['mulai'], $b['mulai']));
    return $hasil;
}

$jadwalHariIni = kumpulkan_jadwal_hari($hariIni, $matkul);
$judulJadwal = 'Jadwal Hari Ini · ' . $hariIni;

/* Jika hari ini libur, tampilkan jadwal hari terdekat berikutnya */
if (!$jadwalHariIni) {
    $urutanHari = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $n = (int) date('N');
    for ($i = 1; $i <= 7; $i++) {
        $kandidat = $urutanHari[(($n - 1 + $i) % 7) + 1];
        $jadwalHariIni = kumpulkan_jadwal_hari($kandidat, $matkul);
        if ($jadwalHariIni) {
            $judulJadwal = 'Jadwal ' . $kandidat . ' (hari ini libur)';
            break;
        }
    }
}

/* --- Statistik belajar mingguan --- */
$statMinggu = data_statistik_mingguan();
$totalJam   = array_sum(array_column($statMinggu, 'jam'));
$maxJam     = max(array_column($statMinggu, 'jam'));
$idxHariIni = (int) date('N'); /* Senin=1 … Minggu=7 — urutan sama dengan data_statistik_mingguan */
$hariTerproduktif = array_reduce($statMinggu, fn($a, $b) => $b['jam'] > $a['jam'] ? $b : $a, ['hari' => '—', 'jam' => 0]);

/* --- Goals untuk kartu target --- */
$goals = array_slice(data_goals(), 0, 3);

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <!-- Sapaan -->
    <section class="dash-hero mb-3">
        <div class="hero-teks">
            <span class="badge"><i class="fa-regular fa-calendar"></i> <?= e(tanggal_indo(date('Y-m-d'), true)) ?></span>
            <h2><?= e(sapaan()) ?>, <em><?= e(explode(' ', $user['nama'])[0]) ?></em></h2>
            <p><?= e($semAktif['nama']) ?> · <?= e($semAktif['periode']) ?> <?= e($semAktif['tahun']) ?> — kamu punya
               <strong><?= count($tugasAktif) ?> tugas aktif</strong> dan <strong><?= count($jadwalHariIni) ?> kelas</strong> di jadwal hari ini.</p>
            <div class="hero-aksi">
                <a href="<?= base_url('page/sessions.php') ?>" class="btn btn-putih"><i class="fa-solid fa-play"></i> Mulai sesi belajar</a>
                <a href="<?= base_url('page/tugas.php') ?>" class="btn btn-garis"><i class="fa-solid fa-list-check"></i> Lihat semua tugas</a>
            </div>
        </div>
        <div class="hero-ring">
            <div class="ring-inner">
                <b>75%</b>
                <span>Progres<br>semester</span>
            </div>
        </div>
    </section>

    <!-- Statistik -->
    <section class="grid grid-4 mb-3">
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--sage-100); color: var(--sage-700);"><i class="fa-solid fa-graduation-cap"></i></span>
            <div>
                <div class="s-nilai"><?= number_format($user['ipk'], 2) ?></div>
                <div class="s-label">IPK kumulatif</div>
                <span class="s-trend up"><i class="fa-solid fa-arrow-trend-up"></i> +0,04 dari lalu</span>
            </div>
        </div>
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-book-open"></i></span>
            <div>
                <div class="s-nilai"><?= $totalSks ?> <small style="font-size:14px;color:var(--muted);font-weight:600;">SKS</small></div>
                <div class="s-label"><?= count($matkul) ?> mata kuliah semester ini</div>
                <span class="s-trend netral"><i class="fa-solid fa-circle-info"></i> 20 SKS maksimal</span>
            </div>
        </div>
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-list-check"></i></span>
            <div>
                <div class="s-nilai"><?= count($tugasAktif) ?></div>
                <div class="s-label">Tugas aktif perlu dikerjakan</div>
                <span class="s-trend down"><i class="fa-solid fa-clock"></i> 2 deadline minggu ini</span>
            </div>
        </div>
        <div class="card stat-card card-hover">
            <span class="stat-ico" style="background: var(--amber-soft); color: var(--amber);"><i class="fa-solid fa-fire"></i></span>
            <div>
                <div class="s-nilai">12 <small style="font-size:14px;color:var(--muted);font-weight:600;">hari</small></div>
                <div class="s-label">Streak belajar berjalan</div>
                <span class="s-trend up"><i class="fa-solid fa-award"></i> Rekor terbaikmu</span>
            </div>
        </div>
    </section>

    <!-- Konten dua kolom -->
    <div class="dash-grid">
        <!-- Kolom kiri -->
        <div class="dash-kolom">

            <!-- Grafik fokus mingguan -->
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Fokus Minggu Ini</h3>
                        <p class="sub">Total jam belajar tercatat per hari</p>
                    </div>
                    <div class="right">
                        <span class="badge badge-sage"><i class="fa-solid fa-stopwatch"></i> <?= number_format($totalJam, 1) ?> jam</span>
                    </div>
                </div>
                <div class="bar-chart">
                    <?php foreach ($statMinggu as $i => $s): ?>
                        <div class="bar-col <?= $s['hari'] === $hariTerproduktif['hari'] ? 'tertinggi' : '' ?> <?= $i + 1 === $idxHariIni ? 'hari-ini' : '' ?>">
                            <span class="bar-nilai"><?= number_format($s['jam'], 1) ?></span>
                            <div class="bar" style="height: <?= max(4, round($s['jam'] / $maxJam * 100)) ?>%" title="<?= e($s['hari']) ?>: <?= number_format($s['jam'], 1) ?> jam"></div>
                            <span class="bar-label"><?= e($s['hari']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="chart-foot">
                    <div class="cf-item"><b><?= number_format($totalJam, 1) ?> jam</b><span>Total minggu ini</span></div>
                    <div class="cf-item"><b><?= number_format($totalJam / 7, 1) ?> jam</b><span>Rata-rata per hari</span></div>
                    <div class="cf-item"><b><?= e($hariTerproduktif['hari']) ?>·<?= number_format($hariTerproduktif['jam'], 1) ?> jam</b><span>Hari paling produktif</span></div>
                </div>
            </section>

            <!-- Jadwal hari ini -->
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3><?= e($judulJadwal) ?></h3>
                        <p class="sub"><?= count($jadwalHariIni) ?> sesi kelas terjadwal</p>
                    </div>
                    <div class="right">
                        <a href="<?= base_url('page/jadwal.php') ?>" class="link-arrow">Jadwal penuh <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
                <?php if (!$jadwalHariIni): ?>
                    <div class="empty">
                        <div class="e-ico"><i class="fa-solid fa-mug-hot"></i></div>
                        <h4>Tidak ada kelas</h4>
                        <p>Waktu yang pas untuk mengejar tugas atau istirahat sejenak.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($jadwalHariIni as $j): ?>
                        <?php
                            $mulai   = jam_ke_desimal($j['mulai']);
                            $selesai = jam_ke_desimal($j['selesai']);
                            $tampilkanHariIni = str_contains($judulJadwal, 'Hari Ini');
                            $status = !$tampilkanHariIni ? null : ($jamSekarang < $mulai ? 'akan' : ($jamSekarang <= $selesai ? 'berlangsung' : 'selesai'));
                        ?>
                        <div class="today-row <?= $status === 'berlangsung' ? 'berlangsung' : '' ?>">
                            <span class="today-jam"><?= e(substr($j['mulai'], 0, 5)) ?><br><?= e(substr($j['selesai'], 0, 5)) ?></span>
                            <span class="deadline-garis" style="background: <?= e($j['mk']['warna']) ?>;"></span>
                            <div class="today-info">
                                <b><?= e($j['mk']['nama']) ?></b>
                                <span><?= e($j['tipe']) ?> · <?= e($j['ruang']) ?> · <?= e($j['mk']['dosen']) ?></span>
                            </div>
                            <?php if ($status === 'berlangsung'): ?>
                                <span class="badge badge-dark"><i class="fa-solid fa-circle-play"></i> Berlangsung</span>
                            <?php elseif ($status === 'selesai'): ?>
                                <span class="badge badge-cream"><i class="fa-solid fa-check"></i> Selesai</span>
                            <?php elseif ($status === 'akan'): ?>
                                <span class="badge badge-amber">Akan datang</span>
                            <?php else: ?>
                                <span class="badge badge-outline"><?= e($j['hari']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </div>

        <!-- Kolom kanan -->
        <div class="dash-kolom">

            <!-- Deadline terdekat -->
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Deadline Terdekat</h3>
                        <p class="sub">Jangan sampai terlewat</p>
                    </div>
                    <div class="right">
                        <a href="<?= base_url('page/tugas.php') ?>" class="link-arrow">Semua <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
                <?php foreach ($deadlineTerdekat as $t): ?>
                    <?php $mk = data_matkul_by_id($t['matkul_id']); $dl = label_deadline($t['deadline']); ?>
                    <div class="deadline-row">
                        <span class="deadline-garis" style="background: <?= e($mk['warna']) ?>;"></span>
                        <div class="deadline-info">
                            <b class="clamp-2"><?= e($t['judul']) ?></b>
                            <span class="d-mk"><?= e($mk['kode']) ?> · <?= e($mk['nama']) ?></span>
                            <span class="d-tenggat"><i class="fa-regular fa-clock"></i> <?= e(tanggal_indo(date('Y-m-d', strtotime($t['deadline'])))) ?> · <?= e(date('H:i', strtotime($t['deadline']))) ?></span>
                        </div>
                        <span class="badge dl-<?= e($dl['kelas']) ?>"><?= e($dl['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </section>

            <!-- Target semester -->
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Target & Goals</h3>
                        <p class="sub">Progres berjalan</p>
                    </div>
                    <div class="right">
                        <a href="<?= base_url('page/goals.php') ?>" class="link-arrow">Detail <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                </div>
                <?php foreach ($goals as $g): ?>
                    <div class="target-item">
                        <div class="t-head">
                            <b><?= e($g['judul']) ?></b>
                            <span class="t-persen"><?= $g['progres'] ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar" style="width: <?= $g['progres'] ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </section>
        </div>
    </div>

    <!-- Kutipan motivasi -->
    <section class="quote-banner mt-3">
        <span class="q-iko"><i class="fa-solid fa-quote-left"></i></span>
        <div>
            <blockquote>“<?= e($kutipan['teks']) ?>”</blockquote>
            <cite>— <?= e($kutipan['oleh']) ?> · Sumber motivasi hari ini</cite>
        </div>
    </section>

</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
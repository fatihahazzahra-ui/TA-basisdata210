<?php
/**
 * page/sessions.php — sesi belajar (pomodoro + riwayat)
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$semAktif = data_semester_aktif();
$matkul   = data_matkul($semAktif['id']);
$sesi     = data_sessions();
$stat     = data_statistik_mingguan();

/* Statistik */
$totalJamMinggu = array_sum(array_column($stat, 'jam'));
$jumlahSesi     = count($sesi);
$avgDurasi      = round(array_sum(array_column($sesi, 'durasi')) / max($jumlahSesi, 1));
$jamHariIni     = 2.0;

$page_title    = 'Study Sessions';
$page_subtitle = 'Belajar fokus dengan ritme pomodoro';
$active_page   = 'sessions';
$extra_css     = ['sessions.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Study Sessions</h2>
            <p class="sub">Mulai sesi fokus, catat progres, dan bangun streak belajarmu.</p>
        </div>
        <div class="actions">
            <button type="button" class="btn btn-outline" data-demo="Statistik bulanan menyusul">
                <i class="fa-solid fa-chart-simple"></i> Statistik bulan
            </button>
            <button type="button" class="btn btn-primary" data-modal-open="#modalCatatSesi">
                <i class="fa-solid fa-pen"></i> Catat Sesi Manual
            </button>
        </div>
    </div>

    <div class="sessions-grid">

        <!-- ===== Kolom kiri: Timer pomodoro ===== -->
        <section class="card pomo-kartu">
            <div class="tabs pomo-mode" id="pomoMode">
                <button type="button" class="tab-btn active" data-durasi="1500">Fokus 25</button>
                <button type="button" class="tab-btn" data-durasi="300">Istirahat 5</button>
                <button type="button" class="tab-btn" data-durasi="900">Panjang 15</button>
            </div>

            <div class="pomo-ring-wrap" id="pomoWrap">
                <div class="pomo-ring" id="pomoRing" style="--p: 100;"></div>
                <div class="pomo-dalam">
                    <span class="pomo-status" id="pomoStatus">Siap fokus</span>
                    <span class="pomo-waktu" id="pomoWaktu">25:00</span>
                </div>
            </div>

            <div class="pomo-kontrol">
                <button type="button" class="btn btn-ghost btn-ico" id="pomoReset" title="Reset"><i class="fa-solid fa-rotate-left"></i></button>
                <button type="button" class="btn btn-primary btn-lg btn-pomo-utama" id="pomoToggle">
                    <i class="fa-solid fa-play"></i> Mulai Fokus
                </button>
                <button type="button" class="btn btn-ghost btn-ico" id="pomoSkip" title="Lewati"><i class="fa-solid fa-forward"></i></button>
            </div>

            <div class="pomo-titik" id="pomoTitik">
                <span></span><span></span><span></span><span></span>
            </div>
            <p class="pomo-titik-label">1 siklus = 4 sesi fokus · setiap sesi selesai otomatis tercatat</p>

            <!-- Detail sesi -->
            <div class="pomo-info">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Mata kuliah yang dipelajari</label>
                    <select id="sesiMk" class="form-control">
                        <?php foreach ($matkul as $mk): ?>
                            <option value="<?= $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Catatan sesi (opsional)</label>
                    <input type="text" id="sesiCatatan" class="form-control" placeholder="cth. Latihan soal modul 6">
                </div>
            </div>

            <!-- Sesi hari ini -->
            <div class="pomo-hari-ini">
                <h4><i class="fa-solid fa-clipboard-list" style="color: var(--sage-600);"></i> Sesi tercatat hari ini <span class="badge badge-cream" id="jmlHariIni">1</span></h4>
                <div id="sesiHariIni">
                    <div class="sesi-mini">
                        <span class="sm-ikon"><i class="fa-solid fa-book-open"></i></span>
                        <div>
                            <b>Pemrograman Web</b>
                            <span>25 mnt · fokus tinggi · pagi</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== Kolom kanan ===== -->
        <div class="sessions-kanan">

            <!-- Statistik -->
            <section class="grid grid-2" style="gap: 14px;">
                <div class="card stat-card card-hover" style="padding: 18px;">
                    <span class="stat-ico" style="background: var(--sage-100); color: var(--sage-700);"><i class="fa-regular fa-clock"></i></span>
                    <div><div class="s-nilai" style="font-size: 21px;"><?= number_format($totalJamMinggu, 1) ?> jam</div><div class="s-label">Belajar minggu ini</div></div>
                </div>
                <div class="card stat-card card-hover" style="padding: 18px;">
                    <span class="stat-ico" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-check"></i></span>
                    <div><div class="s-nilai" style="font-size: 21px;"><?= $jumlahSesi ?></div><div class="s-label">Sesi selesai</div></div>
                </div>
                <div class="card stat-card card-hover" style="padding: 18px;">
                    <span class="stat-ico" style="background: var(--amber-soft); color: var(--amber);"><i class="fa-solid fa-fire"></i></span>
                    <div><div class="s-nilai" style="font-size: 21px;">12 hari</div><div class="s-label">Streak berjalan</div></div>
                </div>
                <div class="card stat-card card-hover" style="padding: 18px;">
                    <span class="stat-ico" style="background: var(--teal-soft); color: var(--teal);"><i class="fa-solid fa-hourglass-half"></i></span>
                    <div><div class="s-nilai" style="font-size: 21px;"><?= $avgDurasi ?> mnt</div><div class="s-label">Rata-rata durasi</div></div>
                </div>
            </section>

            <!-- Riwayat sesi -->
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Riwayat Sesi</h3>
                        <p class="sub"><?= $jumlahSesi ?> sesi terakhir tercatat</p>
                    </div>
                    <div class="right">
                        <button type="button" class="btn btn-ghost btn-sm" data-demo="Ekspor riwayat ke CSV menyusul">
                            <i class="fa-solid fa-download"></i> Ekspor
                        </button>
                    </div>
                </div>
                <div class="table-wrap" style="box-shadow: none;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Mata Kuliah</th>
                                <th>Durasi</th>
                                <th>Fokus</th>
                                <th>Waktu</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sesi as $s): ?>
                                <?php $mk = data_matkul_by_id($s['matkul_id']); ?>
                                <tr>
                                    <td>
                                        <b style="color: var(--ink);"><?= e($mk['nama']) ?></b>
                                        <?php if (!empty($s['catatan'])): ?>
                                            <div class="text-xs text-muted ellipsis" style="max-width: 220px;"><?= e($s['catatan']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge badge-white"><?= format_durasi((int) $s['durasi']) ?></span></td>
                                    <td>
                                        <span class="fokus-rating" title="Tingkat fokus <?= $s['fokus'] ?>/5">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fa-solid fa-circle <?= $i <= $s['fokus'] ? 'isi' : '' ?>"></i>
                                            <?php endfor; ?>
                                        </span>
                                    </td>
                                    <td class="text-xs text-muted"><?= e(waktu_relatif($s['tanggal'])) ?></td>
                                    <td>
                                        <button type="button" class="btn btn-ghost btn-ico" data-demo="Sesi dihapus (mode dummy)" aria-label="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</div>

<!-- Modal catat sesi manual -->
<div class="modal-backdrop" id="modalCatatSesi">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Catat Sesi Manual</h3>
                <p>Mode dummy — data belum tersimpan</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form data-demo-form="Sesi berhasil dicatat (mode dummy)">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mata Kuliah <span class="req">*</span></label>
                        <select class="form-control" required>
                            <?php foreach ($matkul as $mk): ?>
                                <option><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Durasi (menit) <span class="req">*</span></label>
                        <input type="number" class="form-control" min="5" max="240" step="5" value="50" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal & waktu</label>
                    <input type="datetime-local" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Tingkat fokus</label>
                    <select class="form-control">
                        <option>Sangat fokus</option>
                        <option selected>Fokus</option>
                        <option>Cukup</option>
                        <option>Sering terdistraksi</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea class="form-control" placeholder="Apa yang kamu kerjakan selama sesi ini?"></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/timer.js') ?>"></script>
</body>
</html>
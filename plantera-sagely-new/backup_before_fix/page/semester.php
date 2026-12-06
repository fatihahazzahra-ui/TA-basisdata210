<?php
/**
 * page/semester.php — daftar semester & mata kuliah
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$semesters = data_semesters();
$semAktif  = data_semester_aktif();

/* Semester yang dipilih (lewat ?sem=) */
$semDipilih = (int) ($_GET['sem'] ?? $semAktif['id']);
$adaSem = array_filter($semesters, fn($s) => $s['id'] === $semDipilih);
if (!$adaSem) $semDipilih = $semAktif['id'];

$infoSem = $semesters[$semDipilih - 1];
$matkul  = data_matkul($semDipilih);
$totalSks = array_sum(array_column($matkul, 'sks'));

/* Statistik lintas semester */
$sksLulus = 0; $ipBobot = 0; $jumlahIp = 0;
foreach ($semesters as $s) {
    if ($s['status'] === 'selesai') { $sksLulus += $s['sks']; $ipBobot += $s['ip']; $jumlahIp++; }
}
$ipkKumulatif = data_user()['ipk'];

$page_title    = 'Semester & Mata Kuliah';
$page_subtitle = 'Kelola mata kuliah tiap semester';
$active_page   = 'semester';
$extra_css     = ['semester.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Semester &amp; Mata Kuliah</h2>
            <p class="sub">Pantau perkuliahan, progres materi, dan riwayat nilai setiap semester.</p>
        </div>
        <div class="actions">
            <button type="button" class="btn btn-primary" data-modal-open="#modalTambahMk">
                <i class="fa-solid fa-plus"></i> Tambah Mata Kuliah
            </button>
        </div>
    </div>

    <!-- Statistik ringkas -->
    <section class="sem-strip">
        <div class="ss-item">
            <span class="ss-iko"><i class="fa-solid fa-graduation-cap"></i></span>
            <div><b><?= number_format($ipkKumulatif, 2) ?></b><span>IPK kumulatif</span></div>
        </div>
        <div class="ss-item">
            <span class="ss-iko" style="background: var(--gold-soft); color: var(--gold);"><i class="fa-solid fa-medal"></i></span>
            <div><b><?= $infoSem['status'] === 'selesai' ? number_format($infoSem['ip'], 2) : 'Berjalan' ?></b><span><?= e($infoSem['nama']) ?> · <?= e($infoSem['periode']) ?> <?= e($infoSem['tahun']) ?></span></div>
        </div>
        <div class="ss-item">
            <span class="ss-iko" style="background: var(--teal-soft); color: var(--teal);"><i class="fa-solid fa-check-double"></i></span>
            <div><b><?= $sksLulus ?> SKS</b><span>Sudah lulus (dari 144)</span></div>
        </div>
        <div class="ss-item">
            <span class="ss-iko" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-book-open"></i></span>
            <div><b><?= $totalSks ?> SKS</b><span><?= count($matkul) ?> mata kuliah semester ini</span></div>
        </div>
    </section>

    <!-- Pemilih semester -->
    <section class="card mb-3" style="padding: 18px;">
        <div class="flex between wrap gap-2">
            <div>
                <h3 style="font-size:16px;">Pilih Semester</h3>
                <p class="text-muted text-sm">Klik semester untuk melihat mata kuliahnya</p>
            </div>
            <span class="badge badge-outline"><i class="fa-solid fa-circle-info"></i> IP = Indeks Prestasi</span>
        </div>
        <nav class="sem-tabs mt-2">
            <?php foreach ($semesters as $s): ?>
                <a href="?sem=<?= $s['id'] ?>" class="sem-tab <?= $s['id'] === $semDipilih ? 'active' : '' ?>">
                    <span class="dot-status dot-<?= e($s['status']) ?>"></span>
                    <?= e($s['nama']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </section>

    <!-- Daftar mata kuliah -->
    <?php if ($infoSem['status'] === 'belum'): ?>
        <div class="sem-kosong">
            <div class="e-ico" style="width:80px;height:80px;border-radius:26px;background:var(--pill);color:var(--sage-600);display:grid;place-items:center;font-size:30px;margin:0 auto 18px;">
                <i class="fa-solid fa-seedling"></i>
            </div>
            <h3 style="font-size:22px;">Semester 6 belum dimulai</h3>
            <p class="text-muted mt-1" style="max-width:420px;margin-inline:auto;">
                Mata kuliah untuk <?= e($infoSem['periode']) ?> <?= e($infoSem['tahun']) ?> baru tersedia setelah KRS diisi.
                Coba lihat semester lain atau rencanakan target belajarmu.
            </p>
            <div class="flex gap-2 mt-3" style="justify-content:center;">
                <a href="?sem=<?= $semAktif['id'] ?>" class="btn btn-soft"><i class="fa-solid fa-arrow-left"></i> Ke semester aktif</a>
                <a href="<?= base_url('page/goals.php') ?>" class="btn btn-outline"><i class="fa-solid fa-bullseye"></i> Atur target</a>
            </div>
        </div>
    <?php elseif (!$matkul): ?>
        <div class="sem-kosong">
            <h3>Belum ada mata kuliah</h3>
            <p class="text-muted mt-1">Tambahkan mata kuliah pertamamu untuk semester ini.</p>
            <button type="button" class="btn btn-primary mt-3" data-modal-open="#modalTambahMk"><i class="fa-solid fa-plus"></i> Tambah Mata Kuliah</button>
        </div>
    <?php else: ?>
        <div class="mk-grid" data-search-scope>
            <?php foreach ($matkul as $mk): ?>
                <article class="mk-card card-hover" data-cari="<?= e($mk['kode'] . ' ' . $mk['nama'] . ' ' . $mk['dosen']) ?>">
                    <div class="mk-head">
                        <span class="mk-kode" style="--c: <?= e($mk['warna']) ?>; --cs: <?= e($mk['warna_soft']) ?>;"><?= e($mk['kode']) ?></span>
                        <div class="mk-status">
                            <?php if ($infoSem['status'] === 'aktif'): ?>
                                <span class="badge badge-sage">Berjalan</span>
                            <?php elseif (!empty($mk['nilai'])): ?>
                                <span class="badge badge-gold"><i class="fa-solid fa-star"></i> Nilai <?= e($mk['nilai']) ?></span>
                            <?php endif; ?>
                            <div class="dropdown" data-dropdown>
                                <button type="button" class="mk-menu-btn" data-dropdown-toggle aria-label="Menu mata kuliah">
                                    <i class="fa-solid fa-ellipsis-vertical"></i>
                                </button>
                                <div class="dd-menu">
                                    <button type="button" class="dd-item" data-demo="Detail mata kuliah menyusul setelah backend selesai"><i class="fa-solid fa-eye"></i> Detail</button>
                                    <button type="button" class="dd-item" data-demo="Edit mata kuliah menyusul setelah backend selesai"><i class="fa-solid fa-pen"></i> Edit</button>
                                    <div class="dd-sep"></div>
                                    <button type="button" class="dd-item danger" data-demo="Hapus mata kuliah menyusul setelah backend selesai"><i class="fa-solid fa-trash"></i> Hapus</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <h3><?= e($mk['nama']) ?></h3>
                    <p class="mk-dosen"><i class="fa-solid fa-user-tie"></i> <?= e($mk['dosen']) ?></p>

                    <ul class="mk-meta">
                        <li><i class="fa-solid fa-book"></i> <?= $mk['sks'] ?> SKS</li>
                        <?php if (!empty($mk['jadwal'])): ?>
                            <?php foreach ($mk['jadwal'] as $j): ?>
                                <li><i class="fa-regular fa-clock"></i> <?= e($j['hari']) ?> · <?= e(substr($j['mulai'], 0, 5)) ?>–<?= e(substr($j['selesai'], 0, 5)) ?> · <?= e($j['ruang']) ?></li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li><i class="fa-regular fa-clock"></i> Riwayat semester selesai</li>
                        <?php endif; ?>
                        <?php if ($infoSem['status'] === 'aktif'): ?>
                            <li><i class="fa-solid fa-user-check"></i> Kehadiran <?= $mk['kehadiran'] ?>%</li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($infoSem['status'] === 'aktif'): ?>
                        <div class="mk-progres">
                            <div class="p-head"><span>Progres materi</span><b><?= $mk['progres'] ?>%</b></div>
                            <div class="progress"><div class="progress-bar" style="width: <?= $mk['progres'] ?>%"></div></div>
                        </div>
                    <?php endif; ?>

                    <div class="mk-foot">
                        <button type="button" class="btn btn-cream btn-sm" data-demo="Detail lengkap mata kuliah menyusul"><i class="fa-solid fa-eye"></i> Detail</button>
                        <a href="<?= base_url('page/materi.php') ?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-folder-open"></i> Materi</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Modal tambah mata kuliah -->
<div class="modal-backdrop" id="modalTambahMk">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Mata Kuliah</h3>
                <p>Mode dummy — data belum disimpan ke database</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form data-demo-form="Mata kuliah berhasil ditambahkan (mode dummy)">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kode Mata Kuliah <span class="req">*</span></label>
                        <input type="text" class="form-control" placeholder="cth. IF311" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jumlah SKS <span class="req">*</span></label>
                        <select class="form-control" required>
                            <option value="">Pilih SKS</option>
                            <option>2 SKS</option><option>3 SKS</option><option>4 SKS</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Mata Kuliah <span class="req">*</span></label>
                    <input type="text" class="form-control" placeholder="cth. Komputasi Awan" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Dosen</label>
                    <input type="text" class="form-control" placeholder="cth. Andi Pratama, M.T">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Hari</label>
                        <select class="form-control">
                            <option>Senin</option><option>Selasa</option><option>Rabu</option>
                            <option>Kamis</option><option>Jumat</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam</label>
                        <input type="text" class="form-control" placeholder="08:00 - 10:30">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Ruang</label>
                    <input type="text" class="form-control" placeholder="cth. R. 301">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Tambah</button>
            </div>
        </form>
    </div>
</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
</body>
</html>
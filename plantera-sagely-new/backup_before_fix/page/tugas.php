<?php
/**
 * page/tugas.php — daftar tugas & deadline
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$semAktif = data_semester_aktif();
$matkul   = data_matkul($semAktif['id']);
$tugas    = data_tugas();

/* Statistik */
$semuaTugas = $tugas;
$aktif      = array_values(array_filter($tugas, fn($t) => $t['status'] === 'aktif'));
$selesai    = array_values(array_filter($tugas, fn($t) => $t['status'] === 'selesai'));
$terlambat  = array_values(array_filter($tugas, fn($t) => $t['status'] === 'terlambat'));
$persen     = count($semuaTugas) ? round(count($selesai) / count($semuaTugas) * 100) : 0;

/* Fokus berikutnya: tugas aktif paling mendesak */
usort($aktif, fn($a, $b) => strcmp($a['deadline'], $b['deadline']));
$fokus = $aktif[0] ?? null;

$page_title    = 'Tugas & Deadline';
$page_subtitle = 'Prioritaskan yang paling mendesak, kerjakan dengan tenang';
$active_page   = 'tugas';
$extra_css     = ['tugas.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Tugas &amp; Deadline</h2>
            <p class="sub">Kelola seluruh pekerjaan kuliah dan jangan sampai tenggat terlewat.</p>
        </div>
        <div class="actions">
            <button type="button" class="btn btn-outline" data-demo="Tampilan kalender tugas menyusul">
                <i class="fa-regular fa-calendar"></i> Kalender
            </button>
            <button type="button" class="btn btn-primary" data-modal-open="#modalTambahTugas">
                <i class="fa-solid fa-plus"></i> Tambah Tugas
            </button>
        </div>
    </div>

    <!-- Fokus berikutnya -->
    <?php if ($fokus): ?>
        <?php $mkF = data_matkul_by_id($fokus['matkul_id']); $dlF = label_deadline($fokus['deadline']); ?>
        <section class="fokus-banner">
            <span class="fb-ikon"><i class="fa-solid fa-bolt"></i></span>
            <div>
                <div class="fb-label">Fokus berikutnya</div>
                <b><?= e($fokus['judul']) ?></b>
                <span class="fb-sub"><?= e($mkF['kode']) ?> · <?= e($mkF['nama']) ?> · tenggat <?= e(tanggal_indo(date('Y-m-d', strtotime($fokus['deadline'])))) ?> <?= e(date('H:i', strtotime($fokus['deadline']))) ?></span>
            </div>
            <span class="badge"><i class="fa-regular fa-clock"></i> <?= e($dlF['label']) ?></span>
        </section>
    <?php endif; ?>

    <!-- Ringkasan -->
    <section class="tugas-ringkas">
        <div class="flex gap-3">
            <div class="ring" style="--p: <?= $persen ?>;">
                <div class="ring-inner">
                    <b><?= $persen ?>%</b>
                    <span>Selesai</span>
                </div>
            </div>
            <div>
                <b style="font-size: 19px; color: var(--ink);"><?= count($selesai) ?> / <?= count($semuaTugas) ?></b>
                <div class="text-sm text-muted">tugas diselesaikan</div>
                <div class="progress mt-2" style="width: 160px;"><div class="progress-bar" style="width: <?= $persen ?>%"></div></div>
            </div>
        </div>
        <div class="tr-item">
            <span class="tr-ikon" style="background: var(--clay-soft); color: var(--clay);"><i class="fa-solid fa-bolt"></i></span>
            <div><b><?= count($aktif) ?></b><span>Tugas aktif</span></div>
        </div>
        <div class="tr-item">
            <span class="tr-ikon" style="background: var(--sage-100); color: var(--sage-700);"><i class="fa-solid fa-check-double"></i></span>
            <div><b><?= count($selesai) ?></b><span>Sudah selesai</span></div>
        </div>
        <div class="tr-item">
            <span class="tr-ikon" style="background: var(--amber-soft); color: var(--amber);"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <div><b><?= count($terlambat) ?></b><span>Terlambat</span></div>
        </div>
    </section>

    <!-- Toolbar -->
    <div class="tugas-toolbar">
        <div class="tabs">
            <button type="button" class="tab-btn active" data-filter-status="semua">Semua</button>
            <button type="button" class="tab-btn" data-filter-status="aktif">Aktif</button>
            <button type="button" class="tab-btn" data-filter-status="selesai">Selesai</button>
            <button type="button" class="tab-btn" data-filter-status="terlambat">Terlambat</button>
        </div>
        <div class="input-icon">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="cariTugas" class="form-control" placeholder="Cari tugas…">
        </div>
        <select id="filterMkTugas" class="form-control">
            <option value="">Semua mata kuliah</option>
            <?php foreach ($matkul as $mk): ?>
                <option value="<?= $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <!-- Daftar tugas -->
    <div class="tugas-lista" id="daftarTugas">
        <?php foreach ($tugas as $t): ?>
            <?php
                $mk = data_matkul_by_id($t['matkul_id']);
                $dl = label_deadline($t['deadline']);
            ?>
            <article class="tugas-item <?= e($t['status']) ?>"
                     data-status="<?= e($t['status']) ?>"
                     data-mk="<?= $t['matkul_id'] ?>"
                     data-cari="<?= e(mb_strtolower($t['judul'] . ' ' . $mk['nama'])) ?>">
                <?php if ($t['status'] === 'selesai'): ?>
                    <span class="tr-ikon" style="background: var(--sage-100); color: var(--sage-700); width: 34px; height: 34px; border-radius: 12px; font-size: 13px; flex: none;"><i class="fa-solid fa-check"></i></span>
                <?php else: ?>
                    <label class="check check-lg" title="Tandai selesai">
                        <input type="checkbox" class="tugas-check" <?= $t['status'] === 'terlambat' ? '' : '' ?>>
                        <i class="fa-solid fa-check"></i>
                    </label>
                <?php endif; ?>

                <span class="tugas-prio <?= e($t['prioritas']) ?>" title="Prioritas <?= e($t['prioritas']) ?>"></span>

                <div class="tugas-info">
                    <b><?= e($t['judul']) ?></b>
                    <span class="tugas-desc"><?= e($t['deskripsi']) ?></span>
                    <div class="tugas-meta">
                        <span class="badge badge-white">
                            <span style="width:8px;height:8px;border-radius:50%;background: <?= e($mk['warna']) ?>;"></span>
                            <?= e($mk['kode']) ?> · <?= e($mk['nama']) ?>
                        </span>
                        <span class="badge badge-outline"><i class="fa-solid fa-flag"></i> <?= ucfirst(e($t['prioritas'])) ?></span>
                    </div>
                </div>

                <div class="tugas-kanan">
                    <span class="tk-tgl"><?= e(tanggal_indo(date('Y-m-d', strtotime($t['deadline'])))) ?></span>
                    <span class="tk-jam"><i class="fa-regular fa-clock"></i> <?= e(date('H:i', strtotime($t['deadline']))) ?></span>
                    <?php if ($t['status'] === 'selesai'): ?>
                        <span class="badge badge-sage"><i class="fa-solid fa-check"></i> Selesai</span>
                    <?php elseif ($t['status'] === 'terlambat'): ?>
                        <span class="badge dl-terlambat"><?= e($dl['label']) ?></span>
                    <?php else: ?>
                        <span class="badge dl-<?= e($dl['kelas']) ?>"><?= e($dl['label']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="tugas-aksi">
                    <button type="button" class="btn btn-ghost btn-ico" data-demo="Edit tugas menyusul setelah backend selesai" aria-label="Edit"><i class="fa-solid fa-pen"></i></button>
                    <button type="button" class="btn btn-ghost btn-ico" data-demo="Tugas dihapus (mode dummy)" aria-label="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Kosong -->
    <div class="empty" id="tugasKosong" hidden>
        <div class="e-ico"><i class="fa-solid fa-mug-hot"></i></div>
        <h4>Tidak ada tugas di sini</h4>
        <p>Nikmati waktu luangmu, atau cek filter lainnya.</p>
    </div>
</div>

<!-- Modal tambah tugas -->
<div class="modal-backdrop" id="modalTambahTugas">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Tugas</h3>
                <p>Mode dummy — data belum tersimpan</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form data-demo-form="Tugas berhasil ditambahkan (mode dummy)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Judul Tugas <span class="req">*</span></label>
                    <input type="text" class="form-control" placeholder="cth. Laporan Praktikum #7" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mata Kuliah <span class="req">*</span></label>
                        <select class="form-control" required>
                            <option value="">Pilih</option>
                            <?php foreach ($matkul as $mk): ?>
                                <option><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prioritas</label>
                        <select class="form-control">
                            <option>Rendah</option>
                            <option selected>Sedang</option>
                            <option>Tinggi</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Deadline <span class="req">*</span></label>
                        <input type="date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam</label>
                        <input type="time" class="form-control" value="23:59">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-control" placeholder="Tulis detail tugas, format pengumpulan, catatan dosen…"></textarea>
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
<script src="<?= asset('js/tugas.js') ?>"></script>
</body>
</html>
<?php
/**
 * page/materi.php — perpustakaan materi perkuliahan
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$semAktif = data_semester_aktif();
$matkul   = data_matkul($semAktif['id']);
$materi   = data_materi();

/* Statistik */
$materiBaru = count(array_filter($materi, fn($m) => $m['baru']));
$materiFav  = count(array_filter($materi, fn($m) => $m['favorit']));
$mingguIni  = count(array_filter($materi, fn($m) => strtotime($m['tanggal']) >= strtotime('-7 days')));

$page_title    = 'Materi Perkuliahan';
$page_subtitle = 'Semua bahan belajar dalam satu perpustakaan rapi';
$active_page   = 'materi';
$extra_css     = ['materi.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Materi Perkuliahan</h2>
            <p class="sub">Slide, modul, video, dan tautan referensi dari dosen — mudah ditemukan kembali.</p>
        </div>
        <div class="actions">
            <button type="button" class="btn btn-outline" data-demo="Folder arsip materi menyusul">
                <i class="fa-solid fa-box-archive"></i> Arsip
            </button>
            <button type="button" class="btn btn-primary" data-modal-open="#modalUnggah">
                <i class="fa-solid fa-cloud-arrow-up"></i> Unggah Materi
            </button>
        </div>
    </div>

    <!-- Statistik mini -->
    <div class="materi-stats">
        <span class="ms-item"><i class="fa-solid fa-folder-open"></i> <b><?= count($materi) ?></b> materi tersimpan</span>
        <span class="ms-item"><i class="fa-solid fa-calendar-week"></i> <b><?= $mingguIni ?></b> ditambahkan minggu ini</span>
        <span class="ms-item"><i class="fa-solid fa-star" style="color: var(--amber);"></i> <b><?= $materiFav ?></b> ditandai favorit</span>
        <span class="ms-item"><i class="fa-solid fa-circle-dot" style="color: var(--clay);"></i> <b><?= $materiBaru ?></b> belum dibuka</span>
    </div>

    <!-- Bilah filter -->
    <section class="card mb-3" style="padding: 18px;">
        <div class="materi-toolbar" style="margin-bottom: 0;">
            <div class="input-icon">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="cariMateri" class="form-control" placeholder="Cari judul materi, dosen…">
            </div>
            <select id="filterMk" class="form-control">
                <option value="">Semua mata kuliah</option>
                <?php foreach ($matkul as $mk): ?>
                    <option value="<?= $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <select id="filterJenis" class="form-control">
                <option value="">Semua jenis</option>
                <option value="pdf">PDF</option>
                <option value="ppt">Slide</option>
                <option value="docx">Dokumen</option>
                <option value="video">Video</option>
                <option value="link">Tautan</option>
                <option value="file">File</option>
            </select>
            <select id="sortBy" class="form-control">
                <option value="terbaru">Urutkan: Terbaru</option>
                <option value="terlama">Urutkan: Terlama</option>
                <option value="az">Urutkan: Judul A–Z</option>
            </select>
        </div>
    </section>

    <!-- Grid materi -->
    <div class="materi-grid" id="gridMateri" data-search-scope>
        <!-- Kartu tambah -->
        <button type="button" class="materi-tambah" data-modal-open="#modalUnggah">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <b>Unggah materi baru</b>
            <span>Slide, modul PDF, video, atau tautan</span>
        </button>

        <?php foreach ($materi as $m): ?>
            <?php
                $mk = data_matkul_by_id($m['matkul_id']);
                $info = info_jenis_materi($m['jenis']);
            ?>
            <article class="materi-card card-hover"
                     data-mk="<?= $m['matkul_id'] ?>"
                     data-jenis="<?= e($m['jenis']) ?>"
                     data-tanggal="<?= e($m['tanggal']) ?>"
                     data-cari="<?= e(mb_strtolower($m['judul'] . ' ' . $mk['nama'] . ' ' . $m['oleh'])) ?>">
                <div class="materi-top">
                    <span class="materi-ikon bayangan" style="--mc: <?= e($info['warna']) ?>; --mcs: <?= e($info['warna']) ?>1E;">
                        <i class="fa-solid <?= e($info['ikon']) ?>"></i>
                    </span>
                    <div class="materi-badges">
                        <?php if ($m['baru']): ?><span class="badge badge-clay">Baru</span><?php endif; ?>
                        <span class="badge badge-white"><?= e($info['label']) ?></span>
                    </div>
                </div>

                <h3 class="materi-judul"><?= e($m['judul']) ?></h3>

                <a href="#" onclick="return false;" class="badge badge-outline" style="align-self: flex-start; border-color: <?= e($mk['warna_soft']) ?>; color: <?= e($mk['warna']) ?>;">
                    <span style="width:8px;height:8px;border-radius:50%;background: <?= e($mk['warna']) ?>;"></span>
                    <?= e($mk['kode']) ?> · <?= e($mk['nama']) ?>
                </a>

                <div class="materi-meta">
                    <span><i class="fa-regular fa-user"></i> <?= e($m['oleh']) ?></span>
                    <span><i class="fa-regular fa-calendar"></i> <?= e(tanggal_indo($m['tanggal'])) ?></span>
                    <span><i class="fa-solid fa-database"></i> <?= e($m['ukuran']) ?></span>
                </div>

                <div class="materi-foot">
                    <button type="button" class="btn btn-soft btn-sm" data-demo="Mengunduh <?= e($m['judul']) ?> (mode dummy)">
                        <i class="fa-solid fa-download"></i> Unduh
                    </button>
                    <button type="button" class="btn btn-ghost btn-ico btn-fav <?= $m['favorit'] ? 'aktif' : '' ?>" data-fav aria-label="Favorit">
                        <i class="fa-<?= $m['favorit'] ? 'solid' : 'regular' ?> fa-star"></i>
                    </button>
                    <div class="dropdown" data-dropdown style="margin-left: auto;">
                        <button type="button" class="btn btn-ghost btn-ico" data-dropdown-toggle aria-label="Menu materi">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <div class="dd-menu">
                            <button type="button" class="dd-item" data-demo="Membuka materi (mode dummy)"><i class="fa-solid fa-eye"></i> Buka</button>
                            <button type="button" class="dd-item" data-demo="Tautan disalin ke papan klip"><i class="fa-solid fa-share-nodes"></i> Bagikan</button>
                            <div class="dd-sep"></div>
                            <button type="button" class="dd-item danger" data-demo="Materi dihapus (mode dummy)"><i class="fa-solid fa-trash"></i> Hapus</button>
                        </div>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Hasil kosong -->
    <div class="empty" id="materiKosong" hidden>
        <div class="e-ico"><i class="fa-solid fa-magnifying-glass"></i></div>
        <h4>Tidak ada materi yang cocok</h4>
        <p>Coba ubah kata kunci atau filter mata kuliah dan jenis materi.</p>
        <button type="button" class="btn btn-soft" id="resetFilter"><i class="fa-solid fa-rotate-left"></i> Reset filter</button>
    </div>
</div>

<!-- Modal unggah materi -->
<div class="modal-backdrop" id="modalUnggah">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Unggah Materi</h3>
                <p>Mode dummy — berkas belum benar-benar tersimpan</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form data-demo-form="Materi berhasil diunggah (mode dummy)">
            <div class="modal-body">
                <label class="upload-zone">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <b>Tarik berkas ke sini atau klik untuk memilih</b>
                    <span>PDF, PPT, DOCX, MP4 maks. 200 MB</span>
                    <input type="file">
                </label>
                <div class="form-group mt-3">
                    <label class="form-label">Judul Materi <span class="req">*</span></label>
                    <input type="text" class="form-control" placeholder="cth. Modul 7 — CSS Grid Layout" required>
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
                        <label class="form-label">Jenis</label>
                        <select class="form-control">
                            <option>PDF</option><option>Slide</option><option>Dokumen</option>
                            <option>Video</option><option>Tautan</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan (opsional)</label>
                    <textarea class="form-control" placeholder="Tambahkan catatan singkat untuk materi ini…"></textarea>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-cloud-arrow-up"></i> Unggah</button>
            </div>
        </form>
    </div>
</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/materi.js') ?>"></script>
</body>
</html>
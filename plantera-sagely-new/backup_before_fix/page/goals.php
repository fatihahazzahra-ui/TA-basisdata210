<?php
/**
 * page/goals.php — target belajar (study goals)
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$goals = data_goals();

/* Warna ikon per kategori */
$warnaKategori = [
    'Akademik'     => ['bg' => 'var(--sage-100)',    'ic' => 'var(--sage-700)'],
    'Sertifikasi'  => ['bg' => 'var(--gold-soft)',   'ic' => 'var(--gold)'],
    'Kebiasaan'    => ['bg' => 'var(--teal-soft)',   'ic' => 'var(--teal)'],
    'Prestasi'     => ['bg' => 'var(--amber-soft)',  'ic' => 'var(--amber)'],
    'Pribadi'      => ['bg' => 'var(--plum-soft)',   'ic' => 'var(--plum)'],
    'Karier'       => ['bg' => 'var(--slate-soft)',  'ic' => 'var(--slate)'],
];

$kategoriList = array_unique(array_column($goals, 'kategori'));
sort($kategoriList);

$rataProgres = round(array_sum(array_column($goals, 'progres')) / max(count($goals), 1));
$hampir      = count(array_filter($goals, fn($g) => $g['progres'] >= 75));

$page_title    = 'Study Goals';
$page_subtitle = 'Tumbuh sedikit demi sedikit, setiap hari';
$active_page   = 'goals';
$extra_css     = ['goals.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>Study Goals</h2>
            <p class="sub">Target akademik dan pribadi yang ingin kamu capai semester ini.</p>
        </div>
        <div class="actions">
            <button type="button" class="btn btn-outline" data-demo="Riwayat target yang tercapai menyusul">
                <i class="fa-solid fa-clock-rotate-left"></i> Riwayat
            </button>
            <button type="button" class="btn btn-primary" data-modal-open="#modalTambahGoal">
                <i class="fa-solid fa-plus"></i> Tambah Target
            </button>
        </div>
    </div>

    <!-- Ringkasan -->
    <section class="goals-ringkas">
        <div class="gr-ring" style="--p: <?= $rataProgres ?>;">
            <div class="ring-inner">
                <b><?= $rataProgres ?>%</b>
                <span>RATA-RATA<br>PROGRES</span>
            </div>
        </div>
        <div>
            <h3>Perjalananmu musim ini</h3>
            <p><?= count($goals) ?> target aktif · <?= $hampir ?> di antaranya hampir tercapai (≥75%). Terus jaga ritmenya!</p>
            <div class="gr-stat">
                <span class="gs"><i class="fa-solid fa-bullseye"></i> <b><?= count($goals) ?></b> target aktif</span>
                <span class="gs"><i class="fa-solid fa-flag-checkered"></i> <b><?= $hampir ?></b> hampir tercapai</span>
                <span class="gs"><i class="fa-solid fa-layer-group"></i> <b><?= count($kategoriList) ?></b> kategori</span>
            </div>
        </div>
    </section>

    <!-- Filter kategori -->
    <nav class="goal-chips">
        <button type="button" class="goal-chip active" data-filter-kategori="semua">
            Semua <span class="gc-n"><?= count($goals) ?></span>
        </button>
        <?php foreach ($kategoriList as $kat): ?>
            <button type="button" class="goal-chip" data-filter-kategori="<?= e($kat) ?>">
                <?= e($kat) ?> <span class="gc-n"><?= count(array_filter($goals, fn($g) => $g['kategori'] === $kat)) ?></span>
            </button>
        <?php endforeach; ?>
    </nav>

    <!-- Grid target -->
    <div class="goals-grid" id="gridGoals">
        <?php foreach ($goals as $g): ?>
            <?php
                $w = $warnaKategori[$g['kategori']] ?? $warnaKategori['Akademik'];
                $sisa = selisih_hari($g['target']);
                if ($sisa < 0)       { $labelSisa = 'Tenggat terlewat'; $kelasSisa = 'badge-clay'; }
                elseif ($sisa === 0) { $labelSisa = 'Tenggat hari ini'; $kelasSisa = 'badge-clay'; }
                elseif ($sisa <= 14) { $labelSisa = $sisa . ' hari lagi'; $kelasSisa = 'badge-amber'; }
                else                 { $labelSisa = $sisa . ' hari lagi'; $kelasSisa = 'badge-sage'; }
                $status = $g['progres'] >= 60 ? ['On Track', 'badge-sage'] : ($g['progres'] >= 30 ? ['Perlu Usaha', 'badge-amber'] : ['Butuh Dorongan', 'badge-clay']);
            ?>
            <article class="goal-card card-hover" data-kategori="<?= e($g['kategori']) ?>">
                <div class="goal-top">
                    <span class="goal-iko" style="--gi: <?= $w['bg'] ?>; --gic: <?= $w['ic'] ?>;"><i class="fa-solid <?= e($g['ikon']) ?>"></i></span>
                    <h3><?= e($g['judul']) ?></h3>
                    <div class="dropdown" data-dropdown>
                        <button type="button" class="btn btn-ghost btn-ico" data-dropdown-toggle aria-label="Menu target">
                            <i class="fa-solid fa-ellipsis-vertical"></i>
                        </button>
                        <div class="dd-menu">
                            <button type="button" class="dd-item" data-demo="Edit target menyusul setelah backend selesai"><i class="fa-solid fa-pen"></i> Edit</button>
                            <button type="button" class="dd-item" data-demo="Perbarui progres target"><i class="fa-solid fa-arrow-up"></i> Perbarui progres</button>
                            <div class="dd-sep"></div>
                            <button type="button" class="dd-item danger" data-demo="Target dihapus (mode dummy)"><i class="fa-solid fa-trash"></i> Hapus</button>
                        </div>
                    </div>
                </div>

                <p class="goal-desc"><?= e($g['deskripsi']) ?></p>

                <div class="goal-progres">
                    <div class="gp-head">
                        <span>Progres</span>
                        <b><?= $g['progres'] ?>%</b>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar <?= $g['progres'] >= 75 ? 'gold' : ($g['progres'] < 30 ? 'clay' : '') ?>" style="width: <?= $g['progres'] ?>%"></div>
                    </div>
                </div>

                <?php if (!empty($g['milestones'])): ?>
                    <ul class="milestones">
                        <?php foreach ($g['milestones'] as [$teks, $oke]): ?>
                            <li class="<?= $oke ? 'oke' : '' ?>">
                                <span class="m-check"><?php if ($oke): ?><i class="fa-solid fa-check"></i><?php endif; ?></span>
                                <span><?= e($teks) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <div class="goal-foot">
                    <span class="gf-tenggat"><i class="fa-regular fa-calendar"></i> Target: <?= e(tanggal_indo($g['target'])) ?></span>
                    <span class="badge <?= e($kelasSisa) ?>"><?= e($labelSisa) ?></span>
                    <span class="badge <?= e($status[1]) ?>" style="margin-left: auto;"><i class="fa-solid fa-chart-line"></i> <?= e($status[0]) ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Kosong -->
    <div class="empty" id="goalsKosong" hidden>
        <div class="e-ico"><i class="fa-solid fa-seedling"></i></div>
        <h4>Belum ada target di kategori ini</h4>
        <p>Tanam target pertamamu dan mulai tumbuh sedikit demi sedikit.</p>
    </div>
</div>

<!-- Modal tambah target -->
<div class="modal-backdrop" id="modalTambahGoal">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Target Baru</h3>
                <p>Mode dummy — data belum tersimpan</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form data-demo-form="Target berhasil ditambahkan (mode dummy)">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Judul Target <span class="req">*</span></label>
                    <input type="text" class="form-control" placeholder="cth. Lulus TOEFL ITP skor 550" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select class="form-control">
                            <?php foreach ($kategoriList as $kat): ?>
                                <option><?= e($kat) ?></option>
                            <?php endforeach; ?>
                            <option>Pribadi</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal Target <span class="req">*</span></label>
                        <input type="date" class="form-control" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Deskripsi</label>
                    <textarea class="form-control" placeholder="Mengapa target ini penting untukmu? Bagaimana cara mencapainya?"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Milestone awal (opsional)</label>
                    <input type="text" class="form-control" placeholder="cth. Daftar & bayar tes bulan ini">
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-seedling"></i> Tanam Target</button>
            </div>
        </form>
    </div>
</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
/* Filter kategori sederhana khusus halaman ini */
(function () {
    'use strict';
    const grid = document.getElementById('gridGoals');
    const kartu = Array.from(grid.querySelectorAll('.goal-card'));
    const kosong = document.getElementById('goalsKosong');

    document.querySelectorAll('[data-filter-kategori]').forEach(function (chip) {
        chip.addEventListener('click', function () {
            document.querySelectorAll('[data-filter-kategori]').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            const kat = chip.getAttribute('data-filter-kategori');
            let terlihat = 0;
            kartu.forEach(function (k) {
                const ok = kat === 'semua' || k.dataset.kategori === kat;
                k.style.display = ok ? '' : 'none';
                if (ok) terlihat++;
            });
            kosong.hidden = terlihat > 0;
        });
    });
})();
</script>
</body>
</html>
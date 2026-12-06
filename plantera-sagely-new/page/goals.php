<?php
/**
 * page/goals.php — target belajar (study goals)
 */
require_once __DIR__ . '/../function/app_context.php';

$flashMsg  = '';
$flashType = 'success';

/* Warna ikon per kategori / status */
$warnaKategori = [
    'Akademik'     => ['bg' => 'var(--sage-100)',    'ic' => 'var(--sage-700)'],
    'Sertifikasi'  => ['bg' => 'var(--gold-soft)',   'ic' => 'var(--gold)'],
    'Kebiasaan'    => ['bg' => 'var(--teal-soft)',   'ic' => 'var(--teal)'],
    'Prestasi'     => ['bg' => 'var(--amber-soft)',  'ic' => 'var(--amber)'],
    'Pribadi'      => ['bg' => 'var(--plum-soft)',   'ic' => 'var(--plum)'],
    'Karier'       => ['bg' => 'var(--slate-soft)',  'ic' => 'var(--slate)'],
    'Berjalan'     => ['bg' => 'var(--sage-100)',    'ic' => 'var(--sage-700)'],
    'Tercapai'     => ['bg' => 'var(--gold-soft)',   'ic' => 'var(--gold)'],
    'Dibatalkan'   => ['bg' => 'var(--clay-soft)',   'ic' => 'var(--clay)'],
];

if ($modeDemo) {
    $goals = data_goals();
    $kategoriList = array_unique(array_column($goals, 'kategori'));
    sort($kategoriList);

    $rataProgres = round(array_sum(array_column($goals, 'progres')) / max(count($goals), 1));
    $hampir      = count(array_filter($goals, fn($g) => $g['progres'] >= 75));
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah_goal') {
            $target   = trim($_POST['target'] ?? '');
            $deadline = trim($_POST['deadline'] ?? '');

            if ($target === '') {
                $flashMsg  = 'Target belajar wajib diisi.';
                $flashType = 'warning';
            } else {
                $deadlineVal = $deadline !== '' ? $deadline : null;
                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO study_goals (id_user, target, deadline, status) VALUES (?, ?, ?, 'berjalan')"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'iss', $idUser, $target, $deadlineVal);
                    if (mysqli_stmt_execute($stmt)) {
                        mysqli_stmt_close($stmt);
                        header('Location: ' . base_url('page/goals.php?msg=ok'));
                        exit;
                    }
                    mysqli_stmt_close($stmt);
                }
                $flashMsg  = 'Gagal menyimpan target belajar.';
                $flashType = 'warning';
            }
        } elseif ($aksi === 'edit_goal') {
            $idGoal   = (int) ($_POST['id_goal'] ?? 0);
            $target   = trim($_POST['target'] ?? '');
            $deadline = trim($_POST['deadline'] ?? '');
            $status   = trim($_POST['status'] ?? 'berjalan');

            if (!in_array($status, ['berjalan', 'tercapai', 'dibatalkan'], true)) {
                $status = 'berjalan';
            }

            if ($idGoal <= 0 || $target === '') {
                $flashMsg  = 'Data target tidak valid.';
                $flashType = 'warning';
            } else {
                $deadlineVal = $deadline !== '' ? $deadline : null;
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE study_goals SET target = ?, deadline = ?, status = ? WHERE id_goal = ? AND id_user = ?"
                );
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, 'sssii', $target, $deadlineVal, $status, $idGoal, $idUser);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    header('Location: ' . base_url('page/goals.php?msg=edit'));
                    exit;
                }
            }
        } elseif ($aksi === 'ubah_status_goal') {
            $idGoal = (int) ($_POST['id_goal'] ?? 0);
            $status = trim($_POST['status'] ?? 'tercapai');
            if (!in_array($status, ['berjalan', 'tercapai', 'dibatalkan'], true)) {
                $status = 'berjalan';
            }
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE study_goals SET status = ? WHERE id_goal = ? AND id_user = ?"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'sii', $status, $idGoal, $idUser);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header('Location: ' . base_url('page/goals.php?msg=edit'));
                exit;
            }
        } elseif ($aksi === 'hapus_goal') {
            $idGoal = (int) ($_POST['id_goal'] ?? 0);
            $stmt = mysqli_prepare($conn, "DELETE FROM study_goals WHERE id_goal = ? AND id_user = ?");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ii', $idGoal, $idUser);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                header('Location: ' . base_url('page/goals.php?msg=del'));
                exit;
            }
        }
    }

    if (isset($_GET['msg'])) {
        $msgMap = [
            'ok'   => 'Target belajar berhasil ditambahkan.',
            'edit' => 'Target belajar berhasil diperbarui.',
            'del'  => 'Target belajar berhasil dihapus.',
        ];
        $flashMsg = $msgMap[$_GET['msg']] ?? '';
    }

    $goals = [];
    $stmt = mysqli_prepare(
        $conn,
        "SELECT g.id_goal, g.target, g.deadline, g.status,
                COUNT(ss.id_session) AS jumlah_sesi,
                COALESCE(SUM(ss.durasi), 0) AS total_menit
         FROM study_goals g
         LEFT JOIN study_sessions ss ON ss.id_goal = g.id_goal
         WHERE g.id_user = ?
         GROUP BY g.id_goal
         ORDER BY CASE g.status WHEN 'berjalan' THEN 0 WHEN 'tercapai' THEN 1 ELSE 2 END,
                  g.deadline IS NULL, g.deadline ASC, g.id_goal DESC"
    );
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'i', $idUser);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $labelStatus = ['berjalan' => 'Berjalan', 'tercapai' => 'Tercapai', 'dibatalkan' => 'Dibatalkan'];
        $ikonStatus  = ['berjalan' => 'fa-seedling', 'tercapai' => 'fa-trophy', 'dibatalkan' => 'fa-ban'];
        while ($row = mysqli_fetch_assoc($res)) {
            $st = $row['status'];
            $menit = (int) $row['total_menit'];
            $sesiCount = (int) $row['jumlah_sesi'];
            $goals[] = [
                'id'         => (int) $row['id_goal'],
                'judul'      => $row['target'],
                'kategori'   => $labelStatus[$st] ?? 'Berjalan',
                'status_db'  => $st,
                'ikon'       => $ikonStatus[$st] ?? 'fa-bullseye',
                'deskripsi'  => $sesiCount > 0
                    ? $sesiCount . ' sesi belajar tercatat (' . format_durasi($menit) . ')'
                    : 'Belum ada sesi belajar yang tercatat untuk target ini.',
                'progres'    => $st === 'tercapai' ? 100 : ($sesiCount > 0 ? min(90, $sesiCount * 20) : 0),
                'target'     => $row['deadline'],
                'milestones' => [],
            ];
        }
        mysqli_stmt_close($stmt);
    }

    $kategoriList = ['Berjalan', 'Tercapai', 'Dibatalkan'];
    $rataProgres  = $goals ? round(array_sum(array_column($goals, 'progres')) / count($goals)) : 0;
    $hampir       = count(array_filter($goals, fn($g) => $g['status_db'] === 'tercapai'));
}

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
            <?php if ($modeDemo): ?>
                <button type="button" class="btn btn-outline" data-demo="Riwayat target yang tercapai menyusul">
                    <i class="fa-solid fa-clock-rotate-left"></i> Riwayat
                </button>
            <?php endif; ?>
            <button type="button" class="btn btn-primary" data-modal-open="#modalTambahGoal">
                <i class="fa-solid fa-plus"></i> Tambah Target
            </button>
        </div>
    </div>

    <!-- Ringkasan -->
    <section class="goals-ringkas">
        <div class="gr-ring" style="--p: <?= (int) $rataProgres ?>;">
            <div class="ring-inner">
                <b><?= (int) $rataProgres ?>%</b>
                <span>RATA-RATA<br>PROGRES</span>
            </div>
        </div>
        <div>
            <h3>Perjalananmu musim ini</h3>
            <p>
                <?php if ($modeDemo): ?>
                    <?= count($goals) ?> target aktif · <?= (int) $hampir ?> di antaranya hampir tercapai (≥75%). Terus jaga ritmenya!
                <?php elseif (!$goals): ?>
                    Belum ada target belajar. Tanam target pertamamu agar perjalanan belajarmu lebih terarah!
                <?php else: ?>
                    <?= count($goals) ?> target tercatat · <?= (int) $hampir ?> target sudah tercapai. Terus jaga ritmenya!
                <?php endif; ?>
            </p>
            <div class="gr-stat">
                <span class="gs"><i class="fa-solid fa-bullseye"></i> <b><?= count($goals) ?></b> total target</span>
                <span class="gs"><i class="fa-solid fa-flag-checkered"></i> <b><?= (int) $hampir ?></b> <?= $modeDemo ? 'hampir tercapai' : 'tercapai' ?></span>
                <span class="gs"><i class="fa-solid fa-layer-group"></i> <b><?= count($kategoriList) ?></b> <?= $modeDemo ? 'kategori' : 'status' ?></span>
            </div>
        </div>
    </section>

    <!-- Filter kategori / status -->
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
                if (!empty($g['target'])) {
                    $sisa = selisih_hari($g['target']);
                    if ($sisa < 0)       { $labelSisa = 'Tenggat terlewat'; $kelasSisa = 'badge-clay'; }
                    elseif ($sisa === 0) { $labelSisa = 'Tenggat hari ini'; $kelasSisa = 'badge-clay'; }
                    elseif ($sisa <= 14) { $labelSisa = $sisa . ' hari lagi'; $kelasSisa = 'badge-amber'; }
                    else                 { $labelSisa = $sisa . ' hari lagi'; $kelasSisa = 'badge-sage'; }
                } else {
                    $labelSisa = 'Tanpa tenggat';
                    $kelasSisa = 'badge-cream';
                }

                if ($modeDemo) {
                    $status = $g['progres'] >= 60 ? ['On Track', 'badge-sage'] : ($g['progres'] >= 30 ? ['Perlu Usaha', 'badge-amber'] : ['Butuh Dorongan', 'badge-clay']);
                } else {
                    if ($g['status_db'] === 'tercapai')      { $status = ['Tercapai', 'badge-sage']; }
                    elseif ($g['status_db'] === 'dibatalkan') { $status = ['Dibatalkan', 'badge-clay']; }
                    else                                      { $status = ['Berjalan', 'badge-amber']; }
                }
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
                            <?php if ($modeDemo): ?>
                                <button type="button" class="dd-item" data-demo="Edit target menyusul setelah backend selesai"><i class="fa-solid fa-pen"></i> Edit</button>
                                <button type="button" class="dd-item" data-demo="Perbarui progres target"><i class="fa-solid fa-arrow-up"></i> Perbarui progres</button>
                                <div class="dd-sep"></div>
                                <button type="button" class="dd-item danger" data-demo="Target dihapus (mode dummy)"><i class="fa-solid fa-trash"></i> Hapus</button>
                            <?php else: ?>
                                <button type="button"
                                        class="dd-item"
                                        data-edit-goal
                                        data-id="<?= (int) $g['id'] ?>"
                                        data-target="<?= e($g['judul']) ?>"
                                        data-deadline="<?= e($g['target'] ?? '') ?>"
                                        data-status="<?= e($g['status_db']) ?>">
                                    <i class="fa-solid fa-pen"></i> Edit
                                </button>
                                <?php if ($g['status_db'] !== 'tercapai'): ?>
                                    <form method="POST" action="" style="margin:0;">
                                        <input type="hidden" name="aksi" value="ubah_status_goal">
                                        <input type="hidden" name="id_goal" value="<?= (int) $g['id'] ?>">
                                        <input type="hidden" name="status" value="tercapai">
                                        <button type="submit" class="dd-item"><i class="fa-solid fa-check"></i> Tandai Tercapai</button>
                                    </form>
                                <?php endif; ?>
                                <div class="dd-sep"></div>
                                <form method="POST" action="" onsubmit="return confirm('Hapus target ini beserta sesi belajarnya?');" style="margin:0;">
                                    <input type="hidden" name="aksi" value="hapus_goal">
                                    <input type="hidden" name="id_goal" value="<?= (int) $g['id'] ?>">
                                    <button type="submit" class="dd-item danger"><i class="fa-solid fa-trash"></i> Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <p class="goal-desc"><?= e($g['deskripsi']) ?></p>

                <div class="goal-progres">
                    <div class="gp-head">
                        <span>Progres</span>
                        <b><?= (int) $g['progres'] ?>%</b>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div class="progress-bar <?= $g['progres'] >= 75 ? 'gold' : ($g['progres'] < 30 ? 'clay' : '') ?>" style="width: <?= (int) $g['progres'] ?>%"></div>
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
                    <span class="gf-tenggat"><i class="fa-regular fa-calendar"></i> Target: <?= !empty($g['target']) ? e(tanggal_indo($g['target'])) : 'Fleksibel' ?></span>
                    <span class="badge <?= e($kelasSisa) ?>"><?= e($labelSisa) ?></span>
                    <span class="badge <?= e($status[1]) ?>" style="margin-left: auto;"><i class="fa-solid fa-chart-line"></i> <?= e($status[0]) ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Kosong -->
    <div class="empty" id="goalsKosong" <?= empty($goals) ? '' : 'hidden' ?>>
        <div class="e-ico"><i class="fa-solid fa-seedling"></i></div>
        <h4><?= empty($goals) ? 'Belum ada target belajar' : 'Belum ada target di kategori ini' ?></h4>
        <p>Tanam target pertamamu dan mulai tumbuh sedikit demi sedikit.</p>
    </div>
</div>

<!-- Modal tambah target -->
<div class="modal-backdrop" id="modalTambahGoal">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Tambah Target Baru</h3>
                <p><?= $modeDemo ? 'Mode dummy — data belum tersimpan' : 'Tetapkan target belajar untuk dipantau progresnya' ?></p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form <?= $modeDemo ? 'data-demo-form="Target berhasil ditambahkan (mode dummy)"' : 'method="POST" action=""' ?>>
            <?php if (!$modeDemo): ?>
                <input type="hidden" name="aksi" value="tambah_goal">
            <?php endif; ?>
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Judul Target <span class="req">*</span></label>
                    <input type="text" name="target" class="form-control" placeholder="cth. Lulus TOEFL ITP skor 550" required>
                </div>
                <?php if ($modeDemo): ?>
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
                <?php else: ?>
                    <div class="form-group">
                        <label class="form-label">Tanggal Target (opsional)</label>
                        <input type="date" name="deadline" class="form-control">
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-seedling"></i> Tanam Target</button>
            </div>
        </form>
    </div>
</div>

<?php if (!$modeDemo): ?>
<!-- Modal edit target -->
<div class="modal-backdrop" id="modalEditGoal">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h3>Edit Target</h3>
                <p>Perbarui target atau status pencapaian</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="aksi" value="edit_goal">
            <input type="hidden" name="id_goal" id="editGoalId" value="">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Judul Target <span class="req">*</span></label>
                    <input type="text" name="target" id="editGoalTarget" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Target</label>
                        <input type="date" name="deadline" id="editGoalDeadline" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editGoalStatus" class="form-control">
                            <option value="berjalan">Berjalan</option>
                            <option value="tercapai">Tercapai</option>
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<script>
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

    document.querySelectorAll('[data-edit-goal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const modal = document.getElementById('modalEditGoal');
            if (!modal) return;
            document.getElementById('editGoalId').value       = btn.dataset.id || '';
            document.getElementById('editGoalTarget').value   = btn.dataset.target || '';
            document.getElementById('editGoalDeadline').value = btn.dataset.deadline || '';
            document.getElementById('editGoalStatus').value   = btn.dataset.status || 'berjalan';
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        });
    });

    <?php if ($flashMsg !== ''): ?>
    if (typeof showToast === 'function') {
        showToast(<?= json_encode($flashMsg) ?>, <?= json_encode($flashType) ?>);
    }
    <?php endif; ?>
})();
</script>
</body>
</html>

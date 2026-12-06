<?php
/**
 * page/sessions.php — sesi belajar (pomodoro + riwayat)
 */
require_once __DIR__ . '/../function/app_context.php';

$flashMsg  = '';
$flashType = 'success';

if ($modeDemo) {
    $semAktif       = data_semester_aktif();
    $matkul         = data_matkul($semAktif['id']);
    $sesi           = data_sessions();
    $stat           = data_statistik_mingguan();
    $totalJamMinggu = array_sum(array_column($stat, 'jam'));
    $jumlahSesi     = count($sesi);
    $avgDurasi      = round(array_sum(array_column($sesi, 'durasi')) / max($jumlahSesi, 1));
    $streakSesi     = 12;
    $sesiHariIniList = [
        ['judul' => 'Pemrograman Web', 'durasi' => 25, 'ket' => 'fokus tinggi · pagi']
    ];
    $goalsUser = [];
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah_session') {
            $idGoal  = (int) ($_POST['id_goal'] ?? 0);
            $durasi  = (int) ($_POST['durasi'] ?? 0);
            $tanggal = trim($_POST['tanggal'] ?? date('Y-m-d'));
            $catatan = trim($_POST['catatan'] ?? '');
            $isAjax  = ($_POST['ajax'] ?? '') === '1';

            if ($tanggal === '') {
                $tanggal = date('Y-m-d');
            }
            if (strtotime($tanggal) !== false) {
                $tanggal = date('Y-m-d', strtotime($tanggal));
            } else {
                $tanggal = date('Y-m-d');
            }

            if ($durasi < 1 || $durasi > 600) {
                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['ok' => false, 'message' => 'Durasi harus antara 1 hingga 600 menit.']);
                    exit;
                }
                $flashMsg  = 'Durasi harus antara 1 hingga 600 menit.';
                $flashType = 'warning';
            } else {
                $goalTitle = '';

                if ($idGoal > 0) {
                    $cekGoal = mysqli_prepare(
                        $conn,
                        "SELECT id_goal, target FROM study_goals WHERE id_goal = ? AND id_user = ? LIMIT 1"
                    );
                    if ($cekGoal) {
                        mysqli_stmt_bind_param($cekGoal, 'ii', $idGoal, $idUser);
                        mysqli_stmt_execute($cekGoal);
                        $resG = mysqli_stmt_get_result($cekGoal);
                        $rowG = mysqli_fetch_assoc($resG);
                        mysqli_stmt_close($cekGoal);
                        if ($rowG) {
                            $goalTitle = $rowG['target'];
                        } else {
                            $idGoal = 0;
                        }
                    }
                }

                // Jika user belum punya target belajar, buat target default "Belajar Mandiri"
                if ($idGoal === 0) {
                    $cekDefault = mysqli_prepare(
                        $conn,
                        "SELECT id_goal, target FROM study_goals WHERE id_user = ? ORDER BY id_goal ASC LIMIT 1"
                    );
                    if ($cekDefault) {
                        mysqli_stmt_bind_param($cekDefault, 'i', $idUser);
                        mysqli_stmt_execute($cekDefault);
                        $resD = mysqli_stmt_get_result($cekDefault);
                        $rowD = mysqli_fetch_assoc($resD);
                        mysqli_stmt_close($cekDefault);
                        if ($rowD) {
                            $idGoal    = (int) $rowD['id_goal'];
                            $goalTitle = $rowD['target'];
                        }
                    }
                    if ($idGoal === 0) {
                        $defaultTarget = 'Belajar Mandiri';
                        $insGoal = mysqli_prepare(
                            $conn,
                            "INSERT INTO study_goals (id_user, target, status) VALUES (?, ?, 'berjalan')"
                        );
                        if ($insGoal) {
                            mysqli_stmt_bind_param($insGoal, 'is', $idUser, $defaultTarget);
                            if (mysqli_stmt_execute($insGoal)) {
                                $idGoal    = mysqli_insert_id($conn);
                                $goalTitle = $defaultTarget;
                            }
                            mysqli_stmt_close($insGoal);
                        }
                    }
                }

                if ($idGoal > 0) {
                    $catatanVal = $catatan !== '' ? $catatan : null;
                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO study_sessions (id_goal, tanggal, durasi, catatan) VALUES (?, ?, ?, ?)"
                    );
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'isis', $idGoal, $tanggal, $durasi, $catatanVal);
                        $ok = mysqli_stmt_execute($stmt);
                        $newSessionId = mysqli_insert_id($conn);
                        mysqli_stmt_close($stmt);

                        if ($ok) {
                            if ($isAjax) {
                                header('Content-Type: application/json');
                                echo json_encode([
                                    'ok'         => true,
                                    'id_session' => $newSessionId,
                                    'target'     => $goalTitle,
                                    'durasi'     => $durasi,
                                    'catatan'    => $catatan,
                                ]);
                                exit;
                            }
                            header('Location: ' . base_url('page/sessions.php?msg=ok'));
                            exit;
                        }
                    }
                }

                if ($isAjax) {
                    header('Content-Type: application/json');
                    echo json_encode(['ok' => false, 'message' => 'Gagal menyimpan sesi belajar.']);
                    exit;
                }
                $flashMsg  = 'Gagal menyimpan sesi belajar.';
                $flashType = 'warning';
            }
        } elseif ($aksi === 'hapus_session') {
            $idSession = (int) ($_POST['id_session'] ?? 0);
            $del = mysqli_prepare(
                $conn,
                "DELETE ss FROM study_sessions ss
                 INNER JOIN study_goals g ON g.id_goal = ss.id_goal
                 WHERE ss.id_session = ? AND g.id_user = ?"
            );
            if ($del) {
                mysqli_stmt_bind_param($del, 'ii', $idSession, $idUser);
                mysqli_stmt_execute($del);
                mysqli_stmt_close($del);
                header('Location: ' . base_url('page/sessions.php?msg=del'));
                exit;
            }
        }
    }

    if (isset($_GET['msg'])) {
        $flashMsg = $_GET['msg'] === 'ok' ? 'Sesi belajar berhasil dicatat.' : ($_GET['msg'] === 'del' ? 'Sesi berhasil dihapus.' : '');
    }

    // Ambil target belajar milik user untuk dropdown timer & form manual
    $goalsUser = [];
    $stmtG = mysqli_prepare(
        $conn,
        "SELECT id_goal, target, status
         FROM study_goals
         WHERE id_user = ?
         ORDER BY CASE status WHEN 'berjalan' THEN 0 WHEN 'tercapai' THEN 1 ELSE 2 END, id_goal DESC"
    );
    if ($stmtG) {
        mysqli_stmt_bind_param($stmtG, 'i', $idUser);
        mysqli_stmt_execute($stmtG);
        $resG = mysqli_stmt_get_result($stmtG);
        while ($rg = mysqli_fetch_assoc($resG)) {
            $goalsUser[] = [
                'id'     => (int) $rg['id_goal'],
                'target' => $rg['target'],
                'status' => $rg['status'],
            ];
        }
        mysqli_stmt_close($stmtG);
    }

    // Ambil seluruh riwayat study_sessions milik user
    $sesi            = [];
    $sesiHariIniList = [];
    $todayStr        = date('Y-m-d');
    $mondayStr       = date('Y-m-d', strtotime('monday this week'));
    $sundayStr       = date('Y-m-d', strtotime('sunday this week'));
    $totalMenitMinggu = 0;

    $stmtS = mysqli_prepare(
        $conn,
        "SELECT ss.id_session, ss.id_goal, ss.tanggal, ss.durasi, ss.catatan, g.target
         FROM study_sessions ss
         INNER JOIN study_goals g ON g.id_goal = ss.id_goal
         WHERE g.id_user = ?
         ORDER BY ss.tanggal DESC, ss.id_session DESC"
    );
    if ($stmtS) {
        mysqli_stmt_bind_param($stmtS, 'i', $idUser);
        mysqli_stmt_execute($stmtS);
        $resS = mysqli_stmt_get_result($stmtS);
        while ($rs = mysqli_fetch_assoc($resS)) {
            $dur = (int) $rs['durasi'];
            $tgl = $rs['tanggal'];

            $sesi[] = [
                'id'      => (int) $rs['id_session'],
                'id_goal' => (int) $rs['id_goal'],
                'target'  => $rs['target'],
                'tanggal' => $tgl,
                'durasi'  => $dur,
                'catatan' => $rs['catatan'] ?? '',
            ];

            if ($tgl >= $mondayStr && $tgl <= $sundayStr) {
                $totalMenitMinggu += $dur;
            }
            if ($tgl === $todayStr) {
                $sesiHariIniList[] = [
                    'judul'  => $rs['target'],
                    'durasi' => $dur,
                    'ket'    => $rs['catatan'] ?: 'Sesi tercatat',
                ];
            }
        }
        mysqli_stmt_close($stmtS);
    }

    $totalJamMinggu = $totalMenitMinggu / 60;
    $jumlahSesi     = count($sesi);
    $avgDurasi      = $jumlahSesi > 0 ? (int) round(array_sum(array_column($sesi, 'durasi')) / $jumlahSesi) : 0;
    $streakSesi     = $streakSidebar;
    $matkul         = [];
}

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
            <?php if ($modeDemo): ?>
                <button type="button" class="btn btn-outline" data-demo="Statistik bulanan menyusul">
                    <i class="fa-solid fa-chart-simple"></i> Statistik bulan
                </button>
            <?php else: ?>
                <a href="<?= base_url('page/goals.php') ?>" class="btn btn-outline">
                    <i class="fa-solid fa-bullseye"></i> Kelola Target
                </a>
            <?php endif; ?>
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

            <div class="pomo-ring-wrap" id="pomoWrap" <?= !$modeDemo ? 'data-user-mode="1"' : '' ?>>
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
                    <label class="form-label"><?= $modeDemo ? 'Mata kuliah yang dipelajari' : 'Target belajar (Study Goal)' ?></label>
                    <select id="sesiMk" class="form-control">
                        <?php if ($modeDemo): ?>
                            <?php foreach ($matkul as $mk): ?>
                                <option value="<?= (int) $mk['id'] ?>"><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <?php if ($goalsUser): ?>
                                <?php foreach ($goalsUser as $g): ?>
                                    <option value="<?= (int) $g['id'] ?>"><?= e($g['target']) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="0">Belajar Mandiri (dibuat otomatis)</option>
                            <?php endif; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Catatan sesi (opsional)</label>
                    <input type="text" id="sesiCatatan" class="form-control" placeholder="cth. Latihan soal modul 6">
                </div>
            </div>

            <!-- Sesi hari ini -->
            <div class="pomo-hari-ini">
                <h4><i class="fa-solid fa-clipboard-list" style="color: var(--sage-600);"></i> Sesi tercatat hari ini <span class="badge badge-cream" id="jmlHariIni"><?= count($sesiHariIniList) ?></span></h4>
                <div id="sesiHariIni">
                    <?php if (!$sesiHariIniList): ?>
                        <p class="text-xs text-muted" id="sesiHariIniKosong">Belum ada sesi tercatat hari ini.</p>
                    <?php else: ?>
                        <?php foreach ($sesiHariIniList as $sh): ?>
                            <div class="sesi-mini">
                                <span class="sm-ikon"><i class="fa-solid fa-book-open"></i></span>
                                <div>
                                    <b><?= e($sh['judul']) ?></b>
                                    <span><?= (int) $sh['durasi'] ?> mnt · <?= e($sh['ket']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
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
                    <div><div class="s-nilai" style="font-size: 21px;"><?= (int) $jumlahSesi ?></div><div class="s-label">Sesi selesai</div></div>
                </div>
                <div class="card stat-card card-hover" style="padding: 18px;">
                    <span class="stat-ico" style="background: var(--amber-soft); color: var(--amber);"><i class="fa-solid fa-fire"></i></span>
                    <div><div class="s-nilai" style="font-size: 21px;"><?= (int) $streakSesi ?> hari</div><div class="s-label">Streak berjalan</div></div>
                </div>
                <div class="card stat-card card-hover" style="padding: 18px;">
                    <span class="stat-ico" style="background: var(--teal-soft); color: var(--teal);"><i class="fa-solid fa-hourglass-half"></i></span>
                    <div><div class="s-nilai" style="font-size: 21px;"><?= (int) $avgDurasi ?> mnt</div><div class="s-label">Rata-rata durasi</div></div>
                </div>
            </section>

            <!-- Riwayat sesi -->
            <section class="card">
                <div class="card-head">
                    <div>
                        <h3>Riwayat Sesi</h3>
                        <p class="sub"><?= (int) $jumlahSesi ?> sesi terakhir tercatat</p>
                    </div>
                    <?php if ($modeDemo): ?>
                        <div class="right">
                            <button type="button" class="btn btn-ghost btn-sm" data-demo="Ekspor riwayat ke CSV menyusul">
                                <i class="fa-solid fa-download"></i> Ekspor
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if (!$sesi): ?>
                    <div class="empty">
                        <div class="e-ico"><i class="fa-solid fa-stopwatch"></i></div>
                        <h4>Belum ada riwayat sesi belajar</h4>
                        <p>Mulai timer Pomodoro di samping atau catat sesi belajarmu secara manual.</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap" style="box-shadow: none;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th><?= $modeDemo ? 'Mata Kuliah' : 'Target Belajar' ?></th>
                                    <th>Durasi</th>
                                    <?php if ($modeDemo): ?><th>Fokus</th><?php endif; ?>
                                    <th><?= $modeDemo ? 'Waktu' : 'Tanggal' ?></th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sesi as $s): ?>
                                    <?php if ($modeDemo): ?>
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
                                                <span class="fokus-rating" title="Tingkat fokus <?= (int) $s['fokus'] ?>/5">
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
                                    <?php else: ?>
                                        <tr>
                                            <td>
                                                <b style="color: var(--ink);"><?= e($s['target']) ?></b>
                                                <?php if (!empty($s['catatan'])): ?>
                                                    <div class="text-xs text-muted ellipsis" style="max-width: 220px;"><?= e($s['catatan']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge badge-white"><?= format_durasi((int) $s['durasi']) ?></span></td>
                                            <td class="text-xs text-muted"><?= e(tanggal_indo($s['tanggal'])) ?></td>
                                            <td>
                                                <form method="POST" action="" onsubmit="return confirm('Hapus riwayat sesi ini?');" style="margin:0;">
                                                    <input type="hidden" name="aksi" value="hapus_session">
                                                    <input type="hidden" name="id_session" value="<?= (int) $s['id'] ?>">
                                                    <button type="submit" class="btn btn-ghost btn-ico" aria-label="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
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
                <p><?= $modeDemo ? 'Mode dummy — data belum tersimpan' : 'Simpan riwayat sesi belajarmu ke database' ?></p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form <?= $modeDemo ? 'data-demo-form="Sesi berhasil dicatat (mode dummy)"' : 'method="POST" action=""' ?>>
            <?php if (!$modeDemo): ?>
                <input type="hidden" name="aksi" value="tambah_session">
            <?php endif; ?>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label"><?= $modeDemo ? 'Mata Kuliah' : 'Target Belajar' ?> <span class="req">*</span></label>
                        <select name="id_goal" class="form-control" required>
                            <?php if ($modeDemo): ?>
                                <?php foreach ($matkul as $mk): ?>
                                    <option><?= e($mk['kode']) ?> — <?= e($mk['nama']) ?></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php if ($goalsUser): ?>
                                    <?php foreach ($goalsUser as $g): ?>
                                        <option value="<?= (int) $g['id'] ?>"><?= e($g['target']) ?></option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <option value="0">Belajar Mandiri (dibuat otomatis)</option>
                                <?php endif; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Durasi (menit) <span class="req">*</span></label>
                        <input type="number" name="durasi" class="form-control" min="1" max="600" step="5" value="50" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal</label>
                    <input type="<?= $modeDemo ? 'datetime-local' : 'date' ?>" name="tanggal" class="form-control" value="<?= $modeDemo ? '' : date('Y-m-d') ?>">
                </div>
                <?php if ($modeDemo): ?>
                    <div class="form-group">
                        <label class="form-label">Tingkat fokus</label>
                        <select class="form-control">
                            <option>Sangat fokus</option>
                            <option selected>Fokus</option>
                            <option>Cukup</option>
                            <option>Sering terdistraksi</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea name="catatan" class="form-control" placeholder="Apa yang kamu kerjakan selama sesi ini?"></textarea>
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
<?php if ($flashMsg !== ''): ?>
<script>
if (typeof showToast === 'function') {
    showToast(<?= json_encode($flashMsg) ?>, <?= json_encode($flashType) ?>);
}
</script>
<?php endif; ?>
</body>
</html>

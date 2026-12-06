<?php
/**
 * page/cv-builder.php — penyusun CV mahasiswa (live preview)
 */
require_once __DIR__ . '/../function/app_context.php';

$flashMsg  = '';
$flashType = 'success';

$temaKeDb = ['sage' => 'classic', 'krem' => 'minimal', 'clay' => 'modern'];
$dbKeTema = ['classic' => 'sage', 'minimal' => 'krem', 'modern' => 'clay'];

if ($modeDemo) {
    $cv       = data_cv();
    $temaAktif = 'sage';
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan_cv') {
        $judulCv  = trim($_POST['judul_cv'] ?? '');
        $temaUi   = trim($_POST['template'] ?? 'sage');
        $template = $temaKeDb[$temaUi] ?? 'classic';
        $ringkasan = trim($_POST['ringkasan'] ?? '');
        $noTelp   = trim($_POST['no_telepon'] ?? '');
        $kota     = trim($_POST['kota'] ?? '');
        $linkedin = trim($_POST['linkedin'] ?? '');

        if ($judulCv === '') {
            $judulCv = 'CV ' . $user['nama'];
        }

        $educations  = json_decode($_POST['educations_json'] ?? '[]', true);
        $skills      = json_decode($_POST['skills_json'] ?? '[]', true);
        $experiences = json_decode($_POST['experiences_json'] ?? '[]', true);
        if (!is_array($educations))  $educations  = [];
        if (!is_array($skills))      $skills      = [];
        if (!is_array($experiences)) $experiences = [];

        // Cek apakah user sudah memiliki record CV
        $idCv = 0;
        $cekCv = mysqli_prepare($conn, "SELECT id_cv FROM cvs WHERE id_user = ? ORDER BY id_cv DESC LIMIT 1");
        if ($cekCv) {
            mysqli_stmt_bind_param($cekCv, 'i', $idUser);
            mysqli_stmt_execute($cekCv);
            $resCv = mysqli_stmt_get_result($cekCv);
            $rowCv = mysqli_fetch_assoc($resCv);
            mysqli_stmt_close($cekCv);
            if ($rowCv) {
                $idCv = (int) $rowCv['id_cv'];
            }
        }

        $ringkasanVal = $ringkasan !== '' ? $ringkasan : null;
        $noTelpVal    = $noTelp !== '' ? $noTelp : null;
        $kotaVal      = $kota !== '' ? $kota : null;
        $linkedinVal  = $linkedin !== '' ? $linkedin : null;

        if ($idCv > 0) {
            $stmt = mysqli_prepare(
                $conn,
                "UPDATE cvs
                 SET judul_cv = ?, template = ?, ringkasan = ?, no_telepon = ?, kota = ?, linkedin = ?
                 WHERE id_cv = ? AND id_user = ?"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'ssssssii', $judulCv, $template, $ringkasanVal, $noTelpVal, $kotaVal, $linkedinVal, $idCv, $idUser);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } else {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO cvs (id_user, judul_cv, template, ringkasan, no_telepon, kota, linkedin)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, 'issssss', $idUser, $judulCv, $template, $ringkasanVal, $noTelpVal, $kotaVal, $linkedinVal);
                if (mysqli_stmt_execute($stmt)) {
                    $idCv = mysqli_insert_id($conn);
                }
                mysqli_stmt_close($stmt);
            }
        }

        if ($idCv > 0) {
            // Simpan ulang pendidikan
            $delEdu = mysqli_prepare($conn, "DELETE FROM cv_educations WHERE id_cv = ?");
            if ($delEdu) {
                mysqli_stmt_bind_param($delEdu, 'i', $idCv);
                mysqli_stmt_execute($delEdu);
                mysqli_stmt_close($delEdu);
            }
            $insEdu = mysqli_prepare(
                $conn,
                "INSERT INTO cv_educations (id_cv, institusi, jurusan, tahun_mulai, tahun_selesai) VALUES (?, ?, ?, ?, ?)"
            );
            if ($insEdu) {
                foreach ($educations as $ed) {
                    $inst = trim((string) ($ed['institusi'] ?? ''));
                    $jur  = trim((string) ($ed['jurusan'] ?? ''));
                    $tm   = preg_replace('/\D/', '', (string) ($ed['tahun_mulai'] ?? ''));
                    $ts   = preg_replace('/\D/', '', (string) ($ed['tahun_selesai'] ?? ''));
                    if ($inst === '' && $jur === '') continue;
                    $instVal = $inst !== '' ? $inst : '-';
                    $jurVal  = $jur !== '' ? $jur : null;
                    $tmVal   = (strlen($tm) === 4 && (int) $tm >= 1901 && (int) $tm <= 2155) ? (int) $tm : null;
                    $tsVal   = (strlen($ts) === 4 && (int) $ts >= 1901 && (int) $ts <= 2155) ? (int) $ts : null;
                    mysqli_stmt_bind_param($insEdu, 'issii', $idCv, $instVal, $jurVal, $tmVal, $tsVal);
                    mysqli_stmt_execute($insEdu);
                }
                mysqli_stmt_close($insEdu);
            }

            // Simpan ulang keahlian
            $delSkill = mysqli_prepare($conn, "DELETE FROM cv_skills WHERE id_cv = ?");
            if ($delSkill) {
                mysqli_stmt_bind_param($delSkill, 'i', $idCv);
                mysqli_stmt_execute($delSkill);
                mysqli_stmt_close($delSkill);
            }
            $insSkill = mysqli_prepare(
                $conn,
                "INSERT INTO cv_skills (id_cv, nama_skill, level) VALUES (?, ?, ?)"
            );
            if ($insSkill) {
                foreach ($skills as $sk) {
                    $namaSk = trim((string) ($sk['nama'] ?? ''));
                    $lvlSk  = strtolower(trim((string) ($sk['level'] ?? 'menengah')));
                    if ($namaSk === '') continue;
                    if (!in_array($lvlSk, ['pemula', 'menengah', 'mahir'], true)) {
                        $lvlSk = 'menengah';
                    }
                    mysqli_stmt_bind_param($insSkill, 'iss', $idCv, $namaSk, $lvlSk);
                    mysqli_stmt_execute($insSkill);
                }
                mysqli_stmt_close($insSkill);
            }

            // Simpan ulang pengalaman
            $delExp = mysqli_prepare($conn, "DELETE FROM cv_experiences WHERE id_cv = ?");
            if ($delExp) {
                mysqli_stmt_bind_param($delExp, 'i', $idCv);
                mysqli_stmt_execute($delExp);
                mysqli_stmt_close($delExp);
            }
            $insExp = mysqli_prepare(
                $conn,
                "INSERT INTO cv_experiences (id_cv, jenis, judul, deskripsi, tanggal_mulai, tanggal_selesai)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            if ($insExp) {
                foreach ($experiences as $ex) {
                    $judulEx = trim((string) ($ex['judul'] ?? ''));
                    $jenisEx = strtolower(trim((string) ($ex['jenis'] ?? 'lainnya')));
                    $deskEx  = trim((string) ($ex['deskripsi'] ?? ''));
                    $tmEx    = trim((string) ($ex['tanggal_mulai'] ?? ''));
                    $tsEx    = trim((string) ($ex['tanggal_selesai'] ?? ''));
                    if ($judulEx === '') continue;
                    if (!in_array($jenisEx, ['organisasi', 'magang', 'proyek', 'kepanitiaan', 'lainnya'], true)) {
                        $jenisEx = 'lainnya';
                    }
                    $deskVal = $deskEx !== '' ? $deskEx : null;
                    $tmVal   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tmEx) ? $tmEx : null;
                    $tsVal   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tsEx) ? $tsEx : null;
                    mysqli_stmt_bind_param($insExp, 'isssss', $idCv, $jenisEx, $judulEx, $deskVal, $tmVal, $tsVal);
                    mysqli_stmt_execute($insExp);
                }
                mysqli_stmt_close($insExp);
            }

            header('Location: ' . base_url('page/cv-builder.php?msg=saved'));
            exit;
        }

        $flashMsg  = 'Gagal menyimpan CV.';
        $flashType = 'warning';
    }

    if (isset($_GET['msg']) && $_GET['msg'] === 'saved') {
        $flashMsg = 'CV berhasil disimpan ke akunmu.';
    }

    // Load CV user dari database (jika belum ada, mulai kosong dengan nama & email user)
    $cv = [
        'nama'       => $user['nama'],
        'jabatan'    => '',
        'email'      => $user['email'],
        'telp'       => '',
        'alamat'     => '',
        'linkedin'   => '',
        'github'     => '',
        'tentang'    => '',
        'pendidikan' => [],
        'keahlian'   => [],
        'pengalaman' => [],
        'prestasi'   => [],
    ];
    $temaAktif = 'sage';

    $stmtCv = mysqli_prepare(
        $conn,
        "SELECT id_cv, judul_cv, template, ringkasan, no_telepon, kota, linkedin
         FROM cvs
         WHERE id_user = ?
         ORDER BY updated_at DESC, id_cv DESC
         LIMIT 1"
    );
    if ($stmtCv) {
        mysqli_stmt_bind_param($stmtCv, 'i', $idUser);
        mysqli_stmt_execute($stmtCv);
        $resCv = mysqli_stmt_get_result($stmtCv);
        $rowCv = mysqli_fetch_assoc($resCv);
        mysqli_stmt_close($stmtCv);

        if ($rowCv) {
            $idCvLoaded    = (int) $rowCv['id_cv'];
            $cv['jabatan'] = $rowCv['judul_cv'] ?? '';
            $cv['tentang'] = $rowCv['ringkasan'] ?? '';
            $cv['telp']    = $rowCv['no_telepon'] ?? '';
            $cv['alamat']  = $rowCv['kota'] ?? '';
            $cv['linkedin'] = $rowCv['linkedin'] ?? '';
            $temaAktif     = $dbKeTema[$rowCv['template']] ?? 'sage';

            $stmtEdu = mysqli_prepare(
                $conn,
                "SELECT institusi, jurusan, tahun_mulai, tahun_selesai
                 FROM cv_educations
                 WHERE id_cv = ?
                 ORDER BY id_education ASC"
            );
            if ($stmtEdu) {
                mysqli_stmt_bind_param($stmtEdu, 'i', $idCvLoaded);
                mysqli_stmt_execute($stmtEdu);
                $resEdu = mysqli_stmt_get_result($stmtEdu);
                while ($re = mysqli_fetch_assoc($resEdu)) {
                    $tm = $re['tahun_mulai'] ?? '';
                    $ts = $re['tahun_selesai'] ?? '';
                    $tahunStr = trim($tm . ($tm && $ts ? ' — ' : '') . $ts);
                    $cv['pendidikan'][] = [
                        'jenjang'       => $re['jurusan'] ?? '',
                        'institusi'     => $re['institusi'] ?? '',
                        'tahun_mulai'   => $tm,
                        'tahun_selesai' => $ts,
                        'tahun'         => $tahunStr,
                        'detail'        => '',
                    ];
                }
                mysqli_stmt_close($stmtEdu);
            }

            $stmtSk = mysqli_prepare(
                $conn,
                "SELECT nama_skill, level FROM cv_skills WHERE id_cv = ? ORDER BY id_skill ASC"
            );
            if ($stmtSk) {
                mysqli_stmt_bind_param($stmtSk, 'i', $idCvLoaded);
                mysqli_stmt_execute($stmtSk);
                $resSk = mysqli_stmt_get_result($stmtSk);
                while ($rk = mysqli_fetch_assoc($resSk)) {
                    $cv['keahlian'][] = [
                        'nama'  => $rk['nama_skill'],
                        'level' => ucfirst($rk['level']),
                    ];
                }
                mysqli_stmt_close($stmtSk);
            }

            $stmtExp = mysqli_prepare(
                $conn,
                "SELECT jenis, judul, deskripsi, tanggal_mulai, tanggal_selesai
                 FROM cv_experiences
                 WHERE id_cv = ?
                 ORDER BY id_experience ASC"
            );
            if ($stmtExp) {
                mysqli_stmt_bind_param($stmtExp, 'i', $idCvLoaded);
                mysqli_stmt_execute($stmtExp);
                $resExp = mysqli_stmt_get_result($stmtExp);
                while ($rx = mysqli_fetch_assoc($resExp)) {
                    $tm = $rx['tanggal_mulai'] ?? '';
                    $ts = $rx['tanggal_selesai'] ?? '';
                    $tahunStr = trim(($tm ? substr($tm, 0, 7) : '') . ($tm && $ts ? ' — ' : '') . ($ts ? substr($ts, 0, 7) : ''));
                    $cv['pengalaman'][] = [
                        'posisi'          => $rx['judul'] ?? '',
                        'jenis'           => $rx['jenis'] ?? 'lainnya',
                        'tempat'          => ucfirst($rx['jenis'] ?? 'lainnya'),
                        'tanggal_mulai'   => $tm,
                        'tanggal_selesai' => $ts,
                        'tahun'           => $tahunStr,
                        'detail'          => $rx['deskripsi'] ?? '',
                    ];
                }
                mysqli_stmt_close($stmtExp);
            }
        }
    }
}

$page_title    = 'CV Builder';
$page_subtitle = 'Susun CV rapi, siap kirim untuk magang';
$active_page   = 'cv';
$extra_css     = ['cv.css'];

require ROOT_PATH . '/layouts/sidebar.php';
require ROOT_PATH . '/layouts/navbar.php';
?>

<div class="page-content">

    <div class="page-head">
        <div>
            <h2>CV Builder</h2>
            <p class="sub">Isi formulir di kiri, pratinjau CV-mu diperbarui otomatis di kanan.</p>
        </div>
        <div class="actions">
            <?php if (!$modeDemo): ?>
                <button type="button" class="btn btn-soft" id="btnSimpanCv">
                    <i class="fa-solid fa-floppy-disk"></i> Simpan CV
                </button>
            <?php endif; ?>
            <button type="button" class="btn btn-outline" data-modal-open="#modalPratinjau">
                <i class="fa-solid fa-expand"></i> Pratinjau
            </button>
            <button type="button" class="btn btn-primary" id="btnUnduhCv">
                <i class="fa-solid fa-download"></i> Unduh PDF
            </button>
        </div>
    </div>

    <?php if (!$modeDemo): ?>
        <form id="formSimpanCv" method="POST" action="" style="display:none;">
            <input type="hidden" name="aksi" value="simpan_cv">
            <input type="hidden" name="judul_cv" id="hidJudulCv">
            <input type="hidden" name="template" id="hidTemplate">
            <input type="hidden" name="ringkasan" id="hidRingkasan">
            <input type="hidden" name="no_telepon" id="hidNoTelp">
            <input type="hidden" name="kota" id="hidKota">
            <input type="hidden" name="linkedin" id="hidLinkedin">
            <input type="hidden" name="educations_json" id="hidEducationsJson">
            <input type="hidden" name="skills_json" id="hidSkillsJson">
            <input type="hidden" name="experiences_json" id="hidExperiencesJson">
        </form>
    <?php endif; ?>

    <!-- Toolbar: progres + template -->
    <section class="card cv-toolbar">
        <div class="ct-progres">
            <div class="p-head">
                <b>Kelengkapan CV: <span id="persenCv">0</span>%</b>
                <span id="saranCv">Lengkapi data diri untuk memulai</span>
            </div>
            <div class="progress" style="height: 10px;"><div class="progress-bar gold" id="barCv" style="width: 0%"></div></div>
        </div>
        <div class="cv-templat">
            <span class="text-sm text-muted fw-600">Template:</span>
            <button type="button" class="swatch s1 <?= $temaAktif === 'sage' ? 'active' : '' ?>" data-tema="sage" title="Sage Elegan"></button>
            <button type="button" class="swatch s2 <?= $temaAktif === 'krem' ? 'active' : '' ?>" data-tema="krem" title="Krem Klasik"></button>
            <button type="button" class="swatch s3 <?= $temaAktif === 'clay' ? 'active' : '' ?>" data-tema="clay" title="Terracotta Hangat"></button>
        </div>
    </section>

    <div class="cv-halaman">
        <!-- ================= FORM ================= -->
        <div class="cv-form-kolom">

            <!-- Data diri -->
            <section class="card">
                <div class="card-head">
                    <span class="form-head-ikon"><i class="fa-regular fa-user"></i></span>
                    <div><h3>Data Diri</h3><p class="sub">Informasi utama di bagian atas CV</p></div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Nama Lengkap <span class="req">*</span></label>
                        <input type="text" class="form-control cv-input" data-target="cvpNama" value="<?= e($cv['nama']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= $modeDemo ? 'Jabatan / Headline' : 'Judul CV / Headline' ?> <span class="req">*</span></label>
                        <input type="text" id="cvInputJabatan" class="form-control cv-input" data-target="cvpJabatan" placeholder="cth. Mahasiswa Informatika — Web Developer" value="<?= e($cv['jabatan']) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email <span class="req">*</span></label>
                        <input type="email" class="form-control cv-input" data-target="cvpEmail" value="<?= e($cv['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. Telepon <span class="req">*</span></label>
                        <input type="text" id="cvInputTelp" class="form-control cv-input" data-target="cvpTelp" placeholder="+62 812-..." value="<?= e($cv['telp']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= $modeDemo ? 'Alamat' : 'Kota / Domisili' ?></label>
                    <input type="text" id="cvInputAlamat" class="form-control cv-input" data-target="cvpAlamat" placeholder="cth. Yogyakarta, DI Yogyakarta" value="<?= e($cv['alamat']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">LinkedIn</label>
                        <input type="text" id="cvInputLinkedin" class="form-control cv-input" data-target="cvpLinkedin" placeholder="linkedin.com/in/username" value="<?= e($cv['linkedin']) ?>">
                    </div>
                    <?php if ($modeDemo): ?>
                        <div class="form-group">
                            <label class="form-label">GitHub</label>
                            <input type="text" class="form-control cv-input" data-target="cvpGithub" value="<?= e($cv['github']) ?>">
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Tentang saya -->
            <section class="card">
                <div class="card-head">
                    <span class="form-head-ikon"><i class="fa-regular fa-comment-dots"></i></span>
                    <div><h3>Tentang Saya</h3><p class="sub">Ringkasan 2-3 kalimat</p></div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <textarea id="cvInputTentang" class="form-control cv-input" data-target="cvpTentang" rows="4" style="min-height: 110px;" placeholder="Ceritakan singkat minat, keahlian, dan tujuan kariermu…"><?= e($cv['tentang']) ?></textarea>
                    <p class="form-hint"><span id="hitungTentang">0</span>/400 karakter · ideal sekitar 250 karakter</p>
                </div>
            </section>

            <!-- Pendidikan -->
            <section class="card">
                <div class="card-head">
                    <span class="form-head-ikon"><i class="fa-solid fa-graduation-cap"></i></span>
                    <div><h3>Pendidikan</h3><p class="sub">Riwayat pendidikan formal</p></div>
                </div>
                <div id="wrapPendidikan" class="baris-wrap">
                    <?php foreach ($cv['pendidikan'] as $p): ?>
                        <div class="baris-item" data-baris="pendidikan">
                            <button type="button" class="b-hapus" data-hapus-baris title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Jenjang / Program</label>
                                    <input type="text" class="form-control" data-field="judul" value="<?= e($p['jenjang']) ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Institusi</label>
                                    <input type="text" class="form-control" data-field="sub" value="<?= e($p['institusi']) ?>">
                                </div>
                            </div>
                            <?php if ($modeDemo): ?>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Tahun</label>
                                        <input type="text" class="form-control" data-field="tahun" value="<?= e($p['tahun']) ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Keterangan</label>
                                        <input type="text" class="form-control" data-field="detail" value="<?= e($p['detail']) ?>">
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Tahun Mulai</label>
                                        <input type="number" class="form-control" data-field="tahun_mulai" min="1950" max="2100" value="<?= e($p['tahun_mulai'] ?? '') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Tahun Selesai</label>
                                        <input type="number" class="form-control" data-field="tahun_selesai" min="1950" max="2100" value="<?= e($p['tahun_selesai'] ?? '') ?>">
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn-tambah-baris" data-tambah-baris="pendidikan"><i class="fa-solid fa-plus"></i> Tambah pendidikan</button>
            </section>

            <!-- Keahlian -->
            <section class="card">
                <div class="card-head">
                    <span class="form-head-ikon"><i class="fa-solid fa-lightbulb"></i></span>
                    <div><h3>Keahlian</h3><p class="sub">Hard skill &amp; soft skill</p></div>
                </div>
                <div class="skill-form">
                    <input type="text" id="skillInput" class="form-control" placeholder="cth. UI Design">
                    <select id="skillLevel" class="form-control" style="width: auto;">
                        <option>Pemula</option>
                        <option selected>Menengah</option>
                        <option>Mahir</option>
                    </select>
                    <button type="button" class="btn btn-soft" id="btnTambahSkill"><i class="fa-solid fa-plus"></i> Tambah</button>
                </div>
                <div class="skill-chips" id="wrapSkill">
                    <?php foreach ($cv['keahlian'] as $k): ?>
                        <span class="skill-chip">
                            <span class="nama"><?= e($k['nama']) ?></span>
                            <span class="level"><?= e($k['level']) ?></span>
                            <button type="button" data-hapus-skill title="Hapus"><i class="fa-solid fa-xmark"></i></button>
                        </span>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Pengalaman -->
            <section class="card">
                <div class="card-head">
                    <span class="form-head-ikon"><i class="fa-solid fa-briefcase"></i></span>
                    <div><h3>Pengalaman &amp; Organisasi</h3><p class="sub">Magang, asisten, organisasi, panitia</p></div>
                </div>
                <div id="wrapPengalaman" class="baris-wrap">
                    <?php foreach ($cv['pengalaman'] as $p): ?>
                        <div class="baris-item" data-baris="pengalaman">
                            <button type="button" class="b-hapus" data-hapus-baris title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Posisi / Judul</label>
                                    <input type="text" class="form-control" data-field="judul" value="<?= e($p['posisi']) ?>">
                                </div>
                                <div class="form-group">
                                    <?php if ($modeDemo): ?>
                                        <label class="form-label">Tempat / Organisasi</label>
                                        <input type="text" class="form-control" data-field="sub" value="<?= e($p['tempat']) ?>">
                                    <?php else: ?>
                                        <label class="form-label">Kategori</label>
                                        <select class="form-control" data-field="sub">
                                            <?php foreach (['organisasi' => 'Organisasi', 'magang' => 'Magang', 'proyek' => 'Proyek', 'kepanitiaan' => 'Kepanitiaan', 'lainnya' => 'Lainnya'] as $kJ => $vJ): ?>
                                                <option value="<?= e($kJ) ?>" <?= ($p['jenis'] ?? 'lainnya') === $kJ ? 'selected' : '' ?>><?= e($vJ) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($modeDemo): ?>
                                <div class="form-group">
                                    <label class="form-label">Tahun</label>
                                    <input type="text" class="form-control" data-field="tahun" value="<?= e($p['tahun']) ?>">
                                </div>
                            <?php else: ?>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Tanggal Mulai</label>
                                        <input type="date" class="form-control" data-field="tanggal_mulai" value="<?= e($p['tanggal_mulai'] ?? '') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Tanggal Selesai</label>
                                        <input type="date" class="form-control" data-field="tanggal_selesai" value="<?= e($p['tanggal_selesai'] ?? '') ?>">
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Deskripsi Peran</label>
                                <textarea class="form-control" data-field="detail" rows="2"><?= e($p['detail']) ?></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn-tambah-baris" data-tambah-baris="pengalaman"><i class="fa-solid fa-plus"></i> Tambah pengalaman</button>
            </section>

            <?php if ($modeDemo): ?>
                <!-- Prestasi (khusus demo) -->
                <section class="card">
                    <div class="card-head">
                        <span class="form-head-ikon"><i class="fa-solid fa-trophy"></i></span>
                        <div><h3>Prestasi &amp; Sertifikat</h3><p class="sub">Perlombaan, beasiswa, sertifikasi</p></div>
                    </div>
                    <div id="wrapPrestasi" class="baris-wrap">
                        <?php foreach ($cv['prestasi'] as $p): ?>
                            <div class="baris-item" data-baris="prestasi">
                                <button type="button" class="b-hapus" data-hapus-baris title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label class="form-label">Judul</label>
                                        <input type="text" class="form-control" data-field="judul" value="<?= e($p['judul']) ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label">Tahun</label>
                                        <input type="text" class="form-control" data-field="tahun" value="<?= e($p['tahun']) ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn-tambah-baris" data-tambah-baris="prestasi"><i class="fa-solid fa-plus"></i> Tambah prestasi</button>
                </section>
            <?php endif; ?>
        </div>

        <!-- ================= PRATINJAU ================= -->
        <div class="cv-preview-wrap">
            <div class="cv-preview" id="cvPreview" data-tema="<?= e($temaAktif) ?>">
                <div class="cvp-head">
                    <span class="cvp-avatar" id="cvpAvatar"><?= e($user['inisial']) ?></span>
                    <div>
                        <div class="cvp-nama" id="cvpNama"><?= e($cv['nama'] ?: '—') ?></div>
                        <div class="cvp-jabatan" id="cvpJabatan"><?= e($cv['jabatan'] ?: '—') ?></div>
                    </div>
                    <div class="cvp-kontak">
                        <span id="cvpEmail"><i class="fa-regular fa-envelope"></i> <?= e($cv['email'] ?: '—') ?></span>
                        <span id="cvpTelp"><i class="fa-solid fa-phone"></i> <?= e($cv['telp'] ?: '—') ?></span>
                        <span id="cvpAlamat"><i class="fa-solid fa-location-dot"></i> <?= e($cv['alamat'] ?: '—') ?></span>
                        <span id="cvpLinkedin"><i class="fa-brands fa-linkedin-in"></i> <?= e($cv['linkedin'] ?: '—') ?></span>
                        <?php if ($modeDemo): ?>
                            <span id="cvpGithub"><i class="fa-brands fa-github"></i> <?= e($cv['github']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="cvp-bagian">
                    <h4>Tentang Saya</h4>
                    <p class="cvp-teks" id="cvpTentang"><?= e($cv['tentang'] ?: '—') ?></p>
                </div>

                <div class="cvp-bagian">
                    <h4>Pendidikan</h4>
                    <div id="cvpPendidikan">
                        <?php foreach ($cv['pendidikan'] as $p): ?>
                            <div class="cvp-item">
                                <span class="tahun"><?= e($p['tahun'] ?: '—') ?></span>
                                <div>
                                    <b><?= e($p['jenjang'] ?: '—') ?></b>
                                    <span class="institusi"><?= e($p['institusi']) ?></span>
                                    <?php if (!empty($p['detail'])): ?><p><?= e($p['detail']) ?></p><?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="cvp-bagian">
                    <h4>Keahlian</h4>
                    <div class="cvp-skills" id="cvpSkill">
                        <?php foreach ($cv['keahlian'] as $k): ?>
                            <span class="cvp-skill"><?= e($k['nama']) ?><small><?= e($k['level']) ?></small></span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="cvp-bagian" <?= $modeDemo ? '' : 'style="margin-bottom: 0;"' ?>>
                    <h4>Pengalaman &amp; Organisasi</h4>
                    <div id="cvpPengalaman">
                        <?php foreach ($cv['pengalaman'] as $p): ?>
                            <div class="cvp-item">
                                <span class="tahun"><?= e($p['tahun'] ?: '—') ?></span>
                                <div>
                                    <b><?= e($p['posisi'] ?: '—') ?></b>
                                    <span class="institusi"><?= e($p['tempat']) ?></span>
                                    <?php if (!empty($p['detail'])): ?><p><?= e($p['detail']) ?></p><?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($modeDemo): ?>
                    <div class="cvp-bagian" style="margin-bottom: 0;">
                        <h4>Prestasi &amp; Sertifikat</h4>
                        <ul class="cvp-prestasi" id="cvpPrestasi">
                            <?php foreach ($cv['prestasi'] as $p): ?>
                                <li><span><?= e($p['judul']) ?></span><span class="thn"><?= e($p['tahun']) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Template baris baru (disalin JS saat tombol tambah diklik) -->
<template id="tplPendidikan">
    <div class="baris-item" data-baris="pendidikan">
        <button type="button" class="b-hapus" data-hapus-baris title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Jenjang / Program</label>
                <input type="text" class="form-control" data-field="judul" placeholder="cth. S1 Teknik Informatika">
            </div>
            <div class="form-group">
                <label class="form-label">Institusi</label>
                <input type="text" class="form-control" data-field="sub" placeholder="cth. Universitas Nusantara">
            </div>
        </div>
        <?php if ($modeDemo): ?>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tahun</label>
                    <input type="text" class="form-control" data-field="tahun" placeholder="2024 — Sekarang">
                </div>
                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <input type="text" class="form-control" data-field="detail" placeholder="IPK, prestasi, konsentrasi…">
                </div>
            </div>
        <?php else: ?>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tahun Mulai</label>
                    <input type="number" class="form-control" data-field="tahun_mulai" min="1950" max="2100" placeholder="2024">
                </div>
                <div class="form-group">
                    <label class="form-label">Tahun Selesai</label>
                    <input type="number" class="form-control" data-field="tahun_selesai" min="1950" max="2100" placeholder="2028">
                </div>
            </div>
        <?php endif; ?>
    </div>
</template>

<template id="tplPengalaman">
    <div class="baris-item" data-baris="pengalaman">
        <button type="button" class="b-hapus" data-hapus-baris title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Posisi / Judul</label>
                <input type="text" class="form-control" data-field="judul" placeholder="cth. Front-end Intern">
            </div>
            <div class="form-group">
                <?php if ($modeDemo): ?>
                    <label class="form-label">Tempat / Organisasi</label>
                    <input type="text" class="form-control" data-field="sub" placeholder="cth. PT Teknologi Nusantara">
                <?php else: ?>
                    <label class="form-label">Kategori</label>
                    <select class="form-control" data-field="sub">
                        <option value="organisasi">Organisasi</option>
                        <option value="magang">Magang</option>
                        <option value="proyek">Proyek</option>
                        <option value="kepanitiaan">Kepanitiaan</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($modeDemo): ?>
            <div class="form-group">
                <label class="form-label">Tahun</label>
                <input type="text" class="form-control" data-field="tahun" placeholder="2026 — Sekarang">
            </div>
        <?php else: ?>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal Mulai</label>
                    <input type="date" class="form-control" data-field="tanggal_mulai">
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Selesai</label>
                    <input type="date" class="form-control" data-field="tanggal_selesai">
                </div>
            </div>
        <?php endif; ?>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Deskripsi Peran</label>
            <textarea class="form-control" data-field="detail" rows="2" placeholder="Kontribusi utama dan hasil kerja…"></textarea>
        </div>
    </div>
</template>

<?php if ($modeDemo): ?>
<template id="tplPrestasi">
    <div class="baris-item" data-baris="prestasi">
        <button type="button" class="b-hapus" data-hapus-baris title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Judul</label>
                <input type="text" class="form-control" data-field="judul" placeholder="cth. Juara 1 Lomba Web Design">
            </div>
            <div class="form-group">
                <label class="form-label">Tahun</label>
                <input type="text" class="form-control" data-field="tahun" placeholder="2026">
            </div>
        </div>
    </div>
</template>
<?php endif; ?>

<!-- Modal pratinjau penuh -->
<div class="modal-backdrop" id="modalPratinjau">
    <div class="modal-panel modal-lg">
        <div class="modal-head">
            <div>
                <h3>Pratinjau CV</h3>
                <p>Begini tampilan CV-mu saat dicetak / disimpan sebagai PDF</p>
            </div>
            <button type="button" class="modal-close" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="modal-body" id="pratinjauKonten" style="max-height: calc(100vh - 230px);"></div>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" data-modal-close>Tutup</button>
            <button type="button" class="btn btn-primary" id="btnCetakCv"><i class="fa-solid fa-print"></i> Cetak / Simpan PDF</button>
        </div>
    </div>
</div>

<?php require ROOT_PATH . '/layouts/footer.php'; ?>
<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/cv.js') ?>"></script>
<?php if ($flashMsg !== ''): ?>
<script>
if (typeof showToast === 'function') {
    showToast(<?= json_encode($flashMsg) ?>, <?= json_encode($flashType) ?>);
}
</script>
<?php endif; ?>
</body>
</html>

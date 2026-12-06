<?php
/**
 * page/cv-builder.php — penyusun CV mahasiswa (live preview)
 */
require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../function/data_dummy.php';

$cv      = data_cv();
$user    = data_user();
$semAktif = data_semester_aktif();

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
            <button type="button" class="btn btn-outline" data-modal-open="#modalPratinjau">
                <i class="fa-solid fa-expand"></i> Pratinjau
            </button>
            <button type="button" class="btn btn-primary" id="btnUnduhCv">
                <i class="fa-solid fa-download"></i> Unduh PDF
            </button>
        </div>
    </div>

    <!-- Toolbar: progres + template -->
    <section class="card cv-toolbar">
        <div class="ct-progres">
            <div class="p-head">
                <b>Kelengkapan CV: <span id="persenCv">0</span>%</span>
                <span id="saranCv">Lengkapi data diri untuk memulai</span>
            </div>
            <div class="progress" style="height: 10px;"><div class="progress-bar gold" id="barCv" style="width: 0%"></div></div>
        </div>
        <div class="cv-templat">
            <span class="text-sm text-muted fw-600">Template:</span>
            <button type="button" class="swatch s1 active" data-tema="sage" title="Sage Elegan"></button>
            <button type="button" class="swatch s2" data-tema="krem" title="Krem Klasik"></button>
            <button type="button" class="swatch s3" data-tema="clay" title="Terracotta Hangat"></button>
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
                        <label class="form-label">Jabatan / Headline <span class="req">*</span></label>
                        <input type="text" class="form-control cv-input" data-target="cvpJabatan" value="<?= e($cv['jabatan']) ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email <span class="req">*</span></label>
                        <input type="email" class="form-control cv-input" data-target="cvpEmail" value="<?= e($cv['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">No. Telepon <span class="req">*</span></label>
                        <input type="text" class="form-control cv-input" data-target="cvpTelp" value="<?= e($cv['telp']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alamat</label>
                    <input type="text" class="form-control cv-input" data-target="cvpAlamat" value="<?= e($cv['alamat']) ?>">
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">LinkedIn</label>
                        <input type="text" class="form-control cv-input" data-target="cvpLinkedin" value="<?= e($cv['linkedin']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">GitHub</label>
                        <input type="text" class="form-control cv-input" data-target="cvpGithub" value="<?= e($cv['github']) ?>">
                    </div>
                </div>
            </section>

            <!-- Tentang saya -->
            <section class="card">
                <div class="card-head">
                    <span class="form-head-ikon"><i class="fa-regular fa-comment-dots"></i></span>
                    <div><h3>Tentang Saya</h3><p class="sub">Ringkasan 2-3 kalimat</p></div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <textarea class="form-control cv-input" data-target="cvpTentang" rows="4" style="min-height: 110px;"><?= e($cv['tentang']) ?></textarea>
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
                                    <label class="form-label">Posisi</label>
                                    <input type="text" class="form-control" data-field="judul" value="<?= e($p['posisi']) ?>">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Tempat / Organisasi</label>
                                    <input type="text" class="form-control" data-field="sub" value="<?= e($p['tempat']) ?>">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Tahun</label>
                                <input type="text" class="form-control" data-field="tahun" value="<?= e($p['tahun']) ?>">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Deskripsi Peran</label>
                                <textarea class="form-control" data-field="detail" rows="2"><?= e($p['detail']) ?></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn-tambah-baris" data-tambah-baris="pengalaman"><i class="fa-solid fa-plus"></i> Tambah pengalaman</button>
            </section>

            <!-- Prestasi -->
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
        </div>

        <!-- ================= PRATINJAU ================= -->
        <div class="cv-preview-wrap">
            <div class="cv-preview" id="cvPreview" data-tema="sage">
                <div class="cvp-head">
                    <span class="cvp-avatar" id="cvpAvatar"><?= e($user['inisial']) ?></span>
                    <div>
                        <div class="cvp-nama" id="cvpNama"><?= e($cv['nama']) ?></div>
                        <div class="cvp-jabatan" id="cvpJabatan"><?= e($cv['jabatan']) ?></div>
                    </div>
                    <div class="cvp-kontak">
                        <span id="cvpEmail"><i class="fa-regular fa-envelope"></i> <?= e($cv['email']) ?></span>
                        <span id="cvpTelp"><i class="fa-solid fa-phone"></i> <?= e($cv['telp']) ?></span>
                        <span id="cvpAlamat"><i class="fa-solid fa-location-dot"></i> <?= e($cv['alamat']) ?></span>
                        <span id="cvpLinkedin"><i class="fa-brands fa-linkedin-in"></i> <?= e($cv['linkedin']) ?></span>
                        <span id="cvpGithub"><i class="fa-brands fa-github"></i> <?= e($cv['github']) ?></span>
                    </div>
                </div>

                <div class="cvp-bagian">
                    <h4>Tentang Saya</h4>
                    <p class="cvp-teks" id="cvpTentang"><?= e($cv['tentang']) ?></p>
                </div>

                <div class="cvp-bagian">
                    <h4>Pendidikan</h4>
                    <div id="cvpPendidikan">
                        <?php foreach ($cv['pendidikan'] as $p): ?>
                            <div class="cvp-item">
                                <span class="tahun"><?= e($p['tahun']) ?></span>
                                <div>
                                    <b><?= e($p['jenjang']) ?></b>
                                    <span class="institusi"><?= e($p['institusi']) ?></span>
                                    <p><?= e($p['detail']) ?></p>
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

                <div class="cvp-bagian">
                    <h4>Pengalaman &amp; Organisasi</h4>
                    <div id="cvpPengalaman">
                        <?php foreach ($cv['pengalaman'] as $p): ?>
                            <div class="cvp-item">
                                <span class="tahun"><?= e($p['tahun']) ?></span>
                                <div>
                                    <b><?= e($p['posisi']) ?></b>
                                    <span class="institusi"><?= e($p['tempat']) ?></span>
                                    <p><?= e($p['detail']) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="cvp-bagian" style="margin-bottom: 0;">
                    <h4>Prestasi &amp; Sertifikat</h4>
                    <ul class="cvp-prestasi" id="cvpPrestasi">
                        <?php foreach ($cv['prestasi'] as $p): ?>
                            <li><span><?= e($p['judul']) ?></span><span class="thn"><?= e($p['tahun']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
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
    </div>
</template>

<template id="tplPengalaman">
    <div class="baris-item" data-baris="pengalaman">
        <button type="button" class="b-hapus" data-hapus-baris title="Hapus"><i class="fa-regular fa-trash-can"></i></button>
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Posisi</label>
                <input type="text" class="form-control" data-field="judul" placeholder="cth. Front-end Intern">
            </div>
            <div class="form-group">
                <label class="form-label">Tempat / Organisasi</label>
                <input type="text" class="form-control" data-field="sub" placeholder="cth. PT Teknologi Nusantara">
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Tahun</label>
            <input type="text" class="form-control" data-field="tahun" placeholder="2026 — Sekarang">
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <label class="form-label">Deskripsi Peran</label>
            <textarea class="form-control" data-field="detail" rows="2" placeholder="Kontribusi utama dan hasil kerja…"></textarea>
        </div>
    </div>
</template>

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
</body>
</html>
/**
 * ============================================================
 *  PLANtera SAGELY — JS CV Builder (live preview)
 * ============================================================ */
(function () {
    'use strict';

    const preview = document.getElementById('cvPreview');
    if (!preview) return;

    /* ---------- 1. Bind teks langsung ---------- */
    document.querySelectorAll('.cv-input').forEach(function (input) {
        const target = document.getElementById(input.dataset.target);
        if (!target) return;
        const awal = input.value;

        function perbarui() {
            let isi = input.value.trim();
            target.textContent = isi || awal || '—';
            if (input.dataset.target === 'cvpNama') {
                document.getElementById('cvpAvatar').textContent = inisialDari(isi || awal);
            }
            if (input.dataset.target === 'cvpTentang') {
                document.getElementById('hitungTentang').textContent = input.value.length;
            }
            hitungProgres();
        }
        input.addEventListener('input', perbarui);
        perbarui();
    });

    function inisialDari(nama) {
        return nama.split(/\s+/).filter(Boolean).slice(0, 2).map(k => k[0].toUpperCase()).join('') || 'S';
    }

    /* ---------- 2. Render ulang daftar (pendidikan/pengalaman/prestasi) ---------- */
    const KONFIG = {
        pendidikan:  { wrap: 'wrapPendidikan',  keluar: 'cvpPendidikan' },
        pengalaman:  { wrap: 'wrapPengalaman',  keluar: 'cvpPengalaman' },
        prestasi:    { wrap: 'wrapPrestasi',    keluar: 'cvpPrestasi' },
    };

    function renderDaftar(jenis) {
        const wrap  = document.getElementById(KONFIG[jenis].wrap);
        const keluar = document.getElementById(KONFIG[jenis].keluar);
        if (!wrap || !keluar) return;

        const baris = wrap.querySelectorAll('[data-baris]');
        let html = '';

        baris.forEach(function (b) {
            const ambil = f => (b.querySelector('[data-field="' + f + '"]') || {}).value || '';
            const judul = ambil('judul'), sub = ambil('sub'), detail = ambil('detail');
            let tahun = ambil('tahun');
            if (!tahun) {
                const tm = ambil('tahun_mulai') || (ambil('tanggal_mulai') ? ambil('tanggal_mulai').slice(0, 7) : '');
                const ts = ambil('tahun_selesai') || (ambil('tanggal_selesai') ? ambil('tanggal_selesai').slice(0, 7) : '');
                if (tm || ts) tahun = [tm, ts].filter(Boolean).join(' — ');
            }

            if (jenis === 'prestasi') {
                html += '<li><span>' + esc(judul || 'Prestasi baru') + '</span><span class="thn">' + esc(tahun) + '</span></li>';
            } else {
                html +=
                    '<div class="cvp-item">' +
                    '<span class="tahun">' + esc(tahun || '—') + '</span>' +
                    '<div>' +
                    '<b>' + esc(judul || '—') + '</b>' +
                    (sub ? '<span class="institusi">' + esc(sub) + '</span>' : '') +
                    (detail ? '<p>' + esc(detail) + '</p>' : '') +
                    '</div></div>';
            }
        });

        keluar.innerHTML = html || '<p class="cv-preview-kosong">Belum ada data.</p>';
    }

    function esc(t) {
        const d = document.createElement('div');
        d.textContent = t;
        return d.innerHTML;
    }

    /* ---------- 3. Tambah / hapus baris ---------- */
    document.querySelectorAll('[data-tambah-baris]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const jenis = btn.getAttribute('data-tambah-baris');
            const tpl = document.getElementById('tpl' + jenis.charAt(0).toUpperCase() + jenis.slice(1));
            const wrap = document.getElementById(KONFIG[jenis].wrap);
            if (tpl && wrap) {
                wrap.appendChild(tpl.content.cloneNode(true));
                renderDaftar(jenis);
                hitungProgres();
                showToast('Baris ditambahkan — lengkapi datanya', 'info');
            }
        });
    });

    document.addEventListener('click', function (e) {
        const hapus = e.target.closest('[data-hapus-baris]');
        if (!hapus) return;
        const baris = hapus.closest('[data-baris]');
        const jenis = baris.getAttribute('data-baris');
        baris.remove();
        renderDaftar(jenis);
        hitungProgres();
        showToast('Baris dihapus');
    });

    /* Perubahan input pada baris */
    document.addEventListener('input', function (e) {
        const baris = e.target.closest('[data-baris]');
        if (baris) renderDaftar(baris.getAttribute('data-baris'));
        hitungProgres();
    });
    document.addEventListener('change', function (e) {
        const baris = e.target.closest('[data-baris]');
        if (baris) renderDaftar(baris.getAttribute('data-baris'));
        hitungProgres();
    });

    /* ---------- 4. Keahlian (chips) ---------- */
    const skillInput = document.getElementById('skillInput');
    const skillLevel = document.getElementById('skillLevel');
    const wrapSkill  = document.getElementById('wrapSkill');

    function renderSkill() {
        const keluar = document.getElementById('cvpSkill');
        keluar.innerHTML = Array.from(wrapSkill.querySelectorAll('.skill-chip')).map(function (chip) {
            const nama = chip.querySelector('.nama').textContent;
            const level = chip.querySelector('.level').textContent;
            return '<span class="cvp-skill">' + esc(nama) + '<small>' + esc(level) + '</small></span>';
        }).join('') || '<span class="cv-preview-kosong">Belum ada keahlian.</span>';
    }

    function tambahSkill(nama, level) {
        const chip = document.createElement('span');
        chip.className = 'skill-chip';
        chip.innerHTML =
            '<span class="nama"></span><span class="level"></span>' +
            '<button type="button" data-hapus-skill title="Hapus"><i class="fa-solid fa-xmark"></i></button>';
        chip.querySelector('.nama').textContent = nama;
        chip.querySelector('.level').textContent = level;
        wrapSkill.appendChild(chip);
        renderSkill();
        hitungProgres();
    }

    document.getElementById('btnTambahSkill').addEventListener('click', function () {
        const nama = skillInput.value.trim();
        if (!nama) { skillInput.focus(); return showToast('Tulis nama keahlian dulu', 'warning'); }
        tambahSkill(nama, skillLevel.value);
        skillInput.value = '';
        skillInput.focus();
        showToast('Keahlian "' + nama + '" ditambahkan');
    });

    skillInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('btnTambahSkill').click(); }
    });

    document.addEventListener('click', function (e) {
        const hapus = e.target.closest('[data-hapus-skill]');
        if (!hapus) return;
        hapus.closest('.skill-chip').remove();
        renderSkill();
        hitungProgres();
        showToast('Keahlian dihapus');
    });

    /* ---------- 5. Ganti template ---------- */
    document.querySelectorAll('.swatch').forEach(function (sw) {
        sw.addEventListener('click', function () {
            document.querySelectorAll('.swatch').forEach(s => s.classList.remove('active'));
            sw.classList.add('active');
            preview.setAttribute('data-tema', sw.getAttribute('data-tema'));
        });
    });

    /* ---------- 6. Hitung kelengkapan ---------- */
    function hitungProgres() {
        const data = kumpulkanData();
        let skor = 0, total = 8;
        if (data.nama) skor++;
        if (data.jabatan) skor++;
        if (data.email) skor++;
        if (data.telp) skor++;
        if (data.tentang.length >= 40) skor++;
        if (data.pendidikan.length >= 1) skor++;
        if (data.keahlian.length >= 3) skor++;
        if (data.pengalaman.length >= 1) skor++;

        const persen = Math.round(skor / total * 100);
        document.getElementById('persenCv').textContent = persen;
        document.getElementById('barCv').style.width = persen + '%';

        const saran = document.getElementById('saranCv');
        if (persen === 100)      saran.textContent = 'CV-mu sudah lengkap dan siap dikirim!';
        else if (persen >= 75)   saran.textContent = 'Sedikit lagi — lengkapi bagian yang kosong';
        else if (persen >= 50)   saran.textContent = 'Bagus! Tambahkan keahlian dan pengalaman';
        else                     saran.textContent = 'Lengkapi data diri untuk memulai';
        return persen;
    }

    function kumpulkanData() {
        const ambil = (id, sel) => {
            const el = document.querySelector('[data-target="' + id + '"]');
            return el ? el.value.trim() : '';
        };
        return {
            nama: ambil('cvpNama'),
            jabatan: ambil('cvpJabatan'),
            email: ambil('cvpEmail'),
            telp: ambil('cvpTelp'),
            tentang: ambil('cvpTentang'),
            pendidikan: document.querySelectorAll('#wrapPendidikan [data-baris]').length,
            pengalaman: document.querySelectorAll('#wrapPengalaman [data-baris]').length,
            keahlian: document.querySelectorAll('#wrapSkill .skill-chip').length,
        };
    }

    /* ---------- 7. Pratinjau modal & unduh ---------- */
    document.querySelector('[data-modal-open="#modalPratinjau"]').addEventListener('click', function () {
        document.getElementById('pratinjauKonten').innerHTML = preview.outerHTML;
    });

    function cetak() {
        showToast('Membuka dialog cetak — pilih "Simpan sebagai PDF"', 'info');
        setTimeout(() => window.print(), 600);
    }
    document.getElementById('btnUnduhCv').addEventListener('click', cetak);
    document.getElementById('btnCetakCv').addEventListener('click', function () {
        document.querySelector('#modalPratinjau .modal-close').click();
        cetak();
    });

    /* ---------- 8. Simpan CV ke database (Mode User) ---------- */
    const btnSimpanCv = document.getElementById('btnSimpanCv');
    const formSimpanCv = document.getElementById('formSimpanCv');
    if (btnSimpanCv && formSimpanCv) {
        btnSimpanCv.addEventListener('click', function () {
            const ambilTarget = id => {
                const el = document.querySelector('[data-target="' + id + '"]');
                return el ? el.value.trim() : '';
            };

            document.getElementById('hidJudulCv').value  = ambilTarget('cvpJabatan');
            document.getElementById('hidTemplate').value = preview.getAttribute('data-tema') || 'sage';
            document.getElementById('hidRingkasan').value = ambilTarget('cvpTentang');
            document.getElementById('hidNoTelp').value   = ambilTarget('cvpTelp');
            document.getElementById('hidKota').value     = ambilTarget('cvpAlamat');
            document.getElementById('hidLinkedin').value = ambilTarget('cvpLinkedin');

            const educations = [];
            document.querySelectorAll('#wrapPendidikan [data-baris="pendidikan"]').forEach(function (b) {
                const ambil = f => (b.querySelector('[data-field="' + f + '"]') || {}).value || '';
                educations.push({
                    jurusan: ambil('judul').trim(),
                    institusi: ambil('sub').trim(),
                    tahun_mulai: ambil('tahun_mulai').trim(),
                    tahun_selesai: ambil('tahun_selesai').trim(),
                });
            });

            const skills = [];
            document.querySelectorAll('#wrapSkill .skill-chip').forEach(function (chip) {
                skills.push({
                    nama: chip.querySelector('.nama') ? chip.querySelector('.nama').textContent.trim() : '',
                    level: chip.querySelector('.level') ? chip.querySelector('.level').textContent.trim() : 'Menengah',
                });
            });

            const experiences = [];
            document.querySelectorAll('#wrapPengalaman [data-baris="pengalaman"]').forEach(function (b) {
                const ambil = f => (b.querySelector('[data-field="' + f + '"]') || {}).value || '';
                experiences.push({
                    judul: ambil('judul').trim(),
                    jenis: ambil('sub').trim() || 'lainnya',
                    tanggal_mulai: ambil('tanggal_mulai').trim(),
                    tanggal_selesai: ambil('tanggal_selesai').trim(),
                    deskripsi: ambil('detail').trim(),
                });
            });

            document.getElementById('hidEducationsJson').value  = JSON.stringify(educations);
            document.getElementById('hidSkillsJson').value      = JSON.stringify(skills);
            document.getElementById('hidExperiencesJson').value = JSON.stringify(experiences);

            formSimpanCv.submit();
        });
    }

    /* Init */
    ['pendidikan', 'pengalaman', 'prestasi'].forEach(renderDaftar);
    renderSkill();
    hitungProgres();
})();

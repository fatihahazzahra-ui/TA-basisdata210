/**
 * ============================================================
 *  PLANtera SAGELY — JS Timer Pomodoro (Study Sessions)
 * ============================================================ */
(function () {
    'use strict';

    const ring    = document.getElementById('pomoRing');
    const waktuEl = document.getElementById('pomoWaktu');
    const statusEl = document.getElementById('pomoStatus');
    const wrap    = document.getElementById('pomoWrap');
    const toggle  = document.getElementById('pomoToggle');
    const reset   = document.getElementById('pomoReset');
    const skip    = document.getElementById('pomoSkip');
    const modeBar = document.getElementById('pomoMode');
    const titik   = document.getElementById('pomoTitik');
    const jmlEl   = document.getElementById('jmlHariIni');
    const daftar  = document.getElementById('sesiHariIni');
    const mkSel   = document.getElementById('sesiMk');
    const catatan = document.getElementById('sesiCatatan');
    if (!ring || !waktuEl) return;

    const LABEL = { fokus: 'Sesi fokus', pendek: 'Istirahat pendek', panjang: 'Istirahat panjang' };

    let durasiTotal = 1500;   // detik
    let sisa        = 1500;
    let berjalan    = false;
    let timer       = null;
    let siklus      = 0;      // pomodoro selesai dalam siklus
    let catatHariIni = 1;

    function namaMode() {
        const aktif = modeBar.querySelector('.tab-btn.active');
        const d = parseInt(aktif ? aktif.dataset.durasi : '1500', 10);
        return d === 1500 ? 'fokus' : (d === 300 ? 'pendek' : 'panjang');
    }

    function tampilkan() {
        const m = String(Math.floor(sisa / 60)).padStart(2, '0');
        const s = String(sisa % 60).padStart(2, '0');
        waktuEl.textContent = m + ':' + s;
        ring.style.setProperty('--p', (sisa / durasiTotal) * 100);
    }

    function setJudulTombol() {
        toggle.innerHTML = berjalan
            ? '<i class="fa-solid fa-pause"></i> Jeda'
            : '<i class="fa-solid fa-play"></i> ' + (sisa < durasiTotal ? 'Lanjutkan' : 'Mulai');
    }

    function mulai() {
        if (berjalan) return;
        berjalan = true;
        statusEl.textContent = LABEL[namaMode()] + ' berjalan…';
        setJudulTombol();
        timer = setInterval(tik, 250);
    }

    function jeda() {
        berjalan = false;
        clearInterval(timer);
        statusEl.textContent = 'Dijeda — tarik napas dulu';
        setJudulTombol();
    }

    function tik() {
        sisa = Math.max(0, sisa - 0.25);
        tampilkan();
        if (sisa <= 0) selesai();
    }

    function selesai() {
        clearInterval(timer);
        berjalan = false;
        const mode = namaMode();
        if (mode === 'fokus') {
            siklus = (siklus + 1) % 4;
            perbaruiTitik();
            catatSesi();
            showToast('Sesi fokus selesai. Saatnya istirahat sebentar!');
            pilihMode(siklus === 0 ? '900' : '300');
        } else {
            showToast('Istirahat selesai. Siap untuk sesi berikutnya!');
            pilihMode('1500');
        }
        setJudulTombol();
    }

    function resetSemua(durasiBaru) {
        clearInterval(timer);
        berjalan = false;
        durasiTotal = durasiBaru;
        sisa = durasiBaru;
        statusEl.textContent = LABEL[namaMode()] === undefined ? 'Siap' : 'Siap ' + LABEL[namaMode()].toLowerCase();
        wrap.classList.toggle('pomo-ringWrap-istirahat', namaMode() !== 'fokus');
        tampilkan();
        setJudulTombol();
    }

    function pilihMode(durasiStr) {
        modeBar.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        const target = Array.from(modeBar.querySelectorAll('.tab-btn')).find(b => b.dataset.durasi === durasiStr);
        if (target) target.classList.add('active');
        resetSemua(parseInt(durasiStr, 10));
    }

    function perbaruiTitik() {
        const spans = titik.querySelectorAll('span');
        spans.forEach((s, i) => s.classList.toggle('isi', i < siklus));
    }

    /** Tambah baris sesi ke daftar "hari ini" */
    function catatSesi() {
        const namaMk = mkSel.options[mkSel.selectedIndex] ? mkSel.options[mkSel.selectedIndex].text.split('—')[1]?.trim() : 'Belajar mandiri';
        const ket = catatan.value.trim() || 'Fokus penuh';
        const el = document.createElement('div');
        el.className = 'sesi-mini';
        el.innerHTML =
            '<span class="sm-ikon"><i class="fa-solid fa-check"></i></span>' +
            '<div><b></b><span>' + Math.round(durasiTotal / 60) + ' mnt · ' + ket + '</span></div>';
        el.querySelector('b').textContent = namaMk || 'Belajar mandiri';
        daftar.prepend(el);
        catatHariIni++;
        jmlEl.textContent = catatHariIni;
        catatan.value = '';
    }

    /* Event */
    toggle.addEventListener('click', () => (berjalan ? jeda() : mulai()));
    reset.addEventListener('click', function () {
        resetSemua(parseInt(modeBar.querySelector('.tab-btn.active').dataset.durasi, 10));
        showToast('Timer direset', 'info');
    });
    skip.addEventListener('click', function () {
        if (berjalan) selesai();
        else showToast('Timer belum berjalan', 'info');
    });
    modeBar.addEventListener('click', function (e) {
        const btn = e.target.closest('.tab-btn');
        if (!btn) return;
        pilihMode(btn.dataset.durasi);
    });

    /* Init */
    tampilkan();
    setJudulTombol();
})();
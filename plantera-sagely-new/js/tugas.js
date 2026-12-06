/**
 * ============================================================
 *  PLANTERA SAGELY — JS halaman Tugas & Deadline
 *  Filter status, mata kuliah, dan pencarian.
 * ============================================================ */
(function () {
    'use strict';

    const daftar = document.getElementById('daftarTugas');
    if (!daftar) return;

    const items  = Array.from(daftar.querySelectorAll('.tugas-item'));
    const cari   = document.getElementById('cariTugas');
    const fMk    = document.getElementById('filterMkTugas');
    const kosong = document.getElementById('tugasKosong');
    const tombol = document.querySelectorAll('[data-filter-status]');
    let status   = 'semua';

    function terapkan() {
        const kata = (cari.value || '').toLowerCase().trim();
        let terlihat = 0;

        items.forEach(function (it) {
            const okStatus = status === 'semua' || it.dataset.status === status;
            const okMk     = !fMk.value || it.dataset.mk === fMk.value;
            const okKata   = !kata || (it.dataset.cari || '').includes(kata);
            const ok = okStatus && okMk && okKata;
            it.style.display = ok ? '' : 'none';
            if (ok) terlihat++;
        });

        if (kosong) kosong.hidden = terlihat > 0;
    }

    tombol.forEach(function (btn) {
        btn.addEventListener('click', function () {
            tombol.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            status = btn.getAttribute('data-filter-status');
            terapkan();
        });
    });

    if (cari) cari.addEventListener('input', terapkan);
    if (fMk)  fMk.addEventListener('change', terapkan);
})();

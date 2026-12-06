/**
 * ============================================================
 *  PLANTERA SAGELY — JS halaman Materi Perkuliahan
 *  Filter pencarian, mata kuliah, jenis, dan pengurutan.
 * ============================================================ */
(function () {
    'use strict';

    const cari   = document.getElementById('cariMateri');
    const fMk    = document.getElementById('filterMk');
    const fJenis = document.getElementById('filterJenis');
    const sortBy = document.getElementById('sortBy');
    const grid   = document.getElementById('gridMateri');
    const kosong = document.getElementById('materiKosong');
    if (!grid) return;

    const kartu = Array.from(grid.querySelectorAll('.materi-card'));

    function terapkanFilter() {
        const kata  = (cari.value || '').toLowerCase().trim();
        const mk    = fMk.value;
        const jenis = fJenis.value;
        let terlihat = 0;

        kartu.forEach(function (k) {
            const cocokKata  = !kata || (k.dataset.cari || '').includes(kata);
            const cocokMk    = !mk || k.dataset.mk === mk;
            const cocokJenis = !jenis || k.dataset.jenis === jenis;
            const cocok = cocokKata && cocokMk && cocokJenis;
            k.style.display = cocok ? '' : 'none';
            if (cocok) terlihat++;
        });

        if (kosong) kosong.hidden = terlihat > 0;

        urutkan();
    }

    function urutkan() {
        const mode = sortBy.value;
        const urut = kartu.slice().sort(function (a, b) {
            if (mode === 'az') {
                return (a.dataset.cari || '').localeCompare(b.dataset.cari || '', 'id');
            }
            if (mode === 'terlama') {
                return (a.dataset.tanggal || '').localeCompare(b.dataset.tanggal || '');
            }
            return (b.dataset.tanggal || '').localeCompare(a.dataset.tanggal || ''); // terbaru
        });
        urut.forEach(k => grid.appendChild(k));
    }

    [cari, fMk, fJenis, sortBy].forEach(function (el) {
        if (!el) return;
        el.addEventListener(el.tagName === 'INPUT' ? 'input' : 'change', terapkanFilter);
    });

    document.getElementById('resetFilter').addEventListener('click', function () {
        cari.value = ''; fMk.value = ''; fJenis.value = ''; sortBy.value = 'terbaru';
        terapkanFilter();
        showToast('Filter direset');
    });
})();

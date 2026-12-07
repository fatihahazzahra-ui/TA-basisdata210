
/**
 * ============================================================
 * PLANTERA SAGELY — JS halaman Materi Perkuliahan
 * Filter, pencarian, pengurutan, drag & drop, validasi upload.
 * ============================================================
 */
(function () {
    'use strict';

    /* ========================================================
       1. FILTER DAN PENCARIAN MATERI
    ======================================================== */

    const cari   = document.getElementById('cariMateri');
    const fMk    = document.getElementById('filterMk');
    const fJenis = document.getElementById('filterJenis');
    const sortBy = document.getElementById('sortBy');
    const grid   = document.getElementById('gridMateri');
    const kosong = document.getElementById('materiKosong');
    const reset  = document.getElementById('resetFilter');

    if (grid) {
        const kartu = Array.from(
            grid.querySelectorAll('.materi-card')
        );

        function urutkan() {
            if (!sortBy) return;

            const mode = sortBy.value;

            const urut = kartu.slice().sort(function (a, b) {
                if (mode === 'az') {
                    return (a.dataset.cari || '').localeCompare(
                        b.dataset.cari || '', 'id'
                    );
                }

                if (mode === 'terlama') {
                    return (a.dataset.tanggal || '').localeCompare(
                        b.dataset.tanggal || ''
                    );
                }

                return (b.dataset.tanggal || '').localeCompare(
                    a.dataset.tanggal || ''
                );
            });

            urut.forEach(function (k) {
                grid.appendChild(k);
            });
        }

        function terapkanFilter() {
            const kata = cari ? cari.value.toLowerCase().trim() : '';
            const mk = fMk ? fMk.value : '';
            const jenis = fJenis ? fJenis.value : '';

            let terlihat = 0;

            kartu.forEach(function (k) {
                const cocokKata =
                    !kata || (k.dataset.cari || '').includes(kata);

                const cocokMk =
                    !mk || k.dataset.mk === mk;

                const cocokJenis =
                    !jenis || k.dataset.jenis === jenis;

                const cocok =
                    cocokKata && cocokMk && cocokJenis;

                k.style.display = cocok ? '' : 'none';

                if (cocok) terlihat++;
            });

            if (kosong) {
                kosong.hidden = terlihat > 0;
            }

            urutkan();
        }

        if (cari) {
            cari.addEventListener('input', terapkanFilter);
        }

        if (fMk) {
            fMk.addEventListener('change', terapkanFilter);
        }

        if (fJenis) {
            fJenis.addEventListener('change', terapkanFilter);
        }

        if (sortBy) {
            sortBy.addEventListener('change', terapkanFilter);
        }

        if (reset) {
            reset.addEventListener('click', function () {
                if (cari) cari.value = '';
                if (fMk) fMk.value = '';
                if (fJenis) fJenis.value = '';
                if (sortBy) sortBy.value = 'terbaru';

                terapkanFilter();

                if (typeof showToast === 'function') {
                    showToast('Filter berhasil direset');
                }
            });
        }
    }

    /* ========================================================
       2. DRAG AND DROP UPLOAD MATERI
    ======================================================== */

    const zonaUpload = document.querySelector('.upload-zone');

    if (zonaUpload) {
        const inputFile = zonaUpload.querySelector(
            'input[type="file"]'
        );

        const teksJudul = zonaUpload.querySelector('b');
        const teksInfo = zonaUpload.querySelector('span');

        if (inputFile) {
            const judulAwal = teksJudul
                ? teksJudul.textContent
                : '';

            const infoAwal = teksInfo
                ? teksInfo.textContent
                : '';

            function tampilkanFile(file) {
                if (!file) return;

                if (file.size > 25 * 1024 * 1024) {
                    inputFile.value = '';

                    if (typeof showToast === 'function') {
                        showToast(
                            'Ukuran file maksimal 25 MB.',
                            'warning'
                        );
                    }

                    return;
                }

                const ekstensi = file.name
                    .split('.')
                    .pop()
                    .toLowerCase();

                const diizinkan = [
                    'pdf', 'ppt', 'pptx',
                    'doc', 'docx',
                    'mp4', 'webm',
                    'csv', 'txt', 'zip',
                    'png', 'jpg', 'jpeg'
                ];

                if (!diizinkan.includes(ekstensi)) {
                    inputFile.value = '';

                    if (typeof showToast === 'function') {
                        showToast(
                            'Format file tidak didukung.',
                            'warning'
                        );
                    }

                    return;
                }

                if (teksJudul) {
                    teksJudul.textContent = file.name;
                }

                if (teksInfo) {
                    teksInfo.textContent =
                        (file.size / 1024 / 1024).toFixed(2) +
                        ' MB · File siap diunggah';
                }

                zonaUpload.classList.add('file-selected');
            }

            inputFile.addEventListener('change', function () {
                tampilkanFile(inputFile.files[0]);
            });

            ['dragenter', 'dragover'].forEach(function (namaEvent) {
                zonaUpload.addEventListener(namaEvent, function (e) {
                    e.preventDefault();
                    e.stopPropagation();

                    zonaUpload.classList.add('drag-active');
                });
            });

            ['dragleave', 'drop'].forEach(function (namaEvent) {
                zonaUpload.addEventListener(namaEvent, function (e) {
                    e.preventDefault();
                    e.stopPropagation();

                    zonaUpload.classList.remove('drag-active');
                });
            });

            zonaUpload.addEventListener('drop', function (e) {
                const files = e.dataTransfer
                    ? e.dataTransfer.files
                    : null;

                if (!files || files.length === 0) return;

                const transfer = new DataTransfer();
                transfer.items.add(files[0]);

                inputFile.files = transfer.files;

                tampilkanFile(inputFile.files[0]);
            });

            inputFile.addEventListener('change', function () {
                if (!inputFile.files.length) {
                    if (teksJudul) teksJudul.textContent = judulAwal;
                    if (teksInfo) teksInfo.textContent = infoAwal;

                    zonaUpload.classList.remove('file-selected');
                }
            });
        }
    }

    /* ========================================================
       3. VALIDASI FORM UNGGAH MATERI
    ======================================================== */

    const form = document.getElementById('formUnggahMateri');

    if (form && !form.hasAttribute('data-demo-form')) {
        form.addEventListener('submit', function (e) {
            const inputFile = form.querySelector(
                '[name="berkas"]'
            );

            const inJudul = form.querySelector(
                '[name="judul"]'
            );

            const inMatkul = form.querySelector(
                '[name="id_course"]'
            );

            const inTautan = form.querySelector(
                '[name="file_url"]'
            );

            const adaFile =
                inputFile &&
                inputFile.files &&
                inputFile.files.length > 0;

            const tautan = inTautan
                ? inTautan.value.trim()
                : '';

            let pesan = '';

            if (!inJudul || !inJudul.value.trim()) {
                pesan = 'Judul materi wajib diisi.';
            } else if (!inMatkul || !inMatkul.value) {
                pesan = 'Silakan pilih mata kuliah.';
            } else if (!adaFile && !tautan) {
                pesan = 'Pilih file atau masukkan tautan referensi.';
            }

            if (pesan) {
                e.preventDefault();

                if (typeof showToast === 'function') {
                    showToast(pesan, 'warning');
                }

                return;
            }

            // Biarkan browser mengirim form ke PHP.
            const tombol = form.querySelector(
                '[type="submit"]'
            );

            if (tombol) {
                tombol.disabled = true;
                tombol.innerHTML =
                    '<i class="fa-solid fa-circle-notch fa-spin"></i> Mengunggah...';
            }
        });
    }

})();

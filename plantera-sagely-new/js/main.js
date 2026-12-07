/**
 * ============================================================
 *  PLANTERA SAGELY — JavaScript utama (interaksi global)
 *  Dipakai oleh semua halaman aplikasi.
 * ============================================================ */
(function () {
    'use strict';

    /* ---------- 1. Toast (notifikasi kecil) ---------- */
    window.showToast = function (pesan, tipe = 'success') {
        let wrap = document.querySelector('.toast-wrap');
        if (!wrap) {
            wrap = document.createElement('div');
            wrap.className = 'toast-wrap';
            document.body.appendChild(wrap);
        }
        const ikon = { success: 'fa-check', info: 'fa-circle-info', warning: 'fa-triangle-exclamation' }[tipe] || 'fa-check';
        const el = document.createElement('div');
        el.className = 'toast ' + tipe;
        el.innerHTML = '<span class="t-ico"><i class="fa-solid ' + ikon + '"></i></span><span>' + pesan + '</span>';
        wrap.appendChild(el);
        setTimeout(() => {
            el.classList.add('out');
            setTimeout(() => el.remove(), 260);
        }, 3200);
    };

    /* ---------- 2. Sidebar (mobile) ---------- */
    const openSidebar  = () => document.body.classList.add('sidebar-open');
    const closeSidebar = () => document.body.classList.remove('sidebar-open');
    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-sidebar-open]'))  { openSidebar();  return; }
        if (e.target.closest('[data-sidebar-close]')) { closeSidebar(); return; }
        if (e.target.closest('[data-sidebar-overlay]')) { closeSidebar(); return; }
    });
    window.addEventListener('resize', () => { if (window.innerWidth > 1024) closeSidebar(); });

    /* ---------- 3. Dropdown ---------- */
    document.addEventListener('click', function (e) {
        const toggle = e.target.closest('[data-dropdown-toggle]');
        const dd = e.target.closest('[data-dropdown]');
        // Tutup dropdown lain
        document.querySelectorAll('[data-dropdown].show').forEach(function (item) {
            if (!dd || item !== dd) item.classList.remove('show');
        });
        if (toggle && dd) {
            dd.classList.toggle('show');
            e.stopPropagation();
        }
    });

    /* ---------- 4. Modal ---------- */
    document.addEventListener('click', function (e) {
        const open = e.target.closest('[data-modal-open]');
        if (open) {
            const target = document.querySelector(open.getAttribute('data-modal-open'));
            if (target) { target.classList.add('show'); document.body.style.overflow = 'hidden'; }
            return;
        }
        const close = e.target.closest('[data-modal-close]');
        if (close || e.target.classList.contains('modal-backdrop')) {
            const backdrop = e.target.closest('.modal-backdrop');
            if (backdrop) {
                backdrop.classList.remove('show');
                document.body.style.overflow = '';
            }
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.show').forEach(m => m.classList.remove('show'));
            document.querySelectorAll('[data-dropdown].show').forEach(d => d.classList.remove('show'));
            document.body.style.overflow = '';
        }
    });

    /* ---------- 5. Tabs ---------- */
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-tab-target]');
        if (!btn) return;

        const pane = document.querySelector(btn.getAttribute('data-tab-target'));
        if (pane) {
            // Pola: tombol & panel terpisah — kelompokkan berdasarkan induk panel
            const grup = pane.parentElement;
            grup.querySelectorAll(':scope > .tab-pane').forEach(p => p.classList.toggle('active', p === pane));
            document.querySelectorAll('[data-tab-target]').forEach(function (b) {
                const target = document.querySelector(b.getAttribute('data-tab-target'));
                if (target && target.parentElement === grup) b.classList.toggle('active', b === btn);
            });
            return;
        }

        // Pola standar: tombol & panel dalam satu wadah [data-tabs]
        const wrap = btn.closest('[data-tabs]');
        if (!wrap) return;
        wrap.querySelectorAll('[data-tab-target]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        wrap.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
        const p2 = wrap.querySelector(btn.getAttribute('data-tab-target'));
        if (p2) p2.classList.add('active');
    });

    /* ---------- 6. Aksi demo (belum terhubung backend) ---------- */
    document.addEventListener('click', function (e) {
        const demo = e.target.closest('[data-demo]');
        if (demo) {
            e.preventDefault();
            showToast(demo.getAttribute('data-demo') || 'Fitur ini akan aktif setelah backend selesai', 'info');
        }
    });

    /* ---------- 7. Form demo: submit -> toast ---------- */
    document.addEventListener('submit', function (e) {
        const form = e.target.closest('form[data-demo-form]');
        if (!form) return;
        e.preventDefault();
        const btn = form.querySelector('[type="submit"]');
        const teksAwal = btn ? btn.innerHTML : '';
        if (btn) { btn.classList.add('loading'); btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Menyimpan…'; }
        setTimeout(function () {
            if (btn) { btn.classList.remove('loading'); btn.innerHTML = teksAwal; }
            showToast(form.getAttribute('data-demo-form') || 'Data berhasil disimpan (mode dummy)');
            // Tutup modal induk (jika ada)
            const backdrop = form.closest('.modal-backdrop');
            if (backdrop) { backdrop.classList.remove('show'); document.body.style.overflow = ''; }
            form.reset();
        }, 900);
    });

    /* ---------- 8. Checkbox tugas: coret saat selesai ---------- */
    document.addEventListener('change', function (e) {
        const cb = e.target.closest('.tugas-check');
        if (!cb) return;
        const baris = cb.closest('.tugas-item');
        const tugasId = cb.getAttribute('data-tugas-id');

        if (tugasId) {
            const statusBaru = cb.checked ? 'selesai' : 'belum';
            const fd = new FormData();
            fd.append('aksi', 'toggle_tugas');
            fd.append('ajax', '1');
            fd.append('id_assignment', tugasId);
            fd.append('status', statusBaru);

            fetch('tugas.php', { method: 'POST', body: fd })
                .then(res => res.json())
                .then(data => {
                    if (data && data.ok) {
                        if (baris) baris.classList.toggle('selesai', cb.checked);
                        showToast(cb.checked ? 'Tugas ditandai selesai. Kerja bagus!' : 'Tugas dikembalikan ke daftar aktif');
                        setTimeout(() => window.location.reload(), 450);
                    } else {
                        cb.checked = !cb.checked;
                        showToast('Gagal memperbarui status tugas', 'warning');
                    }
                })
                .catch(() => {
                    cb.checked = !cb.checked;
                    showToast('Terjadi kesalahan jaringan', 'warning');
                });
            return;
        }

        if (baris) {
            baris.classList.toggle('selesai', cb.checked);
            showToast(cb.checked ? 'Tugas ditandai selesai. Kerja bagus!' : 'Tugas dikembalikan ke daftar aktif');
        }
    });

    /* ---------- 9. Toggle favorit (bintang) ---------- */
    document.addEventListener('click', function (e) {
        const star = e.target.closest('[data-fav]');
        if (!star) return;
        e.preventDefault();
        const on = star.classList.toggle('aktif');
        star.style.color = on ? '#C79A3B' : '';
        showToast(on ? 'Ditambahkan ke materi favorit' : 'Dihapus dari favorit');
    });

    /* ---------- 10. Logout ---------- */
    document.addEventListener('click', function (e) {
        const logoutBtn = e.target.closest('[data-logout]');
        if (logoutBtn) {
            e.preventDefault();
            e.stopPropagation();
            const targetUrl = logoutBtn.getAttribute('data-logout-url') || 'logout.php';
            showToast('Sampai jumpa lagi! Kamu telah keluar.', 'info');
            setTimeout(() => { window.location.href = targetUrl; }, 500);
        }
    });

    /* ---------- 11. Pencarian halaman (filter daftar sederhana) ---------- */
    document.addEventListener('input', function (e) {
        const cari = e.target.closest('[data-nav-search]');
        if (!cari) return;
        const targetSel = document.querySelector('[data-search-scope]');
        if (!targetSel) return; // halaman tanpa daftar yang bisa difilter
        const kata = cari.value.toLowerCase().trim();
        targetSel.querySelectorAll('[data-cari]').forEach(function (item) {
            const teks = (item.getAttribute('data-cari') || item.textContent).toLowerCase();
            item.style.display = teks.includes(kata) ? '' : 'none';
        });
    });

    /* ---------- 12. Tampilkan pesan sukses register (dari URL) ---------- */
    if (new URLSearchParams(window.location.search).get('registered')) {
        showToast('Akun berhasil dibuat. Silakan masuk!');
    }

    
    /* ---------- 13. Drag & Drop Upload Materi ---------- */
    document.addEventListener('DOMContentLoaded', function () {
        const zone = document.querySelector('.upload-zone');
        if (!zone) return;

        const input = zone.querySelector('input[type="file"]');
        if (!input) return;

        const teksAwal = zone.querySelector('b');
        const teksInfo = zone.querySelector('span');

        function tampilkanFile(file) {
            if (!file) return;

            if (file.size > 25 * 1024 * 1024) {
                showToast('Ukuran file maksimal 25 MB.', 'warning');
                input.value = '';
                return;
            }

            const ekstensi = file.name.split('.').pop().toLowerCase();
            const diizinkan = [
                'pdf', 'ppt', 'pptx', 'doc', 'docx',
                'mp4', 'webm', 'csv', 'txt', 'zip',
                'png', 'jpg', 'jpeg'
            ];

            if (!diizinkan.includes(ekstensi)) {
                showToast('Format file tidak didukung.', 'warning');
                input.value = '';
                return;
            }

            teksAwal.textContent = file.name;
            teksInfo.textContent =
                (file.size / 1024 / 1024).toFixed(2) + ' MB · File siap diunggah';

            zone.classList.add('file-selected');
        }

        input.addEventListener('change', function () {
            tampilkanFile(input.files[0]);
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            zone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                zone.classList.add('drag-active');
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            zone.addEventListener(eventName, function (e) {
                e.preventDefault();
                e.stopPropagation();
                zone.classList.remove('drag-active');
            });
        });

        zone.addEventListener('drop', function (e) {
            const files = e.dataTransfer.files;

            if (!files || files.length === 0) return;

            const transfer = new DataTransfer();
            transfer.items.add(files[0]);

            input.files = transfer.files;
            tampilkanFile(input.files[0]);
        });
    });

})();

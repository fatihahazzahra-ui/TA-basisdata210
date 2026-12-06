/**
 * ============================================================
 *  PLANTERA SAGELY — JS halaman Login & Register
 * ============================================================ */
(function () {
    'use strict';

    /* ---------- Tampilkan / sembunyikan kata sandi ---------- */
    document.querySelectorAll('.toggle-pass').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = btn.parentElement.querySelector('input');
            const ikon  = btn.querySelector('i');
            const tampil = input.type === 'password';
            input.type = tampil ? 'text' : 'password';
            ikon.classList.toggle('fa-eye', !tampil);
            ikon.classList.toggle('fa-eye-slash', tampil);
        });
    });

    /* ---------- Util validasi ---------- */
    function tandaiGagal(group, gagal) {
        group.classList.toggle('gagal', gagal);
    }

    /* ---------- Login ---------- */
    const formLogin = document.getElementById('form-login');
    if (formLogin) {
        formLogin.addEventListener('submit', function (e) {
            e.preventDefault();
            const email    = formLogin.querySelector('#email');
            const password = formLogin.querySelector('#password');
            const gEmail = !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim());
            const gPass  = password.value.length < 6;

            tandaiGagal(email.closest('.form-group'), gEmail);
            tandaiGagal(password.closest('.form-group'), gPass);
            if (gEmail || gPass) return;

            const btn = formLogin.querySelector('[type="submit"]');
            btn.classList.add('loading');
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Memeriksa akun…';

            setTimeout(function () {
                window.location.href = 'dashboard.php';
            }, 1100);
        });
    }

    /* ---------- Register ---------- */
    const formRegister = document.getElementById('form-register');
    if (formRegister) {
        formRegister.addEventListener('submit', function (e) {
            e.preventDefault();
            const nama       = formRegister.querySelector('#nama');
            const email      = formRegister.querySelector('#email');
            const npm        = formRegister.querySelector('#npm');
            const password   = formRegister.querySelector('#password');
            const konfirmasi = formRegister.querySelector('#konfirmasi');
            const syarat     = formRegister.querySelector('#syarat');

            const gagal = {
                nama: nama.value.trim().length < 3,
                email: !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()),
                npm: npm.value.trim() === '',
                password: password.value.length < 6,
                konfirmasi: konfirmasi.value !== password.value || konfirmasi.value === '',
                syarat: !syarat.checked
            };

            tandaiGagal(nama.closest('.form-group'), gagal.nama);
            tandaiGagal(email.closest('.form-group'), gagal.email);
            tandaiGagal(npm.closest('.form-group'), gagal.npm);
            tandaiGagal(password.closest('.form-group'), gagal.password);
            tandaiGagal(konfirmasi.closest('.form-group'), gagal.konfirmasi);
            tandaiGagal(syarat.closest('.form-group'), gagal.syarat);

            if (Object.values(gagal).some(Boolean)) {
                showToast('Periksa kembali isian yang ditandai merah', 'warning');
                return;
            }

            const btn = formRegister.querySelector('[type="submit"]');
            btn.classList.add('loading');
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> Membuat akun…';

            setTimeout(function () {
                window.location.href = 'login.php?registered=1';
            }, 1100);
        });
    }
})();

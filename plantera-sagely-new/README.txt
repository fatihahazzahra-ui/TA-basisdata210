============================================================
 PLANTERA SAGELY — Personal Academic Planner Mahasiswa
 Frontend: PHP Native + HTML + CSS + JavaScript
============================================================

CARA MENJALANKAN DI LARAGON
---------------------------
1. Salin/ekstrak folder "plantera-sagely" ke dalam:
      C:\laragon\www\
2. Jalankan Laragon (Start All).
3. Buka browser dan akses salah satu dari:
      http://localhost/plantera-sagely/
      http://plantera-sagely.test/   (jika pretty URL aktif)
4. Aplikasi otomatis diarahkan ke halaman login.
   - Masuk bebas (validasi form saja) atau klik
     "Masuk sebagai tamu (mode demo)".
5. Selesai! Navigasi antarhalaman sudah berfungsi penuh.

STRUKTUR FOLDER
---------------
plantera-sagely/
├── index.php            → redirect ke halaman login
├── layouts/             → sidebar.php, navbar.php, footer.php, head.php (include PHP)
├── page/                → 10 halaman aplikasi (login, dashboard, dst.)
├── style/               → semua file CSS (style.css = design system global)
├── js/                  → semua file JavaScript (main.js = interaksi global)
├── img/                 → logo, ilustrasi, aset gambar
├── function/            → config.php, helpers.php, data_dummy.php
└── db/                  → tempat file SQL (14 tabel) 

CATATAN PENTING
---------------

- Tombol/modal/form sudah punya interaksi (toast, validasi, filter,
  timer pomodoro, live preview CV) dan sudah menyimpan data.
- Font & warna mengikuti referensi desain: Playfair Display (judul)
  + DM Sans (body), palet sage green / cream / putih.
  

AKSES CEPAT HALAMAN
-------------------
/page/login.php      /page/register.php
/page/dashboard.php  /page/semester.php
/page/jadwal.php     /page/materi.php
/page/tugas.php      /page/goals.php
/page/sessions.php   /page/cv-builder.php
============================================================

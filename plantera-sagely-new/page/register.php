<?php
/**
 * page/register.php — pendaftaran akun Plantera Sagely
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../db/koneksi.php';
$conn = $conn ?? ($GLOBALS['conn'] ?? null);
if (!($conn instanceof mysqli)) {
    die('Koneksi database $conn belum tersedia!');
}

$page_title = 'Daftar';
$extra_css  = ['auth.css'];

$register_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1. Ambil input
    $nama       = trim($_POST['nama'] ?? '');
    $npm        = trim($_POST['npm'] ?? '');
    $email      = strtolower(trim($_POST['email'] ?? ''));
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $syarat     = isset($_POST['syarat']);

    // 2. Validasi input
    if (strlen($nama) < 3) {
        $register_error = 'Nama minimal 3 karakter.';
    } elseif ($npm === '') {
        $register_error = 'NIM wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $register_error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $register_error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $register_error = 'Konfirmasi password tidak sama.';
    } elseif (!$syarat) {
        $register_error = 'Kamu harus menyetujui syarat dan ketentuan.';
    } else {

        // 3. Periksa email dan NIM agar tidak duplikat
        $cek = mysqli_prepare(
            $conn,
            "SELECT id_user FROM users WHERE email = ? OR npm = ? LIMIT 1"
        );

        if (!$cek) {
            $register_error = 'Terjadi kesalahan saat memeriksa akun.';
        } else {
            mysqli_stmt_bind_param($cek, "ss", $email, $npm);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {
                $register_error = 'Email atau NIM sudah terdaftar.';
            }

            mysqli_stmt_close($cek);
        }

        // 4. Simpan akun jika semua validasi berhasil
        if ($register_error === '') {

            // Hash password secara aman
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (npm, nama, email, password)
                 VALUES (?, ?, ?, ?)"
            );

            if (!$stmt) {
                $register_error = 'Gagal menyiapkan penyimpanan akun.';
            } else {
                mysqli_stmt_bind_param(
                    $stmt,
                    "ssss",
                    $npm,
                    $nama,
                    $email,
                    $password_hash
                );

                if (mysqli_stmt_execute($stmt)) {
                    mysqli_stmt_close($stmt);

                    // Berhasil, arahkan ke halaman login
                    header(
                        'Location: ' . base_url('page/login.php?registered=1')
                    );
                    exit;

                } else {
                    $register_error = 'Pendaftaran gagal. Silakan coba lagi.';
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<?php include ROOT_PATH . '/layouts/head.php'; ?>
<body>
<div class="auth-page">

    <!-- Panel kiri: branding -->
    <aside class="auth-left">
        <div class="auth-brand">
            <span class="brand-logo"><img src="<?= asset('img/logo.svg') ?>" alt="Logo Plantera Sagely"></span>
            <a href="<?= base_url('index.php') ?>">
                <div class="brand-nama">Plantera <em>Sagely</em></div>
                <div class="brand-tag">Academic Planner</div>
            </a>
        </div>

        <div class="auth-hero">
            <span class="badge"><i class="fa-solid fa-user-plus"></i> Mulai perjalananmu</span>
            <h1>Semester yang rapi<br><em>dimulai di sini.</em></h1>
            <p>Buat akun untuk menyimpan jadwal, catat progres belajar, dan bangun kebiasaan akademik yang sehat.</p>
            <ul class="auth-fitur">
                <li><span class="f-ico"><i class="fa-solid fa-book-open"></i></span> Materi perkuliahan tersimpan rapi</li>
                <li><span class="f-ico"><i class="fa-solid fa-stopwatch"></i></span> Catat sesi belajar & streak harian</li>
                <li><span class="f-ico"><i class="fa-solid fa-file-lines"></i></span> Susun CV siap lamar magang</li>
            </ul>
        </div>

        <img class="auth-ilustrasi" src="<?= asset('img/auth-illustration.png') ?>" alt="Ilustrasi daun sage">

        <p class="auth-quote">"Aplikasinya lembut dipakai, seperti punya teman belajar yang selalu ingatkan jadwal." — <b>Raka, Mahasiswa Sistem Informasi</b></p>
    </aside>

    <!-- Panel kanan: form -->
    <main class="auth-right">
        <div class="auth-box">
            <div class="auth-card">
                
                <span class="badge badge-gold"><i class="fa-solid fa-seedling"></i> Gratis untuk mahasiswa</span>
                <h2>Buat akun baru</h2>
                <p class="sub">Sudah punya akun? <a href="<?= base_url('page/login.php') ?>" style="font-weight:700;color:var(--sage-600)">Masuk</a></p>

                <form id="form-register-db" method="POST" action="" novalidate>
                    <div class="form-group">
                        <label class="form-label" for="nama">Nama Lengkap</label>
                        <div class="input-icon">
                            <i class="fa-regular fa-user"></i>
                            <input type="text" id="nama"
                             name="nama" class="form-control"
                            placeholder="cth. Sarah Amelia" value="<?= e($_POST['nama'] ?? '') ?>" required>
                        </div>
                        <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> <span>Nama wajib diisi.</span></div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="email">Email</label>
                            <div class="input-icon">
                                <i class="fa-regular fa-envelope"></i>
                                <input type="email" id="email"
                                 name="email" class="form-control"
                                placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>" required>
                            </div>
                            <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> <span>Email tidak valid.</span></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="npm">NIM</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-id-card"></i>
                               <input type="text" id="npm"
                                name="npm" class="form-control"
                                placeholder="cth. 2410512045" value="<?= e($_POST['npm'] ?? '') ?>" required>
                            </div>
                            <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> <span>NIM wajib diisi.</span></div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="password">Kata Sandi</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-lock"></i>
                               <input type="password" id="password"
                                name="password" class="form-control"
                                 placeholder="Minimal 6 karakter" required>
                                <button type="button" class="toggle-pass" aria-label="Tampilkan kata sandi"><i class="fa-regular fa-eye"></i></button>
                            </div>
                            <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> <span>Kata sandi minimal 6 karakter.</span></div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="konfirmasi">Ulangi Kata Sandi</label>
                            <div class="input-icon">
                                <i class="fa-solid fa-lock"></i>
                                <input type="password" id="konfirmasi"
                                 name="konfirmasi" class="form-control"
                                 placeholder="Ulangi kata sandi" required>
                            </div>
                            <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> <span>Kata sandi belum sama.</span></div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top: 4px;">
                        <label style="display:flex;align-items:flex-start;gap:10px;font-size:13px;color:var(--body-c);cursor:pointer;font-weight:500;">
                            <span class="check" style="margin-top:2px;"><input type="checkbox" id="syarat" name="syarat" value="1"><i class="fa-solid fa-check"></i></span>
                            <span>Saya menyetujui <b>Syarat &amp; Ketentuan</b> serta <b>Kebijakan Privasi</b> Plantera Sagely.</span>
                        </label>
                        <div class="field-error"><i class="fa-solid fa-circle-exclamation"></i> <span>Kamu perlu menyetujui syarat & ketentuan.</span></div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100" style="margin-top:10px;">Daftar Akun <i class="fa-solid fa-arrow-right"></i></button>
                <?php if ($register_error !== ''): ?>
                <div class="auth-sukses" style="background:#fff0f0;color:#b42318;">
                        <?= e($register_error) ?>
                </div>
                <?php endif; ?>
                </form>
            </div>

            <p class="auth-tamu">Sudah punya akun? <a href="<?= base_url('page/login.php') ?>">Masuk di sini</a></p>
        </div>

        <p class="auth-copy">&copy; 2026 <?= APP_NAME ?> · <?= APP_TAGLINE ?></p>
    </main>
</div>

<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/auth.js') ?>"></script>
</body>
</html>

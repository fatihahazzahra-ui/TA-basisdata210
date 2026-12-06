<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../function/config.php';
require_once __DIR__ . '/../db/koneksi.php';
$conn = $conn ?? ($GLOBALS['conn'] ?? null);
if (!($conn instanceof mysqli)) {
    die('Koneksi database $conn belum tersedia!');
}

$page_title = 'Masuk';
$extra_css = ['auth.css'];

$login_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $login_error = 'Email dan kata sandi wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $login_error = 'Format email tidak valid.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user, nama, email, password, role, npm
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        if (!$stmt) {
            $login_error = 'Terjadi kesalahan pada sistem. Silakan coba lagi.';
        } else {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);

                $_SESSION['id_user'] = (int) $user['id_user'];
                $_SESSION['nama']    = $user['nama'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['npm']     = $user['npm'] ?? '';
                $_SESSION['mode']    = 'user';

                header('Location: ' . base_url('page/dashboard.php'));
                exit;
            } else {
                $login_error = 'Email atau kata sandi salah.';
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

    <aside class="auth-left">
        <div class="auth-brand">
            <span class="brand-logo">
                <img src="<?= asset('img/logo.svg') ?>" alt="Logo Plantera Sagely">
            </span>

            <a href="<?= base_url('index.php') ?>">
                <div class="brand-nama">Plantera <em>Sagely</em></div>
                <div class="brand-tag">Academic Planner</div>
            </a>
        </div>

        <div class="auth-hero">
            <span class="badge">
                <i class="fa-solid fa-seedling"></i>
                Personal Academic Planner
            </span>

            <h1>Tumbuh teratur,<br><em>panen prestasi.</em></h1>

            <p>
                Satu tempat untuk mengelola jadwal kuliah, tugas,
                target belajar, hingga persiapan karier —
                dengan tenang dan menyenangkan.
            </p>

            <ul class="auth-fitur">
                <li>
                    <span class="f-ico"><i class="fa-solid fa-calendar-check"></i></span>
                    Jadwal & mata kuliah rapi dalam satu tampilan
                </li>
                <li>
                    <span class="f-ico"><i class="fa-solid fa-bell"></i></span>
                    Deadline tugas tidak pernah terlewat
                </li>
                <li>
                    <span class="f-ico"><i class="fa-solid fa-chart-line"></i></span>
                    Target belajar terukur dan konsisten
                </li>
            </ul>
        </div>

        <img
            class="auth-ilustrasi"
            src="<?= asset('img/auth-illustration.png') ?>"
            alt="Ilustrasi daun sage"
        >

        <p class="auth-quote">
            "Sejak merapikan ritme belajarku di sini, IPK-ku naik
            dan saya jadi jarang begadang mengerjakan tugas."
            — <b>Nadia, Mahasiswa Informatika</b>
        </p>
    </aside>

    <main class="auth-right">
        <div class="auth-box">
            <div class="auth-card">

                <?php if (isset($_GET['registered'])): ?>
                    <div class="auth-sukses">
                        <i class="fa-solid fa-circle-check"></i>
                        Akun berhasil dibuat. Silakan masuk.
                    </div>
                <?php endif; ?>

                <?php if (isset($_GET['logged_out'])): ?>
                    <div class="auth-sukses">
                        <i class="fa-solid fa-circle-check"></i>
                        Kamu berhasil keluar dari sesi sebelumnya.
                    </div>
                <?php endif; ?>

                <?php if ($login_error !== ''): ?>
                    <div class="auth-sukses" role="alert" style="background:#fff0f0;color:#b42318;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <?= e($login_error) ?>
                    </div>
                <?php endif; ?>

                <span class="badge badge-sage">
                    <i class="fa-solid fa-hand-sparkles"></i>
                    Selamat datang kembali
                </span>

                <h2>Masuk ke akunmu</h2>
                <p class="sub">
                    Kelola semester kamu dengan lebih tenang dan teratur.
                </p>

                <form
                    id="form-login-db"
                    method="POST"
                    action=""
                    novalidate
                >
                    <div class="form-group">
                        <label class="form-label" for="email">Email</label>

                        <div class="input-icon">
                            <i class="fa-regular fa-envelope"></i>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                placeholder="nama@email.com"
                                autocomplete="email"
                                value="<?= e($_POST['email'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="field-error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>Masukkan email yang valid.</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">
                            Kata Sandi
                        </label>

                        <div class="input-icon">
                            <i class="fa-solid fa-lock"></i>

                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-pass"
                                aria-label="Tampilkan kata sandi"
                            >
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>

                        <div class="field-error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span>Masukkan kata sandi.</span>
                        </div>
                    </div>

                    <div class="auth-opsi">
                        <label>
                            <span class="check">
                                <input type="checkbox" name="ingat_saya">
                                <i class="fa-solid fa-check"></i>
                            </span>
                            Ingat saya
                        </label>

                        <a
                            href="#"
                            onclick="return false;"
                            data-demo="Fitur lupa kata sandi aktif setelah backend selesai"
                        >
                            Lupa kata sandi?
                        </a>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary btn-lg w-100"
                    >
                        Masuk <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </form>

                <div class="auth-divider">atau</div>

                <button
                    type="button"
                    class="btn btn-outline auth-sosial"
                    data-demo="Masuk dengan Google aktif setelah backend selesai"
                >
                    <i class="fa-brands fa-google"></i>
                    Lanjutkan dengan Google
                </button>

                <p class="auth-bawah">
                    Belum punya akun?
                    <a href="<?= base_url('page/register.php') ?>">
                        Daftar sekarang
                    </a>
                </p>
            </div>

            <p class="auth-tamu">
                Hanya ingin melihat-lihat?
                <a href="<?= base_url('page/demo.php') ?>">
                    Masuk sebagai tamu (mode demo)
                </a>
            </p>
        </div>

        <p class="auth-copy">
            &copy; 2026 <?= APP_NAME ?> · <?= APP_TAGLINE ?>
        </p>
    </main>
</div>

<script src="<?= asset('js/main.js') ?>"></script>
<script src="<?= asset('js/auth.js') ?>"></script>

</body>
</html>

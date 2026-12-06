
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

session_regenerate_id(true);

// Hapus identitas akun sebelumnya agar demo terpisah.
unset(
    $_SESSION['id_user'],
    $_SESSION['nama'],
    $_SESSION['email'],
    $_SESSION['role'],
    $_SESSION['npm']
);

$_SESSION['mode'] = 'demo';

header('Location: dashboard.php');
exit;

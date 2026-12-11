
<?php
session_start();

// Periksa apakah pengguna sudah login
if (!isset($_SESSION["id_user"]) || !isset($_SESSION["id_role"])) {
    header("Location: auth/login.php");
    exit;
}

// Ambil role pengguna
$id_role = (int) $_SESSION["id_role"];

// Arahkan pengguna sesuai role
switch ($id_role) {
    case 1:
        header("Location: admin/dashboard.php");
        exit;

    case 2:
        header("Location: petugas/dashboard.php");
        exit;

    case 3:
        header("Location: pelanggan/dashboard.php");
        exit;

    default:
        session_unset();
        session_destroy();

        header("Location: auth/login.php");
        exit;
}
?>

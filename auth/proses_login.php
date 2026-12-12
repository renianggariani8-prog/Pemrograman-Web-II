
<?php
session_start();
require_once "../config/koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header("Location: login.php?error=kosong");
    exit;
}

$query = "SELECT u.id_user, u.id_role, u.nama_lengkap,
                 u.email, u.password, u.status_akun,
                 r.nama_role
          FROM users u
          JOIN roles r ON u.id_role = r.id_role
          WHERE u.email = ?
          LIMIT 1";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user || !password_verify($password, $user["password"])) {
    header("Location: login.php?error=salah");
    exit;
}

if ($user["status_akun"] !== "Aktif") {
    header("Location: login.php?error=nonaktif");
    exit;
}

session_regenerate_id(true);

$_SESSION["id_user"] = $user["id_user"];
$_SESSION["id_role"] = $user["id_role"];
$_SESSION["nama_lengkap"] = $user["nama_lengkap"];
$_SESSION["email"] = $user["email"];
$_SESSION["nama_role"] = $user["nama_role"];

switch ((int) $user["id_role"]) {
    case 1:
        header("Location: ../admin/dashboard.php");
        exit;
    case 2:
        header("Location: ../petugas/dashboard.php");
        exit;
    case 3:
        header("Location: ../pelanggan/dashboard.php");
        exit;
    default:
        session_unset();
        session_destroy();
        header("Location: login.php?error=role");
        exit;
}
?>

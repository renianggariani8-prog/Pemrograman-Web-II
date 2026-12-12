
<?php
session_start();

if (isset($_SESSION["id_user"])) {
    switch ((int) $_SESSION["id_role"]) {
        case 1:
            header("Location: ../admin/dashboard.php");
            exit;
        case 2:
            header("Location: ../petugas/dashboard.php");
            exit;
        case 3:
            header("Location: ../pelanggan/dashboard.php");
            exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - JelajahKu</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<header>
    <div class="logo">JelajahKu.</div>
    <nav>
        <a href="../index.php">Beranda</a>
    </nav>
</header>

<section class="login-container">
    <div class="login-box">
        <h1>Selamat Datang!</h1>
        <p>Silakan masuk ke akun JelajahKu Anda.</p>

        <?php if (isset($_GET["error"])): ?>
            <p class="error-message">
                <?php
                switch ($_GET["error"]) {
                    case "kosong":
                        echo "Email dan password wajib diisi.";
                        break;
                    case "salah":
                        echo "Email atau password salah.";
                        break;
                    case "nonaktif":
                        echo "Akun Anda sedang tidak aktif.";
                        break;
                    case "role":
                        echo "Hak akses akun tidak valid.";
                        break;
                    default:
                        echo "Terjadi kesalahan.";
                }
                ?>
            </p>
        <?php endif; ?>

        <form action="proses_login.php" method="POST">
            <label>Email</label>
            <input type="email" name="email"
                   placeholder="Masukkan email" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>

            <button type="submit">Masuk</button>
        </form>

        <p class="back-home">
            <a href="../index.php">Kembali ke Beranda</a>
        </p>
    </div>
</section>

<footer>
    <p>&copy; 2026 JelajahKu. Semua Hak Dilindungi.</p>
</footer>

</body>
</html>

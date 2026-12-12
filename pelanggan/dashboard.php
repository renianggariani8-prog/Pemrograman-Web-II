<?php
session_start();

if (!isset($_SESSION["id_user"]) || (int) $_SESSION["id_role"] !== 3) {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan - JelajahKu</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 40px 20px;
            color: #1e293b;
        }

        .container {
            max-width: 850px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
        }

        h1 { color: #1261a0; }

        .menu {
            display: inline-block;
            margin: 15px 10px 10px 0;
            padding: 14px 20px;
            background: #1261a0;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .keluar {
            background: #dc2626;
        }
    </style>
</head>

<body>
<div class="container">

    <h1>Dashboard Pelanggan JelajahKu</h1>

    <h3>
        Selamat datang,
        <?= htmlspecialchars($_SESSION["nama_lengkap"]); ?>!
    </h3>

    <p>Anda berhasil masuk sebagai Pelanggan.</p>

    <h3>Menu Pelanggan</h3>

    <a class="menu" href="../index.php">
        Cari Tiket
    </a>

    <a class="menu" href="e_ticket.php">
        E-Ticket Saya
    </a>

    <a class="menu keluar" href="../auth/logout.php">
        Keluar
    </a>

</div>
</body>
</html>

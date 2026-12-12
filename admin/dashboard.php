<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION["id_user"]) || (int)$_SESSION["id_role"] !== 1) {
    header("Location: ../auth/login.php");
    exit;
}

function hitungData($conn, $sql) {
    $result = mysqli_query($conn, $sql);
    if (!$result) {
        return 0;
    }
    $data = mysqli_fetch_row($result);
    return (int)($data[0] ?? 0);
}

$total_user = hitungData($conn, "SELECT COUNT(*) FROM users");
$total_booking = hitungData($conn, "SELECT COUNT(*) FROM bookings");
$total_pembayaran = hitungData($conn, "SELECT COUNT(*) FROM payments");
$total_penerbangan = hitungData($conn, "SELECT COUNT(*) FROM flights");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - JelajahKu</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 { color: #1261a0; }

        .kartu-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 18px;
            margin: 25px 0;
        }

        .kartu {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,.05);
        }

        .angka {
            font-size: 30px;
            font-weight: bold;
            color: #1261a0;
        }

        .menu-container {
            background: white;
            padding: 22px;
            border-radius: 12px;
        }

        .menu {
            display: inline-block;
            margin: 8px 8px 8px 0;
            padding: 13px 18px;
            background: #1261a0;
            color: white;
            text-decoration: none;
            border-radius: 8px;
        }

        .keluar { background: #dc2626; }
    </style>
</head>

<body>
<div class="container">

    <h1>Dashboard Admin JelajahKu</h1>

    <h3>
        Selamat datang,
        <?= htmlspecialchars($_SESSION["nama_lengkap"]); ?>!
    </h3>

    <p>Anda berhasil masuk sebagai Admin.</p>

    <div class="kartu-container">
        <div class="kartu">
            <p>Total Pengguna</p>
            <div class="angka"><?= $total_user; ?></div>
        </div>

        <div class="kartu">
            <p>Total Pemesanan</p>
            <div class="angka"><?= $total_booking; ?></div>
        </div>

        <div class="kartu">
            <p>Total Pembayaran</p>
            <div class="angka"><?= $total_pembayaran; ?></div>
        </div>

        <div class="kartu">
            <p>Jadwal Penerbangan</p>
            <div class="angka"><?= $total_penerbangan; ?></div>
        </div>
    </div>

    <div class="menu-container">
        <h3>Menu Pengelolaan</h3>

        <a class="menu" href="kelola_pengguna.php">Kelola Pengguna</a>
        <a class="menu" href="kelola_jadwal.php">Kelola Jadwal</a>
        <a class="menu" href="data_pemesanan.php">Data Pemesanan</a>
        <a class="menu keluar" href="../auth/logout.php">Keluar</a>
    </div>

</div>
</body>
</html>

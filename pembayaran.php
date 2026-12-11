
<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['id_user'])) {
    header("Location: auth/login.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$id_booking = (int) ($_GET['id'] ?? $_POST['id_booking'] ?? 0);

if ($id_booking <= 0) {
    die("ID pemesanan tidak valid.");
}

// Ambil data pemesanan milik pengguna yang sedang login
$stmt = mysqli_prepare($conn, "
    SELECT id_booking, kode_booking, total_harga, status_booking
    FROM bookings
    WHERE id_booking = ? AND id_user = ?
");

mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$booking) {
    die("Data pemesanan tidak ditemukan.");
}

$error = "";
$berhasil = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode = $_POST['metode_pembayaran'] ?? '';
    $metode_valid = ['Transfer Bank', 'QRIS', 'E-Wallet'];

    if (!in_array($metode, $metode_valid, true)) {
        $error = "Silakan pilih metode pembayaran.";
    } elseif ($booking['status_booking'] !== 'Menunggu Pembayaran') {
        $error = "Pemesanan ini sudah diproses sebelumnya.";
    } else {
        try {
            mysqli_begin_transaction($conn);

            $total = (float) $booking['total_harga'];

            $stmt = mysqli_prepare($conn, "
                INSERT INTO payments
                (id_booking, metode_pembayaran, jumlah_bayar)
                VALUES (?, ?, ?)
            ");

            mysqli_stmt_bind_param($stmt, "isd", $id_booking, $metode, $total);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($conn, "
                UPDATE bookings
                SET status_booking = 'Menunggu Verifikasi'
                WHERE id_booking = ? AND id_user = ?
            ");

            mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            header("Location: pembayaran.php?id=" . $id_booking . "&berhasil=1");
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

if (isset($_GET['berhasil'])) {
    $berhasil = true;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - JelajahKu</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }
        .container {
            max-width: 600px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,.08);
        }
        h2 { color: #1261a0; margin-top: 0; }
        .detail {
            background: #f1f7fc;
            padding: 18px;
            border-radius: 10px;
            margin: 20px 0;
            line-height: 1.8;
        }
        label {
            display: block;
            margin: 15px 0 8px;
            font-weight: bold;
        }
        select, button {
            width: 100%;
            padding: 13px;
            border-radius: 8px;
            font-size: 15px;
        }
        select {
            border: 1px solid #cbd5e1;
            background: white;
        }
        button {
            margin-top: 20px;
            border: none;
            background: #1261a0;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        .pesan {
            padding: 13px;
            border-radius: 8px;
            margin: 15px 0;
            background: #dcfce7;
            color: #166534;
        }
        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 13px;
            border-radius: 8px;
        }
        a { color: #1261a0; }
    </style>
</head>
<body>
<div class="container">
    <h2>Pembayaran JelajahKu</h2>

    <div class="detail">
        <strong>Kode Booking:</strong>
        <?= aman($booking['kode_booking']); ?><br>

        <strong>Total Pembayaran:</strong>
        Rp <?= number_format((float)$booking['total_harga'], 0, ',', '.'); ?><br>

        <strong>Status:</strong>
        <?= aman($booking['status_booking']); ?>
    </div>

    <?php if ($berhasil): ?>
        <div class="pesan">
            Pembayaran berhasil dicatat. Silakan menunggu verifikasi petugas.
        </div>

    <?php elseif ($booking['status_booking'] === 'Menunggu Verifikasi'): ?>
        <div class="pesan">
            Pembayaran Anda sedang menunggu verifikasi petugas.
        </div>

    <?php elseif ($error !== ''): ?>
        <div class="error"><?= aman($error); ?></div>
    <?php endif; ?>

    <?php if ($booking['status_booking'] === 'Menunggu Pembayaran'): ?>
        <form method="POST">
            <input type="hidden" name="id_booking"
                   value="<?= (int)$id_booking; ?>">

            <label for="metode_pembayaran">Pilih Metode Pembayaran</label>
            <select name="metode_pembayaran" id="metode_pembayaran" required>
                <option value="">-- Pilih Pembayaran --</option>
                <option value="Transfer Bank">Transfer Bank</option>
                <option value="QRIS">QRIS</option>
                <option value="E-Wallet">E-Wallet</option>
            </select>

            <button type="submit">Konfirmasi Pembayaran</button>
        </form>
    <?php endif; ?>

    <p><a href="index.php">Kembali ke Beranda</a></p>
</div>
</body>
</html>

<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

$id_user = (int)$_SESSION['id_user'];

// Ambil penumpang dari pemesanan yang pembayarannya sudah diterima
$sql = "
    SELECT DISTINCT
        b.id_booking,
        b.kode_booking,
        b.tanggal_pemesanan,
        p.id_passenger,
        p.nama_lengkap,
        p.nomor_identitas,
        e.id_ticket,
        e.kode_tiket,
        e.tanggal_terbit,
        e.status_tiket
    FROM bookings b
    JOIN booking_details bd ON bd.id_booking = b.id_booking
    JOIN passengers p ON p.id_detail = bd.id_detail
    JOIN payments pay ON pay.id_booking = b.id_booking
    LEFT JOIN e_tickets e ON e.id_passenger = p.id_passenger
    WHERE b.id_user = ?
      AND pay.status_pembayaran = 'Diterima'
    ORDER BY b.id_booking DESC, p.id_passenger ASC
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data_tiket = [];

while ($row = mysqli_fetch_assoc($result)) {

    // Buat e-ticket jika belum tersedia
    if (empty($row['id_ticket'])) {
        $kode_tiket = 'JK-' . strtoupper(bin2hex(random_bytes(5)));

        $insert = mysqli_prepare($conn, "
            INSERT INTO e_tickets (id_passenger, kode_tiket)
            VALUES (?, ?)
        ");

        mysqli_stmt_bind_param(
            $insert,
            "is",
            $row['id_passenger'],
            $kode_tiket
        );

        mysqli_stmt_execute($insert);
        mysqli_stmt_close($insert);

        $row['kode_tiket'] = $kode_tiket;
        $row['status_tiket'] = 'Aktif';
        $row['tanggal_terbit'] = date('Y-m-d H:i:s');
    }

    $data_tiket[] = $row;
}

mysqli_stmt_close($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket - JelajahKu</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 30px 15px;
            color: #1e293b;
        }

        .container {
            max-width: 850px;
            margin: auto;
        }

        h1 {
            color: #1261a0;
        }

        .tiket {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin: 20px 0;
            border-left: 6px solid #1261a0;
            box-shadow: 0 4px 15px rgba(0,0,0,.07);
        }

        .kode {
            font-size: 22px;
            font-weight: bold;
            color: #1261a0;
            letter-spacing: 1px;
        }

        .detail {
            line-height: 1.9;
            margin-top: 15px;
        }

        .status {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            padding: 7px 12px;
            border-radius: 20px;
            font-weight: bold;
        }

        button {
            background: #1261a0;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 7px;
            cursor: pointer;
            margin-top: 15px;
        }

        .kosong {
            background: white;
            padding: 20px;
            border-radius: 10px;
        }

        a {
            color: #1261a0;
            text-decoration: none;
        }

        @media print {
            body { background: white; }
            .no-print { display: none; }
            .tiket {
                box-shadow: none;
                border: 1px solid #ccc;
                page-break-inside: avoid;
            }
        }
    </style>
</head>

<body>
<div class="container">

    <div class="no-print">
        <h1>E-Ticket JelajahKu</h1>
        <p>Daftar tiket elektronik pemesanan Anda.</p>
        <p><a href="dashboard.php">← Kembali ke Dashboard Pelanggan</a></p>
    </div>

    <?php if (count($data_tiket) > 0): ?>

        <?php foreach ($data_tiket as $tiket): ?>

            <div class="tiket">
                <h2>JELAJAHKU E-TICKET</h2>

                <p>Kode E-Ticket:</p>
                <div class="kode">
                    <?= aman($tiket['kode_tiket']); ?>
                </div>
                <svg class="barcode"
                    data-code="<?= aman($tiket['kode_tiket']); ?>">
                </svg>

                <div class="detail">
                    <strong>Kode Booking:</strong>
                    <?= aman($tiket['kode_booking']); ?><br>

                    <strong>Nama Penumpang:</strong>
                    <?= aman($tiket['nama_lengkap']); ?><br>

                    <strong>Nomor Identitas:</strong>
                    <?= aman($tiket['nomor_identitas']); ?><br>

                    <strong>Tanggal Pemesanan:</strong>
                    <?= aman($tiket['tanggal_pemesanan']); ?><br>

                    <strong>Tanggal Terbit:</strong>
                    <?= aman($tiket['tanggal_terbit']); ?><br>

                    <strong>Status Tiket:</strong><br>
                    <span class="status">
                        <?= aman($tiket['status_tiket']); ?>
                    </span>
                </div>

                <div class="no-print">
                    <button onclick="window.print()">
                        Cetak E-Ticket
                    </button>
                </div>
            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="kosong">
            <h3>Belum Ada E-Ticket</h3>
            <p>
                E-Ticket akan tersedia setelah pembayaran Anda
                diterima dan diverifikasi oleh petugas.
            </p>
        </div>

    <?php endif; ?>

</div>
</body>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>

<script>
document.querySelectorAll(".barcode").forEach(function(barcode) {
    JsBarcode(barcode, barcode.dataset.code, {
        format: "CODE128",
        width: 2,
        height: 65,
        displayValue: false,
        margin: 10
    });
});
</script>
</html>

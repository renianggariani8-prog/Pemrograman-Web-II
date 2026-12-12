<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["id_user"]) || (int)$_SESSION["id_role"] !== 1) {
    header("Location: ../auth/login.php");
    exit;
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$sql = "
SELECT
    b.id_booking,
    b.kode_booking,
    b.tanggal_pemesanan,
    b.total_harga,
    b.status_booking,
    u.nama_lengkap,
    u.email,
    COALESCE(p.metode_pembayaran, '-') AS metode_pembayaran,
    COALESCE(p.status_pembayaran, 'Belum Bayar') AS status_pembayaran,
    COALESCE(d.jumlah_tiket, 0) AS jumlah_tiket
FROM bookings b
JOIN users u ON b.id_user = u.id_user
LEFT JOIN (
    SELECT id_booking,
           SUM(jumlah) AS jumlah_tiket
    FROM booking_details
    GROUP BY id_booking
) d ON b.id_booking = d.id_booking
LEFT JOIN (
    SELECT p1.*
    FROM payments p1
    INNER JOIN (
        SELECT id_booking, MAX(id_payment) AS id_terakhir
        FROM payments
        GROUP BY id_booking
    ) p2 ON p1.id_payment = p2.id_terakhir
) p ON b.id_booking = p.id_booking
ORDER BY b.tanggal_pemesanan DESC
";

$data = mysqli_query($conn, $sql);

if (!$data) {
    die("Gagal mengambil data pemesanan: " . h(mysqli_error($conn)));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Pemesanan - JelajahKu</title>
<style>
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#f0f4f9;margin:0;padding:25px;color:#263445}
.container{max-width:1200px;margin:auto}
h1{color:#17618e}
.panel{background:white;padding:22px;border-radius:12px;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:950px}
th,td{padding:12px;border-bottom:1px solid #ddd;text-align:left;font-size:13px}
th{background:#176b9c;color:white}
.btn{display:inline-block;background:#176b9c;color:white;text-decoration:none;padding:10px 14px;border-radius:6px;margin-bottom:18px}
</style>
</head>
<body>
<div class="container">
<a href="dashboard.php" class="btn">← Kembali ke Dashboard</a>
<h1>Data Pemesanan</h1>
<p>Daftar seluruh pemesanan tiket yang dilakukan pelanggan JelajahKu.</p>

<div class="panel">
<table>
<thead>
<tr>
<th>No.</th>
<th>Kode Booking</th>
<th>Nama Pelanggan</th>
<th>Email</th>
<th>Tanggal Pemesanan</th>
<th>Jumlah Tiket</th>
<th>Total Harga</th>
<th>Metode Pembayaran</th>
<th>Status Pembayaran</th>
<th>Status Booking</th>
</tr>
</thead>
<tbody>
<?php if (mysqli_num_rows($data) > 0): ?>
<?php $no=1; while ($b = mysqli_fetch_assoc($data)): ?>
<tr>
<td><?= $no++ ?></td>
<td><?= h($b["kode_booking"]) ?></td>
<td><?= h($b["nama_lengkap"]) ?></td>
<td><?= h($b["email"]) ?></td>
<td><?= h($b["tanggal_pemesanan"]) ?></td>
<td><?= (int)$b["jumlah_tiket"] ?></td>
<td>Rp <?= number_format((float)$b["total_harga"],0,",",".") ?></td>
<td><?= h($b["metode_pembayaran"]) ?></td>
<td><?= h($b["status_pembayaran"]) ?></td>
<td><?= h($b["status_booking"]) ?></td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="10" style="text-align:center">Belum ada data pemesanan.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>
</body>
</html>


<?php
session_start();
require_once __DIR__ . '/../config/koneksi.php';

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

// Pastikan hanya petugas yang dapat mengakses
if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

if ((int)($_SESSION['id_role'] ?? 0) !== 2) {
    die("Akses ditolak. Halaman ini khusus petugas.");
}

$pesan = "";
$error = "";

// Proses verifikasi pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_payment = (int)($_POST['id_payment'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';

    if ($id_payment <= 0 || !in_array($aksi, ['Diterima', 'Ditolak'], true)) {
        $error = "Data verifikasi tidak valid.";
    } else {
        try {
            mysqli_begin_transaction($conn);

            $stmt = mysqli_prepare($conn, "
                SELECT p.id_payment, p.id_booking, p.status_pembayaran
                FROM payments p
                JOIN bookings b ON b.id_booking = p.id_booking
                WHERE p.id_payment = ?
                FOR UPDATE
            ");
            mysqli_stmt_bind_param($stmt, "i", $id_payment);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $payment = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$payment) {
                throw new Exception("Data pembayaran tidak ditemukan.");
            }

            if ($payment['status_pembayaran'] !== 'Menunggu') {
                throw new Exception("Pembayaran ini sudah diverifikasi.");
            }

            $id_booking = (int)$payment['id_booking'];
            $id_petugas = (int)$_SESSION['id_user'];

            $stmt = mysqli_prepare($conn, "
                UPDATE payments
                SET status_pembayaran = ?, diverifikasi_oleh = ?
                WHERE id_payment = ?
            ");
            mysqli_stmt_bind_param($stmt, "sii", $aksi, $id_petugas, $id_payment);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if ($aksi === 'Diterima') {
                $status_booking = 'Dikonfirmasi';
            } else {
                $status_booking = 'Menunggu Pembayaran';
            }

            $stmt = mysqli_prepare($conn, "
                UPDATE bookings
                SET status_booking = ?
                WHERE id_booking = ?
            ");
            mysqli_stmt_bind_param($stmt, "si", $status_booking, $id_booking);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);

            $pesan = $aksi === 'Diterima'
                ? "Pembayaran berhasil diterima."
                : "Pembayaran ditolak.";

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

// Ambil daftar pembayaran
$sql = "
    SELECT
        p.id_payment,
        p.id_booking,
        p.metode_pembayaran,
        p.jumlah_bayar,
        p.tanggal_bayar,
        p.status_pembayaran,
        b.kode_booking,
        b.total_harga,
        u.nama_lengkap
    FROM payments p
    JOIN bookings b ON b.id_booking = p.id_booking
    JOIN users u ON u.id_user = b.id_user
    ORDER BY p.id_payment DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Gagal mengambil data pembayaran: " . aman(mysqli_error($conn)));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran - JelajahKu</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }
        .container {
            max-width: 1100px;
            margin: auto;
        }
        h2 { color: #1261a0; }
        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,.06);
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }
        th, td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        th {
            background: #eaf3fb;
            color: #1261a0;
        }
        button {
            border: none;
            padding: 9px 12px;
            border-radius: 6px;
            color: white;
            cursor: pointer;
            margin: 2px;
        }
        .terima { background: #16a34a; }
        .tolak { background: #dc2626; }
        .pesan {
            padding: 12px;
            background: #dcfce7;
            color: #166534;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .error {
            padding: 12px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .status { font-weight: bold; }
        a { color: #1261a0; text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <h2>Verifikasi Pembayaran</h2>
    <p>Kelola dan periksa pembayaran pelanggan JelajahKu.</p>

    <p><a href="dashboard.php">← Kembali ke Dashboard Petugas</a></p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan"><?= aman($pesan); ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error"><?= aman($error); ?></div>
    <?php endif; ?>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Kode Booking</th>
                    <th>Nama Pelanggan</th>
                    <th>Metode</th>
                    <th>Jumlah</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php $no = 1; ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= aman($row['kode_booking']); ?></td>
                        <td><?= aman($row['nama_lengkap']); ?></td>
                        <td><?= aman($row['metode_pembayaran']); ?></td>
                        <td>Rp <?= number_format((float)$row['jumlah_bayar'], 0, ',', '.'); ?></td>
                        <td class="status"><?= aman($row['status_pembayaran']); ?></td>
                        <td>
                            <?php if ($row['status_pembayaran'] === 'Menunggu'): ?>
                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('Terima pembayaran ini?')">
                                    <input type="hidden" name="id_payment"
                                           value="<?= (int)$row['id_payment']; ?>">
                                    <input type="hidden" name="aksi" value="Diterima">
                                    <button class="terima" type="submit">Terima</button>
                                </form>

                                <form method="POST" style="display:inline;"
                                      onsubmit="return confirm('Tolak pembayaran ini?')">
                                    <input type="hidden" name="id_payment"
                                           value="<?= (int)$row['id_payment']; ?>">
                                    <input type="hidden" name="aksi" value="Ditolak">
                                    <button class="tolak" type="submit">Tolak</button>
                                </form>
                            <?php else: ?>
                                Selesai
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7">Belum ada data pembayaran.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>

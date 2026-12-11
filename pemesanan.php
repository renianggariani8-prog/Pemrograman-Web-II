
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

// Ambil data booking milik pelanggan yang sedang login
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

// Proses konfirmasi pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode = $_POST['metode_pembayaran'] ?? '';

    $metode_valid = ['Transfer Bank', 'QRIS', 'E-Wallet'];

    if (!in_array($metode, $metode_valid, true)) {
        $error = "Silakan pilih metode pembayaran yang valid.";
    } else {
        try {
            mysqli_begin_transaction($conn);

            // Periksa apakah pembayaran untuk booking ini sudah ada
            $stmt = mysqli_prepare($conn, "
                SELECT id_payment
                FROM payments
                WHERE id_booking = ?
                LIMIT 1
            ");
            mysqli_stmt_bind_param($stmt, "i", $id_booking);
            mysqli_stmt_execute($stmt);
            $cek = mysqli_stmt_get_result($stmt);
            $sudah_ada = mysqli_fetch_assoc($cek);
            mysqli_stmt_close($stmt);

            if ($sudah_ada) {
                throw new Exception("Pembayaran untuk pemesanan ini sudah tercatat.");
            }

            $total = (float) $booking['total_harga'];

            // Simpan pembayaran
            $stmt = mysqli_prepare($conn, "
                INSERT INTO payments
                (id_booking, metode_pembayaran, jumlah_bayar)
                VALUES (?, ?, ?)
            ");
            mysqli_stmt_bind_param($stmt, "isd", $id_booking, $metode, $total);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Gagal menyimpan pembayaran.");
            }

            mysqli_stmt_close($stmt);

            // Ubah status booking
            $stmt = mysqli_prepare($conn, "
                UPDATE bookings
                SET status_booking = 'Menunggu Verifikasi'
                WHERE id_booking = ? AND id_user = ?
            ");
            mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);

            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception("Gagal memperbarui status pemesanan.");
            }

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

// Perbarui tampilan status setelah pembayaran
$stmt = mysqli_prepare($conn, "
    SELECT status_booking
    FROM bookings
    WHERE id_booking = ? AND id_user = ?
");
mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$status = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - JelajahKu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">Jelajah<span>Ku.</span></a>
    <nav>
        <a href="index.php">Beranda</a>
        <a href="index.php#layanan">Layanan</a>
    </nav>
    <div class="nav-action">
        <a href="auth/logout.php" class="btn-login">Keluar</a>
    </div>
</header>

<main class="results-container">

    <div class="results-heading">
        <span>JELAJAHKU</span>
        <h1>Pembayaran</h1>
        <p>Selesaikan proses pembayaran pemesanan perjalanan Anda.</p>
    </div>

    <div class="result-card">
        <div class="result-main">
            <h2>Detail Pemesanan</h2>
            <p>Kode Booking: <strong><?= aman($booking['kode_booking']); ?></strong></p>
            <p>Total Pembayaran:</p>
            <h2>Rp <?= number_format($booking['total_harga'], 0, ',', '.'); ?></h2>
            <p>Status: <strong><?= aman($status['status_booking']); ?></strong></p>
        </div>
    </div>

    <?php if (isset($_GET['berhasil'])): ?>

        <div class="result-card">
            <div class="result-main">
                <h2>Konfirmasi Pembayaran Berhasil!</h2>
                <p>Pembayaran Anda sudah tercatat dan sedang menunggu verifikasi petugas.</p>
                <p>Status: <strong>Menunggu Verifikasi</strong></p>
                <a href="index.php" class="btn-explore">Kembali ke Beranda</a>
            </div>
        </div>

    <?php elseif ($status['status_booking'] === 'Menunggu Verifikasi'): ?>

        <div class="result-card">
            <div class="result-main">
                <h2>Pembayaran Sedang Diproses</h2>
                <p>Pembayaran Anda sudah dikirim dan menunggu verifikasi petugas.</p>
            </div>
        </div>

    <?php else: ?>

        <div class="result-card">
            <div class="result-main">
                <h2>Pilih Metode Pembayaran</h2>

                <?php if ($error !== ''): ?>
                    <p style="color:red;"><?= aman($error); ?></p>
                <?php endif; ?>

                <form method="POST" action="pembayaran.php">
                    <input type="hidden" name="id_booking" value="<?= $id_booking; ?>">

                    <p>
                        <label>Metode Pembayaran</label><br>
                        <select name="metode_pembayaran" required>
                            <option value="">Pilih Metode Pembayaran</option>
                            <option value="Transfer Bank">Transfer Bank</option>
                            <option value="QRIS">QRIS</option>
                            <option value="E-Wallet">E-Wallet</option>
                        </select>
                    </p>

                    <button type="submit" class="btn-explore">
                        Konfirmasi Pembayaran
                    </button>
                </form>
            </div>
        </div>

    <?php endif; ?>

</main>

<footer class="footer">
    <a href="index.php" class="logo">Jelajah<span>Ku.</span></a>
    <p>&copy; 2026 JelajahKu. Semua Hak Dilindungi.</p>
</footer>

</body>
</html>

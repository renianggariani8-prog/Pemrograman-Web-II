<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['id_user'])) {
    header('Location: auth/login.php');
    exit;
}

$layanan = $_GET['layanan'] ?? '';
$id = (int)($_GET['id'] ?? 0);
$jumlah = max(1, (int)($_GET['jumlah'] ?? 1));

if ($id <= 0 || !in_array($layanan, ['pesawat', 'kereta', 'bus'], true)) {
    die('Data pemesanan tidak valid.');
}

switch ($layanan) {
    case 'pesawat':
        $sql = "SELECT
                    f.id_flight AS id,
                    a.nama_maskapai AS operator,
                    f.nomor_penerbangan AS kode,
                    aa.nama_bandara AS asal,
                    at.nama_bandara AS tujuan,
                    f.tanggal_berangkat,
                    f.waktu_berangkat,
                    f.kelas,
                    f.harga,
                    f.kuota
                FROM flights f
                JOIN airlines a ON f.id_airline = a.id_airline
                JOIN airports aa ON f.id_airport_asal = aa.id_airport
                JOIN airports at ON f.id_airport_tujuan = at.id_airport
                WHERE f.id_flight = ?
                AND f.status = 'Tersedia'";
        break;

    case 'kereta':
        $sql = "SELECT
                    t.id_train_schedule AS id,
                    o.nama_operator AS operator,
                    t.nama_kereta AS kode,
                    s1.kota AS asal,
                    s2.kota AS tujuan,
                    t.tanggal_berangkat,
                    t.waktu_berangkat,
                    t.kelas,
                    t.harga,
                    t.kuota
                FROM train_schedules t
                JOIN train_operators o ON t.id_operator = o.id_operator
                JOIN stations s1 ON t.id_station_asal = s1.id_station
                JOIN stations s2 ON t.id_station_tujuan = s2.id_station
                WHERE t.id_train_schedule = ?
                AND t.status = 'Tersedia'";
        break;

    case 'bus':
        $sql = "SELECT
                    b.id_bus_schedule AS id,
                    o.nama_perusahaan AS operator,
                    b.nama_bus AS kode,
                    t1.kota AS asal,
                    t2.kota AS tujuan,
                    b.tanggal_berangkat,
                    b.waktu_berangkat,
                    b.kelas,
                    b.harga,
                    b.kuota
                FROM bus_schedules b
                JOIN bus_operators o ON b.id_bus_operator = o.id_bus_operator
                JOIN terminals t1 ON b.id_terminal_asal = t1.id_terminal
                JOIN terminals t2 ON b.id_terminal_tujuan = t2.id_terminal
                WHERE b.id_bus_schedule = ?
                AND b.status = 'Tersedia'";
        break;
}

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$item = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$item) {
    die('Jadwal tidak ditemukan atau sudah tidak tersedia.');
}

if ($jumlah > (int)$item['kuota']) {
    die('Jumlah penumpang melebihi kuota yang tersedia.');
}

$total = (float)$item['harga'] * $jumlah;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Pemesanan - JelajahKu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">Jelajah<span>Ku.</span></a>
    <nav>
        <a href="index.php">Beranda</a>
        <a href="index.php#layanan">Layanan</a>
        <a href="index.php#destinasi">Destinasi</a>
    </nav>
    <div class="nav-action">
        <a href="auth/logout.php" class="btn-login">Keluar</a>
    </div>
</header>

<main class="results-container">

    <div class="results-heading">
        <span>JELAJAHKU</span>
        <h1>Form Pemesanan</h1>
        <p>Lengkapi identitas penumpang sebelum melanjutkan pemesanan.</p>
    </div>

    <div class="result-card">
        <div class="result-main">
            <h2><?= aman($item['operator']); ?></h2>
            <p><?= aman($item['kode']); ?></p>
            <p><?= aman($item['asal']); ?> → <?= aman($item['tujuan']); ?></p>
            <p>
                Tanggal: <?= aman($item['tanggal_berangkat']); ?>
                | Waktu: <?= aman($item['waktu_berangkat']); ?>
            </p>
            <p>Kelas: <?= aman($item['kelas']); ?></p>
            <p>Jumlah penumpang: <?= $jumlah; ?></p>
        </div>

        <div class="result-price">
            <strong>Rp <?= number_format($total, 0, ',', '.'); ?></strong>
            <p>Total pembayaran</p>
        </div>
    </div>

    <div class="result-card">
        <div class="result-main">
            <h2>Identitas Penumpang</h2>

            <form action="proses_pemesanan.php" method="POST">
                <input type="hidden" name="layanan" value="<?= aman($layanan); ?>">
                <input type="hidden" name="id_jadwal" value="<?= $id; ?>">
                <input type="hidden" name="jumlah" value="<?= $jumlah; ?>">

                <?php for ($i = 1; $i <= $jumlah; $i++): ?>
                    <h3>Penumpang <?= $i; ?></h3>

                    <p>
                        <label>Nama Lengkap</label><br>
                        <input type="text" name="penumpang[<?= $i; ?>][nama]"
                               required maxlength="100">
                    </p>

                    <p>
                        <label>Jenis Identitas</label><br>
                        <select name="penumpang[<?= $i; ?>][jenis_identitas]" required>
                            <option value="">Pilih Identitas</option>
                            <option value="KTP">KTP</option>
                            <option value="Paspor">Paspor</option>
                            <option value="SIM">SIM</option>
                        </select>
                    </p>

                    <p>
                        <label>Nomor Identitas</label><br>
                        <input type="text" name="penumpang[<?= $i; ?>][nomor_identitas]"
                               required maxlength="50">
                    </p>

                    <p>
                        <label>Tanggal Lahir</label><br>
                        <input type="date" name="penumpang[<?= $i; ?>][tanggal_lahir]"
                               required>
                    </p>

                    <p>
                        <label>Jenis Kelamin</label><br>
                        <select name="penumpang[<?= $i; ?>][jenis_kelamin]" required>
                            <option value="">Pilih Jenis Kelamin</option>
                            <option value="Laki-laki">Laki-laki</option>
                            <option value="Perempuan">Perempuan</option>
                        </select>
                    </p>

                    <hr>
                <?php endfor; ?>

                <button type="submit" class="btn-explore">
                    Lanjutkan Pemesanan
                </button>
            </form>
        </div>
    </div>

</main>

<footer class="footer">
    <a href="index.php" class="logo">Jelajah<span>Ku.</span></a>
    <p>&copy; 2026 JelajahKu. Semua Hak Dilindungi.</p>
</footer>

</body>
</html>

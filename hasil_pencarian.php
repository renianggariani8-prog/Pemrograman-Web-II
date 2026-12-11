
<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

function aman($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

$layanan = $_GET['layanan'] ?? '';
$asal = trim($_GET['asal'] ?? '');
$tujuan = trim($_GET['tujuan'] ?? '');
$tanggal = $_GET['tanggal'] ?? '';
$tanggal_pulang = $_GET['tanggal_pulang'] ?? '';
$jumlah = max(1, (int)($_GET['jumlah'] ?? 1));
$jumlah_kamar = max(1, (int)($_GET['jumlah_kamar'] ?? 1));

$hasil = [];
$error = '';
$stmt = null;

if (!in_array($layanan, ['pesawat', 'kereta', 'bus', 'hotel'], true)) {
    $error = 'Jenis layanan tidak valid.';
} elseif ($asal === '' || $tanggal === '') {
    $error = 'Silakan lengkapi lokasi dan tanggal perjalanan.';
} elseif ($layanan !== 'hotel' && $tujuan === '') {
    $error = 'Silakan lengkapi lokasi tujuan.';
} elseif ($layanan === 'hotel' && $tanggal_pulang <= $tanggal) {
    $error = 'Tanggal check-out harus setelah tanggal check-in.';
} else {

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
                        f.tanggal_tiba,
                        f.waktu_tiba,
                        f.kelas,
                        f.harga,
                        f.kuota
                    FROM flights f
                    JOIN airlines a ON f.id_airline = a.id_airline
                    JOIN airports aa ON f.id_airport_asal = aa.id_airport
                    JOIN airports at ON f.id_airport_tujuan = at.id_airport
                    WHERE aa.nama_bandara LIKE ?
                    AND at.nama_bandara LIKE ?
                    AND f.tanggal_berangkat = ?
                    AND f.kuota >= ?
                    AND f.status = 'Tersedia'
                    AND a.status = 'Aktif'
                    ORDER BY f.waktu_berangkat";

            $stmt = mysqli_prepare($conn, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt, "sssi",
                    $asal, $tujuan, $tanggal, $jumlah
                );
            }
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
                        t.tanggal_tiba,
                        t.waktu_tiba,
                        t.kelas,
                        t.harga,
                        t.kuota
                    FROM train_schedules t
                    JOIN train_operators o ON t.id_operator = o.id_operator
                    JOIN stations s1 ON t.id_station_asal = s1.id_station
                    JOIN stations s2 ON t.id_station_tujuan = s2.id_station
                    WHERE s1.kota LIKE ?
                    AND s2.kota LIKE ?
                    AND t.tanggal_berangkat = ?
                    AND t.kuota >= ?
                    AND t.status = 'Tersedia'
                    ORDER BY t.waktu_berangkat";

            $stmt = mysqli_prepare($conn, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt, "sssi",
                    $asal, $tujuan, $tanggal, $jumlah
                );
            }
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
                        b.tanggal_tiba,
                        b.waktu_tiba,
                        b.kelas,
                        b.harga,
                        b.kuota
                    FROM bus_schedules b
                    JOIN bus_operators o ON b.id_bus_operator = o.id_bus_operator
                    JOIN terminals t1 ON b.id_terminal_asal = t1.id_terminal
                    JOIN terminals t2 ON b.id_terminal_tujuan = t2.id_terminal
                    WHERE t1.kota LIKE ?
                    AND t2.kota LIKE ?
                    AND b.tanggal_berangkat = ?
                    AND b.kuota >= ?
                    AND b.status = 'Tersedia'
                    ORDER BY b.waktu_berangkat";

            $stmt = mysqli_prepare($conn, $sql);
            if ($stmt) {
                mysqli_stmt_bind_param(
                    $stmt, "sssi",
                    $asal, $tujuan, $tanggal, $jumlah
                );
            }
            break;

        case 'hotel':
            $sql = "SELECT
                        h.id_hotel AS id,
                        h.nama_hotel AS operator,
                        rt.nama_kamar AS kode,
                        h.kota AS asal,
                        h.bintang,
                        rt.kapasitas,
                        ha.tanggal_checkin AS tanggal_berangkat,
                        ha.tanggal_checkout AS tanggal_tiba,
                        ha.harga AS harga,
                        ha.jumlah_kamar
                    FROM hotels h
                    JOIN room_types rt ON h.id_hotel = rt.id_hotel
                    JOIN hotel_availability ha ON rt.id_room_type = ha.id_room_type
                    WHERE h.kota LIKE ?
                    AND h.status = 'Aktif'
                    AND rt.status = 'Aktif'
                    AND ha.tanggal_checkin = ?
                    AND ha.tanggal_checkout = ?
                    AND ha.jumlah_kamar >= ?
                    AND ha.status = 'Tersedia'";

            if ($tujuan !== '') {
                $sql .= " AND h.nama_hotel LIKE ?";
                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt, "sssis",
                        $asal, $tanggal, $tanggal_pulang,
                        $jumlah_kamar, $tujuan
                    );
                }
            } else {
                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {
                    mysqli_stmt_bind_param(
                        $stmt, "sssi",
                        $asal, $tanggal, $tanggal_pulang,
                        $jumlah_kamar
                    );
                }
            }
            break;
    }

    if (!$stmt) {
        $error = 'Pencarian gagal diproses. Silakan coba kembali.';
    } elseif (!mysqli_stmt_execute($stmt)) {
        $error = 'Terjadi kesalahan saat mencari data.';
    } else {
        $result = mysqli_stmt_get_result($stmt);

        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $hasil[] = $row;
            }
        }
    }

    if ($stmt) {
        mysqli_stmt_close($stmt);
    }
}

$nama_layanan = [
    'pesawat' => 'Pesawat',
    'kereta' => 'Kereta',
    'bus' => 'Bus',
    'hotel' => 'Hotel'
];

$judul = $nama_layanan[$layanan] ?? 'Perjalanan';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Pencarian - JelajahKu</title>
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
        <?php if (isset($_SESSION['id_user'])): ?>
            <a href="auth/logout.php" class="btn-login">Keluar</a>
        <?php else: ?>
            <a href="auth/login.php" class="btn-login">Masuk</a>
        <?php endif; ?>
    </div>
</header>

<main class="results-container">

    <div class="results-heading">
        <span>JELAJAHKU</span>
        <h1>Hasil Pencarian <?= aman($judul); ?></h1>
        <p>
            <?= aman($asal); ?>
            <?= $layanan === 'hotel' ? '' : ' → ' . aman($tujuan); ?>
            | <?= aman($tanggal); ?>
        </p>
        <a href="index.php#layanan" class="back-link">← Ubah Pencarian</a>
    </div>

    <?php if ($error !== ''): ?>

        <div class="empty-result">
            <h2>Pencarian belum dapat diproses</h2>
            <p><?= aman($error); ?></p>
        </div>

    <?php elseif (count($hasil) === 0): ?>

        <div class="empty-result">
            <h2>Belum Ada Hasil Pencarian</h2>
            <p>
                Maaf, data <?= aman($judul); ?> yang sesuai belum tersedia.
                Silakan coba lokasi atau tanggal lainnya.
            </p>
            <a href="index.php#layanan" class="btn-explore">Cari Kembali</a>
        </div>

    <?php else: ?>

        <p class="result-count">
            Ditemukan <?= count($hasil); ?> pilihan <?= aman($judul); ?>.
        </p>

        <?php foreach ($hasil as $item): ?>
            <div class="result-card">

                <div class="result-main">
                    <h2><?= aman($item['operator']); ?></h2>
                    <p><?= aman($item['kode']); ?></p>

                    <?php if ($layanan === 'hotel'): ?>
                        <p><?= aman($item['asal']); ?> · <?= (int)$item['bintang']; ?> bintang</p>
                        <p>Tipe kamar: <?= aman($item['kode']); ?></p>
                        <p>Kapasitas: <?= (int)$item['kapasitas']; ?> orang</p>
                        <p>
                            Check-in: <?= aman($item['tanggal_berangkat']); ?>
                            | Check-out: <?= aman($item['tanggal_tiba']); ?>
                        </p>
                    <?php else: ?>
                        <div class="route-info">
                            <div>
                                <strong><?= aman($item['waktu_berangkat']); ?></strong>
                                <p><?= aman($item['asal']); ?></p>
                            </div>
                            <div class="route-arrow">────────→</div>
                            <div>
                                <strong><?= aman($item['waktu_tiba']); ?></strong>
                                <p><?= aman($item['tujuan']); ?></p>
                            </div>
                        </div>
                        <p>
                            Tanggal: <?= aman($item['tanggal_berangkat']); ?>
                            | Kelas: <?= aman($item['kelas']); ?>
                        </p>
                        <p>Sisa kuota: <?= (int)$item['kuota']; ?></p>
                    <?php endif; ?>
                </div>

                <div class="result-price">
                    <strong><?= rupiah($item['harga']); ?></strong>
                    <p><?= $layanan === 'hotel' ? 'per malam' : 'per orang'; ?></p>
                    <a href="form_pemesanan.php?layanan=<?= urlencode($layanan); ?>&id=<?= (int)$item['id']; ?>&jumlah=<?= (int)$jumlah; ?>" class="btn-explore">
                      Pesan Sekarang
</a>
                </div>

            </div>
        <?php endforeach; ?>

    <?php endif; ?>

</main>

<footer class="footer">
    <a href="index.php" class="logo">Jelajah<span>Ku.</span></a>
    <p>&copy; 2026 JelajahKu. Semua Hak Dilindungi.</p>
</footer>

</body>
</html>


<?php
session_start();
require_once __DIR__ . '/config/koneksi.php';

// Cek status login
$sudah_login = isset($_SESSION['id_user']);
$nama_user = $sudah_login
    ? ($_SESSION['nama_lengkap'] ?? 'Pengguna')
    : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JelajahKu - Temukan Perjalananmu</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">Jelajah<span>Ku.</span></a>

    <nav>
        <a href="index.php">Beranda</a>
        <a href="#layanan">Layanan</a>
        <a href="#destinasi">Destinasi</a>
    </nav>

    <div class="nav-action">
        <?php if ($sudah_login): ?>
            <span class="user-greeting">
                Halo, <?= htmlspecialchars($nama_user); ?>
            </span>
            <a href="auth/logout.php" class="btn-login">Keluar</a>
        <?php else: ?>
            <a href="auth/login.php" class="btn-login">Masuk</a>
        <?php endif; ?>
    </div>
</header>

<section class="hero">
    <div class="hero-content">
        <span class="hero-label">JELAJAHI INDONESIA</span>
        <h1>Perjalanan Impian,<br>Dimulai dari Sini.</h1>
        <p>
            Temukan tiket perjalanan dan penginapan terbaik
            untuk pengalaman liburan yang menyenangkan.
        </p>
        <a href="#layanan" class="btn-explore">Mulai Jelajahi</a>
    </div>
</section>

<section class="booking-section" id="layanan">
    <div class="booking-box">
        <h2>Mau Pergi ke Mana?</h2>
        <p>Pilih layanan perjalanan yang kamu butuhkan.</p>

        <div class="service-tabs">
            <button type="button" class="service-tab active"
                onclick="pilihLayanan('pesawat', this)">✈ Pesawat</button>
            <button type="button" class="service-tab"
                onclick="pilihLayanan('kereta', this)">🚆 Kereta</button>
            <button type="button" class="service-tab"
                onclick="pilihLayanan('bus', this)">🚌 Bus</button>
            <button type="button" class="service-tab"
                onclick="pilihLayanan('hotel', this)">🏨 Hotel</button>
        </div>

        <form action="hasil_pencarian.php" method="GET" id="formPencarian">
            <input type="hidden" name="layanan" id="jenisLayanan" value="pesawat">

            <div class="search-fields">
                <div class="field">
                    <label for="asal" id="labelAsal">Kota Asal</label>
                    <input type="text" name="asal" id="asal"
                        placeholder="Masukkan kota asal" required>
                </div>

                <div class="field" id="fieldTujuan">
                    <label for="tujuan" id="labelTujuan">Kota Tujuan</label>
                    <input type="text" name="tujuan" id="tujuan"
                        placeholder="Masukkan kota tujuan" required>
                </div>

                <div class="field">
                    <label for="tanggal" id="labelTanggal">Tanggal Berangkat</label>
                    <input type="date" name="tanggal" id="tanggal" required>
                </div>

                <div class="field" id="fieldPulang">
                    <label for="pulang">Tanggal Pulang</label>
                    <input type="date" name="tanggal_pulang" id="pulang">
                </div>

                <div class="field" id="fieldJumlah">
                    <label for="jumlah">Jumlah Penumpang</label>
                    <input type="number" name="jumlah" id="jumlah"
                        min="1" value="1" required>
                </div>

                <div class="field" id="fieldKamar" style="display:none;">
                    <label for="kamar">Jumlah Kamar</label>
                    <input type="number" name="jumlah_kamar" id="kamar"
                        min="1" value="1">
                </div>
            </div>

            <button type="submit" class="btn-search">Cari Sekarang</button>
        </form>
    </div>
</section>

<section class="destination-section" id="destinasi">
    <div class="section-heading">
        <span>INSPIRASI PERJALANAN</span>
        <h2>Destinasi Populer</h2>
        <p>Temukan tempat menarik untuk perjalanan berikutnya.</p>
    </div>

    <div class="destination-grid">
        <div class="destination-card bali">
            <div class="destination-info">
                <h3>Bali</h3>
                <p>Pulau Dewata</p>
            </div>
        </div>

        <div class="destination-card yogyakarta">
            <div class="destination-info">
                <h3>Yogyakarta</h3>
                <p>Kota Istimewa</p>
            </div>
        </div>

        <div class="destination-card jakarta">
            <div class="destination-info">
                <h3>Jakarta</h3>
                <p>Kota Metropolitan</p>
            </div>
        </div>
    </div>
</section>

<footer class="footer">
    <a href="index.php" class="logo">Jelajah<span>Ku.</span></a>
    <p>Teman perjalanan untuk menjelajahi setiap tujuan.</p>
    <p>&copy; 2026 JelajahKu. Semua Hak Dilindungi.</p>
</footer>

<script>
function pilihLayanan(jenis, tombol) {
    document.querySelectorAll('.service-tab').forEach(tab => {
        tab.classList.remove('active');
    });

    tombol.classList.add('active');

    document.getElementById('jenisLayanan').value = jenis;

    const hotel = jenis === 'hotel';

    document.getElementById('labelAsal').textContent =
        hotel ? 'Kota atau Lokasi' : 'Kota Asal';

    document.getElementById('asal').placeholder =
        hotel ? 'Contoh: Bali' : 'Masukkan kota asal';

    document.getElementById('labelTujuan').textContent =
        hotel ? 'Nama Hotel (Opsional)' : 'Kota Tujuan';

    document.getElementById('tujuan').placeholder =
        hotel ? 'Masukkan nama hotel' : 'Masukkan kota tujuan';

    document.getElementById('tujuan').required = !hotel;

    document.getElementById('labelTanggal').textContent =
        hotel ? 'Tanggal Check-in' : 'Tanggal Berangkat';

    document.getElementById('fieldPulang').style.display =
        hotel ? 'block' : 'none';

    document.getElementById('pulang').required = hotel;

    document.getElementById('fieldJumlah').style.display =
        hotel ? 'none' : 'block';

    document.getElementById('fieldKamar').style.display =
        hotel ? 'block' : 'none';
}

const tanggal = document.getElementById('tanggal');
const hariIni = new Date().toISOString().split('T')[0];
tanggal.min = hariIni;
document.getElementById('pulang').min = hariIni;
</script>

</body>
</html>

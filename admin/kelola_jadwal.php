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

$pesan = "";
$edit = null;

if (isset($_GET["edit"])) {
    $id = (int)$_GET["edit"];
    $stmt = mysqli_prepare($conn, "SELECT * FROM flights WHERE id_flight = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $edit = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($stmt);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = (int)($_POST["id_flight"] ?? 0);
    $airline = (int)($_POST["id_airline"] ?? 0);
    $asal = (int)($_POST["id_airport_asal"] ?? 0);
    $tujuan = (int)($_POST["id_airport_tujuan"] ?? 0);
    $nomor = trim($_POST["nomor_penerbangan"] ?? "");
    $tanggal_berangkat = $_POST["tanggal_berangkat"] ?? "";
    $waktu_berangkat = $_POST["waktu_berangkat"] ?? "";
    $tanggal_tiba = $_POST["tanggal_tiba"] ?? "";
    $waktu_tiba = $_POST["waktu_tiba"] ?? "";
    $kelas = $_POST["kelas"] ?? "Ekonomi";
    $harga = (float)($_POST["harga"] ?? 0);
    $kuota = (int)($_POST["kuota"] ?? 0);
    $status = $_POST["status"] ?? "Tersedia";

    if ($airline <= 0 || $asal <= 0 || $tujuan <= 0 ||
        $asal === $tujuan || $nomor === "" ||
        !$tanggal_berangkat || !$waktu_berangkat ||
        !$tanggal_tiba || !$waktu_tiba ||
        !in_array($kelas, ["Ekonomi", "Bisnis", "First Class"], true) ||
        !in_array($status, ["Tersedia", "Penuh", "Dibatalkan"], true) ||
        $harga <= 0 || $kuota < 0) {

        $pesan = "Periksa kembali data jadwal yang dimasukkan.";
    } else {
        if ($id > 0) {
            $sql = "UPDATE flights SET id_airline=?, id_airport_asal=?,
                id_airport_tujuan=?, nomor_penerbangan=?,
                tanggal_berangkat=?, waktu_berangkat=?,
                tanggal_tiba=?, waktu_tiba=?, kelas=?, harga=?,
                kuota=?, status=? WHERE id_flight=?";

            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iiissssssdisi",
                $airline, $asal, $tujuan, $nomor,
                $tanggal_berangkat, $waktu_berangkat,
                $tanggal_tiba, $waktu_tiba, $kelas,
                $harga, $kuota, $status, $id);
        } else {
            $sql = "INSERT INTO flights
                (id_airline, id_airport_asal, id_airport_tujuan,
                nomor_penerbangan, tanggal_berangkat, waktu_berangkat,
                tanggal_tiba, waktu_tiba, kelas, harga, kuota, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "iiissssssdis",
                $airline, $asal, $tujuan, $nomor,
                $tanggal_berangkat, $waktu_berangkat,
                $tanggal_tiba, $waktu_tiba, $kelas,
                $harga, $kuota, $status);
        }

        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Jadwal penerbangan berhasil disimpan.";
            $edit = null;
        } else {
            $pesan = "Gagal menyimpan jadwal. Periksa kembali data.";
        }
        mysqli_stmt_close($stmt);
    }
}

if (isset($_GET["hapus"])) {
    $id = (int)$_GET["hapus"];

    $stmt = mysqli_prepare($conn, "DELETE FROM flights WHERE id_flight = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        $pesan = "Jadwal berhasil dihapus.";
    } else {
        $pesan = "Jadwal tidak dapat dihapus. Mungkin sudah digunakan dalam pemesanan.";
    }
    mysqli_stmt_close($stmt);
}

$maskapai = mysqli_query($conn, "SELECT id_airline, nama_maskapai FROM airlines ORDER BY nama_maskapai");
$bandara = mysqli_query($conn, "SELECT id_airport, nama_bandara, kota FROM airports ORDER BY nama_bandara");

$sql = "SELECT f.*, a.nama_maskapai,
        aa.nama_bandara AS asal, at.nama_bandara AS tujuan
        FROM flights f
        JOIN airlines a ON f.id_airline = a.id_airline
        JOIN airports aa ON f.id_airport_asal = aa.id_airport
        JOIN airports at ON f.id_airport_tujuan = at.id_airport
        ORDER BY f.tanggal_berangkat DESC, f.waktu_berangkat DESC";

$data = mysqli_query($conn, $sql);
if (!$data) {
    die("Gagal mengambil jadwal: " . h(mysqli_error($conn)));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Jadwal - JelajahKu</title>
<style>
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#f0f4f9;margin:0;padding:25px;color:#263445}
.container{max-width:1200px;margin:auto}
h1{color:#17618e}
.panel{background:white;padding:22px;border-radius:12px;margin-bottom:22px;overflow-x:auto}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
input,select{width:100%;padding:10px;border:1px solid #ccc;border-radius:6px;margin:6px 0 14px}
label{font-size:13px;font-weight:bold}
button,.btn{background:#176b9c;color:white;border:0;padding:10px 14px;border-radius:6px;cursor:pointer;text-decoration:none;display:inline-block}
.btn-hapus{background:#d93030}
.btn-kembali{margin-bottom:18px}
table{width:100%;border-collapse:collapse;min-width:950px}
th,td{padding:11px;border-bottom:1px solid #ddd;text-align:left;font-size:13px}
th{background:#176b9c;color:white}
.pesan{background:#e1f5e8;padding:12px;border-radius:7px;margin-bottom:15px}
@media(max-width:700px){.grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="container">
<a href="dashboard.php" class="btn btn-kembali">← Kembali ke Dashboard</a>
<h1>Kelola Jadwal Penerbangan</h1>
<p>Tambah, ubah, dan hapus jadwal penerbangan.</p>

<?php if ($pesan): ?><div class="pesan"><?= h($pesan) ?></div><?php endif; ?>

<div class="panel">
<h3><?= $edit ? "Edit Jadwal Penerbangan" : "Tambah Jadwal Penerbangan" ?></h3>
<form method="POST">
<input type="hidden" name="id_flight" value="<?= (int)($edit["id_flight"] ?? 0) ?>">

<div class="grid">
<div>
<label>Maskapai</label>
<select name="id_airline" required>
<option value="">Pilih Maskapai</option>
<?php while ($a = mysqli_fetch_assoc($maskapai)): ?>
<option value="<?= (int)$a["id_airline"] ?>" <?= (int)($edit["id_airline"] ?? 0) === (int)$a["id_airline"] ? "selected" : "" ?>>
<?= h($a["nama_maskapai"]) ?>
</option>
<?php endwhile; ?>
</select>
</div>

<div>
<label>Bandara Asal</label>
<select name="id_airport_asal" required>
<option value="">Pilih Bandara Asal</option>
<?php while ($a = mysqli_fetch_assoc($bandara)): ?>
<option value="<?= (int)$a["id_airport"] ?>" <?= (int)($edit["id_airport_asal"] ?? 0) === (int)$a["id_airport"] ? "selected" : "" ?>>
<?= h($a["nama_bandara"] . " - " . $a["kota"]) ?>
</option>
<?php endwhile; ?>
</select>
</div>

<div>
<label>Bandara Tujuan</label>
<select name="id_airport_tujuan" required>
<option value="">Pilih Bandara Tujuan</option>
<?php
$bandara2 = mysqli_query($conn, "SELECT id_airport, nama_bandara, kota FROM airports ORDER BY nama_bandara");
while ($a = mysqli_fetch_assoc($bandara2)):
?>
<option value="<?= (int)$a["id_airport"] ?>" <?= (int)($edit["id_airport_tujuan"] ?? 0) === (int)$a["id_airport"] ? "selected" : "" ?>>
<?= h($a["nama_bandara"] . " - " . $a["kota"]) ?>
</option>
<?php endwhile; ?>
</select>
</div>

<div>
<label>Nomor Penerbangan</label>
<input name="nomor_penerbangan" required value="<?= h($edit["nomor_penerbangan"] ?? "") ?>">
</div>
<div>
<label>Tanggal Berangkat</label>
<input type="date" name="tanggal_berangkat" required value="<?= h($edit["tanggal_berangkat"] ?? "") ?>">
</div>
<div>
<label>Waktu Berangkat</label>
<input type="time" name="waktu_berangkat" required value="<?= h($edit["waktu_berangkat"] ?? "") ?>">
</div>
<div>
<label>Tanggal Tiba</label>
<input type="date" name="tanggal_tiba" required value="<?= h($edit["tanggal_tiba"] ?? "") ?>">
</div>
<div>
<label>Waktu Tiba</label>
<input type="time" name="waktu_tiba" required value="<?= h($edit["waktu_tiba"] ?? "") ?>">
</div>
<div>
<label>Kelas</label>
<select name="kelas">
<?php foreach (["Ekonomi", "Bisnis", "First Class"] as $kelas): ?>
<option value="<?= h($kelas) ?>" <?= ($edit["kelas"] ?? "Ekonomi") === $kelas ? "selected" : "" ?>><?= h($kelas) ?></option>
<?php endforeach; ?>
</select>
</div>
<div>
<label>Harga Tiket</label>
<input type="number" name="harga" min="1" required value="<?= h($edit["harga"] ?? "") ?>">
</div>
<div>
<label>Kuota</label>
<input type="number" name="kuota" min="0" required value="<?= h($edit["kuota"] ?? "") ?>">
</div>
<div>
<label>Status</label>
<select name="status">
<?php foreach (["Tersedia", "Penuh", "Dibatalkan"] as $s): ?>
<option value="<?= h($s) ?>" <?= ($edit["status"] ?? "Tersedia") === $s ? "selected" : "" ?>><?= h($s) ?></option>
<?php endforeach; ?>
</select>
</div>
</div>

<button type="submit">Simpan Jadwal</button>
<?php if ($edit): ?>
<a href="kelola_jadwal.php" class="btn">Batal Edit</a>
<?php endif; ?>
</form>
</div>

<div class="panel">
<h3>Daftar Jadwal Penerbangan</h3>
<table>
<thead>
<tr>
<th>No.</th><th>Maskapai</th><th>Nomor</th><th>Asal</th><th>Tujuan</th>
<th>Tanggal</th><th>Harga</th><th>Kuota</th><th>Status</th><th>Aksi</th>
</tr>
</thead>
<tbody>
<?php $no=1; while ($f = mysqli_fetch_assoc($data)): ?>
<tr>
<td><?= $no++ ?></td>
<td><?= h($f["nama_maskapai"]) ?></td>
<td><?= h($f["nomor_penerbangan"]) ?></td>
<td><?= h($f["asal"]) ?></td>
<td><?= h($f["tujuan"]) ?></td>
<td><?= h($f["tanggal_berangkat"]) ?></td>
<td>Rp <?= number_format((float)$f["harga"],0,",",".") ?></td>
<td><?= (int)$f["kuota"] ?></td>
<td><?= h($f["status"]) ?></td>
<td>
<a class="btn" href="?edit=<?= (int)$f["id_flight"] ?>">Edit</a>
<a class="btn btn-hapus" href="?hapus=<?= (int)$f["id_flight"] ?>" onclick="return confirm('Yakin ingin menghapus jadwal ini?')">Hapus</a>
</td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>
</body>
</html>

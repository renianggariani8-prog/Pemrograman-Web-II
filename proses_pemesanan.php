
<?php
session_start();
require_once "config/koneksi.php";


if (!isset($_SESSION['id_user'])) {
    header("Location: auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id_user = (int) $_SESSION['id_user'];
$layanan = $_POST['layanan'] ?? '';
$id_jadwal = (int) ($_POST['id_jadwal'] ?? 0);
$jumlah = (int) ($_POST['jumlah'] ?? 0);
$penumpang = $_POST['penumpang'] ?? [];

if (!in_array($layanan, ['pesawat', 'kereta', 'bus'], true) ||
    $id_jadwal <= 0 || $jumlah <= 0 ||
    count($penumpang) !== $jumlah) {
    die("Data pemesanan tidak valid.");
}


if ($layanan === 'pesawat') {
    $tabel = 'flights';
    $kolom_id = 'id_flight';
    $kolom_detail = 'id_flight';
} elseif ($layanan === 'kereta') {
    $tabel = 'train_schedules';
    $kolom_id = 'id_train_schedule';
    $kolom_detail = 'id_train_schedule';
} else {
    $tabel = 'bus_schedules';
    $kolom_id = 'id_bus_schedule';
    $kolom_detail = 'id_bus_schedule';
}

try {
    mysqli_begin_transaction($conn);

    
    $sql = "SELECT * FROM $tabel WHERE $kolom_id = ? FOR UPDATE";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_jadwal);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $jadwal = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($stmt);

    if (!$jadwal) {
        throw new Exception("Jadwal tidak ditemukan.");
    }

    $harga = (float) $jadwal['harga'];
    $kuota = (int) $jadwal['kuota'];

    if ($kuota < $jumlah) {
        throw new Exception("Kuota tidak mencukupi.");
    }

    $total = $harga * $jumlah;
    $kode_booking = 'BK' . date('YmdHis') . random_int(100, 999);

    
    $sql = "INSERT INTO bookings
            (kode_booking, id_user, tanggal_pemesanan, total_harga, status_booking)
            VALUES (?, ?, NOW(), ?, 'Menunggu Pembayaran')";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sid", $kode_booking, $id_user, $total);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan booking: " . mysqli_stmt_error($stmt));
    }

    $id_booking = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    
    $sql = "INSERT INTO booking_details
            (id_booking, $kolom_detail, jumlah, harga_satuan, subtotal)
            VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iiidd", $id_booking, $id_jadwal, $jumlah, $harga, $total);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan detail booking.");
    }

    $id_detail = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    
    $sql = "INSERT INTO passengers
            (id_detail, nama_lengkap, jenis_identitas, nomor_identitas,
             tanggal_lahir, jenis_kelamin)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);

    foreach ($penumpang as $data) {
        $nama = trim($data['nama'] ?? '');
        $jenis_identitas = $data['jenis_identitas'] ?? '';
        $nomor_identitas = trim($data['nomor_identitas'] ?? '');
        $tanggal_lahir = $data['tanggal_lahir'] ?? '';
        $jenis_kelamin = $data['jenis_kelamin'] ?? '';

        if (
            $nama === '' || $nomor_identitas === '' ||
            !in_array($jenis_identitas, ['KTP', 'Paspor', 'SIM'], true) ||
            !in_array($jenis_kelamin, ['Laki-laki', 'Perempuan'], true) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_lahir)
        ) {
            throw new Exception("Data penumpang belum lengkap atau tidak valid.");
        }

        mysqli_stmt_bind_param(
            $stmt, "isssss",
            $id_detail, $nama, $jenis_identitas,
            $nomor_identitas, $tanggal_lahir, $jenis_kelamin
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal menyimpan data penumpang.");
        }
    }

    mysqli_stmt_close($stmt);

    
    $sql = "UPDATE $tabel SET kuota = kuota - ? WHERE $kolom_id = ? AND kuota >= ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iii", $jumlah, $id_jadwal, $jumlah);

    if (!mysqli_stmt_execute($stmt) || mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception("Kuota gagal diperbarui.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    
    header("Location: pembayaran.php?id=" . $id_booking);
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Pemesanan gagal: " . htmlspecialchars($e->getMessage()));
}

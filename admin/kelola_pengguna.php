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

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_user = (int)($_POST["id_user"] ?? 0);
    $id_role = (int)($_POST["id_role"] ?? 0);
    $status = $_POST["status_akun"] ?? "";

    if ($id_user > 0 && in_array($id_role, [1, 2, 3], true)
        && in_array($status, ["Aktif", "Nonaktif"], true)) {

        $stmt = mysqli_prepare($conn,
            "UPDATE users SET id_role = ?, status_akun = ? WHERE id_user = ?"
        );
        mysqli_stmt_bind_param($stmt, "isi", $id_role, $status, $id_user);

        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Data pengguna berhasil diperbarui.";
        } else {
            $pesan = "Gagal memperbarui data pengguna.";
        }
        mysqli_stmt_close($stmt);
    } else {
        $pesan = "Data yang dimasukkan tidak valid.";
    }
}

$query = mysqli_query($conn,
    "SELECT id_user, id_role, nama_lengkap, email, no_hp, status_akun, created_at
     FROM users ORDER BY id_user DESC"
);

if (!$query) {
    die("Gagal mengambil data pengguna: " . h(mysqli_error($conn)));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelola Pengguna - JelajahKu</title>
<style>
*{box-sizing:border-box}
body{font-family:Arial,sans-serif;background:#f0f4f9;margin:0;padding:25px;color:#263445}
.container{max-width:1150px;margin:auto}
h1{color:#17618e}
.panel{background:white;padding:22px;border-radius:12px;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:850px}
th,td{padding:12px;border-bottom:1px solid #ddd;text-align:left;font-size:14px}
th{background:#176b9c;color:white}
select,button{padding:8px;border:1px solid #ccc;border-radius:6px}
button,.btn{background:#176b9c;color:white;border:0;padding:9px 13px;border-radius:6px;cursor:pointer;text-decoration:none}
.btn-kembali{display:inline-block;margin-bottom:18px}
.pesan{background:#e1f5e8;padding:12px;border-radius:7px;margin-bottom:15px}
</style>
</head>
<body>
<div class="container">
<a href="dashboard.php" class="btn btn-kembali">← Kembali ke Dashboard</a>
<h1>Kelola Pengguna</h1>
<p>Admin dapat melihat dan mengatur akun pengguna JelajahKu.</p>

<?php if ($pesan): ?>
<div class="pesan"><?= h($pesan) ?></div>
<?php endif; ?>

<div class="panel">
<table>
<thead>
<tr>
<th>ID</th>
<th>Nama Lengkap</th>
<th>Email</th>
<th>No. HP</th>
<th>Role</th>
<th>Status</th>
<th>Aksi</th>
</tr>
</thead>
<tbody>
<?php while ($user = mysqli_fetch_assoc($query)): ?>
<tr>
<td><?= (int)$user["id_user"] ?></td>
<td><?= h($user["nama_lengkap"]) ?></td>
<td><?= h($user["email"]) ?></td>
<td><?= h($user["no_hp"] ?? "-") ?></td>
<td>
<form method="POST">
<input type="hidden" name="id_user" value="<?= (int)$user["id_user"] ?>">
<select name="id_role">
<option value="1" <?= (int)$user["id_role"] === 1 ? "selected" : "" ?>>Admin</option>
<option value="2" <?= (int)$user["id_role"] === 2 ? "selected" : "" ?>>Petugas</option>
<option value="3" <?= (int)$user["id_role"] === 3 ? "selected" : "" ?>>Pelanggan</option>
</select>
</td>
<td>
<select name="status_akun">
<option value="Aktif" <?= $user["status_akun"] === "Aktif" ? "selected" : "" ?>>Aktif</option>
<option value="Nonaktif" <?= $user["status_akun"] === "Nonaktif" ? "selected" : "" ?>>Nonaktif</option>
</select>
</td>
<td><button type="submit">Simpan</button></form></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>
</div>
</div>
</body>
</html>

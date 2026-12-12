<?php

$host = getenv("DB_HOST") ?: "127.0.0.1";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASSWORD") ?: "";
$database = getenv("DB_NAME") ?: "db_jelajahku";
$portValue = getenv("DB_PORT");
$port = $portValue !== false && $portValue !== ""
    ? (int) $portValue
    : (getenv("DB_HOST") ? 3306 : 3307);

$conn = mysqli_connect(
    $host,
    $username,
    $password,
    $database,
    $port
);

if (!$conn) {
    if (getenv("APP_ENV") === "production") {
        die("Koneksi database gagal.");
    }
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

?>

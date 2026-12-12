<?php

$isProduction = getenv("VERCEL") === "1" || getenv("APP_ENV") === "production";
$host = getenv("DB_HOST");

if (($host === false || $host === "") && $isProduction) {
    http_response_code(503);
    exit("Database belum dikonfigurasi. Tambahkan DB_HOST, DB_USER, DB_PASSWORD, DB_NAME, dan DB_PORT di Vercel Environment Variables.");
}

$host = $host ?: "127.0.0.1";
$username = getenv("DB_USER") ?: "root";
$password = getenv("DB_PASSWORD") ?: "";
$database = getenv("DB_NAME") ?: "db_jelajahku";
$portValue = getenv("DB_PORT");
$port = $portValue !== false && $portValue !== ""
    ? (int) $portValue
    : (getenv("DB_HOST") ? 3306 : 3307);

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect($host, $username, $password, $database, $port);

if (!$conn) {
    if ($isProduction) {
        http_response_code(503);
        exit("Koneksi database gagal. Periksa Environment Variables dan izinkan koneksi dari Vercel pada penyedia database.");
    }
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
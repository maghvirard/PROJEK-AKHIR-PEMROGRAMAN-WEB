
<?php
$databaseUrl = getenv('DATABASE_URL');

if ($databaseUrl) {
    // Database hosting EthioDeploy
    $db = parse_url($databaseUrl);

    if ($db === false || empty($db['host']) || empty($db['user']) || !isset($db['pass']) || empty($db['path'])) {
        die("Konfigurasi DATABASE_URL tidak valid.");
    }

    $host = $db['host'];
    $username = rawurldecode($db['user']);
    $password = rawurldecode($db['pass']);
    $database = ltrim($db['path'], '/');
    $port = $db['port'] ?? 3306;

} else {
    // Database lokal XAMPP
    $host = "localhost";
    $username = "root";
    $password = "";
    $database = "db_saviride";
    $port = 3306;
}

$conn = mysqli_connect($host, $username, $password, $database, $port);

if (!$conn) {
    error_log("Koneksi database gagal: " . mysqli_connect_error());
    die("Koneksi database gagal. Silakan coba kembali.");
}

mysqli_set_charset($conn, "utf8mb4");

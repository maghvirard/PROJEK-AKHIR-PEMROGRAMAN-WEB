
<?php
session_start();

// Menghapus semua data session
$_SESSION = [];

// Menghapus cookie session
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Mengakhiri session
session_destroy();

// Kembali ke halaman utama
header("Location: index.html");
exit;

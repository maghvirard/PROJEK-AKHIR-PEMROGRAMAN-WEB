<?php
$folder = __DIR__ . "/uploads/tanda_tangan/";

header("Content-Type: text/plain; charset=utf-8");

echo "PHP: " . PHP_VERSION . PHP_EOL;
echo "Folder ditemukan: " . (is_dir($folder) ? "YA" : "TIDAK") . PHP_EOL;
echo "Folder writable: " . (is_writable($folder) ? "YA" : "TIDAK") . PHP_EOL;
echo "Izin folder: " . (is_dir($folder) ? substr(sprintf("%o", fileperms($folder)), -4) : "-") . PHP_EOL;

$fileUji = $folder . ".uji_ttd_" . bin2hex(random_bytes(8));
$handle = @fopen($fileUji, "x");

if ($handle === false) {
    echo "Bisa membuat file langsung: TIDAK" . PHP_EOL;
} else {
    fclose($handle);
    echo "Bisa membuat file langsung: YA" . PHP_EOL;

    if (@unlink($fileUji)) {
        echo "File uji berhasil dihapus: YA" . PHP_EOL;
    } else {
        echo "File uji berhasil dihapus: TIDAK" . PHP_EOL;
    }
}

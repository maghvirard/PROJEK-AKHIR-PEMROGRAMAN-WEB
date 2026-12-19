<?php
$folder = __DIR__ . "/uploads/tanda_tangan/";

header("Content-Type: text/plain; charset=utf-8");

echo "PHP: " . PHP_VERSION . PHP_EOL;
echo "Folder: " . $folder . PHP_EOL;
echo "Folder ditemukan: " . (is_dir($folder) ? "YA" : "TIDAK") . PHP_EOL;
echo "Folder writable: " . (is_writable($folder) ? "YA" : "TIDAK") . PHP_EOL;
echo "Izin folder: " . (is_dir($folder) ? substr(sprintf("%o", fileperms($folder)), -4) : "-") . PHP_EOL;
echo "Folder induk writable: " . (is_writable(dirname($folder)) ? "YA" : "TIDAK") . PHP_EOL;

$uji = @tempnam($folder, "uji_ttd_");

if ($uji !== false) {
    echo "Bisa membuat file: YA" . PHP_EOL;
    @unlink($uji);
    echo "File uji dihapus: YA" . PHP_EOL;
} else {
    echo "Bisa membuat file: TIDAK" . PHP_EOL;
}

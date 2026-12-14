
<?php
require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../includes/csrf.php";
require_once __DIR__ . "/../config/database.php";

wajibRole("penyewa");
date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../penyewa/riwayat.php");
    exit;
}

if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? null)) {
    die("Permintaan tidak valid. Silakan kembali dan muat ulang halaman.");
}

$id_booking = (int)($_POST["id_booking"] ?? 0);
$id_user = (int)$_SESSION["id_user"];
$metode = $_POST["metode_pembayaran"] ?? "";
$kode_referensi = trim($_POST["kode_referensi"] ?? "");
$kodeBank = strtolower(trim($_POST["nama_bank_tujuan"] ?? ""));

if (
    $id_booking <= 0 ||
    !in_array($metode, ["tunai", "transfer", "qris"], true)
) {
    die("Data pembayaran tidak valid.");
}

if (strlen($kode_referensi) > 100) {
    die("Kode referensi maksimal 100 karakter.");
}

// Mengambil pengaturan pembayaran admin.
function ambilPengaturanPembayaran($conn, $nama, $default = "")
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT nilai_setting
         FROM rental_settings
         WHERE nama_setting = ?
         LIMIT 1"
    );

    if (!$stmt) {
        throw new Exception("Gagal membaca pengaturan pembayaran.");
    }

    mysqli_stmt_bind_param($stmt, "s", $nama);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $hasil["nilai_setting"] ?? $default;
}

// Daftar bank yang didukung.
$daftarBank = [
    "bca" => "BCA",
    "bri" => "BRI",
    "bni" => "BNI",
    "mandiri" => "Mandiri",
    "btn" => "BTN",
    "bsi" => "BSI"
];

$nama_bank_tujuan = null;

// Validasi metode pembayaran yang diaktifkan admin.
try {
    $pengaturanMetode = [
        "tunai" => ambilPengaturanPembayaran(
            $conn,
            "metode_pembayaran_tunai",
            "1"
        ),
        "transfer" => ambilPengaturanPembayaran(
            $conn,
            "metode_pembayaran_transfer",
            "1"
        ),
        "qris" => ambilPengaturanPembayaran(
            $conn,
            "metode_pembayaran_qris",
            "0"
        )
    ];

    if (($pengaturanMetode[$metode] ?? "0") !== "1") {
        throw new Exception(
            "Metode pembayaran ini sedang tidak tersedia. Silakan pilih metode lain."
        );
    }

    // Validasi bank tujuan transfer.
    if ($metode === "transfer") {
        if (!isset($daftarBank[$kodeBank])) {
            throw new Exception("Pilihan bank tujuan tidak valid.");
        }

        $bankAktif = ambilPengaturanPembayaran(
            $conn,
            "bank_" . $kodeBank . "_aktif",
            "0"
        );

        $nomorRekening = trim(
            ambilPengaturanPembayaran(
                $conn,
                "bank_" . $kodeBank . "_nomor_rekening"
            )
        );

        $namaPemilik = trim(
            ambilPengaturanPembayaran(
                $conn,
                "bank_" . $kodeBank . "_nama_pemilik"
            )
        );

        if (
            $bankAktif !== "1" ||
            $nomorRekening === "" ||
            $namaPemilik === ""
        ) {
            throw new Exception(
                "Rekening bank yang dipilih tidak aktif atau belum lengkap."
            );
        }

        $nama_bank_tujuan = $daftarBank[$kodeBank];
    }

    // Validasi gambar QRIS.
    if ($metode === "qris") {
        $namaQris = basename(
            ambilPengaturanPembayaran($conn, "gambar_qris")
        );

        $lokasiQris = __DIR__ . "/../uploads/qris/" . $namaQris;

        if ($namaQris === "" || !is_file($lokasiQris)) {
            throw new Exception(
                "Gambar QRIS belum tersedia. Hubungi administrator."
            );
        }
    }
} catch (Throwable $e) {
    die(
        "Pembayaran tidak dapat diproses: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8")
    );
}

$folder_upload = __DIR__ . "/../uploads/bukti_pembayaran/";
$nama_file = null;
$file_tersimpan = false;
$tujuan_file = "";

mysqli_begin_transaction($conn);

try {
    // 1. Periksa booking milik penyewa.
    $query = "
        SELECT id_booking, total_harga, total_deposit,
               status, batas_pembayaran
        FROM bookings
        WHERE id_booking = ? AND id_user = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception("Gagal memeriksa data pemesanan.");
    }

    mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
    mysqli_stmt_execute($stmt);

    $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$booking) {
        throw new Exception("Pemesanan tidak ditemukan.");
    }

    if ($booking["status"] !== "menunggu_pembayaran") {
        throw new Exception(
            "Pemesanan tidak sedang menunggu pembayaran."
        );
    }

    // 2. Periksa batas pembayaran.
    if (
        !empty($booking["batas_pembayaran"]) &&
        strtotime($booking["batas_pembayaran"]) < time()
    ) {
        throw new Exception("Batas waktu pembayaran sudah berakhir.");
    }

    // 3. Cegah pengajuan pembayaran ganda.
    $query = "
        SELECT id_payment
        FROM payments
        WHERE id_booking = ?
          AND status IN ('menunggu', 'berhasil')
        LIMIT 1
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception("Gagal memeriksa riwayat pembayaran.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);

    $paymentAda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($paymentAda) {
        throw new Exception(
            "Pembayaran untuk pemesanan ini sudah diajukan."
        );
    }

    // 4. Validasi dan simpan bukti transfer atau QRIS.
    if (in_array($metode, ["transfer", "qris"], true)) {
        if (
            !isset($_FILES["bukti_pembayaran"]) ||
            $_FILES["bukti_pembayaran"]["error"] !== UPLOAD_ERR_OK
        ) {
            throw new Exception("Bukti pembayaran wajib diunggah.");
        }

        $file = $_FILES["bukti_pembayaran"];

        if ($file["size"] > 2 * 1024 * 1024) {
            throw new Exception(
                "Ukuran bukti pembayaran maksimal 2 MB."
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file["tmp_name"]);

        $formatDiizinkan = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (!isset($formatDiizinkan[$mime])) {
            throw new Exception(
                "Format bukti harus JPG, PNG, atau WEBP."
            );
        }

        if (@getimagesize($file["tmp_name"]) === false) {
            throw new Exception(
                "File bukti bukan gambar yang valid."
            );
        }

        if (!is_dir($folder_upload)) {
            throw new Exception(
                "Folder penyimpanan bukti tidak ditemukan."
            );
        }

        $nama_file = "bukti_" . $id_booking . "_" .
            bin2hex(random_bytes(8)) . "." .
            $formatDiizinkan[$mime];

        $tujuan_file = $folder_upload . $nama_file;

        if (!move_uploaded_file($file["tmp_name"], $tujuan_file)) {
            throw new Exception(
                "Gagal menyimpan file bukti pembayaran."
            );
        }

        $file_tersimpan = true;
    }

    // 5. Hitung total tagihan.
    $jumlah_bayar = (float)$booking["total_harga"]
                  + (float)$booking["total_deposit"];

    // 6. Simpan pembayaran beserta bank tujuan.
    $query = "
        INSERT INTO payments (
            id_booking,
            metode_pembayaran,
            nama_bank_tujuan,
            kode_referensi,
            jumlah_bayar,
            status,
            bukti_pembayaran
        )
        VALUES (?, ?, ?, ?, ?, 'menunggu', ?)
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(
            "Gagal menyiapkan penyimpanan pembayaran."
        );
    }

    mysqli_stmt_bind_param(
        $stmt,
        "isssds",
        $id_booking,
        $metode,
        $nama_bank_tujuan,
        $kode_referensi,
        $jumlah_bayar,
        $nama_file
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header(
        "Location: ../penyewa/pembayaran.php?id_booking=" .
        $id_booking . "&status=terkirim"
    );
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    if (
        $file_tersimpan &&
        $tujuan_file !== "" &&
        is_file($tujuan_file)
    ) {
        unlink($tujuan_file);
    }

    die(
        "Pembayaran gagal dikirim: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8")
    );
}
?>

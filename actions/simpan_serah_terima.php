
<?php

require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/csrf.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

// Hanya menerima POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../karyawan/serah_terima.php");
    exit;
}

// Verifikasi CSRF
$token = $_POST["csrf_token"] ?? null;

if (!verifikasiTokenCSRF($token)) {
    die("Permintaan tidak valid. Silakan muat ulang halaman.");
}

// Ambil data
$id_booking = filter_input(INPUT_POST, "id_booking", FILTER_VALIDATE_INT);
$id_booking_item = filter_input(INPUT_POST, "id_booking_item", FILTER_VALIDATE_INT);
$id_user = (int) ($_SESSION["id_user"] ?? 0);

$verifikasi = isset($_POST["verifikasi_identitas"]) ? 1 : 0;
$catatan = trim($_POST["catatan"] ?? "");

if (
    !$id_booking ||
    !$id_booking_item ||
    !$id_user ||
    !$verifikasi ||
    $catatan === ""
) {
    die("Data serah terima belum lengkap.");
}

// Pastikan kedua file tanda tangan tersedia
if (
    !isset($_FILES["ttd_penyewa"]) ||
    !isset($_FILES["ttd_karyawan"])
) {
    die("Kedua tanda tangan wajib diunggah.");
}

// Cari karyawan aktif
$stmt = mysqli_prepare($conn, "
    SELECT id_employee
    FROM employees
    WHERE id_user = ?
      AND status_kerja = 'aktif'
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$data_karyawan = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$data_karyawan) {
    die("Data karyawan tidak ditemukan atau tidak aktif.");
}

$id_karyawan = (int) $data_karyawan["id_employee"];

// Validasi file tanda tangan
function validasiTandaTangan($file)
{
    if (
        !isset($file["error"], $file["tmp_name"], $file["size"]) ||
        $file["error"] !== UPLOAD_ERR_OK ||
        !is_uploaded_file($file["tmp_name"]) ||
        $file["size"] <= 0 ||
        $file["size"] > 2 * 1024 * 1024
    ) {
        return false;
    }

    $info = getimagesize($file["tmp_name"]);

    if (!$info) {
        return false;
    }

    $mime = $info["mime"] ?? "";

    if (!in_array($mime, ["image/png", "image/jpeg"], true)) {
        return false;
    }

    return $mime;
}

$mime_penyewa = validasiTandaTangan($_FILES["ttd_penyewa"]);
$mime_karyawan = validasiTandaTangan($_FILES["ttd_karyawan"]);

if (!$mime_penyewa || !$mime_karyawan) {
    die("Tanda tangan harus berupa PNG/JPG dan maksimal 2 MB.");
}

// Siapkan folder tanda tangan
$folder = dirname(__DIR__) . "/uploads/tanda_tangan/";

if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true) && !is_dir($folder)) {
        error_log("Gagal membuat folder tanda tangan: " . $folder);
        die("Folder tanda tangan gagal dibuat. Periksa izin hosting.");
    }
}

// Uji kemampuan membuat file langsung di folder tujuan
$file_uji = $folder . ".uji_ttd_" . bin2hex(random_bytes(8));

$handle_uji = @fopen($file_uji, "x");

if ($handle_uji === false) {
    error_log("Folder tanda tangan tidak dapat digunakan: " . $folder);
    die("Folder tanda tangan tidak dapat digunakan untuk menyimpan file.");
}

fclose($handle_uji);

if (!@unlink($file_uji)) {
    error_log("Gagal menghapus file pengujian tanda tangan: " . $file_uji);
    die("Gagal membersihkan file pengujian tanda tangan.");
}

// Buat nama file unik
$nama_penyewa = "penyewa_" . $id_booking_item . "_" .
    bin2hex(random_bytes(8)) .
    ($mime_penyewa === "image/png" ? ".png" : ".jpg");

$nama_karyawan = "karyawan_" . $id_booking_item . "_" .
    bin2hex(random_bytes(8)) .
    ($mime_karyawan === "image/png" ? ".png" : ".jpg");

$path_penyewa = $folder . $nama_penyewa;
$path_karyawan = $folder . $nama_karyawan;

$file_penyewa_tersimpan = false;
$file_karyawan_tersimpan = false;

try {

    mysqli_begin_transaction($conn);

    // Kunci booking dan periksa statusnya
    $stmt = mysqli_prepare($conn, "
        SELECT
            id_booking,
            id_user,
            status,
            total_harga,
            total_deposit
        FROM bookings
        WHERE id_booking = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);

    $booking = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$booking || $booking["status"] !== "dikonfirmasi") {
        throw new Exception(
            "Booking tidak valid atau belum dikonfirmasi."
        );
    }

    // Periksa pembayaran yang berhasil
    $stmt = mysqli_prepare($conn, "
        SELECT COALESCE(SUM(jumlah_bayar), 0) AS total_bayar
        FROM payments
        WHERE id_booking = ?
          AND status = 'berhasil'
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);

    $pembayaran = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    $total_bayar = (float) $pembayaran["total_bayar"];

    $total_tagihan = (float) $booking["total_harga"]
                   + (float) $booking["total_deposit"];

    if ($total_bayar < $total_tagihan) {
        throw new Exception("Pembayaran booking belum lunas.");
    }

    // Pastikan item merupakan bagian dari booking
    // dan kunci data sepeda
    $stmt = mysqli_prepare($conn, "
        SELECT
            bi.id_booking_item,
            bi.id_sepeda,
            bi.durasi_jam,
            s.status AS status_sepeda
        FROM booking_items bi
        JOIN bikes s ON bi.id_sepeda = s.id_sepeda
        WHERE bi.id_booking_item = ?
          AND bi.id_booking = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $id_booking_item,
        $id_booking
    );

    mysqli_stmt_execute($stmt);

    $item = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$item) {
        throw new Exception("Item booking tidak ditemukan.");
    }

    if ($item["status_sepeda"] !== "tersedia") {
        throw new Exception("Sepeda tidak tersedia untuk diserahkan.");
    }

    // Cegah serah terima ganda
    $stmt = mysqli_prepare($conn, "
        SELECT id_handover
        FROM rental_handovers
        WHERE id_booking_item = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $sudah_diserahkan =
        mysqli_stmt_get_result($stmt)->num_rows > 0;

    mysqli_stmt_close($stmt);

    if ($sudah_diserahkan) {
        throw new Exception("Sepeda sudah diserahkan sebelumnya.");
    }

    // Simpan tanda tangan penyewa
    if (!move_uploaded_file(
        $_FILES["ttd_penyewa"]["tmp_name"],
        $path_penyewa
    )) {
        throw new Exception("Gagal menyimpan tanda tangan penyewa.");
    }

    $file_penyewa_tersimpan = true;

    // Simpan tanda tangan karyawan
    if (!move_uploaded_file(
        $_FILES["ttd_karyawan"]["tmp_name"],
        $path_karyawan
    )) {
        throw new Exception("Gagal menyimpan tanda tangan karyawan.");
    }

    $file_karyawan_tersimpan = true;

    // Simpan tanda tangan ke database
    $stmt = mysqli_prepare($conn, "
        INSERT INTO digital_signatures (
            id_booking,
            id_user,
            jenis_penanda_tangan,
            file_tanda_tangan
        )
        VALUES (?, ?, ?, ?)
    ");

    $jenis = "penyewa";
    $id_penyewa = (int) $booking["id_user"];

    mysqli_stmt_bind_param(
        $stmt,
        "iiss",
        $id_booking,
        $id_penyewa,
        $jenis,
        $nama_penyewa
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan tanda tangan penyewa.");
    }

    $jenis = "karyawan";

    mysqli_stmt_bind_param(
        $stmt,
        "iiss",
        $id_booking,
        $id_user,
        $jenis,
        $nama_karyawan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan tanda tangan karyawan.");
    }

    mysqli_stmt_close($stmt);

    // Simpan data serah terima
    $stmt = mysqli_prepare($conn, "
        INSERT INTO rental_handovers (
            id_booking_item,
            id_karyawan,
            waktu_penyerahan,
            verifikasi_identitas,
            catatan
        )
        VALUES (?, ?, NOW(), ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iiis",
        $id_booking_item,
        $id_karyawan,
        $verifikasi,
        $catatan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan serah terima.");
    }

    mysqli_stmt_close($stmt);

    // Catat waktu sewa aktual
    $stmt = mysqli_prepare($conn, "
        UPDATE booking_items
        SET
            waktu_mulai_aktual = NOW(),
            waktu_selesai_aktual =
                DATE_ADD(NOW(), INTERVAL durasi_jam HOUR)
        WHERE id_booking_item = ?
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui waktu sewa.");
    }

    mysqli_stmt_close($stmt);

    // Ubah status sepeda menjadi disewa
    $stmt = mysqli_prepare($conn, "
        UPDATE bikes
        SET status = 'disewa'
        WHERE id_sepeda = ?
          AND status = 'tersedia'
    ");

    mysqli_stmt_bind_param($stmt, "i", $item["id_sepeda"]);

    if (
        !mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1
    ) {
        throw new Exception("Gagal memperbarui status sepeda.");
    }

    mysqli_stmt_close($stmt);

    // Periksa apakah seluruh sepeda sudah diserahkan
    $stmt = mysqli_prepare($conn, "
        SELECT
            COUNT(*) AS total_item,
            (
                SELECT COUNT(*)
                FROM rental_handovers rh
                JOIN booking_items bi2
                    ON rh.id_booking_item = bi2.id_booking_item
                WHERE bi2.id_booking = ?
            ) AS total_diserahkan
        FROM booking_items
        WHERE id_booking = ?
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $id_booking,
        $id_booking
    );

    mysqli_stmt_execute($stmt);

    $hasil = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    // Booking berlangsung jika seluruh sepeda sudah diserahkan
    if (
        (int) $hasil["total_item"] > 0 &&
        (int) $hasil["total_item"] ===
        (int) $hasil["total_diserahkan"]
    ) {

        $stmt = mysqli_prepare($conn, "
            UPDATE bookings
            SET status = 'berlangsung'
            WHERE id_booking = ?
              AND status = 'dikonfirmasi'
        ");

        mysqli_stmt_bind_param($stmt, "i", $id_booking);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Gagal memperbarui status booking.");
        }

        mysqli_stmt_close($stmt);
    }

    // Catat aktivitas karyawan
    $aktivitas = "Serah terima sepeda";

    $detail = "Booking ID " . $id_booking .
        ", item booking ID " . $id_booking_item;

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (
            id_user,
            aktivitas,
            detail
        )
        VALUES (?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($stmt);

    // Simpan seluruh perubahan
    mysqli_commit($conn);

    header(
        "Location: ../karyawan/serah_terima.php?status=berhasil"
    );

    exit;

} catch (Throwable $e) {

    mysqli_rollback($conn);

    // Hapus file tanda tangan jika transaksi gagal
    if ($file_penyewa_tersimpan && file_exists($path_penyewa)) {
        @unlink($path_penyewa);
    }

    if ($file_karyawan_tersimpan && file_exists($path_karyawan)) {
        @unlink($path_karyawan);
    }

    error_log("Serah terima gagal: " . $e->getMessage());

    die(
        "Serah terima gagal: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8")
    );
}

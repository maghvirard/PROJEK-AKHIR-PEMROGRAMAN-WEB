
<?php
session_start();

require_once __DIR__ . '/../config/database.php';

function kembaliDenganError($pesan) {
    $_SESSION['booking_error'] = $pesan;

    $idSepeda = (int)($_POST['id_sepeda'] ?? 0);

    header("Location: pesan.php?id_sepeda=" . $idSepeda);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../sepeda.html");
    exit;
}

$idSepeda = filter_input(INPUT_POST, 'id_sepeda', FILTER_VALIDATE_INT);
$idUser = (int)($_SESSION["id_user"] ?? 0);

if ($idUser <= 0) {
    kembaliDenganError("Silakan login sebagai penyewa sebelum melakukan pemesanan.");
}

$stmtProfil = mysqli_prepare($conn, "SELECT nama, no_hp, email FROM users WHERE id_user = ? AND role = 'penyewa' AND status = 'aktif' LIMIT 1");

if (!$stmtProfil) {
    kembaliDenganError("Data profil tidak dapat diperiksa.");
}

mysqli_stmt_bind_param($stmtProfil, "i", $idUser);
mysqli_stmt_execute($stmtProfil);
$profil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtProfil));
mysqli_stmt_close($stmtProfil);

if (!$profil) {
    kembaliDenganError("Profil penyewa tidak ditemukan atau akun tidak aktif.");
}

$nama = trim($profil["nama"] ?? "");
$noHp = trim($profil["no_hp"] ?? "");
$email = trim($profil["email"] ?? "");
$tanggal = trim($_POST['tanggal'] ?? '');
$jam = trim($_POST['jam'] ?? '');
$durasi = filter_input(INPUT_POST, 'durasi', FILTER_VALIDATE_INT);
$jenisPengambilan = trim($_POST['jenis_pengambilan'] ?? '');
$lokasi = trim($_POST['lokasi'] ?? '');
$catatan = trim($_POST['catatan'] ?? '');

if (
    !$idSepeda ||
    $nama === '' ||
    $noHp === '' ||
    $email === '' ||
    $tanggal === '' ||
    $jam === '' ||
    !$durasi ||
    !in_array($jenisPengambilan, ['sekarang', 'nanti'], true)
) {
    kembaliDenganError("Mohon lengkapi seluruh data pemesanan.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    kembaliDenganError("Format email tidak valid.");
}

if (!preg_match('/^[0-9+\-\s]{8,20}$/', $noHp)) {
    kembaliDenganError("Nomor HP tidak valid.");
}

if (!in_array($durasi, [1, 2, 3, 4, 5, 6, 8], true)) {
    kembaliDenganError("Durasi penyewaan tidak valid.");
}

$waktuMulai = DateTime::createFromFormat(
    'Y-m-d H:i',
    $tanggal . ' ' . $jam
);

if (
    !$waktuMulai ||
    $waktuMulai->format('Y-m-d H:i') !== $tanggal . ' ' . $jam
) {
    kembaliDenganError("Tanggal atau jam penyewaan tidak valid.");
}

if ($waktuMulai < new DateTime()) {
    kembaliDenganError("Waktu penyewaan tidak boleh sudah berlalu.");
}

$waktuSelesai = clone $waktuMulai;
$waktuSelesai->modify("+{$durasi} hours");

$waktuMulaiSql = $waktuMulai->format('Y-m-d H:i:s');
$waktuSelesaiSql = $waktuSelesai->format('Y-m-d H:i:s');

$sqlSepeda = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        b.status,
        b.kondisi,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit
    FROM bikes b
    JOIN bike_categories bc ON b.id_kategori = bc.id_kategori
    JOIN category_rates cr ON b.id_kategori = cr.id_kategori
    WHERE b.id_sepeda = ?
      AND b.kondisi = 'baik'
      AND b.status = 'tersedia'
      AND cr.status = 'aktif'
    LIMIT 1
";

$stmtSepeda = mysqli_prepare($conn, $sqlSepeda);

if (!$stmtSepeda) {
    error_log(mysqli_error($conn));
    kembaliDenganError("Gagal memeriksa ketersediaan sepeda.");
}

mysqli_stmt_bind_param($stmtSepeda, "i", $idSepeda);
mysqli_stmt_execute($stmtSepeda);

$resultSepeda = mysqli_stmt_get_result($stmtSepeda);
$sepeda = mysqli_fetch_assoc($resultSepeda);

mysqli_stmt_close($stmtSepeda);

if (!$sepeda) {
    kembaliDenganError("Sepeda tidak tersedia atau tarif belum aktif.");
}

$hargaPerJam = (float)$sepeda['harga_per_jam'];
$totalHarga = $hargaPerJam * $durasi;
$totalDeposit = (float)$sepeda['jumlah_deposit'];
$totalPembayaran = $totalHarga + $totalDeposit;

$kodeBooking = 'SVR-' . date('Ymd') . '-' .
    strtoupper(bin2hex(random_bytes(3)));


mysqli_begin_transaction($conn);

try {
    $sqlBooking = "
        INSERT INTO bookings (
            kode_booking,
            id_user,
            nama_penyewa,
            no_hp_penyewa,
            waktu_mulai,
            waktu_selesai,
            jenis_pengambilan,
            total_harga,
            total_deposit
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmtBooking = mysqli_prepare($conn, $sqlBooking);

    if (!$stmtBooking) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmtBooking,
        "sisssssdd",
        $kodeBooking,
        $idUser,
        $nama,
        $noHp,
        $waktuMulaiSql,
        $waktuSelesaiSql,
        $jenisPengambilan,
        $totalHarga,
        $totalDeposit
    );

    if (!mysqli_stmt_execute($stmtBooking)) {
        throw new Exception(mysqli_stmt_error($stmtBooking));
    }

    $idBooking = mysqli_insert_id($conn);
    mysqli_stmt_close($stmtBooking);

    $sqlItem = "
        INSERT INTO booking_items (
            id_booking,
            id_sepeda,
            durasi_jam,
            harga_sewa,
            subtotal,
            deposit
        ) VALUES (?, ?, ?, ?, ?, ?)
    ";

    $stmtItem = mysqli_prepare($conn, $sqlItem);

    if (!$stmtItem) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmtItem,
        "iiiddd",
        $idBooking,
        $idSepeda,
        $durasi,
        $hargaPerJam,
        $totalHarga,
        $totalDeposit
    );

    if (!mysqli_stmt_execute($stmtItem)) {
        throw new Exception(mysqli_stmt_error($stmtItem));
    }

    mysqli_stmt_close($stmtItem);

    mysqli_commit($conn);

    $_SESSION['pemesanan'] = [
        'id_booking' => $idBooking,
        'kode_booking' => $kodeBooking,
        'nama' => $nama,
        'no_hp' => $noHp,
        'email' => $email,
        'nama_sepeda' => $sepeda['nama_sepeda'],
        'kode_sepeda' => $sepeda['kode_sepeda'],
        'merek' => $sepeda['merek'],
        'kategori' => $sepeda['nama_kategori'],
        'tanggal' => $tanggal,
        'jam' => $jam,
        'durasi' => $durasi,
        'waktu_selesai' => $waktuSelesai->format('H:i'),
        'jenis_pengambilan' => $jenisPengambilan,
        'lokasi' => $lokasi,
        'catatan' => $catatan,
        'harga_per_jam' => $hargaPerJam,
        'total_harga' => $totalHarga,
        'total_deposit' => $totalDeposit,
        'total_pembayaran' => $totalPembayaran,
        'status' => 'menunggu_pembayaran'
    ];

    header("Location: konfirmasi.php");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    error_log("Kesalahan pemesanan SaVi Ride: " . $e->getMessage());

    kembaliDenganError(
        "Pemesanan gagal disimpan. Silakan periksa data dan coba kembali."
    );
}

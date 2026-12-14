
<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("penyewa");

$id_booking = (int)($_GET["id_booking"] ?? 0);
$id_user = (int)$_SESSION["id_user"];

if ($id_booking <= 0) {
    die("ID pemesanan tidak valid.");
}

// Helper keamanan output.
function ePembayaran($nilai)
{
    return htmlspecialchars((string)$nilai, ENT_QUOTES, "UTF-8");
}

// Helper membaca pengaturan admin.
function ambilSettingPembayaran($conn, $nama, $default = "")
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

function rupiahPembayaran($angka)
{
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

// Ambil data booking milik penyewa.
$query = "
    SELECT id_booking, kode_booking, total_harga,
           total_deposit, status
    FROM bookings
    WHERE id_booking = ? AND id_user = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
mysqli_stmt_execute($stmt);

$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$booking) {
    die("Pemesanan tidak ditemukan.");
}

// Periksa pembayaran berhasil.
$query = "
    SELECT id_payment
    FROM payments
    WHERE id_booking = ?
      AND status = 'berhasil'
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);

$sudah_dibayar = mysqli_num_rows(
    mysqli_stmt_get_result($stmt)
) > 0;

mysqli_stmt_close($stmt);

// Ambil pembayaran yang masih menunggu.
$query = "
    SELECT id_payment, metode_pembayaran,
           nama_bank_tujuan, kode_referensi,
           jumlah_bayar, status, bukti_pembayaran
    FROM payments
    WHERE id_booking = ?
      AND status = 'menunggu'
    ORDER BY id_payment DESC
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);

$pembayaran_menunggu = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

$total_tagihan = (float)$booking["total_harga"]
               + (float)$booking["total_deposit"];

// Daftar metode pembayaran.
$metodeAktif = [
    "tunai" => false,
    "transfer" => false,
    "qris" => false
];

// Daftar rekening bank.
$daftarBank = [
    "bca" => "BCA",
    "bri" => "BRI",
    "bni" => "BNI",
    "mandiri" => "Mandiri",
    "btn" => "BTN",
    "bsi" => "BSI"
];

$bankAktif = [];
$gambarQris = "";

try {
    foreach ($metodeAktif as $metode => $status) {
        $metodeAktif[$metode] =
            ambilSettingPembayaran(
                $conn,
                "metode_pembayaran_" . $metode,
                $metode === "qris" ? "0" : "1"
            ) === "1";
    }

    // Baca rekening yang aktif dan lengkap.
    foreach ($daftarBank as $kode => $nama) {
        $aktif = ambilSettingPembayaran(
            $conn,
            "bank_" . $kode . "_aktif",
            "0"
        );

        $nomor = trim(
            ambilSettingPembayaran(
                $conn,
                "bank_" . $kode . "_nomor_rekening"
            )
        );

        $pemilik = trim(
            ambilSettingPembayaran(
                $conn,
                "bank_" . $kode . "_nama_pemilik"
            )
        );

        if ($aktif === "1" && $nomor !== "" && $pemilik !== "") {
            $bankAktif[$kode] = [
                "nama" => $nama,
                "nomor" => $nomor,
                "pemilik" => $pemilik
            ];
        }
    }

    // Transfer hanya tersedia jika ada rekening aktif.
    if (empty($bankAktif)) {
        $metodeAktif["transfer"] = false;
    }

    // QRIS hanya tersedia jika gambar benar-benar ada.
    if ($metodeAktif["qris"]) {
        $namaFileQris = basename(
            ambilSettingPembayaran($conn, "gambar_qris")
        );

        $lokasiQris = __DIR__ . "/../uploads/qris/" . $namaFileQris;

        if ($namaFileQris !== "" && is_file($lokasiQris)) {
            $gambarQris = "../uploads/qris/" . rawurlencode($namaFileQris);
        } else {
            $metodeAktif["qris"] = false;
        }
    }

} catch (Throwable $e) {
    die(
        "Pengaturan pembayaran tidak dapat dibaca: " .
        ePembayaran($e->getMessage())
    );
}

$adaMetodeAktif = in_array(true, $metodeAktif, true);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pembayaran - SaVi Ride</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 45px 18px;
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg,#eaf4ff,#fff0f6,#f5f1ff);
    color: #34445d;
    min-height: 100vh;
}

.container {
    max-width: 680px;
    margin: auto;
    padding: 38px;
    background: #fff;
    border-radius: 25px;
    box-shadow: 0 12px 40px rgba(116,139,190,.13);
    border: 1px solid #f2eaf4;
    position: relative;
    overflow: hidden;
}

.container::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 8px;
    background: linear-gradient(90deg,#91c8ff,#f5a9c9,#b8a5f5);
}

.back {
    display: inline-block;
    margin-bottom: 22px;
    color: #356da9;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
}

.back:hover {
    color: #d66f9a;
}

h1 {
    margin: 0;
    color: #356da9;
    font-size: 27px;
    font-weight: 800;
}

.subtitle {
    margin-top: 7px;
    color: #687b96;
    font-size: 13px;
    font-weight: 500;
}

h3 {
    margin-top: 30px;
    margin-bottom: 13px;
    color: #356da9;
    font-size: 16px;
    font-weight: 800;
}

.detail {
    padding: 20px;
    background: linear-gradient(135deg,#f0f7ff,#fff4f8);
    border: 1px solid #e9eaf8;
    border-radius: 17px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 12px 0;
    border-bottom: 1px dashed #e1dfea;
    font-size: 13px;
}

.detail-row span {
    color: #526783;
    font-weight: 700;
}

.detail-row strong {
    color: #3f5f87;
    font-weight: 800;
    text-align: right;
    overflow-wrap: anywhere;
}

.detail-row:last-child {
    border-bottom: none;
}

.detail-row.total {
    margin-top: 8px;
    padding: 16px;
    background: #ffeaf2;
    border-radius: 12px;
    border: none;
}

.detail-row.total span,
.detail-row.total strong {
    color: #bd4f80;
    font-size: 16px;
    font-weight: 800;
}

.status {
    padding: 16px 18px;
    background: #eef6ff;
    border-left: 4px solid #91bff0;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.9;
    color: #365b85;
    font-weight: 700;
}

.status.success {
    background: #fff0f6;
    border-left-color: #ed9cbe;
    color: #a94370;
}

label {
    display: block;
    margin: 17px 0 8px;
    font-size: 13px;
    font-weight: 700;
    color: #3f648e;
}

input,
select {
    width: 100%;
    padding: 13px 15px;
    border: 1.5px solid #dce7f5;
    border-radius: 12px;
    background: #fafdff;
    color: #405c7d;
    font-family: 'Poppins', sans-serif;
    font-size: 13px;
    font-weight: 600;
    outline: none;
    transition: .3s;
}

input:focus,
select:focus {
    border-color: #e9a5c3;
    background: #fffafd;
    box-shadow: 0 0 0 4px rgba(245,169,201,.13);
}

input[type="file"] {
    background: #fff5f9;
    border-color: #f3d5e3;
    cursor: pointer;
}

.panel-info {
    display: none;
    margin-top: 17px;
    padding: 18px;
    background: linear-gradient(135deg,#f0f7ff,#fff4f8);
    border: 1px solid #e5e8f5;
    border-radius: 15px;
}

.panel-info h4 {
    margin: 0 0 12px;
    color: #356da9;
    font-size: 14px;
}

.rekening-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 9px 0;
    border-bottom: 1px dashed #dce1ed;
    font-size: 12px;
}

.rekening-row:last-child {
    border-bottom: none;
}

.rekening-row span {
    color: #61748d;
    font-weight: 600;
}

.rekening-row strong {
    color: #356da9;
    text-align: right;
    overflow-wrap: anywhere;
}

.qris-image {
    display: block;
    width: 100%;
    max-width: 270px;
    margin: 12px auto;
    padding: 10px;
    background: #fff;
    border: 1px solid #e5e8f5;
    border-radius: 14px;
}

.upload-group {
    display: none;
    margin-top: 17px;
    padding: 17px;
    background: #fff5f9;
    border: 1px dashed #edb1ca;
    border-radius: 14px;
}

.upload-group small {
    display: block;
    margin-top: 9px;
    color: #8b7181;
    font-size: 11px;
    line-height: 1.7;
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 15px;
    border: none;
    border-radius: 13px;
    background: linear-gradient(100deg,#83b9ee,#e99fbe);
    color: #fff;
    font-family: 'Poppins', sans-serif;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(197,151,190,.22);
    transition: .3s;
}

button:hover {
    transform: translateY(-2px);
    box-shadow: 0 9px 20px rgba(197,151,190,.3);
}

button:disabled {
    opacity: .6;
    cursor: not-allowed;
    transform: none;
}

.info {
    margin-top: 20px;
    padding: 16px;
    background: #fff2f7;
    border: 1px solid #f8dce8;
    border-radius: 13px;
    color: #965875;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.8;
}

.footer {
    margin-top: 28px;
    text-align: center;
    color: #526783;
    font-size: 11px;
    font-weight: 700;
}

@media(max-width:600px) {
    body {
        padding: 22px 12px;
    }

    .container {
        padding: 27px 20px;
        border-radius: 20px;
    }

    h1 {
        font-size: 22px;
    }

    .detail-row {
        font-size: 12px;
    }

    .detail-row.total span,
    .detail-row.total strong {
        font-size: 14px;
    }
}
</style>
</head>

<body>

<div class="container">

    <a class="back" href="riwayat.php">
        &larr; Kembali ke Riwayat
    </a>

    <h1>Pembayaran Penyewaan</h1>
    <p class="subtitle">
        Selesaikan pembayaran sewa sepeda SaVi Ride.
    </p>

    <?php if (isset($_GET["status"]) && $_GET["status"] === "terkirim"): ?>
        <div class="status success">
            Pengajuan pembayaran berhasil dikirim.
            Silakan menunggu verifikasi admin.
        </div>
    <?php endif; ?>

    <h3>Rincian Tagihan</h3>

    <div class="detail">
        <div class="detail-row">
            <span>Kode Booking</span>
            <strong><?= ePembayaran($booking["kode_booking"]); ?></strong>
        </div>

        <div class="detail-row">
            <span>Biaya Sewa</span>
            <strong><?= rupiahPembayaran($booking["total_harga"]); ?></strong>
        </div>

        <div class="detail-row">
            <span>Deposit</span>
            <strong><?= rupiahPembayaran($booking["total_deposit"]); ?></strong>
        </div>

        <div class="detail-row total">
            <span>Total Tagihan</span>
            <strong><?= rupiahPembayaran($total_tagihan); ?></strong>
        </div>
    </div>

    <h3>Status Booking</h3>

    <p class="status">
        <?= ePembayaran($booking["status"]); ?>
    </p>

    <?php if ($sudah_dibayar): ?>

        <div class="status success">
            Pembayaran untuk pemesanan ini sudah berhasil.
            E-Ticket dapat dilihat melalui detail pemesanan.
        </div>

    <?php elseif ($pembayaran_menunggu): ?>

        <div class="status">
            Pengajuan pembayaran sudah dikirim dan sedang menunggu verifikasi admin.
            <br>
            Metode:
            <?= ePembayaran(ucfirst($pembayaran_menunggu["metode_pembayaran"])); ?>

            <?php if (!empty($pembayaran_menunggu["nama_bank_tujuan"])): ?>
                <br>
                Bank Tujuan:
                <?= ePembayaran($pembayaran_menunggu["nama_bank_tujuan"]); ?>
            <?php endif; ?>

            <br>
            Jumlah:
            <?= rupiahPembayaran($pembayaran_menunggu["jumlah_bayar"]); ?>
        </div>

    <?php elseif ($booking["status"] !== "menunggu_pembayaran"): ?>

        <div class="status">
            Pemesanan ini tidak sedang menunggu pembayaran.
        </div>

    <?php else: ?>

        <h3>Pilih Metode Pembayaran</h3>

        <?php if (!$adaMetodeAktif): ?>

            <div class="status">
                Saat ini belum ada metode pembayaran yang tersedia.
                Silakan hubungi administrator SaVi Ride.
            </div>

        <?php else: ?>

            <form
                action="../actions/kirim_pembayaran.php"
                method="POST"
                enctype="multipart/form-data"
                id="formPembayaran"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= ePembayaran(buatTokenCSRF()); ?>"
                >

                <input
                    type="hidden"
                    name="id_booking"
                    value="<?= (int)$booking["id_booking"]; ?>"
                >

                <label for="metode_pembayaran">
                    Metode Pembayaran
                </label>

                <select
                    name="metode_pembayaran"
                    id="metode_pembayaran"
                    required
                >
                    <option value="">-- Pilih Metode --</option>

                    <?php if ($metodeAktif["tunai"]): ?>
                        <option value="tunai">Tunai</option>
                    <?php endif; ?>

                    <?php if ($metodeAktif["transfer"]): ?>
                        <option value="transfer">Transfer Bank</option>
                    <?php endif; ?>

                    <?php if ($metodeAktif["qris"]): ?>
                        <option value="qris">QRIS</option>
                    <?php endif; ?>
                </select>

                <?php if ($metodeAktif["transfer"]): ?>

                    <div class="panel-info" id="panelBank">

                        <label for="nama_bank_tujuan">
                            Pilih Bank Tujuan
                        </label>

                        <select
                            name="nama_bank_tujuan"
                            id="nama_bank_tujuan"
                        >
                            <option value="">-- Pilih Bank --</option>

                            <?php foreach ($bankAktif as $kode => $bank): ?>
                                <option
                                    value="<?= ePembayaran($kode); ?>"
                                    data-nomor="<?= ePembayaran($bank["nomor"]); ?>"
                                    data-pemilik="<?= ePembayaran($bank["pemilik"]); ?>"
                                    data-nama="<?= ePembayaran($bank["nama"]); ?>"
                                >
                                    <?= ePembayaran($bank["nama"]); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <div id="detailRekening" style="display:none;margin-top:15px;">
                            <h4>Informasi Rekening Tujuan</h4>

                            <div class="rekening-row">
                                <span>Bank</span>
                                <strong id="infoNamaBank">-</strong>
                            </div>

                            <div class="rekening-row">
                                <span>Nomor Rekening</span>
                                <strong id="infoNomorRekening">-</strong>
                            </div>

                            <div class="rekening-row">
                                <span>Nama Pemilik</span>
                                <strong id="infoNamaPemilik">-</strong>
                            </div>
                        </div>

                    </div>

                <?php endif; ?>

                <?php if ($metodeAktif["qris"]): ?>

                    <div class="panel-info" id="panelQris">
                        <h4>Pembayaran Melalui QRIS</h4>

                        <p style="font-size:12px;color:#61748d;line-height:1.8;">
                            Silakan gunakan gambar QRIS berikut untuk melakukan pembayaran.
                        </p>

                        <img
                            src="<?= ePembayaran($gambarQris); ?>"
                            alt="Kode QRIS SaVi Ride"
                            class="qris-image"
                        >

                        <p style="font-size:11px;color:#8b7181;text-align:center;">
                            Pastikan pembayaran sesuai total tagihan.
                        </p>
                    </div>

                <?php endif; ?>

                <div class="upload-group" id="uploadGroup">

                    <label for="bukti_pembayaran">
                        Unggah Bukti Pembayaran
                    </label>

                    <input
                        type="file"
                        name="bukti_pembayaran"
                        id="bukti_pembayaran"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <small>
                        Format JPG, JPEG, PNG, atau WEBP.
                        Ukuran maksimal 2 MB.
                    </small>

                </div>

                <label for="kode_referensi">
                    Kode Referensi (jika ada)
                </label>

                <input
                    type="text"
                    name="kode_referensi"
                    id="kode_referensi"
                    maxlength="100"
                    placeholder="Masukkan kode referensi jika tersedia"
                >

                <button type="submit">
                    Kirim Data Pembayaran
                </button>

            </form>

            <div class="info">
                Pembayaran transfer dan QRIS wajib menyertakan bukti pembayaran.
                Pembayaran tunai tidak memerlukan unggahan bukti.
                Semua pengajuan akan menunggu verifikasi admin sebelum E-Ticket tersedia.
            </div>

        <?php endif; ?>

    <?php endif; ?>

    <div class="footer">
        SaVi Ride - Padang Bike Rental
    </div>

</div>

<script>
const metodePembayaran = document.getElementById("metode_pembayaran");
const panelBank = document.getElementById("panelBank");
const panelQris = document.getElementById("panelQris");
const pilihanBank = document.getElementById("nama_bank_tujuan");
const detailRekening = document.getElementById("detailRekening");

const infoNamaBank = document.getElementById("infoNamaBank");
const infoNomorRekening = document.getElementById("infoNomorRekening");
const infoNamaPemilik = document.getElementById("infoNamaPemilik");

const uploadGroup = document.getElementById("uploadGroup");
const buktiPembayaran = document.getElementById("bukti_pembayaran");

function perbaruiMetodePembayaran() {
    if (!metodePembayaran) return;

    const metode = metodePembayaran.value;
    const perluBukti = ["transfer", "qris"].includes(metode);

    if (panelBank) {
        panelBank.style.display =
            metode === "transfer" ? "block" : "none";
    }

    if (panelQris) {
        panelQris.style.display =
            metode === "qris" ? "block" : "none";
    }

    if (uploadGroup) {
        uploadGroup.style.display =
            perluBukti ? "block" : "none";
    }

    if (buktiPembayaran) {
        buktiPembayaran.required = perluBukti;

        if (!perluBukti) {
            buktiPembayaran.value = "";
        }
    }

    if (pilihanBank) {
        pilihanBank.required = metode === "transfer";

        if (metode !== "transfer") {
            pilihanBank.value = "";
            perbaruiDetailRekening();
        }
    }
}

function perbaruiDetailRekening() {
    if (!pilihanBank || !detailRekening) return;

    const opsi = pilihanBank.options[pilihanBank.selectedIndex];

    if (!opsi || !opsi.value) {
        detailRekening.style.display = "none";
        return;
    }

    infoNamaBank.textContent = opsi.dataset.nama || "-";
    infoNomorRekening.textContent = opsi.dataset.nomor || "-";
    infoNamaPemilik.textContent = opsi.dataset.pemilik || "-";

    detailRekening.style.display = "block";
}

if (metodePembayaran) {
    metodePembayaran.addEventListener(
        "change",
        perbaruiMetodePembayaran
    );

    perbaruiMetodePembayaran();
}

if (pilihanBank) {
    pilihanBank.addEventListener(
        "change",
        perbaruiDetailRekening
    );
}
</script>

</body>
</html>

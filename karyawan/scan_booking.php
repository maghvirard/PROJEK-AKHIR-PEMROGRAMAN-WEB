<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("karyawan");

$pesanError = "";
$booking = null;

$id_user = (int)($_SESSION["id_user"] ?? 0);

$stmtKaryawan = mysqli_prepare($conn, "
    SELECT id_employee
    FROM employees
    WHERE id_user = ?
      AND status_kerja = 'aktif'
    LIMIT 1
");

mysqli_stmt_bind_param($stmtKaryawan, "i", $id_user);
mysqli_stmt_execute($stmtKaryawan);
$hasilKaryawan = mysqli_stmt_get_result($stmtKaryawan);
$karyawanAktif = mysqli_fetch_assoc($hasilKaryawan);

if (!$karyawanAktif) {
    die("Akun ini tidak memiliki data karyawan aktif.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    $kodeMentah = trim((string)($_POST["kode_booking"] ?? ""));
    $kodeBooking = "";

    if ($kodeMentah !== "") {
        // Format QR dari halaman konfirmasi.php (JSON)
        $dataQR = json_decode($kodeMentah, true);

        if (is_array($dataQR) && !empty($dataQR["kode_booking"])) {
            $kodeBooking = strtoupper(trim((string)$dataQR["kode_booking"]));
        }

        // Format QR langsung atau format "SaVi Ride | Booking: KODE"
        if ($kodeBooking === "" && preg_match('/SVR-\d{14}-[A-F0-9]{6}/i', $kodeMentah, $cocok)) {
            $kodeBooking = strtoupper($cocok[0]);
        }
    }

    if (!verifikasiTokenCSRF($token)) {
        $pesanError = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } elseif ($kodeBooking === "") {
        $pesanError = "Masukkan atau pindai kode booking terlebih dahulu.";
    } else {
        $query = "
            SELECT
                b.id_booking,
                b.kode_booking,
                b.nama_penyewa,
                b.no_hp_penyewa,
                b.waktu_mulai,
                b.waktu_selesai,
                b.total_harga,
                b.total_deposit,
                b.status,

                (
                    SELECT COALESCE(SUM(p.jumlah_bayar), 0)
                    FROM payments p
                    WHERE p.id_booking = b.id_booking
                      AND p.status = 'berhasil'
                ) AS total_pembayaran,

                (
                    SELECT COUNT(*)
                    FROM booking_items bi
                    WHERE bi.id_booking = b.id_booking
                ) AS total_item,

                (
                    SELECT COUNT(*)
                    FROM booking_items bi
                    LEFT JOIN rental_handovers rh
                        ON rh.id_booking_item = bi.id_booking_item
                    WHERE bi.id_booking = b.id_booking
                      AND rh.id_handover IS NULL
                ) AS item_belum_diserahkan,

                (
                    SELECT GROUP_CONCAT(
                        CONCAT(bs.nama_sepeda, ' (', bi.durasi_jam, ' jam)')
                        SEPARATOR ', '
                    )
                    FROM booking_items bi
                    INNER JOIN bikes bs
                        ON bs.id_sepeda = bi.id_sepeda
                    WHERE bi.id_booking = b.id_booking
                ) AS daftar_sepeda

            FROM bookings b
            WHERE b.kode_booking = ?
            LIMIT 1
        ";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $kodeBooking);
        mysqli_stmt_execute($stmt);

        $hasil = mysqli_stmt_get_result($stmt);
        $data = mysqli_fetch_assoc($hasil);

        if (!$data) {
            $pesanError = "Kode booking tidak ditemukan.";
        } elseif ($data["status"] !== "dikonfirmasi") {
            $pesanError = "Booking belum dikonfirmasi admin atau sudah tidak dapat diproses.";
        } elseif (
            (float)$data["total_pembayaran"] <
            ((float)$data["total_harga"] + (float)$data["total_deposit"])
        ) {
            $pesanError = "Pembayaran booking belum lunas atau belum diverifikasi admin.";
        } elseif ((int)$data["total_item"] <= 0) {
            $pesanError = "Booking ini tidak memiliki data sepeda.";
        } elseif ((int)$data["item_belum_diserahkan"] <= 0) {
            $pesanError = "Semua sepeda pada booking ini sudah diserahkan.";
        } else {
            $booking = $data;
        }
    }
}

$csrfToken = buatTokenCSRF();

function e($nilai) {
    return htmlspecialchars((string)$nilai, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Booking | SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f8ff;
            color: #26364a;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* SIDEBAR */
        .sidebar {
            width: 280px;
            min-width: 280px;
            min-height: 100vh;
            padding: 30px 25px;
            background: linear-gradient(180deg, #245da9 0%, #3979cf 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 8px 12px 30px;
            border-bottom: 1px solid rgba(255,255,255,.18);
        }

        .brand-icon {
            width: 60px;
            height: 60px;
            border-radius: 17px;
            background: #ef8eb8;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
            font-weight: 800;
            color: #fff;
            flex-shrink: 0;
        }

        .brand-name {
            font-size: 21px;
            font-weight: 800;
            line-height: 1.3;
        }

        .brand-subtitle {
            margin-top: 4px;
            font-size: 10px;
            letter-spacing: 2px;
            opacity: .8;
            white-space: nowrap;
        }

        .menu-label {
            margin: 38px 12px 15px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            color: rgba(255,255,255,.68);
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 17px 15px;
            color: rgba(255,255,255,.88);
            text-decoration: none;
            border-radius: 15px;
            font-size: 13px;
            font-weight: 600;
            transition: .2s ease;
        }

        .menu a:hover,
        .menu a.active {
            background: rgba(255,255,255,.19);
            color: #fff;
        }

        .menu a.active {
            font-weight: 700;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.08);
        }

        .menu-icon {
            width: 23px;
            text-align: center;
            font-size: 17px;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding: 20px 12px 0;
            border-top: 1px solid rgba(255,255,255,.18);
            color: rgba(255,255,255,.72);
            font-size: 11px;
            line-height: 1.8;
        }

        /* KONTEN UTAMA */
        .main-content {
            margin-left: 255px;
            flex: 1;
            min-width: 0;
            padding: 38px 42px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        .page-title {
            font-size: 25px;
            font-weight: 800;
            color: #26364a;
        }

        .page-subtitle {
            margin-top: 7px;
            color: #8996a8;
            font-size: 13px;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 10px 16px;
            background: #fff;
            border: 1px solid #edf1f7;
            border-radius: 14px;
            color: #53657c;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #fff0f6;
            color: #df6d9f;
            font-weight: 800;
        }

        /* KARTU UMUM */
        .content-card {
            background: #fff;
            border: 1px solid #edf1f7;
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 8px 28px rgba(36,93,169,.045);
            margin-bottom: 24px;
        }

        .section-heading {
            display: flex;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 22px;
        }

        .section-icon {
            width: 48px;
            height: 48px;
            min-width: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 21px;
        }

        .section-heading h2 {
            font-size: 17px;
            font-weight: 700;
            color: #26364a;
        }

        .section-heading p {
            margin-top: 5px;
            color: #8996a8;
            font-size: 12px;
            line-height: 1.7;
        }

        /* PEMINDAI QR */
        .scanner-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(280px, .85fr);
            gap: 25px;
            align-items: start;
        }

        .camera-box {
            padding: 20px;
            border: 1px solid #e7eef8;
            border-radius: 17px;
            background: #f8fbff;
        }

        .camera-title {
            margin-bottom: 14px;
            color: #40536b;
            font-size: 13px;
            font-weight: 700;
        }

        #reader {
            width: 100%;
            max-width: 430px;
            min-height: 220px;
            margin: 0 auto;
            overflow: hidden;
            border-radius: 12px;
            background: #eef4fc;
        }

        #reader video {
            border-radius: 12px;
        }

        .camera-status {
            margin-top: 14px;
            color: #8291a5;
            font-size: 11px;
            line-height: 1.7;
            text-align: center;
        }

        .manual-box {
            padding: 23px;
            border: 1px solid #f2e3eb;
            border-radius: 17px;
            background: #fffafd;
        }

        .manual-box h3 {
            margin-bottom: 7px;
            color: #34465d;
            font-size: 15px;
            font-weight: 700;
        }

        .manual-box > p {
            margin-bottom: 22px;
            color: #8996a8;
            font-size: 11px;
            line-height: 1.7;
        }

        .form-label {
            display: block;
            margin-bottom: 9px;
            color: #45566c;
            font-size: 12px;
            font-weight: 600;
        }

        .form-input {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid #dce5f0;
            border-radius: 11px;
            outline: none;
            background: #fff;
            color: #26364a;
            font-family: inherit;
            font-size: 12px;
            text-transform: uppercase;
            transition: .2s;
        }

        .form-input:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57,121,207,.1);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 19px;
            border: none;
            border-radius: 11px;
            background: #3979cf;
            color: #fff;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .btn:hover {
            background: #245da9;
            transform: translateY(-1px);
        }

        .btn-pink {
            background: #df6d9f;
        }

        .btn-pink:hover {
            background: #c95488;
        }

        .btn-full {
            width: 100%;
            margin-top: 16px;
        }

        .helper-text {
            margin-top: 16px;
            color: #9aa5b4;
            font-size: 10px;
            line-height: 1.7;
        }

        /* NOTIFIKASI */
        .alert {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 22px;
            padding: 16px 18px;
            border-radius: 13px;
            font-size: 12px;
            line-height: 1.7;
        }

        .alert-error {
            background: #fff0f6;
            border: 1px solid #f8d4e4;
            color: #a12d5d;
        }

        /* HASIL BOOKING */
        .booking-result {
            border: 1px solid #dceafa;
            border-radius: 18px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 8px 28px rgba(36,93,169,.045);
        }

        .result-header {
            padding: 22px 25px;
            background: linear-gradient(110deg, #eaf3ff, #fff0f6);
        }

        .result-header h2 {
            color: #245da9;
            font-size: 18px;
            font-weight: 800;
        }

        .result-header p {
            margin-top: 5px;
            color: #8291a5;
            font-size: 11px;
        }

        .result-body {
            padding: 25px;
        }

        .booking-code {
            display: inline-block;
            margin-bottom: 22px;
            padding: 10px 14px;
            border-radius: 10px;
            background: #eaf3ff;
            color: #245da9;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: .5px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .detail-item {
            padding: 15px;
            border: 1px solid #edf1f7;
            border-radius: 12px;
            background: #fbfcff;
            min-width: 0;
        }

        .detail-label {
            margin-bottom: 6px;
            color: #96a2b1;
            font-size: 10px;
        }

        .detail-value {
            color: #34465d;
            font-size: 12px;
            font-weight: 600;
            overflow-wrap: anywhere;
            line-height: 1.7;
        }

        .payment-status {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-top: 20px;
            padding: 13px 15px;
            border-radius: 11px;
            background: #eaf8f1;
            color: #21845a;
            font-size: 11px;
            font-weight: 600;
        }

        .item-status {
            margin-top: 15px;
            color: #64748b;
            font-size: 12px;
        }

        .result-action {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 22px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 18px;
            color: #3979cf;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
        }

        .back-link:hover {
            color: #245da9;
        }

        .footer {
            margin-top: 35px;
            padding: 22px 10px 5px;
            border-top: 1px solid #e5ebf3;
            color: #9aa5b4;
            font-size: 11px;
            text-align: center;
        }

        @media (max-width: 1100px) {
            .sidebar {
                width: 245px;
                min-width: 245px;
                padding: 25px 17px;
            }

            .main-content {
            margin-left: 245px;
                padding: 30px 25px;
            }

            .scanner-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-width: 0;
                min-height: auto;
                padding: 17px;
            }

            .brand {
                padding: 0 5px 17px;
            }

            .brand-icon {
                width: 45px;
                height: 45px;
                border-radius: 13px;
                font-size: 21px;
            }

            .brand-name {
                font-size: 18px;
            }

            .menu-label,
            .sidebar-bottom {
                display: none;
            }

            .menu {
                flex-direction: row;
                gap: 7px;
                margin-top: 15px;
                overflow-x: auto;
                padding-bottom: 5px;
            }

            .menu a {
                flex: 0 0 auto;
                padding: 11px 13px;
                font-size: 11px;
                gap: 8px;
            }

            .menu-icon {
                font-size: 14px;
                width: auto;
            }

            .main-content {
            margin-left: 0;
                padding: 24px 16px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
                margin-bottom: 22px;
            }

            .page-title {
                font-size: 21px;
            }

            .content-card {
                padding: 19px;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 420px) {
            .result-body {
                padding: 17px;
            }

            .camera-box,
            .manual-box {
                padding: 15px;
            }

            .result-action .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <?php require_once "../includes/sidebar_karyawan.php"; ?>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1 class="page-title">Scan QR Booking</h1>
                <p class="page-subtitle">
                    Periksa e-ticket dan verifikasi booking penyewa sebelum serah terima sepeda.
                </p>
            </div>

            <div class="user-info">
                <div class="user-avatar">K</div>
                <span>Panel Karyawan</span>
            </div>
        </header>

        <a href="dashboard.php" class="back-link">← Kembali ke Dashboard</a>

        <?php if ($pesanError !== ""): ?>
            <div class="alert alert-error">
                <strong>!</strong>
                <span><?= e($pesanError) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($booking): ?>

            <section class="booking-result">
                <div class="result-header">
                    <h2>Booking Berhasil Ditemukan</h2>
                    <p>Data booking dan status pembayaran penyewa berhasil diperiksa.</p>
                </div>

                <div class="result-body">
                    <div class="booking-code">
                        <?= e($booking["kode_booking"]) ?>
                    </div>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <div class="detail-label">Nama Penyewa</div>
                            <div class="detail-value"><?= e($booking["nama_penyewa"]) ?></div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Nomor HP</div>
                            <div class="detail-value"><?= e($booking["no_hp_penyewa"]) ?></div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Sepeda yang Dipesan</div>
                            <div class="detail-value"><?= e($booking["daftar_sepeda"] ?? "-") ?></div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Waktu Pengambilan</div>
                            <div class="detail-value"><?= e($booking["waktu_mulai"]) ?></div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Waktu Pengembalian</div>
                            <div class="detail-value"><?= e($booking["waktu_selesai"]) ?></div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Total Sewa</div>
                            <div class="detail-value">
                                Rp<?= number_format((float)$booking["total_harga"], 0, ",", ".") ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Total Deposit</div>
                            <div class="detail-value">
                                Rp<?= number_format((float)$booking["total_deposit"], 0, ",", ".") ?>
                            </div>
                        </div>

                        <div class="detail-item">
                            <div class="detail-label">Sepeda Belum Diserahkan</div>
                            <div class="detail-value">
                                <?= (int)$booking["item_belum_diserahkan"] ?>
                                dari <?= (int)$booking["total_item"] ?> sepeda
                            </div>
                        </div>
                    </div>

                    <div class="payment-status">
                        <span>✓</span>
                        <span>Pembayaran sudah diverifikasi admin.</span>
                    </div>

                    <p class="item-status">
                        Silakan lanjutkan pemeriksaan data dan kondisi sepeda sebelum melakukan serah terima.
                    </p>

                    <div class="result-action">
                        <a
                            href="proses_serah_terima.php?id=<?= (int)$booking["id_booking"] ?>"
                            class="btn btn-pink"
                        >
                            Lanjutkan Proses Serah Terima →
                        </a>

                        <a href="scan_booking.php" class="btn">
                            Scan Booking Lain
                        </a>
                    </div>
                </div>
            </section>

        <?php else: ?>

            <section class="content-card">
                <div class="section-heading">
                    <div class="section-icon">▦</div>
                    <div>
                        <h2>Pemindaian QR E-Ticket</h2>
                        <p>
                            Pindai QR Code pada e-ticket penyewa untuk menemukan data booking.
                            Pastikan pembayaran sudah diverifikasi admin.
                        </p>
                    </div>
                </div>

                <div class="scanner-grid">

                    <div class="camera-box">
                        <div class="camera-title">Kamera Pemindai QR</div>

                        <div id="reader"></div>

                        <p id="status-kamera" class="camera-status">
                            Kamera akan meminta izin akses dari browser.
                        </p>
                    </div>

                    <div class="manual-box">
                        <h3>Masukkan Kode Booking</h3>
                        <p>
                            Jika kamera tidak tersedia atau QR tidak dapat dipindai,
                            masukkan kode booking secara manual.
                        </p>

                        <form method="POST" action="">
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= e($csrfToken) ?>"
                            >

                            <label class="form-label" for="kode_booking">
                                Kode Booking
                            </label>

                            <input
                                type="text"
                                id="kode_booking"
                                name="kode_booking"
                                class="form-input"
                                placeholder="SVR-20261214-XXXXXX"
                                autocomplete="off"
                                maxlength="100"
                                required
                            >

                            <button type="submit" class="btn btn-pink btn-full">
                                Periksa Booking →
                            </button>
                        </form>

                        <div class="helper-text">
                            Masukkan kode booking yang tercantum pada E-Ticket SaVi Ride.
                            Sistem akan memeriksa status booking dan pembayaran secara otomatis.
                        </div>
                    </div>

                </div>
            </section>

            <section class="content-card">
                <div class="section-heading">
                    <div class="section-icon">i</div>
                    <div>
                        <h2>Informasi Pemeriksaan</h2>
                        <p>Hal yang perlu dipastikan sebelum proses serah terima.</p>
                    </div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item">
                        <div class="detail-label">Status Booking</div>
                        <div class="detail-value">Harus sudah dikonfirmasi admin.</div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Status Pembayaran</div>
                        <div class="detail-value">Harus sudah lunas dan diverifikasi.</div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Data Sepeda</div>
                        <div class="detail-value">Booking harus memiliki data sepeda.</div>
                    </div>

                    <div class="detail-item">
                        <div class="detail-label">Serah Terima</div>
                        <div class="detail-value">Sepeda yang belum diserahkan akan ditampilkan.</div>
                    </div>
                </div>
            </section>

        <?php endif; ?>

        <footer class="footer">
            © 2026 SaVi Ride - Padang Rental Bike. Semua hak dilindungi.
        </footer>

    </main>
</div>

<?php if (!$booking): ?>
<script>
    const inputKode = document.getElementById("kode_booking");
    const statusKamera = document.getElementById("status-kamera");

    if (typeof Html5Qrcode !== "undefined") {
        const scanner = new Html5Qrcode("reader");

        Html5Qrcode.getCameras()
            .then(function (cameras) {
                if (!cameras || cameras.length === 0) {
                    statusKamera.textContent =
                        "Kamera tidak ditemukan. Silakan masukkan kode booking secara manual.";
                    return;
                }

                const kamera = cameras.find(function (item) {
                    return /back|environment|belakang/i.test(item.label);
                }) || cameras[cameras.length - 1];

                scanner.start(
                    kamera.id,
                    {
                        fps: 10,
                        qrbox: {
                            width: 230,
                            height: 230
                        }
                    },
                    function (decodedText) {
                        inputKode.value = decodedText.trim().toUpperCase();

                        scanner.stop().then(function () {
                            document.querySelector("form").submit();
                        }).catch(function () {
                            document.querySelector("form").submit();
                        });
                    },
                    function () {
                        // Mengabaikan pembacaan QR yang belum berhasil.
                    }
                ).then(function () {
                    statusKamera.textContent =
                        "Kamera aktif. Arahkan QR E-Ticket ke area pemindaian.";
                }).catch(function () {
                    statusKamera.textContent =
                        "Kamera tidak dapat dibuka. Periksa izin kamera atau masukkan kode booking manual.";
                });
            })
            .catch(function () {
                statusKamera.textContent =
                    "Akses kamera tidak tersedia. Silakan masukkan kode booking manual.";
            });
    } else {
        statusKamera.textContent =
            "Library pemindai QR tidak dapat dimuat. Gunakan input kode booking manual.";
    }
</script>
<?php endif; ?>

</body>
</html>


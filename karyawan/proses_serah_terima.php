<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/csrf.php";

wajibRole("karyawan");

$id_booking = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id_booking) {
    die("ID booking tidak valid.");
}

// Ambil data booking dan penyewa.
$stmt = mysqli_prepare($conn, "
    SELECT b.*, u.nama AS nama_penyewa, u.email, u.no_hp
    FROM bookings b
    INNER JOIN users u ON b.id_user = u.id_user
    WHERE b.id_booking = ?
      AND b.status IN ('dikonfirmasi', 'berlangsung')
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id_booking);
mysqli_stmt_execute($stmt);
$booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$booking) {
    die("Booking tidak ditemukan atau belum siap diserahkan.");
}

// Periksa total pembayaran berhasil.
$stmt_bayar = mysqli_prepare($conn, "
    SELECT COALESCE(SUM(jumlah_bayar), 0) AS total_bayar
    FROM payments
    WHERE id_booking = ?
      AND status = 'berhasil'
");

mysqli_stmt_bind_param($stmt_bayar, "i", $id_booking);
mysqli_stmt_execute($stmt_bayar);

$data_bayar = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt_bayar)
);

$total_bayar = (float) $data_bayar["total_bayar"];
$total_tagihan = (float) $booking["total_harga"]
               + (float) $booking["total_deposit"];

if ($total_bayar < $total_tagihan) {
    die("Pembayaran belum mencukupi. Sepeda belum dapat diserahkan.");
}

// Ambil daftar sepeda.
$stmt_item = mysqli_prepare($conn, "
    SELECT
        bi.id_booking_item,
        bi.durasi_jam,
        bi.harga_sewa,
        bi.subtotal,
        bi.deposit,
        bs.nama_sepeda,
        bs.kode_sepeda
    FROM booking_items bi
    INNER JOIN bikes bs ON bi.id_sepeda = bs.id_sepeda
    WHERE bi.id_booking = ?
    ORDER BY bi.id_booking_item ASC
");

mysqli_stmt_bind_param($stmt_item, "i", $id_booking);
mysqli_stmt_execute($stmt_item);
$items = mysqli_stmt_get_result($stmt_item);

if (!$items) {
    die("Gagal mengambil daftar sepeda.");
}

function e($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

function rupiah($nilai)
{
    return "Rp" . number_format((float) $nilai, 0, ",", ".");
}

$jumlahItem = mysqli_num_rows($items);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Serah Terima | SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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

        .main-content {
            margin-left: 255px;
            min-height: 100vh;
            padding: 35px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 25px;
        }

        .breadcrumb {
            color: #3979cf;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .page-title {
            font-size: 25px;
            font-weight: 800;
            color: #26364a;
        }

        .page-subtitle {
            margin-top: 7px;
            color: #8996a8;
            font-size: 12px;
            line-height: 1.7;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            border: 1px solid #edf1f7;
            border-radius: 13px;
            background: #fff;
            color: #53657c;
            font-size: 11px;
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

        .back-link {
            display: inline-block;
            margin-bottom: 22px;
            color: #3979cf;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
        }

        .back-link:hover {
            color: #245da9;
        }

        .card {
            margin-bottom: 23px;
            padding: 26px;
            border: 1px solid #edf1f7;
            border-radius: 19px;
            background: #fff;
            box-shadow: 0 8px 28px rgba(36,93,169,.045);
        }

        .section-heading {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-bottom: 22px;
        }

        .section-icon {
            width: 45px;
            height: 45px;
            min-width: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 19px;
            font-weight: 700;
        }

        .section-heading h2 {
            color: #26364a;
            font-size: 16px;
            font-weight: 700;
        }

        .section-heading p {
            margin-top: 5px;
            color: #8996a8;
            font-size: 11px;
            line-height: 1.7;
        }

        .booking-banner {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            padding: 21px 23px;
            margin-bottom: 22px;
            border: 1px solid #dceafa;
            border-radius: 15px;
            background: linear-gradient(110deg, #eaf3ff, #fff0f6);
        }

        .booking-label {
            color: #8291a5;
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .booking-code {
            color: #245da9;
            font-size: 17px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .status-badge {
            padding: 9px 13px;
            border-radius: 30px;
            background: #e4f6ed;
            color: #21845a;
            font-size: 10px;
            font-weight: 700;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 13px;
        }

        .info-item {
            min-width: 0;
            padding: 15px;
            border: 1px solid #edf1f7;
            border-radius: 12px;
            background: #fbfcff;
        }

        .info-label {
            margin-bottom: 6px;
            color: #96a2b1;
            font-size: 10px;
        }

        .info-value {
            color: #34465d;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        .payment-box {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-top: 19px;
            padding: 15px 17px;
            border: 1px solid #ccebdc;
            border-radius: 12px;
            background: #eaf8f1;
            color: #21845a;
        }

        .payment-icon {
            font-size: 19px;
            font-weight: 800;
        }

        .payment-box strong {
            display: block;
            font-size: 12px;
        }

        .payment-box p {
            margin-top: 4px;
            font-size: 10px;
            line-height: 1.7;
        }

        .bike-card {
            margin-bottom: 18px;
            overflow: hidden;
            border: 1px solid #e6edf6;
            border-radius: 16px;
            background: #fff;
        }

        .bike-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 18px 20px;
            background: #f7faff;
            border-bottom: 1px solid #eaf0f8;
        }

        .bike-title {
            color: #26364a;
            font-size: 14px;
            font-weight: 700;
        }

        .bike-code {
            margin-top: 5px;
            color: #8291a5;
            font-size: 10px;
        }

        .bike-number {
            padding: 7px 11px;
            border-radius: 9px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .bike-body {
            padding: 21px;
        }

        .bike-details {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 11px;
            margin-bottom: 21px;
        }

        .bike-detail {
            padding: 12px;
            border-radius: 10px;
            background: #f8faff;
        }

        .bike-detail span {
            display: block;
            margin-bottom: 5px;
            color: #96a2b1;
            font-size: 9px;
        }

        .bike-detail strong {
            color: #34465d;
            font-size: 11px;
        }

        .form-title {
            margin-bottom: 17px;
            color: #34465d;
            font-size: 13px;
            font-weight: 700;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #45566c;
            font-size: 11px;
            font-weight: 600;
        }

        .form-input,
        .form-textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce5f0;
            border-radius: 10px;
            outline: none;
            background: #fff;
            color: #26364a;
            font-family: inherit;
            font-size: 11px;
            transition: .2s;
        }

        .form-input:focus,
        .form-textarea:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57,121,207,.09);
        }

        .form-textarea {
            min-height: 95px;
            resize: vertical;
            line-height: 1.7;
        }

        .file-input {
            padding: 10px;
            background: #fbfcff;
        }

        .file-help {
            margin-top: 6px;
            color: #9aa5b4;
            font-size: 9px;
        }

        .checkbox-box {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 14px;
            border: 1px solid #f2dce8;
            border-radius: 11px;
            background: #fffafd;
        }

        .checkbox-box input {
            width: 16px;
            height: 16px;
            margin-top: 2px;
            accent-color: #3979cf;
            flex-shrink: 0;
        }

        .checkbox-box label {
            color: #53657c;
            font-size: 11px;
            line-height: 1.7;
            cursor: pointer;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 12px 18px;
            border: none;
            border-radius: 10px;
            background: #3979cf;
            color: #fff;
            font-family: inherit;
            font-size: 11px;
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
            margin-top: 5px;
        }

        .completed-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px;
            border-radius: 11px;
            background: #eaf8f1;
            color: #21845a;
            font-size: 11px;
            font-weight: 600;
        }

        .signature-preview {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 15px;
            margin-top: 16px;
        }

        .signature-card {
            padding: 14px;
            border: 1px solid #edf1f7;
            border-radius: 12px;
            background: #fff;
        }

        .signature-card strong {
            display: block;
            margin-bottom: 10px;
            color: #53657c;
            font-size: 11px;
        }

        .signature-card img {
            display: block;
            width: 100%;
            height: 110px;
            object-fit: contain;
            border: 1px solid #edf1f7;
            border-radius: 8px;
            background: #fff;
        }

        .empty-box {
            padding: 25px;
            border: 1px dashed #dce5f0;
            border-radius: 13px;
            color: #8996a8;
            font-size: 12px;
            text-align: center;
        }

        .footer {
            margin-top: 30px;
            padding: 20px 10px 5px;
            border-top: 1px solid #e5ebf3;
            color: #9aa5b4;
            font-size: 10px;
            text-align: center;
        }

        @media (max-width: 1100px) {
            .main-content {
                margin-left: 255px;
                padding: 28px 23px;
            }

            .bike-details {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 700px) {
            .main-content {
                margin-left: 0;
                padding: 23px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-title {
                font-size: 21px;
            }

            .card {
                padding: 18px;
            }

            .info-grid,
            .form-grid {
                grid-template-columns: 1fr;
            }

            .bike-details {
                grid-template-columns: 1fr;
            }

            .bike-header {
                align-items: flex-start;
            }

            .booking-code {
                font-size: 14px;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_karyawan.php"; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <div class="breadcrumb">SaVi Ride / Operasional Penyewaan</div>
            <h1 class="page-title">Proses Serah Terima Sepeda</h1>
            <p class="page-subtitle">
                Periksa identitas penyewa, kondisi awal sepeda, dan kelengkapan
                dokumen sebelum menyerahkan sepeda.
            </p>
        </div>

        <div class="user-info">
            <div class="user-avatar">K</div>
            <span>Panel Karyawan</span>
        </div>
    </header>

    <a href="serah_terima.php" class="back-link">
        ← Kembali ke Daftar Serah Terima
    </a>

    <section class="card">

        <div class="section-heading">
            <div class="section-icon">B</div>
            <div>
                <h2>Informasi Booking</h2>
                <p>Periksa data penyewa dan pastikan pembayaran telah lunas.</p>
            </div>
        </div>

        <div class="booking-banner">
            <div>
                <div class="booking-label">KODE BOOKING</div>
                <div class="booking-code">
                    <?= e($booking["kode_booking"]) ?>
                </div>
            </div>

            <div class="status-badge">
                Pembayaran Terverifikasi
            </div>
        </div>

        <div class="info-grid">
            <div class="info-item">
                <div class="info-label">Nama Penyewa</div>
                <div class="info-value">
                    <?= e($booking["nama_penyewa"]) ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Nomor HP</div>
                <div class="info-value">
                    <?= e($booking["no_hp"]) ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Email</div>
                <div class="info-value">
                    <?= e($booking["email"]) ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Jadwal Pengambilan</div>
                <div class="info-value">
                    <?= e($booking["waktu_mulai"]) ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Jadwal Pengembalian</div>
                <div class="info-value">
                    <?= e($booking["waktu_selesai"]) ?>
                </div>
            </div>

            <div class="info-item">
                <div class="info-label">Total Tagihan</div>
                <div class="info-value">
                    <?= rupiah($total_tagihan) ?>
                </div>
            </div>
        </div>

        <div class="payment-box">
            <div class="payment-icon">✓</div>
            <div>
                <strong>Pembayaran berhasil diverifikasi</strong>
                <p>
                    Total pembayaran berhasil:
                    <?= rupiah($total_bayar) ?>.
                    Booking memenuhi pemeriksaan pembayaran untuk proses serah terima.
                </p>
            </div>
        </div>

    </section>

    <section class="card">

        <div class="section-heading">
            <div class="section-icon">S</div>
            <div>
                <h2>Daftar Sepeda dan Form Serah Terima</h2>
                <p>
                    Lakukan pemeriksaan untuk setiap sepeda yang dipesan.
                    Sepeda yang sudah diserahkan tidak perlu diproses kembali.
                </p>
            </div>
        </div>

        <?php if ($jumlahItem > 0): ?>

            <?php
            $nomor = 1;
            while ($item = mysqli_fetch_assoc($items)):
            ?>

                <?php
                $cek = mysqli_prepare($conn, "
                    SELECT id_handover
                    FROM rental_handovers
                    WHERE id_booking_item = ?
                    LIMIT 1
                ");

                mysqli_stmt_bind_param(
                    $cek,
                    "i",
                    $item["id_booking_item"]
                );

                mysqli_stmt_execute($cek);

                $sudah_diserahkan =
                    mysqli_stmt_get_result($cek)->num_rows > 0;
                ?>

                <article class="bike-card">

                    <div class="bike-header">
                        <div>
                            <div class="bike-title">
                                <?= e($item["nama_sepeda"]) ?>
                            </div>
                            <div class="bike-code">
                                Kode Sepeda: <?= e($item["kode_sepeda"]) ?>
                            </div>
                        </div>

                        <div class="bike-number">
                            Sepeda <?= $nomor++ ?>
                        </div>
                    </div>

                    <div class="bike-body">

                        <div class="bike-details">
                            <div class="bike-detail">
                                <span>Durasi Sewa</span>
                                <strong>
                                    <?= (int) $item["durasi_jam"] ?> jam
                                </strong>
                            </div>

                            <div class="bike-detail">
                                <span>Harga Sewa</span>
                                <strong>
                                    <?= rupiah($item["subtotal"]) ?>
                                </strong>
                            </div>

                            <div class="bike-detail">
                                <span>Deposit</span>
                                <strong>
                                    <?= rupiah($item["deposit"]) ?>
                                </strong>
                            </div>
                        </div>

                        <?php if ($sudah_diserahkan): ?>

                            <div class="completed-box">
                                <span>✓</span>
                                <span>Sepeda ini sudah diserahkan.</span>
                            </div>

                            <div class="signature-preview">
                                <div class="signature-card">
                                    <strong>Tanda Tangan Penyewa</strong>
                                    <img
                                        src="tampilkan_tanda_tangan.php?id_booking_item=<?= (int) $item['id_booking_item'] ?>&jenis=penyewa"
                                        alt="Tanda tangan penyewa"
                                    >
                                </div>

                                <div class="signature-card">
                                    <strong>Tanda Tangan Karyawan</strong>
                                    <img
                                        src="tampilkan_tanda_tangan.php?id_booking_item=<?= (int) $item['id_booking_item'] ?>&jenis=karyawan"
                                        alt="Tanda tangan karyawan"
                                    >
                                </div>
                            </div>

                        <?php else: ?>

                            <h3 class="form-title">
                                Form Pemeriksaan dan Serah Terima
                            </h3>

                            <form
                                action="../actions/simpan_serah_terima.php"
                                method="POST"
                                enctype="multipart/form-data"
                            >

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= e(buatTokenCSRF()) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id_booking"
                                    value="<?= (int) $id_booking ?>"
                                >

                                <input
                                    type="hidden"
                                    name="id_booking_item"
                                    value="<?= (int) $item["id_booking_item"] ?>"
                                >

                                <div class="form-group">
                                    <div class="checkbox-box">
                                        <input
                                            type="checkbox"
                                            id="verifikasi-<?= (int) $item["id_booking_item"] ?>"
                                            name="verifikasi_identitas"
                                            value="1"
                                            required
                                        >

                                        <label for="verifikasi-<?= (int) $item["id_booking_item"] ?>">
                                            Saya sudah memeriksa KTP asli penyewa
                                            dan memastikan identitas sesuai dengan
                                            data booking.
                                        </label>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label class="form-label">
                                        Catatan Kondisi Awal Sepeda
                                    </label>

                                    <textarea
                                        name="catatan"
                                        class="form-textarea"
                                        placeholder="Tuliskan kondisi awal sepeda, seperti kondisi rem, ban, lampu, dan bagian lainnya."
                                        required
                                    ></textarea>
                                </div>

                                <div class="form-grid">

                                    <div class="form-group">
                                        <label class="form-label">
                                            Tanda Tangan Penyewa
                                        </label>

                                        <input
                                            type="file"
                                            name="ttd_penyewa"
                                            class="form-input file-input"
                                            accept="image/png,image/jpeg"
                                            required
                                        >

                                        <div class="file-help">
                                            Format JPG atau PNG.
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">
                                            Tanda Tangan Karyawan
                                        </label>

                                        <input
                                            type="file"
                                            name="ttd_karyawan"
                                            class="form-input file-input"
                                            accept="image/png,image/jpeg"
                                            required
                                        >

                                        <div class="file-help">
                                            Format JPG atau PNG.
                                        </div>
                                    </div>

                                </div>

                                <button
                                    type="submit"
                                    class="btn btn-pink btn-full"
                                    onclick="return confirm('Simpan serah terima sepeda ini?')"
                                >
                                    Simpan Serah Terima Sepeda →
                                </button>

                            </form>

                        <?php endif; ?>

                    </div>
                </article>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="empty-box">
                Tidak ada sepeda dalam booking ini.
            </div>

        <?php endif; ?>

    </section>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. Semua hak dilindungi.
    </footer>

</main>

</body>
</html>

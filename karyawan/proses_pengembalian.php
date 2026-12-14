<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

$id_booking_item = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id_booking_item) {
    die("ID booking item tidak valid.");
}

$sql = "
    SELECT
        bi.id_booking_item,
        bi.waktu_mulai_aktual,
        bi.waktu_selesai_aktual,
        bi.durasi_jam,
        bi.harga_sewa,
        bs.nama_sepeda,
        bs.kode_sepeda,
        bs.status AS status_sepeda,
        b.kode_booking,
        b.status AS status_booking,
        u.nama AS nama_penyewa
    FROM booking_items bi
    INNER JOIN bookings b
        ON bi.id_booking = b.id_booking
    INNER JOIN users u
        ON b.id_user = u.id_user
    INNER JOIN bikes bs
        ON bi.id_sepeda = bs.id_sepeda
    INNER JOIN rental_handovers rh
        ON bi.id_booking_item = rh.id_booking_item
    LEFT JOIN returns r
        ON bi.id_booking_item = r.id_booking_item
    WHERE bi.id_booking_item = ?
      AND r.id_return IS NULL
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Gagal menyiapkan data pengembalian.");
}

mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
mysqli_stmt_execute($stmt);

$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

mysqli_stmt_close($stmt);

if (!$data) {
    die("Data sepeda tidak ditemukan atau sudah dikembalikan.");
}

if ($data["status_booking"] !== "berlangsung") {
    die("Booking belum berlangsung atau sudah selesai.");
}

if ($data["status_sepeda"] !== "disewa") {
    die("Status sepeda tidak sesuai untuk proses pengembalian.");
}

if (empty($data["waktu_selesai_aktual"])) {
    die("Waktu selesai sewa belum tersedia.");
}

function eProsesPengembalian($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

function rupiahProsesPengembalian($nilai)
{
    return "Rp" . number_format((float) $nilai, 0, ",", ".");
}

$batas = strtotime($data["waktu_selesai_aktual"]);
$sekarang = time();

$keterlambatan = 0;

if ($sekarang > $batas) {
    $keterlambatan = (int) ceil(($sekarang - $batas) / 3600);
}

$tarif_per_jam = (float) $data["harga_sewa"];
$perkiraan_denda = $keterlambatan * $tarif_per_jam;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proses Pengembalian - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f4f7fc;
            color: #26364d;
            font-family: "Poppins", sans-serif;
        }

        .main-content {
            margin-left: 255px;
            padding: 32px;
            min-height: 100vh;
        }

        .breadcrumb {
            color: #8492a8;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .breadcrumb a {
            color: #3979cf;
            text-decoration: none;
        }

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 18px;
            margin-bottom: 26px;
        }

        .page-heading h1 {
            margin: 0 0 8px;
            color: #245da9;
            font-size: 27px;
            font-weight: 700;
        }

        .page-heading p {
            margin: 0;
            color: #8290a5;
            font-size: 13px;
            line-height: 1.7;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 17px;
            border-radius: 10px;
            background: #eaf3ff;
            color: #245da9;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .back-button:hover {
            background: #dceaff;
        }

        .welcome-banner {
            display: flex;
            align-items: center;
            gap: 17px;
            padding: 23px 25px;
            margin-bottom: 23px;
            border-radius: 16px;
            color: white;
            background: linear-gradient(110deg, #245da9, #3979cf);
            box-shadow: 0 8px 22px rgba(36, 93, 169, .13);
        }

        .welcome-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 53px;
            height: 53px;
            flex-shrink: 0;
            border-radius: 15px;
            background: rgba(255,255,255,.17);
            font-size: 23px;
            font-weight: 700;
        }

        .welcome-banner h2 {
            margin: 0 0 5px;
            font-size: 16px;
        }

        .welcome-banner p {
            margin: 0;
            color: #e5efff;
            font-size: 12px;
            line-height: 1.7;
        }

        .content-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.15fr) minmax(300px, .85fr);
            gap: 20px;
            align-items: start;
        }

        .card {
            padding: 23px;
            margin-bottom: 20px;
            border: 1px solid #e9eef6;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 4px 15px rgba(31, 67, 112, .035);
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 11px;
            padding-bottom: 17px;
            margin-bottom: 17px;
            border-bottom: 1px solid #edf1f7;
        }

        .card-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 37px;
            height: 37px;
            border-radius: 11px;
            background: #eaf3ff;
            color: #3979cf;
            font-weight: 700;
        }

        .card-heading h2 {
            margin: 0;
            color: #294568;
            font-size: 15px;
        }

        .card-heading p {
            margin: 3px 0 0;
            color: #93a0b2;
            font-size: 11px;
        }

        .info-list {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 17px;
        }

        .info-item {
            min-width: 0;
        }

        .info-item.full {
            grid-column: 1 / -1;
        }

        .info-label {
            display: block;
            margin-bottom: 5px;
            color: #91a0b4;
            font-size: 11px;
        }

        .info-value {
            display: block;
            overflow-wrap: anywhere;
            color: #344a68;
            font-size: 13px;
            font-weight: 600;
        }

        .booking-code {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 7px;
            background: #eaf3ff;
            color: #245da9;
            font-size: 12px;
            font-weight: 700;
        }

        .bike-panel {
            padding: 15px;
            border: 1px solid #f5dce9;
            border-radius: 12px;
            background: #fff7fb;
        }

        .bike-panel .info-value {
            color: #bd5d8d;
        }

        .late-box {
            padding: 17px;
            border-radius: 12px;
            background: #fff0f6;
            border: 1px solid #f6d8e7;
            margin-bottom: 15px;
        }

        .late-box.normal {
            background: #edf7ff;
            border-color: #d9eaff;
        }

        .late-box .late-label {
            color: #a76a88;
            font-size: 11px;
            font-weight: 600;
        }

        .late-box.normal .late-label {
            color: #3979cf;
        }

        .late-number {
            margin-top: 5px;
            color: #d46d9e;
            font-size: 25px;
            font-weight: 800;
        }

        .late-box.normal .late-number {
            color: #3979cf;
        }

        .late-description {
            margin-top: 4px;
            color: #987d8c;
            font-size: 11px;
            line-height: 1.6;
        }

        .estimate-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #edf1f7;
            font-size: 12px;
        }

        .estimate-row:last-child {
            border-bottom: 0;
        }

        .estimate-row span:first-child {
            color: #8997aa;
        }

        .estimate-row strong {
            color: #344a68;
            text-align: right;
        }

        .estimate-row.total strong {
            color: #d46d9e;
            font-size: 16px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #425873;
            font-size: 12px;
            font-weight: 600;
        }

        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #dfe7f1;
            border-radius: 9px;
            outline: none;
            background: #fff;
            color: #344a68;
            font-family: inherit;
            font-size: 12px;
        }

        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #76a4e4;
            box-shadow: 0 0 0 3px rgba(57,121,207,.09);
        }

        .form-group textarea {
            min-height: 115px;
            resize: vertical;
            line-height: 1.7;
        }

        .form-hint {
            margin: 7px 0 0;
            color: #99a5b5;
            font-size: 10px;
            line-height: 1.6;
        }

        .submit-button {
            width: 100%;
            padding: 13px 17px;
            border: 0;
            border-radius: 10px;
            background: linear-gradient(100deg, #3979cf, #245da9);
            color: white;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: .2s;
        }

        .submit-button:hover {
            box-shadow: 0 6px 15px rgba(36,93,169,.2);
            transform: translateY(-1px);
        }

        .warning-note {
            padding: 13px 15px;
            margin-bottom: 18px;
            border-left: 3px solid #ef8eb8;
            border-radius: 7px;
            background: #fff5f9;
            color: #93647b;
            font-size: 11px;
            line-height: 1.7;
        }

        footer {
            padding: 22px 0 5px;
            color: #a0aabb;
            text-align: center;
            font-size: 10px;
        }

        @media (max-width: 1100px) {
            .main-content {
                margin-left: 245px;
                padding: 25px;
            }

            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {
            .main-content {
                margin-left: 0;
                padding: 18px 14px;
            }

            .page-heading {
                flex-direction: column;
            }

            .page-heading h1 {
                font-size: 22px;
            }

            .welcome-banner {
                padding: 18px;
            }

            .card {
                padding: 17px;
            }

            .info-list {
                grid-template-columns: 1fr;
            }

            .info-item.full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_karyawan.php"; ?>

<main class="main-content">

    <div class="breadcrumb">
        <a href="dashboard.php">SaVi Ride</a>
        /
        <a href="pengembalian.php">Operasional Penyewaan</a>
        / Proses Pengembalian
    </div>

    <div class="page-heading">
        <div>
            <h1>Proses Pengembalian Sepeda</h1>
            <p>Periksa informasi penyewaan, keterlambatan, dan kondisi sepeda sebelum menyelesaikan pengembalian.</p>
        </div>

        <a href="pengembalian.php" class="back-button">
            ← Kembali ke Daftar
        </a>
    </div>

    <section class="welcome-banner">
        <div class="welcome-icon">K</div>
        <div>
            <h2>Panel Karyawan</h2>
            <p>Pastikan data penyewa dan kondisi sepeda sudah diperiksa dengan benar sebelum menyimpan pengembalian.</p>
        </div>
    </section>

    <div class="content-grid">

        <div>
            <section class="card">
                <div class="card-heading">
                    <div class="card-icon">B</div>
                    <div>
                        <h2>Informasi Penyewaan</h2>
                        <p>Detail booking dan sepeda yang dikembalikan</p>
                    </div>
                </div>

                <div class="info-list">

                    <div class="info-item full">
                        <span class="info-label">Kode Booking</span>
                        <span class="booking-code">
                            <?= eProsesPengembalian($data["kode_booking"]); ?>
                        </span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Nama Penyewa</span>
                        <span class="info-value">
                            <?= eProsesPengembalian($data["nama_penyewa"]); ?>
                        </span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Durasi Sewa</span>
                        <span class="info-value">
                            <?= (int) $data["durasi_jam"]; ?> jam
                        </span>
                    </div>

                    <div class="info-item full">
                        <div class="bike-panel">
                            <span class="info-label">Sepeda yang Dikembalikan</span>
                            <span class="info-value">
                                <?= eProsesPengembalian($data["nama_sepeda"]); ?>
                                (<?= eProsesPengembalian($data["kode_sepeda"]); ?>)
                            </span>
                        </div>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Waktu Penyerahan Aktual</span>
                        <span class="info-value">
                            <?= eProsesPengembalian($data["waktu_mulai_aktual"]); ?>
                        </span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Batas Pengembalian Aktual</span>
                        <span class="info-value">
                            <?= eProsesPengembalian($data["waktu_selesai_aktual"]); ?>
                        </span>
                    </div>

                </div>
            </section>

            <section class="card">
                <div class="card-heading">
                    <div class="card-icon">✓</div>
                    <div>
                        <h2>Pemeriksaan Kondisi Sepeda</h2>
                        <p>Isi hasil pemeriksaan sebelum menyimpan pengembalian</p>
                    </div>
                </div>

                <div class="warning-note">
                    Periksa kondisi fisik sepeda terlebih dahulu. Jika sepeda rusak atau membutuhkan perawatan, pilih kondisi yang sesuai dan tuliskan keterangannya dengan jelas.
                </div>

                <form action="../actions/simpan_pengembalian.php" method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= eProsesPengembalian(buatTokenCSRF()); ?>"
                    >

                    <input
                        type="hidden"
                        name="id_booking_item"
                        value="<?= (int) $id_booking_item; ?>"
                    >

                    <div class="form-group">
                        <label for="kondisi_sepeda">Kondisi Sepeda</label>
                        <select name="kondisi_sepeda" id="kondisi_sepeda" required>
                            <option value="">-- Pilih Kondisi Sepeda --</option>
                            <option value="baik">Baik - Sepeda dapat digunakan kembali</option>
                            <option value="rusak">Rusak - Sepeda tidak dapat digunakan</option>
                            <option value="perlu_perawatan">Perlu Perawatan - Perlu pemeriksaan lanjutan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="catatan">Catatan Pengembalian</label>
                        <textarea
                            name="catatan"
                            id="catatan"
                            rows="5"
                            maxlength="1000"
                            placeholder="Tuliskan hasil pemeriksaan kondisi sepeda..."
                            required
                        ></textarea>
                        <p class="form-hint">
                            Contoh: kondisi ban, rem, rantai, lampu, dan kelengkapan sepeda.
                        </p>
                    </div>

                    <button
                        type="submit"
                        class="submit-button"
                        onclick="return confirm('Apakah data pengembalian sudah diperiksa dan benar?')"
                    >
                        Simpan Pengembalian
                    </button>

                </form>
            </section>
        </div>

        <div>
            <section class="card">
                <div class="card-heading">
                    <div class="card-icon">W</div>
                    <div>
                        <h2>Informasi Keterlambatan</h2>
                        <p>Perhitungan berdasarkan waktu pengembalian</p>
                    </div>
                </div>

                <div class="late-box <?= $keterlambatan === 0 ? 'normal' : ''; ?>">
                    <div class="late-label">Lama Keterlambatan</div>
                    <div class="late-number"><?= $keterlambatan; ?> Jam</div>
                    <div class="late-description">
                        <?= $keterlambatan === 0
                            ? 'Belum melewati batas waktu pengembalian.'
                            : 'Waktu pengembalian telah melewati batas yang ditentukan.'; ?>
                    </div>
                </div>

                <div class="estimate-row">
                    <span>Tarif Sewa per Jam</span>
                    <strong><?= rupiahProsesPengembalian($tarif_per_jam); ?></strong>
                </div>

                <div class="estimate-row">
                    <span>Lama Keterlambatan</span>
                    <strong><?= $keterlambatan; ?> jam</strong>
                </div>

                <div class="estimate-row total">
                    <span>Perkiraan Denda</span>
                    <strong><?= rupiahProsesPengembalian($perkiraan_denda); ?></strong>
                </div>

                <p class="form-hint">
                    Denda merupakan perkiraan berdasarkan tarif sewa per jam dan pembulatan keterlambatan. Nilai akhir dihitung kembali ketika data pengembalian disimpan.
                </p>
            </section>

            <section class="card">
                <div class="card-heading">
                    <div class="card-icon">i</div>
                    <div>
                        <h2>Catatan Operasional</h2>
                        <p>Hal yang perlu diperhatikan</p>
                    </div>
                </div>

                <p style="font-size:12px; color:#78899f; line-height:1.9; margin:0;">
                    1. Cocokkan sepeda dengan data booking.
                    <br>
                    2. Periksa kondisi sepeda secara menyeluruh.
                    <br>
                    3. Catat kerusakan atau kebutuhan perawatan.
                    <br>
                    4. Pastikan perhitungan keterlambatan diperiksa.
                    <br>
                    5. Simpan data hanya setelah pemeriksaan selesai.
                </p>
            </section>
        </div>

    </div>

    <footer>
        © <?= date("Y"); ?> SaVi Ride - Padang Rental Bike. Semua hak dilindungi.
    </footer>

</main>

</body>
</html>

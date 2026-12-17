<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

$sql = "
    SELECT
        b.id_booking,
        b.kode_booking,
        COALESCE(NULLIF(TRIM(b.nama_penyewa), ''), NULLIF(TRIM(u.nama), ''), 'Tidak tersedia') AS nama_penyewa,
        COALESCE(NULLIF(TRIM(b.no_hp_penyewa), ''), NULLIF(TRIM(u.no_hp), ''), 'Tidak tersedia') AS no_hp_penyewa,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        b.status,
        (
            SELECT COUNT(*)
            FROM booking_items bi
            WHERE bi.id_booking = b.id_booking
        ) AS jumlah_sepeda
    FROM bookings b
    LEFT JOIN users u
        ON b.id_user = u.id_user
    ORDER BY b.tanggal_pesan DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Gagal mengambil data penyewaan: " . mysqli_error($conn));
    die("Data penyewaan gagal dimuat. Silakan coba kembali.");
}

$penyewaan = [];

$totalNilaiSewa = 0;
$totalMenunggu = 0;
$totalSepeda = 0;

while ($row = mysqli_fetch_assoc($result)) {
    $penyewaan[] = $row;

    $totalNilaiSewa += (float) $row["total_harga"];
    $totalSepeda += (int) $row["jumlah_sepeda"];

    if ($row["status"] === "menunggu_pembayaran") {
        $totalMenunggu++;
    }
}

function ePenyewaan($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

function rupiahPenyewaan($nilai)
{
    return "Rp" . number_format((float) $nilai, 0, ",", ".");
}

function labelStatusPenyewaan($status)
{
    $label = [
        "menunggu_pembayaran" => "Menunggu Pembayaran",
        "menunggu_verifikasi" => "Menunggu Verifikasi",
        "dikonfirmasi" => "Dikonfirmasi",
        "berlangsung" => "Sedang Berlangsung",
        "selesai" => "Selesai",
        "dibatalkan" => "Dibatalkan"
    ];

    return $label[$status] ?? ucwords(str_replace("_", " ", $status));
}

function kelasStatusPenyewaan($status)
{
    $kelas = [
        "menunggu_pembayaran" => "waiting",
        "menunggu_verifikasi" => "waiting",
        "dikonfirmasi" => "confirmed",
        "berlangsung" => "ongoing",
        "selesai" => "completed",
        "dibatalkan" => "cancelled"
    ];

    return $kelas[$status] ?? "waiting";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Penyewaan - SaVi Ride</title>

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
            min-height: 100vh;
            padding: 32px;
        }

        .breadcrumb {
            margin-bottom: 10px;
            color: #8492a8;
            font-size: 12px;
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
            margin-bottom: 25px;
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

        .employee-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 17px;
            border-radius: 12px;
            background: white;
            color: #52647e;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .employee-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #fff0f6;
            color: #df6d9f;
            font-weight: 700;
        }

        .intro {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 24px 26px;
            margin-bottom: 22px;
            border-radius: 16px;
            background: linear-gradient(110deg, #eaf3ff, #fff0f6);
        }

        .intro h2 {
            margin: 0 0 7px;
            color: #245da9;
            font-size: 19px;
        }

        .intro p {
            max-width: 760px;
            margin: 0;
            color: #7e8da3;
            font-size: 12px;
            line-height: 1.8;
        }

        .intro-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 55px;
            height: 55px;
            flex-shrink: 0;
            border-radius: 15px;
            background: white;
            color: #3979cf;
            font-size: 23px;
            font-weight: 700;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 23px;
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: 17px;
            min-width: 0;
            padding: 21px;
            border: 1px solid #edf1f7;
            border-radius: 14px;
            background: white;
            box-shadow: 0 4px 15px rgba(31, 67, 112, .035);
        }

        .summary-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 52px;
            height: 52px;
            flex-shrink: 0;
            border-radius: 14px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 21px;
            font-weight: 700;
        }

        .summary-card:nth-child(2) .summary-icon {
            background: #fff0f6;
            color: #df6d9f;
        }

        .summary-card:nth-child(3) .summary-icon {
            background: #fff7e9;
            color: #d69a36;
        }

        .summary-card p {
            margin: 0 0 5px;
            color: #8997aa;
            font-size: 11px;
        }

        .summary-card h2 {
            margin: 0;
            color: #294568;
            font-size: 23px;
            overflow-wrap: anywhere;
        }

        .summary-card:nth-child(2) h2 {
            color: #d46d9e;
        }

        .summary-card:nth-child(3) h2 {
            color: #c58b2c;
            font-size: 19px;
        }

        .content {
            padding: 23px;
            border: 1px solid #edf1f7;
            border-radius: 15px;
            background: white;
            box-shadow: 0 4px 15px rgba(31, 67, 112, .035);
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .content-header h2 {
            margin: 0 0 5px;
            color: #294568;
            font-size: 17px;
        }

        .content-header p {
            margin: 0;
            color: #94a0b1;
            font-size: 11px;
        }

        .filters {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .filters input,
        .filters select {
            min-height: 41px;
            padding: 10px 12px;
            border: 1px solid #e0e7f0;
            border-radius: 9px;
            outline: none;
            background: white;
            color: #52647e;
            font-family: inherit;
            font-size: 11px;
        }

        .filters input {
            min-width: 220px;
        }

        .filters input:focus,
        .filters select:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57,121,207,.08);
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf1f7;
            text-align: left;
            font-size: 11px;
            vertical-align: middle;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
            font-weight: 600;
            white-space: nowrap;
        }

        th:first-child {
            border-radius: 8px 0 0 8px;
        }

        th:last-child {
            border-radius: 0 8px 8px 0;
        }

        td {
            color: #687990;
        }

        tbody tr:hover {
            background: #fbfdff;
        }

        .number-cell {
            color: #9aa7b8;
        }

        .booking-code {
            color: #3979cf;
            font-weight: 700;
            white-space: nowrap;
        }

        .customer-name {
            color: #344a68;
            font-weight: 600;
        }

        .phone-number {
            white-space: nowrap;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status.waiting {
            background: #fff7e9;
            color: #c58b2c;
        }

        .status.confirmed {
            background: #eaf3ff;
            color: #3979cf;
        }

        .status.ongoing {
            background: #e9f8f1;
            color: #32966b;
        }

        .status.completed {
            background: #edf0f5;
            color: #65738a;
        }

        .status.cancelled {
            background: #fff0f6;
            color: #d46d9e;
        }

        .empty {
            padding: 40px 15px;
            color: #94a0b1;
            text-align: center;
        }

        .empty strong {
            display: block;
            margin-bottom: 6px;
            color: #52647e;
            font-size: 13px;
        }

        .empty p {
            margin: 0;
            font-size: 11px;
        }

        .no-result {
            display: none;
            padding: 25px;
            color: #94a0b1;
            text-align: center;
            font-size: 12px;
        }

        .table-note {
            margin-top: 14px;
            color: #9aa6b6;
            font-size: 10px;
            line-height: 1.7;
        }

        footer {
            padding: 24px 0 5px;
            color: #a0aabb;
            text-align: center;
            font-size: 10px;
        }

        @media (max-width: 1100px) {
            .main-content {
                margin-left: 245px;
                padding: 25px;
            }

            .summary {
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

            .intro {
                padding: 19px;
            }

            .content {
                padding: 16px;
            }

            .content-header {
                align-items: stretch;
                flex-direction: column;
            }

            .filters {
                width: 100%;
                flex-direction: column;
            }

            .filters input,
            .filters select {
                width: 100%;
                min-width: 0;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_karyawan.php"; ?>

<main class="main-content">

    <div class="breadcrumb">
        <a href="dashboard.php">SaVi Ride</a>
        / Data Sistem
        / Data Penyewaan
    </div>

    <header class="page-heading">
        <div>
            <h1>Data Penyewaan</h1>
            <p>Pantau data pemesanan, informasi pelanggan, dan status penyewaan sepeda SaVi Ride.</p>
        </div>

        <div class="employee-label">
            <div class="employee-icon">K</div>
            Panel Karyawan
        </div>
    </header>

    <section class="intro">
        <div>
            <h2>Informasi Penyewaan Sepeda</h2>
            <p>
                Halaman ini menampilkan seluruh data penyewaan pelanggan,
                mulai dari kode booking, identitas penyewa, jumlah sepeda,
                hingga nilai dan status penyewaan.
            </p>
        </div>
        <div class="intro-icon">S</div>
    </section>

    <section class="summary">

        <div class="summary-card">
            <div class="summary-icon">B</div>
            <div>
                <p>Total Penyewaan</p>
                <h2><?= count($penyewaan); ?></h2>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">W</div>
            <div>
                <p>Menunggu Pembayaran</p>
                <h2><?= $totalMenunggu; ?></h2>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">Rp</div>
            <div>
                <p>Total Nilai Sewa</p>
                <h2><?= rupiahPenyewaan($totalNilaiSewa); ?></h2>
            </div>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <div>
                <h2>Daftar Pemesanan</h2>
                <p>Informasi booking yang tercatat di sistem.</p>
            </div>

            <div class="filters">
                <input
                    type="search"
                    id="searchBooking"
                    placeholder="Cari kode atau nama pelanggan..."
                    autocomplete="off"
                >

                <select id="filterStatus">
                    <option value="">Semua Status</option>
                    <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
                    <option value="menunggu_verifikasi">Menunggu Verifikasi</option>
                    <option value="dikonfirmasi">Dikonfirmasi</option>
                    <option value="berlangsung">Sedang Berlangsung</option>
                    <option value="selesai">Selesai</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Booking</th>
                        <th>Nama Pelanggan</th>
                        <th>Nomor HP</th>
                        <th>Tanggal Pesan</th>
                        <th>Jumlah Sepeda</th>
                        <th>Total Sewa</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="bookingTable">

                    <?php if (count($penyewaan) > 0): ?>

                        <?php foreach ($penyewaan as $i => $item): ?>

                            <tr
                                data-status="<?= ePenyewaan($item["status"]); ?>"
                            >
                                <td class="number-cell"><?= $i + 1; ?></td>

                                <td class="booking-code">
                                    <?= ePenyewaan($item["kode_booking"]); ?>
                                </td>

                                <td class="customer-name">
                                    <?= ePenyewaan($item["nama_penyewa"]); ?>
                                </td>

                                <td class="phone-number">
                                    <?= ePenyewaan($item["no_hp_penyewa"]); ?>
                                </td>

                                <td>
                                    <?= ePenyewaan($item["tanggal_pesan"]); ?>
                                </td>

                                <td>
                                    <?= (int) $item["jumlah_sepeda"]; ?> sepeda
                                </td>

                                <td>
                                    <?= rupiahPenyewaan($item["total_harga"]); ?>
                                </td>

                                <td>
                                    <span class="status <?= kelasStatusPenyewaan($item["status"]); ?>">
                                        <?= ePenyewaan(labelStatusPenyewaan($item["status"])); ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="empty">
                                <strong>Belum Ada Data Penyewaan</strong>
                                <p>Data pemesanan pelanggan akan ditampilkan di sini.</p>
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <?php if (count($penyewaan) > 0): ?>
            <div id="noResult" class="no-result">
                Tidak ada data yang sesuai dengan pencarian atau filter.
            </div>
        <?php endif; ?>

        <p class="table-note">
            Total sepeda dalam seluruh pemesanan:
            <strong><?= $totalSepeda; ?> sepeda</strong>.
            Gunakan pencarian dan filter status untuk menemukan data dengan lebih mudah.
        </p>

    </section>

    <footer>
        © <?= date("Y"); ?> SaVi Ride - Padang Rental Bike. Semua hak dilindungi.
    </footer>

</main>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const searchInput = document.getElementById("searchBooking");
    const statusFilter = document.getElementById("filterStatus");
    const tableBody = document.getElementById("bookingTable");
    const noResult = document.getElementById("noResult");

    if (!searchInput || !statusFilter || !tableBody) {
        return;
    }

    function filterBookings() {
        const keyword = searchInput.value.toLowerCase().trim();
        const selectedStatus = statusFilter.value;
        const rows = tableBody.querySelectorAll("tr[data-status]");

        let visibleCount = 0;

        rows.forEach(function (row) {
            const text = row.textContent.toLowerCase();
            const status = row.dataset.status;

            const matchesKeyword = text.includes(keyword);
            const matchesStatus = !selectedStatus || status === selectedStatus;

            const visible = matchesKeyword && matchesStatus;

            row.style.display = visible ? "" : "none";

            if (visible) {
                visibleCount++;
            }
        });

        if (noResult) {
            noResult.style.display =
                rows.length > 0 && visibleCount === 0 ? "block" : "none";
        }
    }

    searchInput.addEventListener("input", filterBookings);
    statusFilter.addEventListener("change", filterBookings);
});
</script>

</body>
</html>

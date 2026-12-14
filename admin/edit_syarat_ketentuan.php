<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
$id = (int) ($_GET["id"] ?? 0);

if ($id <= 0) {
    header("Location: syarat_ketentuan.php?status=id_tidak_valid");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        tv.id_terms,
        tv.versi,
        tv.isi_ketentuan,
        tv.status,
        tv.tanggal_dibuat,
        COUNT(bc.id_consent) AS jumlah_persetujuan
     FROM terms_versions tv
     LEFT JOIN booking_consents bc ON bc.id_terms = tv.id_terms
     WHERE tv.id_terms = ?
     GROUP BY
        tv.id_terms,
        tv.versi,
        tv.isi_ketentuan,
        tv.status,
        tv.tanggal_dibuat"
);

if (!$stmt) {
    die("Gagal menyiapkan data ketentuan.");
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data) {
    header("Location: syarat_ketentuan.php?status=data_tidak_ditemukan");
    exit;
}

$pernahDisetujui = (int) $data["jumlah_persetujuan"] > 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Syarat dan Ketentuan - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f7fc;
            color: #26354d;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px;
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 25px;
            color: #245da9;
            margin-bottom: 5px;
        }

        .page-header p {
            font-size: 13px;
            color: #7b8798;
        }

        .form-card {
            max-width: 850px;
            background: white;
            padding: 28px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #354965;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce5f0;
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            font-size: 13px;
            color: #354965;
            background: white;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, 0.1);
        }

        .form-group textarea {
            min-height: 260px;
            resize: vertical;
            line-height: 1.8;
        }

        .form-group small {
            display: block;
            margin-top: 7px;
            font-size: 11px;
            color: #8995a5;
        }

        .notice {
            padding: 14px 16px;
            border-radius: 9px;
            background: #fff0f6;
            color: #a94c79;
            font-size: 12px;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .notice.blue {
            background: #eaf3ff;
            color: #245da9;
        }

        .form-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 25px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 19px;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #3979cf;
            color: white;
        }

        .btn-primary:hover {
            background: #245da9;
        }

        .btn-secondary {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-secondary:hover {
            background: #ef8eb8;
            color: white;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 22px;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 16px;
            }

            .form-card {
                padding: 19px;
            }

            .page-header h1 {
                font-size: 21px;
            }
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Edit Syarat & Ketentuan</h1>
        <p>
            Halo, <?= htmlspecialchars($namaAdmin, ENT_QUOTES, "UTF-8"); ?>.
            Perbarui informasi ketentuan layanan SaVi Ride.
        </p>
    </div>

    <section class="form-card">

        <?php if ($pernahDisetujui): ?>
            <div class="notice">
                Ketentuan versi ini sudah pernah disetujui oleh penyewa.
                Nomor versi dan isi ketentuan dikunci agar riwayat persetujuan
                tetap sesuai dengan ketentuan yang berlaku saat itu.
                Kamu masih dapat mengubah statusnya.
            </div>
        <?php else: ?>
            <div class="notice blue">
                Versi ini belum memiliki riwayat persetujuan.
                Nomor versi dan isi ketentuan masih dapat diperbarui.
            </div>
        <?php endif; ?>

        <form action="../actions/update_syarat_ketentuan.php" method="POST">

            <input type="hidden" name="id_terms" value="<?= (int) $data["id_terms"]; ?>">

            <div class="form-group">
                <label for="versi">Versi Ketentuan</label>
                <input
                    type="text"
                    id="versi"
                    name="versi"
                    maxlength="20"
                    value="<?= htmlspecialchars($data["versi"], ENT_QUOTES, "UTF-8"); ?>"
                    <?= $pernahDisetujui ? "readonly" : ""; ?>
                    required
                >
                <?php if ($pernahDisetujui): ?>
                    <small>Nomor versi tidak dapat diubah karena sudah digunakan.</small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="isi_ketentuan">Isi Syarat dan Ketentuan</label>
                <textarea
                    id="isi_ketentuan"
                    name="isi_ketentuan"
                    <?= $pernahDisetujui ? "readonly" : ""; ?>
                    required
                ><?= htmlspecialchars($data["isi_ketentuan"], ENT_QUOTES, "UTF-8"); ?></textarea>
                <?php if ($pernahDisetujui): ?>
                    <small>Isi ketentuan dikunci untuk menjaga riwayat persetujuan penyewa.</small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="status">Status Ketentuan</label>
                <select id="status" name="status" required>
                    <option value="aktif" <?= $data["status"] === "aktif" ? "selected" : ""; ?>>
                        Aktif
                    </option>
                    <option value="tidak_aktif" <?= $data["status"] === "tidak_aktif" ? "selected" : ""; ?>>
                        Tidak Aktif
                    </option>
                </select>
                <small>Jika diaktifkan, versi aktif sebelumnya akan dinonaktifkan.</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>

                <a href="syarat_ketentuan.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </form>
    </section>

</main>

</body>
</html>

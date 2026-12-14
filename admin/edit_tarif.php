
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$id_tarif = filter_var($_GET["id"] ?? null, FILTER_VALIDATE_INT);

if ($id_tarif === false || $id_tarif === null || $id_tarif <= 0) {
    die("ID tarif tidak valid.");
}

$query = "
    SELECT
        cr.id_tarif,
        cr.id_kategori,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit,
        cr.status
    FROM category_rates cr
    JOIN bike_categories bc
        ON cr.id_kategori = bc.id_kategori
    WHERE cr.id_tarif = ?
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id_tarif);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$tarif = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$tarif) {
    die("Data tarif tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Tarif Sewa | SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: "Poppins", sans-serif;
            color: #356da9;
            background: linear-gradient(135deg, #dceeff, #eaf1ff 45%, #ffe4ed);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 25px;
            font-weight: 800;
            color: #245da9;
        }

        .page-header p {
            color: #788da8;
            font-size: 13px;
            margin-top: 5px;
        }

        .admin-name {
            background: white;
            color: #245da9;
            padding: 11px 17px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .welcome {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            color: white;
            padding: 25px 30px;
            border-radius: 19px;
            margin-bottom: 25px;
        }

        .welcome h2 {
            font-size: 20px;
            margin-bottom: 7px;
        }

        .welcome p {
            font-size: 13px;
            line-height: 1.8;
        }

        .form-card {
            max-width: 850px;
            background: rgba(255,255,255,.96);
            padding: 30px;
            border-radius: 19px;
            box-shadow: 0 6px 20px rgba(93,130,170,.12);
        }

        .form-card h3 {
            color: #245da9;
            font-size: 17px;
            margin-bottom: 22px;
        }

        .category-info {
            background: #eaf3ff;
            padding: 15px 18px;
            border-radius: 11px;
            margin-bottom: 23px;
            font-size: 13px;
        }

        .category-info strong {
            color: #245da9;
        }

        .form-group {
            margin-bottom: 21px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #52779e;
            margin-bottom: 8px;
        }

        input, select {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dce8f5;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13px;
            color: #356da9;
            background: #fbfdff;
            outline: none;
        }

        input:focus, select:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57,121,207,.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 10px;
            padding: 12px 21px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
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
            background: #ffe0eb;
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

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Edit Tarif Sewa</h1>
            <p>Perbarui harga sewa dan deposit kategori sepeda.</p>
        </div>

        <div class="admin-name">
            Administrator: <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </header>

    <section class="welcome">
        <h2>Pengaturan Tarif SaVi Ride</h2>
        <p>
            Perubahan harga dan deposit akan digunakan
            dalam perhitungan transaksi penyewaan.
        </p>
    </section>

    <section class="form-card">

        <h3>Informasi Tarif Sewa</h3>

        <div class="category-info">
            Kategori Sepeda:
            <strong><?= htmlspecialchars($tarif["nama_kategori"]); ?></strong>
        </div>

        <form action="../actions/update_tarif.php" method="POST">

            <input
                type="hidden"
                name="id_tarif"
                value="<?= (int) $tarif["id_tarif"]; ?>"
            >

            <div class="form-row">

                <div class="form-group">
                    <label for="harga_per_jam">Harga Sewa per Jam (Rp)</label>
                    <input
                        type="number"
                        id="harga_per_jam"
                        name="harga_per_jam"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars((string)$tarif["harga_per_jam"]); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="jumlah_deposit">Jumlah Deposit (Rp)</label>
                    <input
                        type="number"
                        id="jumlah_deposit"
                        name="jumlah_deposit"
                        min="0"
                        step="0.01"
                        value="<?= htmlspecialchars((string)$tarif["jumlah_deposit"]); ?>"
                        required
                    >
                </div>

            </div>

            <div class="form-group">
                <label for="status">Status Tarif</label>

                <select id="status" name="status" required>
                    <option value="aktif"
                        <?= $tarif["status"] === "aktif" ? "selected" : ""; ?>>
                        Aktif
                    </option>

                    <option value="nonaktif"
                        <?= $tarif["status"] === "nonaktif" ? "selected" : ""; ?>>
                        Nonaktif
                    </option>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>

                <a href="tarif.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </form>

    </section>

</main>

</body>
</html>


<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id = (int) ($_GET["id"] ?? 0);

if ($id <= 0) {
    header("Location: jam_operasional.php");
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM operating_hours WHERE id_jam = ?"
);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$jam = mysqli_fetch_assoc($result);

if (!$jam) {
    die("Data jam operasional tidak ditemukan.");
}

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Jam Operasional | SaVi Ride</title>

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
            font-family: "Poppins", sans-serif;
            background: #f4f7fc;
            color: #26344a;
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
            color: #245da9;
            font-size: 25px;
            margin-bottom: 6px;
        }

        .page-header p {
            color: #8491a5;
            font-size: 12px;
        }

        .form-card {
            max-width: 650px;
            background: white;
            border: 1px solid #e7edf6;
            border-radius: 15px;
            padding: 27px;
            box-shadow: 0 4px 15px rgba(36, 93, 169, .05);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #536176;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input,
        select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce5f0;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            color: #26344a;
            background: white;
            outline: none;
        }

        input:focus,
        select:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .1);
        }

        input[readonly] {
            background: #f4f7fc;
            color: #8491a5;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 8px;
            padding: 11px 18px;
            font-family: inherit;
            font-size: 12px;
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
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <header class="page-header">
        <h1>Edit Jam Operasional</h1>
        <p>Perbarui jadwal operasional SaVi Ride.</p>
    </header>

    <section class="form-card">

        <form action="update_jam_operasional.php" method="POST">

            <input
                type="hidden"
                name="id_jam"
                value="<?= (int)$jam["id_jam"]; ?>"
            >

            <div class="form-group">
                <label>Hari</label>
                <input
                    type="text"
                    value="<?= htmlspecialchars(ucfirst($jam["hari"])); ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Jam Buka</label>
                <input
                    type="time"
                    name="jam_buka"
                    value="<?= htmlspecialchars(substr($jam["jam_buka"], 0, 5)); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Jam Tutup</label>
                <input
                    type="time"
                    name="jam_tutup"
                    value="<?= htmlspecialchars(substr($jam["jam_tutup"], 0, 5)); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Status Operasional</label>
                <select name="status_buka" required>
                    <option value="1" <?= (int)$jam["status_buka"] === 1 ? "selected" : ""; ?>>
                        Buka
                    </option>

                    <option value="0" <?= (int)$jam["status_buka"] === 0 ? "selected" : ""; ?>>
                        Tutup
                    </option>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>

                <a href="jam_operasional.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </form>

    </section>

</main>

</body>
</html>

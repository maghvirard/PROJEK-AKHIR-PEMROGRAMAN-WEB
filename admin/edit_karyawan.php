<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
    die("ID karyawan tidak valid.");
}

$tokenCSRF = buatTokenCSRF();

$stmt = mysqli_prepare($conn, "
    SELECT e.*, u.nama, u.email, u.no_hp
    FROM employees e
    JOIN users u ON e.id_user = u.id_user
    WHERE e.id_employee = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$karyawan = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$karyawan) {
    die("Data karyawan tidak ditemukan.");
}

function e($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Karyawan - SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #eaf3ff, #fff0f6);
            color: #344054;
        }

        .content {
            margin-left: 260px;
            padding: 35px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h2 {
            color: #245da9;
            margin: 0 0 8px;
            font-size: 25px;
        }

        .page-header p {
            color: #718096;
            margin: 0;
            font-size: 13px;
        }

        .form-card {
            max-width: 850px;
            background: white;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 5px 20px rgba(57, 121, 207, 0.09);
        }

        .info-box {
            background: #eaf3ff;
            border-left: 4px solid #3979cf;
            padding: 17px;
            border-radius: 9px;
            margin-bottom: 25px;
        }

        .info-box p {
            margin: 6px 0;
            font-size: 13px;
        }

        .form-group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #344f73;
        }

        input, textarea, select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d8e3f0;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            background: #fff;
        }

        input:focus, textarea:focus, select:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, 0.10);
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            padding: 11px 20px;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-save {
            background: #3979cf;
            color: white;
        }

        .btn-save:hover {
            background: #245da9;
        }

        .btn-back {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-back:hover {
            background: #ef8eb8;
            color: white;
        }

        @media (max-width: 768px) {
            .content {
                margin-left: 0;
                padding: 20px;
            }

            .form-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="content">

    <div class="page-header">
        <h2>Edit Data Karyawan</h2>
        <p>Perbarui informasi pekerjaan karyawan SaVi Ride.</p>
    </div>

    <div class="form-card">

        <div class="info-box">
            <p><strong>Nama:</strong> <?= e($karyawan["nama"]); ?></p>
            <p><strong>Email:</strong> <?= e($karyawan["email"]); ?></p>
            <p><strong>No. HP:</strong> <?= e($karyawan["no_hp"]); ?></p>
        </div>

        <form action="../actions/update_karyawan.php" method="POST">

            <input type="hidden" name="csrf_token" value="<?= e($tokenCSRF); ?>">

            <input type="hidden" name="id_employee"
                   value="<?= (int)$karyawan["id_employee"]; ?>">

            <div class="form-group">
                <label>Jabatan</label>
                <input type="text" name="jabatan" maxlength="100"
                       value="<?= e($karyawan["jabatan"]); ?>" required>
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat" required><?= e($karyawan["alamat"]); ?></textarea>
            </div>

            <div class="form-group">
                <label>Tanggal Mulai Kerja</label>
                <input type="date" name="tanggal_mulai_kerja"
                       value="<?= e($karyawan["tanggal_mulai_kerja"]); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Status Kerja</label>
                <select name="status_kerja" required>
                    <option value="aktif" <?= $karyawan["status_kerja"] === "aktif" ? "selected" : ""; ?>>
                        Aktif
                    </option>
                    <option value="nonaktif" <?= $karyawan["status_kerja"] === "nonaktif" ? "selected" : ""; ?>>
                        Nonaktif
                    </option>
                </select>
            </div>

            <div class="button-group">
                <button type="submit" class="btn btn-save">
                    Simpan Perubahan
                </button>

                <a href="karyawan.php" class="btn btn-back">
                    Kembali
                </a>
            </div>

        </form>

    </div>

</main>

</body>
</html>

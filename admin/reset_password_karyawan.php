<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

$id_employee = (int)($_GET["id"] ?? $_POST["id_employee"] ?? 0);

if ($id_employee <= 0) {
    header("Location: karyawan.php");
    exit;
}

$error = "";
$berhasil = false;

// Ambil data karyawan dan akun yang terhubung
$stmt = mysqli_prepare($conn, "
    SELECT e.id_employee, e.id_user, u.nama, u.email
    FROM employees e
    INNER JOIN users u ON e.id_user = u.id_user
    WHERE e.id_employee = ? AND u.role = 'karyawan'
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id_employee);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$karyawan = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$karyawan) {
    die("Data karyawan tidak ditemukan.");
}

// Proses penyimpanan password baru
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? "")) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {
        $password = $_POST["password_baru"] ?? "";
        $konfirmasi = $_POST["konfirmasi_password"] ?? "";

        if (strlen($password) < 8) {
            $error = "Password baru minimal 8 karakter.";
        } elseif ($password !== $konfirmasi) {
            $error = "Konfirmasi password tidak cocok.";
        } else {
            mysqli_begin_transaction($conn);

            try {
                // Pastikan akun masih merupakan akun karyawan
                $stmt = mysqli_prepare($conn, "
                    SELECT u.id_user, u.nama
                    FROM employees e
                    INNER JOIN users u ON e.id_user = u.id_user
                    WHERE e.id_employee = ? AND u.role = 'karyawan'
                    FOR UPDATE
                ");

                mysqli_stmt_bind_param($stmt, "i", $id_employee);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $akun = mysqli_fetch_assoc($result);
                mysqli_stmt_close($stmt);

                if (!$akun) {
                    throw new Exception("Akun karyawan tidak ditemukan.");
                }

                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $id_user_target = (int)$akun["id_user"];

                $stmt = mysqli_prepare($conn, "
                    UPDATE users
                    SET password = ?
                    WHERE id_user = ? AND role = 'karyawan'
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "si",
                    $password_hash,
                    $id_user_target
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Password gagal diperbarui.");
                }

                mysqli_stmt_close($stmt);

                // Catat aktivitas admin tanpa menyimpan password
                $id_admin = (int)$_SESSION["id_user"];
                $aktivitas = "Reset password karyawan";
                $detail = "Reset password akun karyawan: " .
                          $akun["nama"] .
                          " (ID User: " . $id_user_target . ")";

                $stmt = mysqli_prepare($conn, "
                    INSERT INTO activity_logs (id_user, aktivitas, detail)
                    VALUES (?, ?, ?)
                ");

                mysqli_stmt_bind_param(
                    $stmt,
                    "iss",
                    $id_admin,
                    $aktivitas,
                    $detail
                );

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception("Log aktivitas gagal disimpan.");
                }

                mysqli_stmt_close($stmt);

                mysqli_commit($conn);

                header("Location: karyawan.php?status=password_berhasil");
                exit;
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                $error = "Password gagal diperbarui. Silakan coba kembali.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Karyawan - SaVi Ride</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 16px;
            background: #eaf3ff;
            font-family: 'Poppins', sans-serif;
            color: #26354a;
        }

        .container {
            width: 100%;
            max-width: 560px;
            margin: 35px auto;
            padding: 30px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(36, 93, 169, 0.10);
        }

        h2 {
            margin: 0 0 8px;
            color: #245da9;
        }

        .deskripsi {
            margin: 0 0 24px;
            color: #718096;
            font-size: 13px;
        }

        .info {
            padding: 15px;
            margin-bottom: 22px;
            border-radius: 10px;
            background: #f1f6ff;
            font-size: 14px;
        }

        .info p {
            margin: 5px 0;
        }

        label {
            display: block;
            margin: 15px 0 7px;
            font-size: 13px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 12px 13px;
            border: 1px solid #d6dfeb;
            border-radius: 9px;
            font-family: inherit;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #3979cf;
        }

        .error {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 8px;
            background: #fff0f0;
            color: #b42318;
            font-size: 13px;
        }

        .catatan {
            margin-top: 12px;
            color: #718096;
            font-size: 12px;
        }

        .tombol {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        .btn {
            display: inline-block;
            padding: 11px 18px;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            text-align: center;
        }

        .btn-simpan {
            flex: 1;
            background: #3979cf;
            color: white;
        }

        .btn-kembali {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <main class="container">
        <h2>Reset Password Karyawan</h2>
        <p class="deskripsi">
            Buat password baru untuk akun karyawan yang dipilih.
        </p>

        <div class="info">
            <p><strong>Nama:</strong>
                <?= htmlspecialchars($karyawan["nama"]) ?>
            </p>
            <p><strong>Email:</strong>
                <?= htmlspecialchars($karyawan["email"]) ?>
            </p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="id_employee"
                   value="<?= $id_employee ?>">

            <input type="hidden" name="csrf_token"
                   value="<?= htmlspecialchars(buatTokenCSRF()) ?>">

            <label for="password_baru">Password Baru</label>
            <input
                type="password"
                id="password_baru"
                name="password_baru"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <label for="konfirmasi_password">Konfirmasi Password Baru</label>
            <input
                type="password"
                id="konfirmasi_password"
                name="konfirmasi_password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <p class="catatan">
                Password minimal 8 karakter. Password baru tidak akan
                ditampilkan atau disimpan sebagai teks biasa.
            </p>

            <div class="tombol">
                <a href="karyawan.php" class="btn btn-kembali">
                    Kembali
                </a>
                <button type="submit" class="btn btn-simpan">
                    Simpan Password Baru
                </button>
            </div>
        </form>
    </main>
</body>
</html>

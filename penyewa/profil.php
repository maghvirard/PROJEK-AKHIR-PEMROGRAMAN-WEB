<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

$id_user = (int) $_SESSION["id_user"];

if (empty($_SESSION["csrf_profil"])) {
    $_SESSION["csrf_profil"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$errors = [];
$pesan = "";

// Ambil data akun
$stmt = mysqli_prepare(
    $conn,
    "SELECT nama, email, no_hp, status
     FROM users
     WHERE id_user = ? AND role = 'penyewa'
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $nama, $email, $no_hp, $status);

if (!mysqli_stmt_fetch($stmt)) {
    mysqli_stmt_close($stmt);
    die("Data profil tidak ditemukan.");
}
mysqli_stmt_close($stmt);

// Proses formulir
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_profil"], $token)) {
        $errors[] = "Permintaan tidak valid. Muat ulang halaman.";
    } else {
        $namaBaru = trim($_POST["nama"] ?? "");
        $emailBaru = trim($_POST["email"] ?? "");
        $hpBaru = trim($_POST["no_hp"] ?? "");

        if ($namaBaru === "" || strlen($namaBaru) > 100) {
            $errors[] = "Nama wajib diisi dan maksimal 100 karakter.";
        }

        if (
            !filter_var($emailBaru, FILTER_VALIDATE_EMAIL) ||
            strlen($emailBaru) > 100
        ) {
            $errors[] = "Alamat email tidak valid.";
        }

        if (strlen($hpBaru) > 20) {
            $errors[] = "Nomor HP maksimal 20 karakter.";
        }

        // Periksa email agar tidak digunakan akun lain
        if (empty($errors)) {
            $cek = mysqli_prepare(
                $conn,
                "SELECT id_user FROM users
                 WHERE email = ? AND id_user <> ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($cek, "si", $emailBaru, $id_user);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {
                $errors[] = "Email sudah digunakan akun lain.";
            }

            mysqli_stmt_close($cek);
        }

        // Simpan profil
        if (empty($errors)) {
            $update = mysqli_prepare(
                $conn,
                "UPDATE users
                 SET nama = ?, email = ?, no_hp = ?
                 WHERE id_user = ? AND role = 'penyewa'"
            );

            mysqli_stmt_bind_param(
                $update,
                "sssi",
                $namaBaru,
                $emailBaru,
                $hpBaru,
                $id_user
            );

            if (mysqli_stmt_execute($update)) {
                mysqli_stmt_close($update);

                $_SESSION["nama"] = $namaBaru;
                $_SESSION["email"] = $emailBaru;
                $_SESSION["csrf_profil"] = bin2hex(random_bytes(32));

                header("Location: profil.php?berhasil=1");
                exit;
            }

            mysqli_stmt_close($update);
            $errors[] = "Profil gagal diperbarui.";
        }
    }
}

// Ambil data terbaru
$stmt = mysqli_prepare(
    $conn,
    "SELECT nama, email, no_hp, status
     FROM users
     WHERE id_user = ? AND role = 'penyewa'
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $nama, $email, $no_hp, $status);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (isset($_GET["berhasil"])) {
    $pesan = "Profil berhasil diperbarui.";
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Profil Saya - SaVi Ride</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Poppins', sans-serif;
    min-height: 100vh;
    color: #34445a;
    background:
        radial-gradient(circle at 10% 10%, #dcecff, transparent 35%),
        radial-gradient(circle at 90% 15%, #ffe1ec, transparent 35%),
        linear-gradient(135deg, #f3f8ff, #fff5f8);
}

.navbar {
    background: white;
    padding: 17px 8%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 3px 18px rgba(50,85,130,.07);
}

.logo {
    color: #4384d1;
    font-size: 27px;
    font-weight: 800;
    text-decoration: none;
    letter-spacing: -1px;
}

.logo span {
    color: #e88eae;
}

.nav-links {
    display: flex;
    align-items: center;
    gap: 22px;
}

.nav-links a {
    color: #63748a;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
}

.nav-links a:hover,
.nav-links a.active {
    color: #4384d1;
}

.logout {
    background: #fff0f5;
    color: #d76f98 !important;
    padding: 10px 17px;
    border-radius: 25px;
}

.container {
    width: min(900px, 90%);
    margin: 45px auto;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    color: #376fae;
    font-size: 28px;
}

.heading p {
    color: #8995a5;
    font-size: 13px;
    margin-top: 5px;
}

.profile-card {
    background: white;
    border: 1px solid #edf0f5;
    border-radius: 23px;
    padding: 35px;
    box-shadow: 0 12px 35px rgba(60,90,130,.08);
}

.identity {
    display: flex;
    align-items: center;
    gap: 22px;
    padding-bottom: 27px;
    border-bottom: 1px solid #edf0f5;
    margin-bottom: 27px;
}

.photo-area {
    text-align: center;
    flex-shrink: 0;
}

.avatar {
    width: 112px;
    height: 112px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: linear-gradient(135deg,#dcecff,#ffe1ec);
    color: #4384d1;
    font-size: 40px;
    font-weight: 700;
    border: 5px solid white;
    box-shadow: 0 3px 15px rgba(60,90,130,.15);
}

.avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.photo-label {
    display: inline-block;
    margin-top: 10px;
    color: #4384d1;
    font-size: 11px;
    font-weight: 600;
    cursor: pointer;
}

.identity h2 {
    color: #376fae;
    font-size: 21px;
}

.identity p {
    color: #8995a5;
    font-size: 12px;
    margin-top: 5px;
}

.account-badge {
    display: inline-block;
    margin-top: 10px;
    padding: 5px 12px;
    border-radius: 20px;
    background: #e8f8ef;
    color: #258653;
    font-size: 11px;
    font-weight: 600;
    text-transform: capitalize;
}

.account-badge.nonaktif {
    background: #fff0f0;
    color: #c44747;
}

.section-title {
    color: #376fae;
    font-size: 15px;
    margin-bottom: 20px;
}

.form-group {
    margin-bottom: 19px;
}

.form-group label {
    display: block;
    color: #526780;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    padding: 13px 15px;
    border: 1px solid #dce5ef;
    border-radius: 11px;
    outline: none;
    font-family: inherit;
    font-size: 13px;
    color: #405873;
    background: #fbfdff;
}

.form-group input:focus {
    border-color: #4384d1;
    box-shadow: 0 0 0 3px rgba(67,132,209,.1);
}

.form-group input[type="file"] {
    background: #f8fbff;
    padding: 11px;
}

.hint {
    display: block;
    color: #9aa5b3;
    font-size: 11px;
    margin-top: 7px;
}

.alert {
    padding: 13px 16px;
    border-radius: 11px;
    margin-bottom: 20px;
    font-size: 12px;
}

.success {
    background: #e8f8ef;
    color: #258653;
}

.error {
    background: #fff0f0;
    color: #c44747;
}

.buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 11px;
    margin-top: 27px;
}

.btn {
    border: none;
    padding: 12px 21px;
    border-radius: 25px;
    font-family: inherit;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
    text-align: center;
}

.primary {
    background: #4384d1;
    color: white;
}

.primary:hover {
    background: #245da9;
}

.secondary {
    background: #fff0f5;
    color: #d76f98;
}

.danger {
    background: #fff0f0;
    color: #c44747;
}

footer {
    text-align: center;
    color: #8b98a8;
    font-size: 11px;
    padding: 20px;
}

@media(max-width:650px) {
    .navbar {
        align-items: flex-start;
        flex-direction: column;
        gap: 13px;
        padding: 15px 6%;
    }

    .nav-links {
        flex-wrap: wrap;
        gap: 13px;
    }

    .container {
        margin: 30px auto;
    }

    .profile-card {
        padding: 23px;
    }

    .identity {
        align-items: flex-start;
        gap: 15px;
    }

    .avatar {
        width: 85px;
        height: 85px;
        font-size: 30px;
    }

    .identity h2 {
        font-size: 17px;
    }

    .buttons {
        flex-direction: column;
    }

    .btn {
        width: 100%;
    }
}
</style>
</head>

<body>

<nav class="navbar">
    <a href="../index.html" class="logo">SaVi<span>Ride</span></a>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="daftar_sepeda.php">Sepeda</a>
        <a href="riwayat.php">Riwayat</a>
        <a href="profil.php" class="active">Profil</a>
        <a href="../actions/logout.php" class="logout">Logout</a>
    </div>
</nav>

<main class="container">

    <div class="heading">
        <h1>Profil Saya</h1>
        <p>Kelola informasi akun SaVi Ride.</p>
    </div>

    <section class="profile-card">

        <div class="identity">

            <div class="photo-area">
                <div class="avatar">
                    <?php echo e(strtoupper(substr($nama, 0, 1))); ?>
                </div>
            </div>

            <div>
                <h2><?php echo e($nama); ?></h2>
                <p><?php echo e($email); ?></p>

                <span class="account-badge <?php echo $status === 'nonaktif' ? 'nonaktif' : ''; ?>">
                    <?php echo e($status); ?>
                </span>
            </div>

        </div>

        <?php if ($pesan !== ""): ?>
            <div class="alert success"><?php echo e($pesan); ?></div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <?php foreach ($errors as $error): ?>
                    <div><?php echo e($error); ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h3 class="section-title">Informasi Pribadi</h3>

        <form method="POST" action="profil.php">

            <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_profil"]); ?>">
            <input type="hidden" name="aksi" value="simpan">


            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama"
                    name="nama"
                    maxlength="100"
                    value="<?php echo e($nama); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    maxlength="100"
                    value="<?php echo e($email); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input
                    type="tel"
                    id="no_hp"
                    name="no_hp"
                    maxlength="20"
                    value="<?php echo e($no_hp); ?>"
                    placeholder="Masukkan nomor HP"
                >
            </div>

            <div class="buttons">
                <button type="submit" class="btn primary">
                    Simpan Perubahan
                </button>

                <a href="dashboard.php" class="btn secondary">
                    Kembali
                </a>
            </div>

        </form>


    </section>

</main>

<footer>
    &copy; 2026 SaVi Ride Â· Padang Bike Rental
</footer>



</body>
</html>

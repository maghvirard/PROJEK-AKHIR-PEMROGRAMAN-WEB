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

function fotoValid($path) {
    return is_string($path) &&
        preg_match('/\Auploads\/profil\/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)\z/i', $path);
}

function hapusFileFoto($path) {
    if (fotoValid($path)) {
        $file = __DIR__ . "/../" . $path;
        if (is_file($file)) {
            unlink($file);
        }
    }
}

$errors = [];
$pesan = "";

// Ambil data akun
$stmt = mysqli_prepare(
    $conn,
    "SELECT nama, email, no_hp, status, foto_profil
     FROM users
     WHERE id_user = ? AND role = 'penyewa'
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result(
    $stmt,
    $nama,
    $email,
    $no_hp,
    $status,
    $foto_profil
);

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

        $aksi = $_POST["aksi"] ?? "simpan";

        // HAPUS FOTO
        if ($aksi === "hapus_foto") {

            $hapus = mysqli_prepare(
                $conn,
                "UPDATE users SET foto_profil = NULL
                 WHERE id_user = ? AND role = 'penyewa'"
            );

            mysqli_stmt_bind_param($hapus, "i", $id_user);

            if (mysqli_stmt_execute($hapus)) {
                mysqli_stmt_close($hapus);
                hapusFileFoto($foto_profil);

                $_SESSION["csrf_profil"] = bin2hex(random_bytes(32));

                header("Location: profil.php?foto_dihapus=1");
                exit;
            }

            mysqli_stmt_close($hapus);
            $errors[] = "Foto profil gagal dihapus.";

        } else {

            $namaBaru = trim($_POST["nama"] ?? "");
            $emailBaru = trim($_POST["email"] ?? "");
            $hpBaru = trim($_POST["no_hp"] ?? "");
            $fotoBaru = $foto_profil;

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

            // Proses unggah foto jika ada file baru
            $fileFotoBaru = null;

            if (
                empty($errors) &&
                isset($_FILES["foto_profil"]) &&
                $_FILES["foto_profil"]["error"] !== UPLOAD_ERR_NO_FILE
            ) {
                $uploadError = $_FILES["foto_profil"]["error"];

                if ($uploadError !== UPLOAD_ERR_OK) {
                    $errors[] = "Foto gagal diunggah. Periksa ukuran file.";
                } elseif ($_FILES["foto_profil"]["size"] > 2 * 1024 * 1024) {
                    $errors[] = "Ukuran foto maksimal 2 MB.";
                } else {
                    $tmp = $_FILES["foto_profil"]["tmp_name"];

                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($tmp);

                    $tipeDiizinkan = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    $infoGambar = @getimagesize($tmp);

                    if (
                        !isset($tipeDiizinkan[$mime]) ||
                        $infoGambar === false ||
                        $infoGambar["mime"] !== $mime
                    ) {
                        $errors[] = "Format foto harus JPG, PNG, atau WebP.";
                    } else {
                        $ekstensi = $tipeDiizinkan[$mime];
                        $namaFile = bin2hex(random_bytes(16)) . "." . $ekstensi;

                        $folderUpload = __DIR__ . "/../uploads/profil";

                        if (!is_dir($folderUpload)) {
                            mkdir($folderUpload, 0755, true);
                        }

                        $tujuan = $folderUpload . "/" . $namaFile;

                        $berhasilPindah = move_uploaded_file($tmp, $tujuan);

                        if (!$berhasilPindah) {
                            error_log(
                                "[SaViRide Upload Profil] " .
                                "folder=" . $folderUpload .
                                " exists=" . (is_dir($folderUpload) ? "yes" : "no") .
                                " writable=" . (is_writable($folderUpload) ? "yes" : "no") .
                                " tmp_exists=" . (is_uploaded_file($tmp) ? "yes" : "no") .
                                " open_basedir=" . ini_get("open_basedir")
                            );
                        }

                        if ($berhasilPindah) {
                            $fotoBaru = "uploads/profil/" . $namaFile;
                            $fileFotoBaru = $tujuan;
                        } else {
                            $errors[] = "Foto gagal disimpan ke folder upload.";
                        }
                    }
                }
            }

            // Simpan profil
            if (empty($errors)) {
                $update = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET nama = ?, email = ?, no_hp = ?, foto_profil = ?
                     WHERE id_user = ? AND role = 'penyewa'"
                );

                mysqli_stmt_bind_param(
                    $update,
                    "ssssi",
                    $namaBaru,
                    $emailBaru,
                    $hpBaru,
                    $fotoBaru,
                    $id_user
                );

                if (mysqli_stmt_execute($update)) {
                    mysqli_stmt_close($update);

                    if ($fileFotoBaru !== null) {
                        hapusFileFoto($foto_profil);
                    }

                    $_SESSION["nama"] = $namaBaru;
                    $_SESSION["email"] = $emailBaru;
                    $_SESSION["csrf_profil"] = bin2hex(random_bytes(32));

                    header("Location: profil.php?berhasil=1");
                    exit;
                }

                mysqli_stmt_close($update);

                if ($fileFotoBaru !== null && is_file($fileFotoBaru)) {
                    unlink($fileFotoBaru);
                }

                $errors[] = "Profil gagal diperbarui.";
            }
        }
    }
}

// Ambil data terbaru setelah proses
$stmt = mysqli_prepare(
    $conn,
    "SELECT nama, email, no_hp, status, foto_profil
     FROM users
     WHERE id_user = ? AND role = 'penyewa'
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result(
    $stmt,
    $nama,
    $email,
    $no_hp,
    $status,
    $foto_profil
);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if (isset($_GET["berhasil"])) {
    $pesan = "Profil berhasil diperbarui.";
} elseif (isset($_GET["foto_dihapus"])) {
    $pesan = "Foto profil berhasil dihapus.";
}

$fotoUrl = fotoValid($foto_profil)
    ? "../" . $foto_profil
    : "";
?>

<!DOCTYPE html>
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
        <p>Kelola informasi akun dan foto profil SaVi Ride.</p>
    </div>

    <section class="profile-card">

        <div class="identity">

            <div class="photo-area">
                <div class="avatar" id="avatarPreview">
                    <?php if ($fotoUrl !== ""): ?>
                        <img src="<?php echo e($fotoUrl); ?>" alt="Foto profil">
                    <?php else: ?>
                        <?php echo e(strtoupper(substr($nama, 0, 1))); ?>
                    <?php endif; ?>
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

        <form method="POST" action="profil.php" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_profil"]); ?>">
            <input type="hidden" name="aksi" value="simpan">

            <div class="form-group">
                <label for="foto_profil">Foto Profil</label>
                <input
                    type="file"
                    id="foto_profil"
                    name="foto_profil"
                    accept="image/jpeg,image/png,image/webp"
                >
                <span class="hint">Format JPG, PNG, atau WebP. Maksimal 2 MB.</span>
            </div>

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

        <?php if ($fotoUrl !== ""): ?>
            <form method="POST" action="profil.php" style="margin-top:12px;"
                  onsubmit="return confirm('Yakin ingin menghapus foto profil?');">

                <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_profil"]); ?>">
                <input type="hidden" name="aksi" value="hapus_foto">

                <button type="submit" class="btn danger">
                    Hapus Foto Profil
                </button>
            </form>
        <?php endif; ?>

    </section>

</main>

<footer>
    &copy; 2026 SaVi Ride Â· Padang Bike Rental
</footer>

<script>
const inputFoto = document.getElementById("foto_profil");
const avatar = document.getElementById("avatarPreview");

inputFoto.addEventListener("change", function () {
    const file = this.files[0];

    if (!file) return;

    if (file.size > 2 * 1024 * 1024) {
        alert("Ukuran foto maksimal 2 MB.");
        this.value = "";
        return;
    }

    const allowed = ["image/jpeg", "image/png", "image/webp"];

    if (!allowed.includes(file.type)) {
        alert("Pilih foto JPG, PNG, atau WebP.");
        this.value = "";
        return;
    }

    const reader = new FileReader();

    reader.onload = function (event) {
        avatar.innerHTML = "";
        const img = document.createElement("img");
        img.src = event.target.result;
        img.alt = "Pratinjau foto profil";
        avatar.appendChild(img);
    };

    reader.readAsDataURL(file);
});
</script>

</body>
</html>

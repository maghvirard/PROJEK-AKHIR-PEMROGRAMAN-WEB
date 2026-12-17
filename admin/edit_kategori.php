<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id_kategori = (int) ($_GET["id"] ?? 0);

if ($id_kategori <= 0) {
    die("ID kategori tidak valid.");
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_kategori, nama_kategori, deskripsi
     FROM bike_categories
     WHERE id_kategori = ?
     LIMIT 1"
);

mysqli_stmt_bind_param($stmt, "i", $id_kategori);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$kategori = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$kategori) {
    die("Kategori tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Kategori - SaVi Ride</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box}
body{margin:0;font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#eaf3ff,#f5f8ff 65%,#fff0f6);color:#24344d}
.main{margin-left:255px;padding:38px;min-height:100vh}
.header{margin-bottom:25px}
.header h1{margin:0 0 8px;color:#245da9;font-size:26px}
.header p{margin:0;color:#718096;font-size:13px}
.form-card{max-width:750px;padding:30px;background:#fff;border-radius:18px;box-shadow:0 8px 25px rgba(36,93,169,.08)}
.form-card h2{margin:0 0 8px;color:#245da9;font-size:19px}
.description{margin:0 0 25px;color:#8290a5;font-size:13px}
.form-group{margin-bottom:20px}
label{display:block;margin-bottom:8px;font-size:13px;font-weight:600}
input,textarea{width:100%;padding:12px 14px;border:1px solid #d9e4f2;border-radius:10px;outline:none;font-family:inherit;font-size:13px}
input:focus,textarea:focus{border-color:#3979cf;box-shadow:0 0 0 3px rgba(57,121,207,.10)}
textarea{min-height:120px;resize:vertical}
.actions{display:flex;gap:12px;margin-top:25px}
.btn{display:inline-block;padding:11px 20px;border:none;border-radius:9px;text-decoration:none;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer}
.btn-primary{color:#fff;background:#3979cf}
.btn-primary:hover{background:#245da9}
.btn-secondary{color:#52647d;background:#edf2f8}
@media(max-width:800px){.main{margin-left:0;padding:22px}.form-card{padding:22px}}
</style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">
    <div class="header">
        <h1>Edit Kategori Sepeda</h1>
        <p>Perbarui informasi kategori sepeda SaVi Ride.</p>
    </div>

    <section class="form-card">
        <h2>Informasi Kategori</h2>
        <p class="description">Ubah data kategori melalui formulir berikut.</p>

        <form action="../actions/update_kategori.php" method="POST">
            <input type="hidden" name="id_kategori"
                   value="<?= (int) $kategori["id_kategori"]; ?>">

            <div class="form-group">
                <label for="nama_kategori">Nama Kategori</label>
                <input
                    type="text"
                    id="nama_kategori"
                    name="nama_kategori"
                    maxlength="100"
                    value="<?= htmlspecialchars($kategori["nama_kategori"], ENT_QUOTES, "UTF-8"); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea id="deskripsi" name="deskripsi"><?= htmlspecialchars($kategori["deskripsi"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="kategori.php" class="btn btn-secondary">Kembali</a>
            </div>
        </form>
    </section>
</main>

</body>
</html>

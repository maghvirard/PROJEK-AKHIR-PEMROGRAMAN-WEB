
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id = (int) ($_GET["id"] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM accessories WHERE id_aksesori = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$aksesoris = mysqli_fetch_assoc($result);

if (!$aksesoris) {
    die("Data aksesoris tidak ditemukan.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Aksesoris - SaVi Ride</title>
</head>
<body>

    <h2>Edit Aksesoris</h2>

    <form action="../actions/update_aksesoris.php" method="POST">

        <input type="hidden" name="id_aksesori"
               value="<?= (int) $aksesoris['id_aksesori']; ?>">

        <label>Nama Aksesoris</label><br>
        <input type="text" name="nama_aksesoris"
               value="<?= htmlspecialchars($aksesoris['nama_aksesori']); ?>"
               maxlength="100" required>
        <br><br>

        <label>Deskripsi</label><br>
        <textarea name="deskripsi"><?= htmlspecialchars($aksesoris['deskripsi'] ?? ''); ?></textarea>
        <br><br>

        <label>Harga Sewa</label><br>
        <input type="number" name="harga" min="0" step="0.01"
               value="<?= htmlspecialchars($aksesoris['harga_sewa']); ?>" required>
        <br><br>

        <label>Stok</label><br>
        <input type="number" name="stok" min="0"
               value="<?= (int) $aksesoris['stok']; ?>" required>
        <br><br>

        <label>Status</label><br>
        <select name="status">
            <option value="tersedia" <?= $aksesoris['status'] === 'tersedia' ? 'selected' : ''; ?>>Tersedia</option>
            <option value="habis" <?= $aksesoris['status'] === 'habis' ? 'selected' : ''; ?>>Habis</option>
            <option value="nonaktif" <?= $aksesoris['status'] === 'nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
        </select>
        <br><br>

        <button type="submit">Simpan Perubahan</button>
        <a href="aksesoris.php">Kembali</a>

    </form>

</body>
</html>

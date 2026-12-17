
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$query = "
    SELECT id_kategori, nama_kategori, deskripsi
    FROM bike_categories
    ORDER BY id_kategori DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data kategori: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Sepeda - SaVi Ride</title>
</head>
<body>

    <h2>Kelola Kategori Sepeda</h2>

    <p>
        <a href="dashboard.php">Kembali ke Dashboard</a> |
        <a href="tambah_kategori.php">Tambah Kategori</a>
    </p>

    <?php if (isset($_GET["status"]) && $_GET["status"] === "berhasil"): ?>
        <p style="color: green;">Data kategori berhasil diproses.</p>
    <?php endif; ?>

    <table border="1" cellpadding="10" cellspacing="0">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Kategori</th>
                <th>Deskripsi</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php $no = 1; ?>
                <?php while ($kategori = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++; ?></td>
                        <td><?= htmlspecialchars($kategori["nama_kategori"]); ?></td>
                        <td><?= htmlspecialchars($kategori["deskripsi"] ?? "-"); ?></td>
                        <td>
                            <a href="edit_kategori.php?id=<?= $kategori["id_kategori"]; ?>">
                                Edit
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="4">Belum ada kategori sepeda.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

</body>
</html>

<?php
mysqli_free_result($result);
?>

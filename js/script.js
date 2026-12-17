console.log("JavaScript SaVi Ride berhasil dimuat!");

// Mengambil semua tombol Pilih Sepeda
const tombolSepeda = document.querySelectorAll(".bike-card .btn-primary");

// Memberikan fungsi pada setiap tombol
tombolSepeda.forEach(function(tombol) {

    tombol.addEventListener("click", function(event) {

        // Mencegah aksi bawaan tombol
        event.preventDefault();

        // Arahkan ke halaman pemesanan
        window.location.href = "penyewa/form_pemesanan.php";

    });

});

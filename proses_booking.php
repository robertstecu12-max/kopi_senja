<?php
session_start();
require_once "koneksi.php";

$createTableSql = "CREATE TABLE IF NOT EXISTS booking_meja (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama_pelanggan VARCHAR(100) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  tanggal_booking DATE NOT NULL,
  jam_booking TIME NOT NULL,
  jumlah_orang TINYINT UNSIGNED NOT NULL,
  nomor_meja VARCHAR(15) NOT NULL,
  catatan VARCHAR(255) DEFAULT NULL,
  status ENUM('pending', 'dikonfirmasi', 'dibatalkan') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_meja_jadwal (nomor_meja, tanggal_booking, jam_booking)
)";
mysqli_query($koneksi, $createTableSql);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php#booking");
    exit;
}

$nama_pelanggan = trim($_POST["nama_pelanggan"] ?? "");
$no_hp          = trim($_POST["no_hp"] ?? "");
$tanggal        = $_POST["tanggal_booking"] ?? "";
$jam            = $_POST["jam_booking"] ?? "";
$jumlah_orang   = (int) ($_POST["jumlah_orang"] ?? 0);
$nomor_meja     = trim($_POST["nomor_meja"] ?? "");
$catatan        = trim($_POST["catatan"] ?? "");

if (
    $nama_pelanggan === "" ||
    $no_hp === "" ||
    $tanggal === "" ||
    $jam === "" ||
    $nomor_meja === "" ||
    $jumlah_orang < 1 ||
    $jumlah_orang > 20
) {
    $_SESSION["booking_error"] = "Mohon lengkapi semua field booking dengan benar.";
    header("Location: index.php#booking");
    exit;
}

if (strlen($jam) === 5) {
    $jam .= ":00";
}

$catatan_db = $catatan === "" ? null : $catatan;

$sql = "INSERT INTO booking_meja
        (nama_pelanggan, no_hp, tanggal_booking, jam_booking, jumlah_orang, nomor_meja, catatan)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = mysqli_prepare($koneksi, $sql);
mysqli_stmt_bind_param(
    $stmt,
    "ssssiss",
    $nama_pelanggan,
    $no_hp,
    $tanggal,
    $jam,
    $jumlah_orang,
    $nomor_meja,
    $catatan_db
);

if (mysqli_stmt_execute($stmt)) {
    $_SESSION["booking_success"] = "Booking meja $nomor_meja untuk $nama_pelanggan berhasil disimpan.";
} elseif (mysqli_errno($koneksi) === 1062) {
    $_SESSION["booking_error"] = "Meja $nomor_meja sudah dibooking pada tanggal dan jam tersebut.";
} else {
    $_SESSION["booking_error"] = "Gagal menyimpan booking: " . mysqli_error($koneksi);
}

mysqli_stmt_close($stmt);
mysqli_close($koneksi);

header("Location: index.php#booking");
exit;
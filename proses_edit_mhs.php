<?php
// proses_edit.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";


if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_simpan'])) {
    header("Location: mahasiswa.php");
    exit();
}

$nim      = trim($_POST['nim'] ?? '');
$nama     = sanitize_input($_POST['nama'] ?? '');
$kota    = sanitize_input($_POST['kota'] ?? '');

if (empty($nim) || empty($nama) || empty($kota)) {
    die("Error: NIM, Nama, dan Kota wajib diisi!");
}

$sql  = "UPDATE mahasiswa SET nama = ?, kota = ? WHERE nim = ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("sss", $nama, $kota, $nim);

if ($stmt->execute()) {
    $stmt->close();
    $koneksi->close();
    header("Location: mahasiswa.php?msg=updated");
    exit();
} else {
    $stmt->close();
    $koneksi->close();
    die("Gagal memperbarui data.");
}
?>
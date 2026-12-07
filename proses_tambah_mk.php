<?php
// proses_daftar.php
declare(strict_types=1);
require_once "koneksi.php";
require_once "helpers.php";


if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_daftar_mk'])) {
    header("Location: tambah_mk.php");
    exit();
}

// 1. Tangkap & sanitasi input teks
$kodeRaw = trim($_POST['kodeMk'] ?? '');
$namaMk = sanitize_input($_POST['namaMk'] ?? '');
$sks = $_POST['sks'] ?? '';

if (!validate_kode($kodeRaw) || empty($namaMk) || empty($sks)) {
    die("Error: Pastikan kode MK (6 Karakter), Nama, dan SKS terisi dengan benar!");
}

// 3. Simpan ke Database menggunakan Prepared Statement
$sql = "INSERT INTO matakuliah (kodeMk, namaMk, sks) VALUES (?, ?, ?)";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("sss", $kodeRaw, $namaMk, $sks);

if ($stmt->execute()) { //jika data berhasil disimpan ke DB, maka akan mengarah ke halaman index.php dengan status added
    $stmt->close();
    $koneksi->close();
    header("Location: matakuliah.php?msg=added");
    exit();
} else {
    // Jika gagal simpan ke DB (misal NIM duplikat), hapus foto yang terlanjur terunggah!
    $errorMsg = $stmt->error;
    $stmt->close();
    $koneksi->close();
    die("Gagal menyimpan data ke database: " . htmlspecialchars($errorMsg));
}
?>
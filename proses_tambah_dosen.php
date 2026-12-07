<?php
// proses_daftar.php
declare(strict_types=1);
require_once "koneksi.php";
require_once "helpers.php";


if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_daftar_dosen'])) {
    header("Location: tambah_dosen.php");
    exit();
}

// 1. Tangkap & sanitasi input teks
$nikRaw = trim($_POST['nik'] ?? '');
$namaDosen = sanitize_input_dosen($_POST['namaDosen'] ?? '');

if (!validate_nik($nikRaw) || empty($namaDosen)) {
    die("Error: Pastikan NIK (7 karakter), dan Nama terisi dengan benar!");
}

// 3. Simpan ke Database menggunakan Prepared Statement
$sql = "INSERT INTO dosen (nik, namaDosen) VALUES (?, ?)";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("ss", $nikRaw, $namaDosen);

if ($stmt->execute()) { //jika data berhasil disimpan ke DB, maka akan mengarah ke halaman index.php dengan status added
    $stmt->close();
    $koneksi->close();
    header("Location: dosen.php?msg=added");
    exit();
} else {
    // Jika gagal simpan ke DB (misal NIM duplikat), hapus foto yang terlanjur terunggah!
    $errorMsg = $stmt->error;
    $stmt->close();
    $koneksi->close();
    die("Gagal menyimpan data ke database: " . htmlspecialchars($errorMsg));
}
?>
<?php
// proses_edit.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";


if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_simpan_dosen'])) {
    header("Location: dosen.php");
    exit();
}

$nik      = trim($_POST['nik'] ?? '');
$namaDosen     = sanitize_input($_POST['namaDosen'] ?? '');

if (empty($nik) || empty($namaDosen)) {
    die("Error: NIM, dan Nama wajib diisi!");
}

$sql  = "UPDATE dosen SET nama = ? WHERE nik = ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("ss", $nama, $nim);

if ($stmt->execute()) {
    $stmt->close();
    $koneksi->close();
    header("Location: dosen.php?msg=updated");
    exit();
} else {
    $stmt->close();
    $koneksi->close();
    die("Gagal memperbarui data.");
}
?>
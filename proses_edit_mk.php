<?php
// proses_edit.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";


if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_simpan_mk'])) {
    header("Location: matakuliah.php");
    exit();
}

$kodeMk      = trim($_POST['kodeMk'] ?? '');
$namaMk     = sanitize_input($_POST['namaMk'] ?? '');
$sks    = sanitize_input($_POST['sks'] ?? '');

if (empty($kodeMk) || empty($namaMk) || empty($sks)) {
    die("Error: kodeMk, namaMk, dan sks wajib diisi!");
}

$sql  = "UPDATE matakuliah SET namaMk = ?, sks = ? WHERE kodeMk = ?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param("sss", $namaMk, $sks, $kodeMk);

if ($stmt->execute()) {
    $stmt->close();
    $koneksi->close();
    header("Location: matakuliah.php?msg=updated");
    exit();
} else {
    $stmt->close();
    $koneksi->close();
    die("Gagal memperbarui data.");
}
?>
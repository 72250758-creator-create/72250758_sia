<?php
// delete.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";

if (!isset($_GET['nik']) || trim((string)$_GET['nik']) === '') {
    die("Error: Parameter NIK tidak ditemukan!");
}

$nikTarget = trim((string)$_GET['nik']);

// 1. Cek apakah data mahasiswa dengan NIM tersebut ada
$stmtCek = $koneksi->prepare("SELECT nik FROM dosen WHERE nik = ?");
if (!$stmtCek) {
    die("Error prepare query: " . $koneksi->error);
}
$stmtCek->bind_param("s", $nikTarget);
$stmtCek->execute();
$resultCek = $stmtCek->get_result();

if ($resultCek->num_rows === 0) {
    $stmtCek->close();
    $koneksi->close();
    die("Error: Data dosen tidak ditemukan!");
}
$stmtCek->close();

// 2. Hapus record dari database
$stmtDelete = $koneksi->prepare("DELETE FROM dosen WHERE nik = ?");
if (!$stmtDelete) {
    die("Error prepare delete: " . $koneksi->error);
}
$stmtDelete->bind_param("s", $nikTarget);

if (!$stmtDelete->execute()) {
    $errorMsg = $stmtDelete->error;
    $stmtDelete->close();
    $koneksi->close();
    die("Gagal menghapus data: " . $errorMsg);
}

$stmtDelete->close();
$koneksi->close();

header("Location: dosen.php?msg=deleted");
exit();
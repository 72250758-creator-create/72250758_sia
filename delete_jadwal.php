<?php
// delete_jadwal.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_role(['dosen']);

if (!isset($_GET['jadwalId']) || trim((string)$_GET['jadwalId']) === '' || !ctype_digit((string)$_GET['jadwalId'])) {
    die("Error: Parameter jadwalId tidak valid!");
}

$jadwalId = (int)$_GET['jadwalId'];

$stmtCek = $koneksi->prepare("SELECT jadwalId FROM jadwal WHERE jadwalId = ?");
if (!$stmtCek) {
    die("Error prepare cek: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
}
$stmtCek->bind_param("i", $jadwalId);
$stmtCek->execute();
$resCek = $stmtCek->get_result();

if ($resCek->num_rows === 0) {
    $stmtCek->close();
    $koneksi->close();
    die("Error: Data jadwal tidak ditemukan!");
}
$stmtCek->close();

$stmtDel = $koneksi->prepare("DELETE FROM jadwal WHERE jadwalId = ?");
if (!$stmtDel) {
    die("Error prepare delete: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
}
$stmtDel->bind_param("i", $jadwalId);

if (!$stmtDel->execute()) {
    $err = $stmtDel->error;
    $stmtDel->close();
    $koneksi->close();
    die("Gagal menghapus jadwal: " . htmlspecialchars($err, ENT_QUOTES, 'UTF-8'));
}

$stmtDel->close();
$koneksi->close();

header("Location: jadwal.php?status=deleted");
exit();
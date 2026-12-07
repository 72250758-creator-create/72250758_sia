<?php
// delete_registrasi.php
declare(strict_types=1);

require_once "registrasi_auth.php";
[$role, $nimSession] = resolve_actor_registrasi();

$noReg = trim((string)($_GET['noReg'] ?? ''));
if ($noReg === '') {
    header("Location: registrasi.php?status=invalid");
    exit();
}

$dataReg = ambil_registrasi_terotorisasi($koneksi, $noReg, $role, $nimSession);
if (!$dataReg) {
    $koneksi->close();
    header("Location: registrasi.php?status=not_found");
    exit();
}

try {
    $koneksi->begin_transaction();

    // 1. Hapus item KRS/KHS terkait nomor registrasi ini
    $stmtKrs = $koneksi->prepare("DELETE FROM krskhs WHERE noReg = ?");
    if (!$stmtKrs) {
        throw new RuntimeException("Gagal menyiapkan hapus KRS/KHS: " . $koneksi->error);
    }
    $stmtKrs->bind_param("s", $noReg);
    $stmtKrs->execute();
    $stmtKrs->close();

    // 2. Hapus data registrasi (sertakan filter nim jika role mahasiswa)
    if ($role === 'mahasiswa') {
        $stmtDel = $koneksi->prepare("DELETE FROM registrasi WHERE noReg = ? AND nim = ?");
        if (!$stmtDel) {
            throw new RuntimeException("Gagal menyiapkan hapus registrasi: " . $koneksi->error);
        }
        $stmtDel->bind_param("ss", $noReg, $nimSession);
    } else {
        $stmtDel = $koneksi->prepare("DELETE FROM registrasi WHERE noReg = ?");
        if (!$stmtDel) {
            throw new RuntimeException("Gagal menyiapkan hapus registrasi: " . $koneksi->error);
        }
        $stmtDel->bind_param("s", $noReg);
    }

    $stmtDel->execute();
    $terhapus = $stmtDel->affected_rows;
    $stmtDel->close();

    $koneksi->commit();
    $koneksi->close();

    if ($terhapus > 0) {
        header("Location: registrasi.php?status=deleted");
    } else {
        header("Location: registrasi.php?status=not_found");
    }
    exit();
} catch (Throwable $e) {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        try {
            $koneksi->rollback();
        } catch (Throwable $ignored) {
        }
        $koneksi->close();
    }
    die("Gagal menghapus registrasi: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
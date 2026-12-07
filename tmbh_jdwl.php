<?php
// tambah_jadwal.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_role(['dosen']);

$mkList = $koneksi->query("SELECT kodeMk, namaMk FROM matakuliah ORDER BY kodeMk ASC");
$dosenList = $koneksi->query("SELECT nik, namaDosen FROM dosen ORDER BY namaDosen ASC");
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tambah Jadwal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0 fw-bold">Form Tambah Jadwal</h5>
                </div>
                <div class="card-body">
                    <form action="proses_tmbh_jdwl.php" method="POST">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Hari</label>
                                <select name="hari" class="form-select" required>
                                    <option value="">-- Pilih Hari --</option>
                                    <option value="Senin">Senin</option>
                                    <option value="Selasa">Selasa</option>
                                    <option value="Rabu">Rabu</option>
                                    <option value="Kamis">Kamis</option>
                                    <option value="Jumat">Jumat</option>
                                    <option value="Sabtu">Sabtu</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Waktu</label>
                                <input type="text" name="waktu" class="form-control" value="07:30-10:00" maxlength="11" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mata Kuliah</label>
                            <select name="kodeMk" class="form-select" required>
                                <option value="">-- Pilih Mata Kuliah --</option>
                                <?php while ($mk = $mkList->fetch_assoc()): ?>
                                    <option value="<?= htmlspecialchars((string)$mk['kodeMk'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string)$mk['kodeMk'] . ' - ' . (string)$mk['namaMk'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Grup</label>
                                <input type="text" name="grup" class="form-control" value="A" maxlength="1" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Dosen Pengampu</label>
                                <select name="nik" class="form-select" required>
                                    <option value="">-- Pilih Dosen --</option>
                                    <?php while ($dsn = $dosenList->fetch_assoc()): ?>
                                        <option value="<?= htmlspecialchars((string)$dsn['nik'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars((string)$dsn['nik'] . ' - ' . (string)$dsn['namaDosen'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ruang</label>
                            <input type="text" name="ruang" class="form-control" maxlength="25" required>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="jadwal.php" class="btn btn-outline-secondary">Kembali</a>
                            <button type="submit" name="btn_simpan_jadwal" class="btn btn-primary fw-bold">Simpan Jadwal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
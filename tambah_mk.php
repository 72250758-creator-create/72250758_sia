<?php
// daftar.php
declare(strict_types=1);
require_once "helpers.php";

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Matakuliah Baru - SIUKDW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-primary text-white py-3 rounded-top-4">
                        <h4 class="mb-0 fw-bold">Form Tambah Data Matakuliah</h4>
                    </div>
                    <div class="card-body p-4">
                        <!-- WAJIB enctype="multipart/form-data" untuk upload file -->
                        <form action="proses_tambah_mk.php" method="POST">
                            <div class="mb-3">
                                <label for="nim" class="form-label fw-semibold">Kode MK (6 Karakter)</label>
                                <input type="text" class="form-control" id="kodeMk" name="kodeMk" maxlength="6" required>
                            </div>
                            <div class="mb-3">
                                <label for="nama" class="form-label fw-semibold">Nama MK</label>
                                <input type="text" class="form-control" id="namaMk" name="namaMk" maxlength="100" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">SKS</label>
                                <input type="number" class="form-control" name="sks" min="1" max="10"
                                    value="<?= htmlspecialchars((string) $data['sks'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="matakuliah.php" class="btn btn-outline-secondary">Kembali</a>
                                <button type="submit" name="btn_daftar_mk" class="btn btn-primary fw-bold px-4">Simpan Data</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
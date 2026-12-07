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
    <title>Tambah Mahasiswa Baru - SIUKDW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-primary text-white py-3 rounded-top-4">
                        <h4 class="mb-0 fw-bold">Form Tambah Data Mahasiswa</h4>
                    </div>
                    <div class="card-body p-4">
                        <!-- WAJIB enctype="multipart/form-data" untuk upload file -->
                        <form action="proses_tambah_mhs.php" method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label for="nim" class="form-label fw-semibold">NIM (8 Digit Angka)</label>
                                <input type="text" class="form-control" id="nim" name="nim" pattern="[0-9]{8}" maxlength="8" required>
                            </div>
                            <div class="mb-3">
                                <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" maxlength="100" required>
                            </div>
                            <div class="mb-3">
                                <label for="kota" class="form-label fw-semibold">Kota</label>
                                <select class="form-select" id="prodi" name="kota" required>
                                    <option value="">-- Pilih Kota --</option>
                                    <option value="yogyakarta">Yogyakarta</option>
                                    <option value="semarang">Semarang</option>
                                    <option value="solo">Solo</option>
                                    <option value="magelang">Magelang</option>
                                    <option value="klaten">Klaten</option>
                                    <option value="purwokerto">Purwokerto</option>
                                    <option value="surabaya">Surabaya</option>
                                    <option value="madiun">Madiun</option>
                                    <option value="salatiga">Salatiga</option>
                                    <option value="bantul">Bantul</option>
                                </select>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="mahasiswa.php" class="btn btn-outline-secondary">Kembali</a>
                                <button type="submit" name="btn_daftar" class="btn btn-primary fw-bold px-4">Simpan Data</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
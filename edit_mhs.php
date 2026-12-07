<?php
// edit.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";


if (!isset($_GET['nim']) || empty($_GET['nim'])) {
    die("Error: Parameter NIM tidak ditemukan!");
}

$nimTarget = $_GET['nim'];
$stmt = $koneksi->prepare("SELECT nim, nama, kota FROM mahasiswa WHERE nim = ?");
$stmt->bind_param("s", $nimTarget);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: Data mahasiswa tidak ditemukan!");
}

$data = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Mahasiswa SIUKDW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-primary text-dark py-3 rounded-top-4">
                    <h4 class="mb-0 fw-bold">Edit Data Mahasiswa</h4>
                </div>
                <div class="card-body p-4">
                    <form action="proses_edit_mhs.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">NIM</label>
                            <input type="text" class="form-control bg-light" name="nim" value="<?= htmlspecialchars($data['nim']) ?>" readonly>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" value="<?= htmlspecialchars($data['nama']) ?>" required>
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
                            <a href="mahasiswa.php" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" name="btn_simpan" class="btn btn-primary fw-bold px-4">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
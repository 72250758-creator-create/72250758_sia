<?php
// edit.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";


if (!isset($_GET['kodeMk']) || empty($_GET['kodeMk'])) {
    die("Error: Parameter Kode MK tidak ditemukan!");
}

$kodeTarget = $_GET['kodeMk'];
$stmt = $koneksi->prepare("SELECT kodeMk, namaMk, sks FROM matakuliah WHERE kodeMk = ?");
$stmt->bind_param("s", $kodeTarget);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Error: Data matakuliah tidak ditemukan!");
}

$data = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Matakuliah SIUKDW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-primary text-dark py-3 rounded-top-4">
                        <h4 class="mb-0 fw-bold">Edit Data Matakuliah</h4>
                    </div>
                    <div class="card-body p-4">
                        <form action="proses_edit_mk.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Kode MK</label>
                                <input type="text" class="form-control bg-light" name="kodeMk"
                                    value="<?= htmlspecialchars($data['kodeMk']) ?>" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Matakuliah</label>
                                <input type="text" class="form-control" name="namaMk"
                                    value="<?= htmlspecialchars($data['namaMk']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold">SKS</label>
                                <input type="number" class="form-control" name="sks" min="1" max="10"
                                    value="<?= htmlspecialchars((string) $data['sks'], ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="d-flex justify-content-between">
                                <a href="matakuliah.php" class="btn btn-outline-secondary">Batal</a>
                                <button type="submit" name="btn_simpan_mk" class="btn btn-primary fw-bold px-4">Simpan
                                    Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>
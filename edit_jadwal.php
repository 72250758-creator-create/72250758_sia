<?php
// edit_jadwal.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_role(['dosen']);

if (!isset($_GET['jadwalId']) || trim((string)$_GET['jadwalId']) === '' || !ctype_digit((string)$_GET['jadwalId'])) {
    die("Error: Parameter jadwalId tidak valid!");
}

$jadwalId = (int)$_GET['jadwalId'];

// Ambil data jadwal yang akan diedit
$stmt = $koneksi->prepare("SELECT jadwalId, hari, waktu, kodeMk, grup, nik, ruang FROM jadwal WHERE jadwalId = ?");
if (!$stmt) {
    die("Error prepare query jadwal: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
}
$stmt->bind_param("i", $jadwalId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $koneksi->close();
    die("Error: Data jadwal tidak ditemukan!");
}

$data = $result->fetch_assoc();
$stmt->close();

// Ambil daftar matakuliah dan dosen untuk pilihan dropdown
$mkList = $koneksi->query("SELECT kodeMk, namaMk FROM matakuliah ORDER BY kodeMk ASC");
$dosenList = $koneksi->query("SELECT nik, namaDosen FROM dosen ORDER BY namaDosen ASC");

$hariOpsi = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Jadwal Perkuliahan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-7">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-primary text-white py-3 rounded-top-4">
                    <h4 class="mb-0 fw-bold">Edit Jadwal Perkuliahan</h4>
                </div>
                <div class="card-body p-4">
                    <form action="proses_edit_jdwl.php" method="POST">
                        <input type="hidden" name="jadwalId" value="<?= htmlspecialchars((string)$data['jadwalId'], ENT_QUOTES, 'UTF-8') ?>">

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Hari</label>
                                <select name="hari" class="form-select" required>
                                    <option value="">-- Pilih Hari --</option>
                                    <?php foreach ($hariOpsi as $hariItem): ?>
                                        <option value="<?= htmlspecialchars($hariItem, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= ((string)($data['hari'] ?? '') === $hariItem) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($hariItem, ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Waktu</label>
                                <input type="text" name="waktu" class="form-control" maxlength="11"
                                       value="<?= htmlspecialchars((string)($data['waktu'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Mata Kuliah</label>
                            <select name="kodeMk" class="form-select" required>
                                <option value="">-- Pilih Mata Kuliah --</option>
                                <?php while ($mk = $mkList->fetch_assoc()): ?>
                                    <?php $kodeVal = (string)$mk['kodeMk']; ?>
                                    <option value="<?= htmlspecialchars($kodeVal, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= ((string)($data['kodeMk'] ?? '') === $kodeVal) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($kodeVal . ' - ' . (string)$mk['namaMk'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Grup</label>
                                <input type="text" name="grup" class="form-control" maxlength="1"
                                       value="<?= htmlspecialchars((string)($data['grup'] ?? 'A'), ENT_QUOTES, 'UTF-8') ?>" required>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Dosen Pengampu</label>
                                <select name="nik" class="form-select" required>
                                    <option value="">-- Pilih Dosen --</option>
                                    <?php while ($dsn = $dosenList->fetch_assoc()): ?>
                                        <?php $nikVal = (string)$dsn['nik']; ?>
                                        <option value="<?= htmlspecialchars($nikVal, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= ((string)($data['nik'] ?? '') === $nikVal) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($nikVal . ' - ' . (string)$dsn['namaDosen'], ENT_QUOTES, 'UTF-8') ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Ruang</label>
                            <input type="text" name="ruang" class="form-control" maxlength="25"
                                   value="<?= htmlspecialchars((string)($data['ruang'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="jadwal.php" class="btn btn-outline-secondary">Batal</a>
                            <button type="submit" name="btn_edit_jadwal" class="btn btn-primary fw-bold px-4">Simpan Perubahan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $koneksi->close(); ?>
</body>
</html>
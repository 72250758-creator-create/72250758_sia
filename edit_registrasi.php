<?php
// edit_registrasi.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['biro', 'mahasiswa']);
}

$role = siukdw_role();
$nimSesi = trim((string)($_SESSION['nim'] ?? ''));

if ($role === 'mahasiswa') {
    if ($nimSesi === '') {
        $namaSesi = trim((string)($_SESSION['nama'] ?? $_SESSION['username'] ?? ''));
        if ($namaSesi !== '') {
            $stCari = $koneksi->prepare("SELECT nim FROM mahasiswa WHERE LOWER(TRIM(nama)) = LOWER(TRIM(?)) LIMIT 1");
            if ($stCari) {
                $stCari->bind_param("s", $namaSesi);
                $stCari->execute();
                if ($rCari = $stCari->get_result()->fetch_assoc()) {
                    $nimSesi = trim((string)($rCari['nim'] ?? ''));
                    $_SESSION['nim'] = $nimSesi;
                }
                $stCari->close();
            }
        }
    }
    if ($nimSesi === '') {
        die("Error: NIM pada sesi mahasiswa tidak ditemukan.");
    }
}

$noReg = trim((string)($_GET['noReg'] ?? $_POST['noReg'] ?? ''));
if ($noReg === '') {
    header("Location: registrasi.php?status=invalid");
    exit();
}

$stReg = $koneksi->prepare("SELECT noReg, tanggal, nim FROM registrasi WHERE noReg = ? LIMIT 1");
$stReg->bind_param("s", $noReg);
$stReg->execute();
$dataReg = $stReg->get_result()->fetch_assoc();
$stReg->close();

if (!$dataReg) {
    $koneksi->close();
    die("Error: Data registrasi tidak ditemukan.");
}

$nimPemilik = (string)($dataReg['nim'] ?? '');
if ($role === 'mahasiswa' && $nimPemilik !== $nimSesi) {
    http_response_code(403);
    $koneksi->close();
    die("Error: Anda tidak berhak mengubah data registrasi milik mahasiswa lain.");
}

// Ambil jadwal yang sudah terdaftar di krskhs untuk noReg ini
$selectedJadwal = [];
$stEks = $koneksi->prepare("SELECT jadwalId FROM krskhs WHERE noReg = ?");
$stEks->bind_param("s", $noReg);
$stEks->execute();
$resEks = $stEks->get_result();
while ($rEks = $resEks->fetch_assoc()) {
    $selectedJadwal[] = (string)$rEks['jadwalId'];
}
$stEks->close();

// Ambil semua jadwal mata kuliah
$daftarJadwal = [];
$resJadwal = $koneksi->query(
    "SELECT j.jadwalId, j.hari, j.waktu, j.grup, j.ruang,
            mk.kodeMk, mk.namaMk, mk.sks, d.namaDosen
     FROM jadwal j
     INNER JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
     LEFT JOIN dosen d ON j.nik = d.nik
     ORDER BY mk.kodeMk ASC, j.grup ASC, j.jadwalId ASC"
);
if ($resJadwal) {
    while ($j = $resJadwal->fetch_assoc()) {
        $daftarJadwal[] = $j;
    }
}

$errorMsg = '';
$tanggalInput = (string)($dataReg['tanggal'] ?? date('Y-m-d'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggalBaru = trim((string)($_POST['tanggal'] ?? ''));
    $nimBaru = ($role === 'mahasiswa')
        ? $nimSesi
        : trim((string)($_POST['nim'] ?? $nimPemilik));

    $rawJadwal = $_POST['jadwal_ids'] ?? [];
    $selectedJadwal = [];
    if (is_array($rawJadwal)) {
        foreach ($rawJadwal as $jid) {
            $jidClean = trim((string)$jid);
            if ($jidClean !== '') {
                $selectedJadwal[] = $jidClean;
            }
        }
        $selectedJadwal = array_values(array_unique($selectedJadwal));
    }

    if ($tanggalBaru === '' || $nimBaru === '') {
        $errorMsg = "Tanggal dan NIM wajib diisi.";
    } elseif (empty($selectedJadwal)) {
        $errorMsg = "Pilih minimal satu mata kuliah/jadwal untuk KRS/KHS.";
    } else {
        try {
            $koneksi->begin_transaction();

            $stUpd = $koneksi->prepare("UPDATE registrasi SET tanggal = ?, nim = ? WHERE noReg = ?");
            if (!$stUpd) {
                throw new RuntimeException("Gagal menyiapkan update registrasi: " . $koneksi->error);
            }
            $stUpd->bind_param("sss", $tanggalBaru, $nimBaru, $noReg);
            $stUpd->execute();
            $stUpd->close();

            // Ganti item krskhs untuk noReg ini sesuai pilihan terbaru
            $stDelKrs = $koneksi->prepare("DELETE FROM krskhs WHERE noReg = ?");
            if (!$stDelKrs) {
                throw new RuntimeException("Gagal menyiapkan reset krskhs: " . $koneksi->error);
            }
            $stDelKrs->bind_param("s", $noReg);
            $stDelKrs->execute();
            $stDelKrs->close();

            $stInsKrs = $koneksi->prepare("INSERT INTO krskhs (noReg, jadwalId) VALUES (?, ?)");
            if (!$stInsKrs) {
                throw new RuntimeException("Gagal menyiapkan insert krskhs: " . $koneksi->error);
            }
            foreach ($selectedJadwal as $jidVal) {
                if (ctype_digit($jidVal)) {
                    $jidInt = (int)$jidVal;
                    $stInsKrs->bind_param("si", $noReg, $jidInt);
                } else {
                    $stInsKrs->bind_param("ss", $noReg, $jidVal);
                }
                $stInsKrs->execute();
            }
            $stInsKrs->close();

            $koneksi->commit();
            $koneksi->close();

            header("Location: registrasi.php?status=updated");
            exit();
        } catch (Throwable $e) {
            try {
                $koneksi->rollback();
            } catch (Throwable $ignored) {
            }
            $errorMsg = "Gagal memperbarui registrasi & KRS: " . $e->getMessage();
        }
    }
    $tanggalInput = $tanggalBaru;
}

siukdw_render_header("Edit Registrasi & Mata Kuliah");
siukdw_render_sidebar("registrasi");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            Edit Registrasi (#<?= htmlspecialchars($noReg, ENT_QUOTES, 'UTF-8') ?>) &amp; Mata Kuliah KRS/KHS
        </div>
        <div class="card-body">
            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="noReg" value="<?= htmlspecialchars($noReg, ENT_QUOTES, 'UTF-8') ?>">

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">No. Registrasi</label>
                        <input type="text" class="form-control bg-light" readonly
                            value="<?= htmlspecialchars($noReg, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="tanggal" class="form-label fw-semibold">Tanggal</label>
                        <input type="date" id="tanggal" name="tanggal" class="form-control" required
                            value="<?= htmlspecialchars($tanggalInput, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="nim" class="form-label fw-semibold">NIM</label>
                        <?php if ($role === 'mahasiswa'): ?>
                            <input type="text" id="nim" class="form-control bg-light" readonly
                                value="<?= htmlspecialchars($nimPemilik, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="nim" value="<?= htmlspecialchars($nimPemilik, ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <input type="text" id="nim" name="nim" class="form-control" required
                                value="<?= htmlspecialchars($nimPemilik, ENT_QUOTES, 'UTF-8') ?>">
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-semibold mb-0">Mata Kuliah / Jadwal di KRS/KHS</label>
                        <span class="badge bg-primary" id="ringkasanSks">Dipilih: 0 MK | Total: 0 SKS</span>
                    </div>

                    <div class="table-responsive border rounded p-2 bg-white">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 5%;" class="text-center">Pilih</th>
                                    <th style="width: 12%;">Kode MK</th>
                                    <th style="width: 28%;">Mata Kuliah</th>
                                    <th style="width: 7%;" class="text-center">SKS</th>
                                    <th style="width: 8%;" class="text-center">Grup</th>
                                    <th style="width: 20%;">Hari &amp; Waktu</th>
                                    <th style="width: 19%;">Ruang / Dosen</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daftarJadwal as $jdw): ?>
                                    <?php
                                    $jidStr = (string)$jdw['jadwalId'];
                                    $sksVal = (int)($jdw['sks'] ?? 0);
                                    $checked = in_array($jidStr, $selectedJadwal, true) ? 'checked' : '';
                                    ?>
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input cb-jadwal"
                                                name="jadwal_ids[]"
                                                value="<?= htmlspecialchars($jidStr, ENT_QUOTES, 'UTF-8') ?>"
                                                data-sks="<?= $sksVal ?>" <?= $checked ?>>
                                        </td>
                                        <td><?= htmlspecialchars((string)($jdw['kodeMk'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)($jdw['namaMk'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center"><?= $sksVal ?></td>
                                        <td class="text-center"><?= htmlspecialchars((string)($jdw['grup'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)($jdw['hari'] ?? '-') . ', ' . (string)($jdw['waktu'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars((string)($jdw['ruang'] ?? '-') . ' / ' . (string)($jdw['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="registrasi.php" class="btn btn-secondary btn-sm fw-semibold">Kembali</a>
                    <button type="submit" class="btn btn-warning btn-sm fw-semibold">Update Registrasi &amp; KRS</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkboxes = document.querySelectorAll('.cb-jadwal');
    const badge = document.getElementById('ringkasanSks');

    function updateRingkasan() {
        let jmlMk = 0;
        let totalSks = 0;
        checkboxes.forEach((cb) => {
            if (cb.checked) {
                jmlMk++;
                totalSks += parseInt(cb.dataset.sks || '0', 10) || 0;
            }
        });
        if (badge) {
            badge.textContent = `Dipilih: ${jmlMk} MK | Total: ${totalSks} SKS`;
        }
    }

    checkboxes.forEach((cb) => cb.addEventListener('change', updateRingkasan));
    updateRingkasan();
});
</script>
<?php
$koneksi->close();
siukdw_render_footer("", "");
?>
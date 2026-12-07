<?php
// tambah_registrasi.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['biro', 'mahasiswa']);
}

$role = siukdw_role();
$nimSesi = trim((string)($_SESSION['nim'] ?? ''));

if ($role === 'mahasiswa') {
    if ($nimSesi === '') {$namaSesi = trim((string)($_SESSION['nama'] ?? $_SESSION['username'] ?? ''));
        if ($namaSesi !== '') {
            $stCari =$koneksi->prepare("SELECT nim FROM mahasiswa WHERE LOWER(TRIM(nama)) = LOWER(TRIM(?)) LIMIT 1");
            if ($stCari) {$stCari->bind_param("s", $namaSesi);$stCari->execute();
                if ($rCari =$stCari->get_result()->fetch_assoc()) {
                    $nimSesi = trim((string)($rCari['nim'] ?? ''));
                    $_SESSION['nim'] =$nimSesi;
                }
                $stCari->close();
            }
        }
    }
    if ($nimSesi === '') {
        die("Error: NIM pada sesi mahasiswa tidak ditemukan.");
    }
}

$errorMsg = '';
$noRegInput = '';$tanggalInput = date('Y-m-d');
$nimInput = ($role === 'mahasiswa') ? $nimSesi : '';$selectedJadwal = [];

// Ambil daftar mahasiswa untuk role biro
$daftarMhs = [];
if ($role === 'biro') {
    $resMhs =$koneksi->query("SELECT nim, nama, kota FROM mahasiswa ORDER BY nim ASC");
    if ($resMhs) {
        while ($m =$resMhs->fetch_assoc()) {
            $daftarMhs[] =$m;
        }
    }
}

// Validasi data mahasiswa login jika role mahasiswa
$infoMhsLogin = null;
if ($role === 'mahasiswa') {
    $stMhs =$koneksi->prepare("SELECT nim, nama, kota FROM mahasiswa WHERE nim = ? LIMIT 1");
    $stMhs->bind_param("s", $nimSesi);
    $stMhs->execute();$infoMhsLogin = $stMhs->get_result()->fetch_assoc();$stMhs->close();

    if (!$infoMhsLogin) {
        die("Error: Data mahasiswa dengan NIM " . htmlspecialchars($nimSesi, ENT_QUOTES, 'UTF-8') . " belum terdaftar di tabel mahasiswa.");
    }
}

// Ambil daftar jadwal & mata kuliah yang bisa dipilih
$daftarJadwal = [];$sqlJadwal = "SELECT j.jadwalId, j.hari, j.waktu, j.grup, j.ruang,
                     mk.kodeMk, mk.namaMk, mk.sks,
                     d.namaDosen
              FROM jadwal j
              INNER JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
              LEFT JOIN dosen d ON j.nik = d.nik
              ORDER BY mk.kodeMk ASC, j.grup ASC, j.jadwalId ASC";
$resJadwal = $koneksi->query($sqlJadwal);
if ($resJadwal) {
    while ($j =$resJadwal->fetch_assoc()) {
        $daftarJadwal[] =$j;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $noRegInput = trim((string)($_POST['noReg'] ?? ''));
    $tanggalInput = trim((string)($_POST['tanggal'] ?? date('Y-m-d')));
    $nimInput = ($role === 'mahasiswa')
        ? $nimSesi
        : trim((string)($_POST['nim'] ?? ''));

    $rawJadwal =$_POST['jadwal_ids'] ?? [];
    if (is_array($rawJadwal)) {
        foreach ($rawJadwal as$jid) {
            $jidClean = trim((string)$jid);
            if ($jidClean !== '') {
                $selectedJadwal[] =$jidClean;
            }
        }
        $selectedJadwal = array_values(array_unique($selectedJadwal));
    }

    if ($noRegInput === '' || $tanggalInput === '' || $nimInput === '') {
    $errorMsg = "Nomor registrasi, tanggal, dan NIM wajib diisi.";
} elseif (empty($selectedJadwal)) {$errorMsg = "Pilih minimal satu mata kuliah/jadwal untuk dimasukkan ke KRS/KHS.";
    } else {
        try {
            $koneksi->begin_transaction();

            // 1. Simpan ke tabel registrasi
            $stmtReg =$koneksi->prepare("INSERT INTO registrasi (noReg, tanggal, nim) VALUES (?, ?, ?)");
            if (!$stmtReg) {
                throw new RuntimeException("Gagal menyiapkan insert registrasi: " . $koneksi->error);
            }
            $stmtReg->bind_param("sss", $noRegInput, $tanggalInput,$nimInput);
            $stmtReg->execute();$stmtReg->close();

            // 2. Masukkan setiap mata kuliah/jadwal terpilih ke tabel krskhs
            $stmtKrs =$koneksi->prepare("INSERT INTO krskhs (noReg, jadwalId) VALUES (?, ?)");
            if (!$stmtKrs) {
                throw new RuntimeException("Gagal menyiapkan insert krskhs: " . $koneksi->error);
            }

            foreach ($selectedJadwal as$jidVal) {
                if (ctype_digit($jidVal)) {
                    $jidInt = (int)$jidVal;
                    $stmtKrs->bind_param("si", $noRegInput,$jidInt);
                } else {
                    $stmtKrs->bind_param("ss", $noRegInput,$jidVal);
                }
                $stmtKrs->execute();
            }
            $stmtKrs->close();

            $koneksi->commit();$koneksi->close();

            header("Location: registrasi.php?status=added");
            exit();
        } catch (mysqli_sql_exception $e) {
            try {
                $koneksi->rollback();
            } catch (Throwable $ignored) {
            }
            if ((int)$e->getCode() === 1062) {$errorMsg = "Nomor registrasi sudah digunakan atau jadwal duplikat.";
            } elseif ((int)$e->getCode() === 1452) {$errorMsg = "NIM atau jadwal mata kuliah tidak valid pada database.";
            } else {
                $errorMsg = "Gagal menyimpan registrasi & KRS: " . $e->getMessage();
            }
        } catch (Throwable $e) {
            try {
                $koneksi->rollback();
            } catch (Throwable $ignored) {
            }
            $errorMsg = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}

siukdw_render_header("Tambah Registrasi & Mata Kuliah");
siukdw_render_sidebar("registrasi");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            Tambah Registrasi &amp; Pilih Mata Kuliah (KRS/KHS)
        </div>
        <div class="card-body">
            <?php if ($errorMsg !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label for="noReg" class="form-label fw-semibold">No. Registrasi</label>
                        <input type="text" id="noReg" name="noReg" class="form-control" required
                            value="<?= htmlspecialchars($noRegInput, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="tanggal" class="form-label fw-semibold">Tanggal</label>
                        <input type="date" id="tanggal" name="tanggal" class="form-control" required
                            value="<?= htmlspecialchars($tanggalInput, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="nim" class="form-label fw-semibold">Mahasiswa</label>
                        <?php if ($role === 'mahasiswa'): ?>
                            <input type="text" id="nim" class="form-control bg-light" readonly
                                value="<?= htmlspecialchars($nimSesi . ' - ' . ($infoMhsLogin['nama'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="nim" value="<?= htmlspecialchars($nimSesi, ENT_QUOTES, 'UTF-8') ?>">
                        <?php else: ?>
                            <select id="nim" name="nim" class="form-select" required>
                                <option value="">-- Pilih Mahasiswa --</option>
                                <?php foreach ($daftarMhs as$m): ?>
                                    <?php $mNim = (string)$m['nim']; ?>
                                    <option value="<?= htmlspecialchars($mNim, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $nimInput ===$mNim ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($mNim . ' - ' . (string)$m['nama'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label fw-semibold mb-0">Pilih Mata Kuliah / Jadwal (Masuk ke KRS/KHS)</label>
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
                                <?php if (empty($daftarJadwal)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-3">
                                            Belum ada data jadwal mata kuliah.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($daftarJadwal as$jdw): ?>
                                        <?php
                                        $jidStr = (string)$jdw['jadwalId'];$sksVal = (int)($jdw['sks'] ?? 0);$checked = in_array($jidStr,$selectedJadwal, true) ? 'checked' : '';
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
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="registrasi.php" class="btn btn-secondary btn-sm fw-semibold">Kembali</a>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">Simpan Registrasi &amp; KRS</button>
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
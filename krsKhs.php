<?php
// krsKhs.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['dosen', 'mahasiswa']);
}

$role = siukdw_role();
$nimSesi = trim((string) ($_SESSION['nim'] ?? ''));

if ($role === 'mahasiswa') {
    if ($nimSesi === '') {
        $namaSesi = trim((string) ($_SESSION['nama'] ?? $_SESSION['username'] ?? ''));
        if ($namaSesi !== '') {
            $stCari = $koneksi->prepare("SELECT nim FROM mahasiswa WHERE LOWER(TRIM(nama)) = LOWER(TRIM(?)) LIMIT 1");
            if ($stCari) {
                $stCari->bind_param("s", $namaSesi);
                $stCari->execute();
                if ($rCari = $stCari->get_result()->fetch_assoc()) {
                    $nimSesi = trim((string) ($rCari['nim'] ?? ''));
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

$sqlBase = "SELECT k.idKrs, k.noReg, k.nilai,
                   r.nim, m.nama,
                   mk.kodeMk, mk.namaMk, mk.sks,
                   j.grup, j.hari, j.waktu, j.ruang,
                   d.namaDosen
            FROM krskhs k
            INNER JOIN registrasi r ON k.noReg = r.noReg
            LEFT JOIN mahasiswa m ON r.nim = m.nim
            INNER JOIN jadwal j ON k.jadwalId = j.jadwalId
            INNER JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
            LEFT JOIN dosen d ON j.nik = d.nik";

if ($role === 'mahasiswa') {
    $stmtKrs = $koneksi->prepare($sqlBase . " WHERE r.nim = ? ORDER BY k.idKrs DESC");
    $stmtKrs->bind_param("s", $nimSesi);
    $stmtKrs->execute();
    $resKrs = $stmtKrs->get_result();
} else {
    $resKrs = $koneksi->query($sqlBase . " ORDER BY k.idKrs DESC");
}

siukdw_render_header($role === 'mahasiswa' ? "Lihat KRS" : "Akses KRS/KHS");
siukdw_render_sidebar("krskhs");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap gap-2">
                <?php if ($role === 'mahasiswa'): ?>
                    <a href="cetak_krskhs.php?nim=<?= urlencode($nimSesi) ?>" target="_blank"
                        class="btn btn-success btn-sm fw-semibold">
                        Cetak PDF KRS
                    </a>
                <?php else: ?>
                    <a href="cetak_krskhs.php?mode=all" target="_blank" class="btn btn-success btn-sm fw-semibold">
                        Cetak PDF Daftar Nilai (KHS)
                    </a>
                <?php endif; ?>
            </div>
        </div>
       <div class="card-body">
            <?php if (isset($_GET['status']) && $_GET['status'] === 'nilai_saved'): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    Nilai berhasil disimpan.
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php $isDosen = (isset($role) && strtolower((string) $role) === 'dosen'); ?>

            <?php if ($isDosen): ?>
                <form id="formSimpanNilai" action="proses_simpan_nilai.php" method="POST">
            <?php endif; ?>

            <table id="tabelKrsKhs" class="display table table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID KRS</th>
                        <th>No. Reg</th>
                        <?php if ($role === 'dosen'): ?>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                        <?php endif; ?>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Grup &amp; Jadwal</th>
                        <th>Dosen</th>
                        <th>Nilai</th>
                        <?php if ($isDosen): ?>
                            <th>Aksi</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $opsiNilai = ['', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'];
                    ?>
                    <?php while ($row = $resKrs->fetch_assoc()): ?>
                        <?php
                        $idKrsVal = (string) ($row['idKrs'] ?? '');
                        $idKrs = (int) ($row['idKrs'] ?? 0);
                        $nilaiSaatIni = strtoupper(trim((string) ($row['nilai'] ?? '')));
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($idKrsVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($row['noReg'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <?php if ($role === 'dosen'): ?>
                                <td><?= htmlspecialchars((string) ($row['nim'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars((string) ($row['nama'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars((string) ($row['kodeMk'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($row['namaMk'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int) ($row['sks'] ?? 0) ?></td>
                            <td><?= htmlspecialchars((string) ($row['grup'] ?? '-') . ' (' . (string) ($row['hari'] ?? '-') . ', ' . (string) ($row['waktu'] ?? '-') . ')', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) ($row['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php if ($isDosen && $idKrs > 0): ?>
                                    <select name="nilai_baris[<?= $idKrs ?>]" class="form-select form-select-sm"
                                        style="min-width: 85px;">
                                        <?php foreach ($opsiNilai as $huruf): ?>
                                            <?php
                                            $hurufNorm = strtoupper(trim((string) $huruf));
                                            $labelTampil = ($hurufNorm === '') ? '-- Pilih --' : $hurufNorm;
                                            ?>
                                            <option value="<?= htmlspecialchars($hurufNorm, ENT_QUOTES, 'UTF-8') ?>"
                                                <?= ($nilaiSaatIni === $hurufNorm) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($labelTampil, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php else: ?>
                                    <?= $nilaiSaatIni !== '' ? htmlspecialchars($nilaiSaatIni, ENT_QUOTES, 'UTF-8') : '<span class="text-muted">-</span>' ?>
                                <?php endif; ?>
                            </td>

                            <?php if ($isDosen && $idKrs > 0): ?>
                                <td>
                                    <button type="submit" name="simpan_id_krs" value="<?= $idKrs ?>"
                                        class="btn btn-warning btn-sm fw-semibold text-uppercase">
                                        Simpan Nilai
                                    </button>
                                </td>
                            <?php elseif ($isDosen): ?>
                                <td>-</td>
                            <?php endif; ?>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <?php if ($isDosen): ?>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
if (isset($stmtKrs) && $stmtKrs instanceof mysqli_stmt) {
    $stmtKrs->close();
}
$koneksi->close();
siukdw_render_footer("tabelKrsKhs", "");
?>
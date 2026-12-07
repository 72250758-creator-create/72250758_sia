<?php
// cetak_krskhs.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_once "vendor/autoload.php";
require_role(['dosen', 'biro', 'mahasiswa']);

$role = current_role();
$nimSession = trim((string)($_SESSION['nim'] ?? ''));

if ($role === 'mahasiswa') {
    // Mahasiswa hanya boleh mencetak KRS miliknya sendiri, bukan mode all atau NIM orang lain
    $cetakSemua = false;
    $nimTarget = $nimSession;
}

use Dompdf\Dompdf;
use Dompdf\Options;

// Jika helpers.php memiliki check_role(), aktifkan sesuai kebutuhan peran pada sistem:
// if (function_exists('check_role')) {
//     check_role(['admin', 'dosen', 'mahasiswa']);
// }

$mode = strtolower(trim((string) ($_GET['mode'] ?? '')));
$nimTarget = trim((string) ($_GET['nim'] ?? ''));

$cetakSemua = ($mode === 'all' || $nimTarget === '' || strtolower($nimTarget) === 'all');

if (!$cetakSemua && $nimTarget === '') {
    die("Error: Parameter NIM tidak ditemukan!");
}

$sql = "SELECT m.nim, m.nama, m.kota,
               r.noReg, r.tanggal,
               k.idKrs, k.nilai,
               j.jadwalId, j.hari, j.waktu, j.grup, j.ruang,
               mk.kodeMk, mk.namaMk, mk.sks,
               d.namaDosen
        FROM mahasiswa m
        LEFT JOIN registrasi r ON r.nim = m.nim
        LEFT JOIN krskhs k ON k.noReg = r.noReg
        LEFT JOIN jadwal j ON k.jadwalId = j.jadwalId
        LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
        LEFT JOIN dosen d ON j.nik = d.nik";

if (!$cetakSemua) {
    $sql .= " WHERE m.nim = ? ORDER BY mk.kodeMk ASC";
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        die("Error prepare query: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmt->bind_param("s", $nimTarget);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $stmt->close();
        $koneksi->close();
        die("Error: Data mahasiswa tidak ditemukan!");
    }
} else {
    $sql .= " ORDER BY m.nim ASC, mk.kodeMk ASC";
    $result = $koneksi->query($sql);
    if (!$result) {
        die("Error query data: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
}

// Kelompokkan data per mahasiswa
$grouped = [];
while ($row = $result->fetch_assoc()) {
    $nimKey = (string) $row['nim'];
    if (!isset($grouped[$nimKey])) {
        $grouped[$nimKey] = [
            'nim' => (string) $row['nim'],
            'nama' => (string) ($row['nama'] ?? '-'),
            'kota' => (string) ($row['kota'] ?? '-'),
            'noReg' => $row['noReg'],
            'tanggal' => $row['tanggal'],
            'items' => [],
            'totalSks' => 0,
        ];
    }

    if (!empty($row['kodeMk'])) {
        $sksAngka = (int) ($row['sks'] ?? 0);
        $grouped[$nimKey]['items'][] = $row;
        $grouped[$nimKey]['totalSks'] += $sksAngka;
    }
}

if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
$koneksi->close();

if (empty($grouped)) {
    die("Error: Tidak ada data KRS/KHS untuk dicetak.");
}

// Susun blok HTML per mahasiswa
$blokMahasiswaHtml = '';
$totalMahasiswa = count($grouped);
$urutan = 0;

foreach ($grouped as $mhsData) {
    $urutan++;
    $classBreak = ($cetakSemua && $urutan < $totalMahasiswa) ? ' page-break' : '';

    $rowsHtml = '';
    if (empty($mhsData['items'])) {
        $rowsHtml = '
            <tr>
                <td colspan="7" style="text-align:center; color:#666666; padding:10px;">
                    Belum ada mata kuliah terdaftar pada KRS/KHS.
                </td>
            </tr>';
    } else {
        foreach ($mhsData['items'] as $item) {
            $jadwalInfo = htmlspecialchars(
                (string) ($item['hari'] ?? '-') . ', ' . (string) ($item['waktu'] ?? '-'),
                ENT_QUOTES,
                'UTF-8'
            );
            $rowsHtml .= '
                <tr>
                    <td>' . htmlspecialchars((string) ($item['kodeMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars((string) ($item['namaMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                    <td style="text-align:center;">' . (int) ($item['sks'] ?? 0) . '</td>
                    <td style="text-align:center;">' . htmlspecialchars((string) ($item['grup'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . $jadwalInfo . '</td>
                    <td>' . htmlspecialchars((string) ($item['ruang'] ?? '-') . ' / ' . (string) ($item['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                    <td style="text-align:center;">' . htmlspecialchars((string) ($item['nilai'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                </tr>';
        }
    }

    $noRegTampil = !empty($mhsData['noReg']) ? (string) $mhsData['noReg'] : '-';
    $tglTampil = !empty($mhsData['tanggal']) ? (string) $mhsData['tanggal'] : '-';

    $blokMahasiswaHtml .= '
        <div class="lembar-krs' . $classBreak . '">
            <div class="header-doc">
                <h2>KARTU RENCANA &amp; HASIL STUDI (KRS / KHS)</h2>
                <p>SISTEM INFORMASI AKADEMIK (SIUKDW)</p>
            </div>

            <table class="meta-table">
                <tr>
                    <td class="label">NIM</td>
                    <td class="val">: ' . htmlspecialchars($mhsData['nim'], ENT_QUOTES, 'UTF-8') . '</td>
                    <td class="label">No. Registrasi</td>
                    <td class="val">: ' . htmlspecialchars($noRegTampil, ENT_QUOTES, 'UTF-8') . '</td>
                </tr>
                <tr>
                    <td class="label">Nama Mahasiswa</td>
                    <td class="val">: ' . htmlspecialchars($mhsData['nama'], ENT_QUOTES, 'UTF-8') . '</td>
                    <td class="label">Tanggal Reg.</td>
                    <td class="val">: ' . htmlspecialchars($tglTampil, ENT_QUOTES, 'UTF-8') . '</td>
                </tr>
                <tr>
                    <td class="label">Kota Asal</td>
                    <td class="val">: ' . htmlspecialchars($mhsData['kota'], ENT_QUOTES, 'UTF-8') . '</td>
                    <td class="label">Total SKS</td>
                    <td class="val">: <strong>' . (int) $mhsData['totalSks'] . ' SKS</strong></td>
                </tr>
            </table>

            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:11%;">Kode MK</th>
                        <th style="width:27%;">Mata Kuliah</th>
                        <th style="width:7%;">SKS</th>
                        <th style="width:7%;">Grup</th>
                        <th style="width:18%;">Hari / Waktu</th>
                        <th style="width:22%;">Ruang / Dosen</th>
                        <th style="width:8%;">Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    ' . $rowsHtml . '
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" style="text-align:right; font-weight:bold;">Total SKS</td>
                        <td style="text-align:center; font-weight:bold;">' . (int) $mhsData['totalSks'] . '</td>
                        <td colspan="4"></td>
                    </tr>
                </tfoot>
            </table>
        </div>';
}

$html = '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        @page {
            margin: 20px;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #111111;
            margin: 0;
            padding: 0;
        }
        .page-break {
            page-break-after: always;
        }
        .header-doc {
            background-color: #004085;
            color: #ffffff;
            padding: 10px 14px;
            text-align: center;
            border-radius: 4px 4px 0 0;
        }
        .header-doc h2 {
            margin: 0;
            font-size: 13px;
            letter-spacing: 0.4px;
        }
        .header-doc p {
            margin: 2px 0 0 0;
            font-size: 9px;
            color: #cce5ff;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0 12px 0;
            font-size: 9.5px;
        }
        .meta-table td {
            padding: 3px 4px;
            vertical-align: top;
        }
        .meta-table td.label {
            width: 15%;
            font-weight: bold;
            color: #495057;
        }
        .meta-table td.val {
            width: 35%;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }
        .data-table th,
        .data-table td {
            border: 1px solid #adb5bd;
            padding: 5px 6px;
        }
        .data-table th {
            background-color: #e9ecef;
            color: #111111;
            text-align: left;
        }
        .data-table tfoot td {
            background-color: #f8f9fa;
        }
    </style>
</head>
<body>
    ' . $blokMahasiswaHtml . '
</body>
</html>';

$options = new Options();
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$namaFile = $cetakSemua
    ? "KRS_KHS_Semua_Mahasiswa.pdf"
    : "KRS_KHS_" . preg_replace('/[^A-Za-z0-9_-]/', '', $grouped[array_key_first($grouped)]['nim']) . ".pdf";

$dompdf->stream($namaFile, ["Attachment" => false]);
exit();
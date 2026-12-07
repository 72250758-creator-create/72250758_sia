<?php
// cetak_registrasi.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_once "vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

require_role(['biro']);

$mode = strtolower(trim((string)($_GET['mode'] ?? '')));
$noRegTarget = trim((string)($_GET['noReg'] ?? ''));

$cetakSemua = ($mode === 'all');

if (!$cetakSemua && $noRegTarget === '') {
    die("Error: Parameter noReg atau mode cetak belum ditentukan!");
}

$sql = "SELECT r.noReg, r.tanggal, r.nim,
               m.nama, m.kota,
               k.idKrs, k.nilai,
               j.jadwalId, j.hari, j.waktu, j.grup, j.ruang,
               mk.kodeMk, mk.namaMk, mk.sks,
               d.namaDosen
        FROM registrasi r
        LEFT JOIN mahasiswa m ON r.nim = m.nim
        LEFT JOIN krskhs k ON k.noReg = r.noReg
        LEFT JOIN jadwal j ON k.jadwalId = j.jadwalId
        LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
        LEFT JOIN dosen d ON j.nik = d.nik";

if (!$cetakSemua) {
    $sql .= " WHERE r.noReg = ? ORDER BY mk.kodeMk ASC, j.grup ASC";
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        die("Error prepare query registrasi: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmt->bind_param("s", $noRegTarget);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        $stmt->close();
        $koneksi->close();
        die("Error: Data registrasi tidak ditemukan!");
    }
} else {
    $sql .= " ORDER BY r.tanggal DESC, r.noReg DESC, mk.kodeMk ASC, j.grup ASC";
    $res = $koneksi->query($sql);
    if (!$res) {
        die("Error query data registrasi: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
}

// Kelompokkan per noReg agar tiap registrasi memiliki daftar mata kuliahnya sendiri
$groupedReg = [];
while ($row = $res->fetch_assoc()) {
    $regKey = (string)$row['noReg'];
    if (!isset($groupedReg[$regKey])) {
        $groupedReg[$regKey] = [
            'noReg'    => $regKey,
            'tanggal'  => (string)($row['tanggal'] ?? '-'),
            'nim'      => (string)($row['nim'] ?? '-'),
            'nama'     => (string)($row['nama'] ?? '-'),
            'kota'     => (string)($row['kota'] ?? '-'),
            'items'    => [],
            'totalSks' => 0,
        ];
    }

    if (!empty($row['kodeMk'])) {
        $sksAngka = (int)($row['sks'] ?? 0);
        $groupedReg[$regKey]['items'][] = $row;
        $groupedReg[$regKey]['totalSks'] += $sksAngka;
    }
}

if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
$koneksi->close();

if (empty($groupedReg)) {
    die("Error: Tidak ada data registrasi untuk dicetak.");
}

$namaPencetak = htmlspecialchars((string)($_SESSION['nama'] ?? 'Biro Akademik'), ENT_QUOTES, 'UTF-8');
$rolePencetak = strtoupper(htmlspecialchars((string)($_SESSION['role'] ?? 'BIRO'), ENT_QUOTES, 'UTF-8'));
$tanggalCetak = htmlspecialchars(date('d-m-Y H:i'), ENT_QUOTES, 'UTF-8');

$judulUtama = $cetakSemua
    ? "Laporan Rekapitulasi Registrasi & Mata Kuliah Mahasiswa"
    : "Bukti Registrasi & Rencana Mata Kuliah Mahasiswa";

$namaFilePdf = "Laporan_Registrasi_SIUKDW.pdf";
if (!$cetakSemua) {
    $firstKey = array_key_first($groupedReg);
    $safeReg = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$firstKey);
    $namaFilePdf = "Registrasi_" . $safeReg . ".pdf";
}

$blokRegHtml = '';
$totalBlok = count($groupedReg);
$urutan = 0;

foreach ($groupedReg as $regData) {
    $urutan++;
    $pageBreakClass = ($cetakSemua && $urutan < $totalBlok) ? ' page-break' : '';

    $mkRowsHtml = '';
    if (empty($regData['items'])) {
        $mkRowsHtml = '
            <tr>
                <td colspan="7" style="text-align:center; color:#666666; padding:10px;">
                    Belum ada mata kuliah yang dipilih pada registrasi ini.
                </td>
            </tr>';
    } else {
        $noMk = 1;
        foreach ($regData['items'] as $mkItem) {
            $jadwalTeks = htmlspecialchars(
                (string)($mkItem['hari'] ?? '-') . ', ' . (string)($mkItem['waktu'] ?? '-'),
                ENT_QUOTES,
                'UTF-8'
            );
            $mkRowsHtml .= '
                <tr>
                    <td style="text-align:center;">' . $noMk++ . '</td>
                    <td>' . htmlspecialchars((string)($mkItem['kodeMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars((string)($mkItem['namaMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                    <td style="text-align:center;">' . (int)($mkItem['sks'] ?? 0) . '</td>
                    <td style="text-align:center;">' . htmlspecialchars((string)($mkItem['grup'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . $jadwalTeks . '</td>
                    <td>' . htmlspecialchars((string)($mkItem['ruang'] ?? '-') . ' / ' . (string)($mkItem['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                </tr>';
        }
    }

    $blokRegHtml .= '
        <div class="reg-section' . $pageBreakClass . '">
            <div class="kop-surat">
                <h2>' . htmlspecialchars($judulUtama, ENT_QUOTES, 'UTF-8') . '</h2>
                <p>Sistem Informasi Akademik Terpadu (SIUKDW) - Fakultas Teknologi Informasi</p>
            </div>

            <div class="meta-info">
                <strong>Dicetak oleh:</strong> ' . $namaPencetak . ' (' . $rolePencetak . ')<br>
                <strong>Tanggal Cetak:</strong> ' . $tanggalCetak . '
            </div>

            <table class="identitas-tabel">
                <tr>
                    <td class="label">No. Registrasi</td>
                    <td class="val">: ' . htmlspecialchars($regData['noReg'], ENT_QUOTES, 'UTF-8') . '</td>
                    <td class="label">Tanggal Reg.</td>
                    <td class="val">: ' . htmlspecialchars($regData['tanggal'], ENT_QUOTES, 'UTF-8') . '</td>
                </tr>
                <tr>
                    <td class="label">NIM</td>
                    <td class="val">: ' . htmlspecialchars($regData['nim'], ENT_QUOTES, 'UTF-8') . '</td>
                    <td class="label">Kota</td>
                    <td class="val">: ' . htmlspecialchars($regData['kota'], ENT_QUOTES, 'UTF-8') . '</td>
                </tr>
                <tr>
                    <td class="label">Nama Mahasiswa</td>
                    <td class="val">: ' . htmlspecialchars($regData['nama'], ENT_QUOTES, 'UTF-8') . '</td>
                    <td class="label">Total SKS</td>
                    <td class="val">: <strong>' . (int)$regData['totalSks'] . ' SKS</strong></td>
                </tr>
            </table>

            <table class="data-tabel">
                <thead>
                    <tr>
                        <th style="width: 5%;">No</th>
                        <th style="width: 11%;">Kode MK</th>
                        <th style="width: 26%;">Mata Kuliah Dipilih</th>
                        <th style="width: 7%;">SKS</th>
                        <th style="width: 7%;">Grup</th>
                        <th style="width: 19%;">Hari / Waktu</th>
                        <th style="width: 25%;">Ruang / Dosen</th>
                    </tr>
                </thead>
                <tbody>
                    ' . $mkRowsHtml . '
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align:right;">Total SKS</td>
                        <td style="text-align:center;">' . (int)$regData['totalSks'] . '</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>

            <div class="footer-ttd">
                <p>Yogyakarta, ' . $tanggalCetak . '</p>
                <br><br><br>
                <p><strong>Biro Administrasi Akademik</strong></p>
            </div>
        </div>';
}

$html = '
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #222222;
        }

        .page-break {
            page-break-after: always;
        }

        .kop-surat {
            text-align: center;
            border-bottom: 2px solid #004085;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .kop-surat h2 {
            margin: 0;
            color: #004085;
            font-size: 14.5px;
            text-transform: uppercase;
        }

        .kop-surat p {
            margin: 4px 0 0 0;
            font-size: 10px;
            color: #555555;
        }

        .meta-info {
            margin-bottom: 10px;
            font-size: 9.5px;
            line-height: 1.4;
        }

        table.identitas-tabel {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 9.5px;
        }

        table.identitas-tabel td {
            padding: 3px 4px;
            vertical-align: top;
        }

        table.identitas-tabel td.label {
            width: 16%;
            font-weight: bold;
            color: #004085;
        }

        table.identitas-tabel td.val {
            width: 34%;
        }

        table.data-tabel {
            width: 100%;
            border-collapse: collapse;
        }

        table.data-tabel th {
            background-color: #004085;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 6px;
            border: 1px solid #004085;
            font-size: 9px;
        }

        table.data-tabel td {
            padding: 5px 6px;
            border: 1px solid #cccccc;
            vertical-align: top;
            font-size: 9px;
        }

        table.data-tabel tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        table.data-tabel tfoot td {
            background-color: #e9ecef;
            font-weight: bold;
        }

        .footer-ttd {
            margin-top: 22px;
            text-align: right;
            font-size: 10px;
        }
    </style>
</head>

<body>
    ' . $blokRegHtml . '
</body>

</html>';

$options = new Options();
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream($namaFilePdf, ["Attachment" => false]);
exit();
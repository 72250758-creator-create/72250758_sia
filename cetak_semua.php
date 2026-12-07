<?php
// cetak_laporan.php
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

// 1. Proteksi Halaman RBAC (aktifkan sesuai kebutuhan)
// if (function_exists('check_role')) {
//     check_role(['admin', 'dosen', 'mahasiswa']);
// }

// Helper aman jika format_tanggal_indo belum tersedia di helpers.php
$formatTanggal = function (?string $tgl): string {
    if ($tgl === null || trim($tgl) === '') {
        return '-';
    }
    if (function_exists('format_tanggal_indo')) {
        return (string) format_tanggal_indo($tgl);
    }
    $ts = strtotime($tgl);
    return $ts !== false ? date('d-m-Y', $ts) : $tgl;
};

// 2. Mengambil data KRS/KHS semua mahasiswa dari Data Layer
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
        LEFT JOIN dosen d ON j.nik = d.nik
        ORDER BY m.nim ASC, mk.kodeMk ASC, j.grup ASC";

$result = $koneksi->query($sql);
if (!$result) {
    die("Error query data KRS/KHS: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
}

// Kelompokkan baris per mahasiswa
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

$koneksi->close();

$namaPencetak = htmlspecialchars((string) ($_SESSION['nama'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8');
$rolePencetak = strtoupper(htmlspecialchars((string) ($_SESSION['role'] ?? 'ADMIN'), ENT_QUOTES, 'UTF-8'));
$tanggalCetak = htmlspecialchars($formatTanggal(date('Y-m-d H:i:s')), ENT_QUOTES, 'UTF-8');

// Susun blok tabel KRS/KHS per mahasiswa
$blokMahasiswaHtml = '';
$totalMahasiswa = count($grouped);
$idx = 0;

if ($totalMahasiswa === 0) {
    $blokMahasiswaHtml = '<p style="text-align:center; color:#555555;">Tidak ada data mahasiswa atau KRS/KHS.</p>';
} else {
    foreach ($grouped as $mhsData) {
        $idx++;
        $pageBreakClass = ($idx < $totalMahasiswa) ? ' page-break' : '';

        $noRegTampil = !empty($mhsData['noReg']) ? (string) $mhsData['noReg'] : '-';
        $tglRegTampil = !empty($mhsData['tanggal']) ? $formatTanggal((string) $mhsData['tanggal']) : '-';

        $rowsHtml = '';
        if (empty($mhsData['items'])) {
            $rowsHtml = '
                <tr>
                    <td colspan="8" style="text-align:center; color:#666666;">
                        Belum ada mata kuliah terdaftar pada KRS/KHS.
                    </td>
                </tr>';
        } else {
            $noMk = 1;
            foreach ($mhsData['items'] as $item) {
                $jadwalStr = htmlspecialchars(
                    (string) ($item['hari'] ?? '-') . ', ' . (string) ($item['waktu'] ?? '-'),
                    ENT_QUOTES,
                    'UTF-8'
                );
                $rowsHtml .= '
                    <tr>
                        <td style="text-align:center;">' . $noMk++ . '</td>
                        <td>' . htmlspecialchars((string) ($item['kodeMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                        <td>' . htmlspecialchars((string) ($item['namaMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                        <td style="text-align:center;">' . (int) ($item['sks'] ?? 0) . '</td>
                        <td style="text-align:center;">' . htmlspecialchars((string) ($item['grup'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                        <td>' . $jadwalStr . '</td>
                        <td>' . htmlspecialchars((string) ($item['ruang'] ?? '-') . ' / ' . (string) ($item['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                        <td style="text-align:center;"><strong>' . htmlspecialchars((string) ($item['nilai'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</strong></td>
                    </tr>';
            }
        }

        $blokMahasiswaHtml .= '
            <div class="mahasiswa-section' . $pageBreakClass . '">
                <div class="kop-surat">
                    <h2>Laporan Rekapitulasi KRS / KHS Mahasiswa</h2>
                    <p>Sistem Informasi Akademik Terpadu (SIUKDW) - Fakultas Teknologi Informasi</p>
                </div>

                <div class="meta-info">
                    <strong>Dicetak oleh:</strong> ' . $namaPencetak . ' (' . $rolePencetak . ')<br>
                    <strong>Tanggal Cetak:</strong> ' . $tanggalCetak . '
                </div>

                <table class="identitas-tabel">
                    <tr>
                        <td class="label">NIM</td>
                        <td class="val">: ' . htmlspecialchars($mhsData['nim'], ENT_QUOTES, 'UTF-8') . '</td>
                        <td class="label">No. Registrasi</td>
                        <td class="val">: ' . htmlspecialchars($noRegTampil, ENT_QUOTES, 'UTF-8') . '</td>
                    </tr>
                    <tr>
                        <td class="label">Nama Lengkap</td>
                        <td class="val">: ' . htmlspecialchars($mhsData['nama'], ENT_QUOTES, 'UTF-8') . '</td>
                        <td class="label">Tanggal Reg.</td>
                        <td class="val">: ' . htmlspecialchars($tglRegTampil, ENT_QUOTES, 'UTF-8') . '</td>
                    </tr>
                    <tr>
                        <td class="label">Kota</td>
                        <td class="val">: ' . htmlspecialchars($mhsData['kota'], ENT_QUOTES, 'UTF-8') . '</td>
                        <td class="label">Total SKS</td>
                        <td class="val">: <strong>' . (int) $mhsData['totalSks'] . ' SKS</strong></td>
                    </tr>
                </table>

                <table class="data-tabel">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 11%;">Kode MK</th>
                            <th style="width: 24%;">Mata Kuliah</th>
                            <th style="width: 7%;">SKS</th>
                            <th style="width: 7%;">Grup</th>
                            <th style="width: 17%;">Hari / Waktu</th>
                            <th style="width: 21%;">Ruang / Dosen</th>
                            <th style="width: 8%;">Nilai</th>
                        </tr>
                    </thead>
                    <tbody>
                        ' . $rowsHtml . '
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align:right; font-weight:bold;">Total SKS</td>
                            <td style="text-align:center; font-weight:bold;">' . (int) $mhsData['totalSks'] . '</td>
                            <td colspan="4"></td>
                        </tr>
                    </tfoot>
                </table>

                <div class="footer-ttd">
                    <p>Yogyakarta, ' . $tanggalCetak . '</p>
                    <br><br><br>
                    <p><strong>Bagian Administrasi Akademik</strong></p>
                </div>
            </div>';
    }
}

// 3. Menyusun template HTML & CSS di dalam memori server
$html = '
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10.5px;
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
            font-size: 15px;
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
            font-size: 10px;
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
            padding: 6px 7px;
            border: 1px solid #004085;
            font-size: 9.5px;
        }

        table.data-tabel td {
            padding: 6px 7px;
            border: 1px solid #cccccc;
            vertical-align: top;
            font-size: 9.5px;
        }

        table.data-tabel tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        table.data-tabel tfoot td {
            background-color: #e9ecef;
        }

        .footer-ttd {
            margin-top: 24px;
            text-align: right;
            font-size: 10px;
        }
    </style>
</head>

<body>
    ' . $blokMahasiswaHtml . '
</body>

</html>';

// 4. Konfigurasi dan Inisialisasi Dompdf
$options = new Options();
$options->set('defaultFont', 'Helvetica');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

// 5. Mengatur ukuran kertas A4 dan orientasi Portrait
$dompdf->setPaper('A4', 'portrait');

// 6. Render HTML menjadi PDF
$dompdf->render();

// 7. Kirim output PDF ke browser
$dompdf->stream("Laporan_KRS_KHS_Semua_Mahasiswa_SIUKDW.pdf", ["Attachment" => false]);
exit();
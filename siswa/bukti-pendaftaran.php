
<?php
session_start();
require_once __DIR__ . '/../config.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'siswa') {
    header('Location: ../login.php');
    exit;
}

// Ambil data pendaftaran milik siswa yang sedang login.
$sql = "SELECT p.id_pendaftaran, p.tahun_ajaran, p.status, p.tanggal_daftar,
               s.nisn, s.nama_lengkap, s.jenis_kelamin, s.tempat_lahir,
               s.tanggal_lahir, s.alamat, s.agama, s.asal_sekolah,
               s.no_hp, s.foto, u.email, j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        JOIN users u ON s.id_user = u.id_user
        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        WHERE u.id_user = ?
        ORDER BY p.tanggal_daftar DESC
        LIMIT 1";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    http_response_code(404);
    exit('Bukti pendaftaran belum tersedia. Silakan selesaikan pendaftaran terlebih dahulu.');
}

function pdf_escape($value) {
    $value = (string)($value ?? '-');
    $value = trim($value) !== '' ? trim($value) : '-';

    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        if ($converted !== false) $value = $converted;
    }

    $value = preg_replace('/[^\x20-\x7E\x80-\xFF]/', ' ', $value);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
}

function pdf_text($x, $y, $text, $size = 10, $font = 'F1', $color = '0 0 0') {
    return "BT /{$font} {$size} Tf {$color} rg 1 0 0 1 {$x} {$y} Tm (" . pdf_escape($text) . ") Tj ET\n";
}

function pdf_line($x1, $y1, $x2, $y2, $color = '0.75 0.80 0.86', $width = 1) {
    return "{$color} RG {$width} w {$x1} {$y1} m {$x2} {$y2} l S\n";
}

function pdf_rect($x, $y, $w, $h, $fill, $stroke = null) {
    $out = '';
    if ($fill !== null) $out .= "{$fill} rg ";
    if ($stroke !== null) $out .= "{$stroke} RG ";
    $out .= "{$x} {$y} {$w} {$h} re ";
    $out .= ($fill !== null && $stroke !== null) ? "B\n" : (($fill !== null) ? "f\n" : "S\n");
    return $out;
}

// Siapkan pas foto JPEG agar dapat dimasukkan ke PDF.
$imageInfo = null;
$imageBytes = null;
$imagePath = !empty($data['foto']) ? __DIR__ . '/../' . $data['foto'] : '';
$tempJpeg = null;

if ($imagePath && is_file($imagePath)) {
    $info = @getimagesize($imagePath);

    if ($info && $info[2] === IMAGETYPE_JPEG) {
        $imageBytes = file_get_contents($imagePath);
        $imageInfo = ['w' => $info[0], 'h' => $info[1]];
    } elseif ($info && $info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
        $im = @imagecreatefrompng($imagePath);

        if ($im) {
            $tempJpeg = tempnam(sys_get_temp_dir(), 'ppdb_') . '.jpg';
            imagejpeg($im, $tempJpeg, 88);
            imagedestroy($im);

            $convertedInfo = @getimagesize($tempJpeg);

            if ($convertedInfo) {
                $imageBytes = file_get_contents($tempJpeg);
                $imageInfo = ['w' => $convertedInfo[0], 'h' => $convertedInfo[1]];
            }
        }
    }
}

$regNo = 'REG-' . date('Y', strtotime($data['tanggal_daftar'] ?: 'now')) . '-' . str_pad((string)$data['id_pendaftaran'], 5, '0', STR_PAD_LEFT);
$printed = date('d-m-Y H:i');
$gender = ($data['jenis_kelamin'] === 'L') ? 'Laki-laki' : (($data['jenis_kelamin'] === 'P') ? 'Perempuan' : '-');
$birth = trim(($data['tempat_lahir'] ?? '') . (!empty($data['tanggal_lahir']) ? ', ' . date('d-m-Y', strtotime($data['tanggal_lahir'])) : ''));

// Layout PDF A4 portrait.
$c = '';
$c .= pdf_rect(0, 806, 595, 36, '0.06 0.25 0.48');
$c .= pdf_text(38, 818, 'SMK CODING', 17, 'F2', '1 1 1');
$c .= pdf_text(38, 789, 'BUKTI PENDAFTARAN SISWA BARU', 15, 'F2', '0.06 0.25 0.48');
$c .= pdf_text(38, 772, 'Penerimaan Peserta Didik Baru (PPDB)', 9, 'F1', '0.35 0.40 0.47');
$c .= pdf_line(38, 758, 557, 758, '0.06 0.25 0.48', 1.5);

$c .= pdf_rect(38, 710, 519, 34, '0.91 0.95 0.99');
$c .= pdf_text(50, 730, 'NOMOR PENDAFTARAN', 8, 'F2', '0.25 0.32 0.40');
$c .= pdf_text(50, 716, $regNo, 13, 'F2', '0.06 0.25 0.48');
$c .= pdf_text(405, 724, 'Tahun Ajaran', 8, 'F1', '0.35 0.40 0.47');
$c .= pdf_text(405, 712, $data['tahun_ajaran'], 10, 'F2', '0.06 0.25 0.48');

$c .= pdf_text(38, 681, 'DATA CALON PESERTA DIDIK', 10, 'F2', '0.06 0.25 0.48');

$labels = [
    ['Nama Lengkap', $data['nama_lengkap']],
    ['NISN', $data['nisn']],
    ['Email', $data['email']],
    ['Asal Sekolah', $data['asal_sekolah']],
    ['Jenis Kelamin', $gender],
    ['Tempat, Tanggal Lahir', $birth],
    ['Agama', $data['agama']],
    ['Nomor HP', $data['no_hp']],
    ['Alamat', $data['alamat']],
    ['Pilihan Jurusan', $data['nama_jurusan']],
    ['Tanggal Pendaftaran', $data['tanggal_daftar'] ? date('d-m-Y H:i', strtotime($data['tanggal_daftar'])) : '-'],
];

$y = 653;

foreach ($labels as $pair) {
    $c .= pdf_text(42, $y, $pair[0], 8, 'F1', '0.40 0.45 0.52');

    $value = (string)($pair[1] ?? '-');
    if (trim($value) === '') $value = '-';
    if (strlen($value) > 72) $value = substr($value, 0, 69) . '...';

    $c .= pdf_text(180, $y, $value, 9, 'F2', '0.12 0.16 0.22');
    $c .= pdf_line(42, $y - 7, 405, $y - 7, '0.88 0.90 0.93', 0.5);
    $y -= 30;
}

// Area pas foto.
$c .= pdf_rect(428, 535, 105, 140, '0.95 0.96 0.97', '0.72 0.77 0.82');

if ($imageBytes && $imageInfo) {
    $iw = $imageInfo['w'];
    $ih = $imageInfo['h'];
    $scale = min(95 / $iw, 130 / $ih);
    $dw = $iw * $scale;
    $dh = $ih * $scale;
    $dx = 433 + (95 - $dw) / 2;
    $dy = 540 + (130 - $dh) / 2;

    $c .= "q {$dw} 0 0 {$dh} {$dx} {$dy} cm /Im1 Do Q\n";
} else {
    $c .= pdf_text(447, 602, 'PAS FOTO', 9, 'F2', '0.45 0.48 0.52');
    $c .= pdf_text(445, 588, 'Tidak tersedia', 7, 'F1', '0.45 0.48 0.52');
}

$c .= pdf_text(432, 520, 'Foto pendaftar', 7, 'F1', '0.40 0.45 0.52');

$c .= pdf_rect(38, 330, 519, 62, '0.93 0.97 0.93');
$c .= pdf_text(52, 371, 'STATUS PENDAFTARAN', 8, 'F2', '0.25 0.38 0.28');
$c .= pdf_text(52, 346, 'TERDAFTAR', 17, 'F2', '0.10 0.43 0.20');
$c .= pdf_text(250, 370, 'Status seleksi: ' . ($data['status'] ?: 'Menunggu'), 9, 'F2', '0.20 0.30 0.24');
$c .= pdf_text(52, 334, 'Bukti ini menyatakan bahwa data pendaftaran telah berhasil dikirim ke sistem PPDB.', 7, 'F1', '0.30 0.38 0.32');

$c .= pdf_text(38, 292, 'KODE VERIFIKASI', 8, 'F2', '0.06 0.25 0.48');
$c .= pdf_rect(38, 255, 190, 27, '0.95 0.96 0.98', '0.78 0.82 0.87');
$c .= pdf_text(49, 265, $regNo, 11, 'F2', '0.06 0.25 0.48');
$c .= pdf_text(250, 273, 'Simpan dokumen ini sebagai bukti pendaftaran.', 8, 'F1', '0.30 0.35 0.42');
$c .= pdf_text(250, 259, 'Verifikasi dapat dilakukan oleh petugas PPDB.', 8, 'F1', '0.30 0.35 0.42');

$c .= pdf_line(38, 70, 557, 70, '0.06 0.25 0.48', 1.2);
$c .= pdf_text(38, 52, 'SMK CODING  |  Bukti pendaftaran dicetak pada ' . $printed, 7, 'F1', '0.40 0.45 0.52');

// Susun objek PDF.
$objects = [];
$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
$objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
$objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

$resources = '/Font << /F1 4 0 R /F2 5 0 R >>';

if ($imageBytes && $imageInfo) {
    $objects[6] = '<< /Type /XObject /Subtype /Image /Width ' . $imageInfo['w'] . ' /Height ' . $imageInfo['h'] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($imageBytes) . " >>\nstream\n" . $imageBytes . "\nendstream";
    $resources .= ' /XObject << /Im1 6 0 R >>';
}

$objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << ' . $resources . ' >> /Contents 7 0 R >>';
$objects[7] = '<< /Length ' . strlen($c) . " >>\nstream\n" . $c . "endstream";

ksort($objects);

$pdf = "%PDF-1.4\n";
$offsets = [0];
$maxId = max(array_keys($objects));

for ($i = 1; $i <= $maxId; $i++) {
    $offsets[$i] = strlen($pdf);
    $pdf .= $i . " 0 obj\n" . ($objects[$i] ?? 'null') . "\nendobj\n";
}

$xref = strlen($pdf);
$pdf .= "xref\n0 " . ($maxId + 1) . "\n0000000000 65535 f \n";

for ($i = 1; $i <= $maxId; $i++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
}

$pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

if ($tempJpeg && is_file($tempJpeg)) @unlink($tempJpeg);

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="bukti-pendaftaran-' . $regNo . '.pdf"');
header('Content-Length: ' . strlen($pdf));

echo $pdf;
exit;

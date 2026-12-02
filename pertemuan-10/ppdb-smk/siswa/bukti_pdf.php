<?php
require_once '../includes/auth.php';
require_once '../includes/pdf.php';
require_role('siswa');
$uid = $_SESSION['user']['id'];

$st = $pdo->prepare('SELECT p.id_pendaftaran, p.nomor_pendaftaran, p.status, p.tanggal_daftar, p.tahun_ajaran,
                            s.nisn, s.nama_lengkap, s.jenis_kelamin, s.tempat_lahir, s.tanggal_lahir,
                            s.alamat, s.asal_sekolah, s.no_hp, s.foto,
                            u.email, j.kode_jurusan, j.nama_jurusan
                     FROM siswa s
                     JOIN users u ON u.id_user = s.id_user
                     JOIN pendaftaran p ON p.id_siswa = s.id_siswa AND p.tahun_ajaran = ?
                     JOIN jurusan j ON j.id_jurusan = p.id_jurusan
                     WHERE s.id_user = ?');
$st->execute([TAHUN_AJARAN, $uid]);
$p = $st->fetch();
if (!$p) {
    flash('Bukti pendaftaran tersedia setelah Anda mengirim pendaftaran.', 'warning');
    header('Location: pendaftaran.php'); exit;
}

$b = $pdo->prepare('SELECT jenis_berkas FROM berkas WHERE id_pendaftaran = ?');
$b->execute([$p['id_pendaftaran']]);
$berkasAda = $b->fetchAll(PDO::FETCH_COLUMN);
$labelBerkas = ['KK' => 'Kartu Keluarga', 'Akta' => 'Akta Kelahiran', 'Rapor' => 'Rapor', 'Foto' => 'Pas Foto'];
$ada = [];
foreach ($labelBerkas as $k => $v) if (in_array($k, $berkasAda, true)) $ada[] = $v;

$jk = ['L' => 'Laki-laki', 'P' => 'Perempuan'];

$pdf = new PdfPpdb('P', 'mm', 'A4');          
$pdf->judul = 'PENERIMAAN PESERTA DIDIK BARU';
$pdf->sub = 'Tahun Ajaran ' . $p['tahun_ajaran'];
$pdf->SetMargins(20, 15, 20);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(170, 8, 'BUKTI PENDAFTARAN', 0, 1, 'C');
$pdf->Ln(2);

$pdf->SetFillColor(222, 233, 236);
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(170, 6, 'Nomor Pendaftaran', 'LTR', 1, 'C', true);
$pdf->SetFont('Arial', 'B', 15);
$pdf->Cell(170, 10, pdf_txt($p['nomor_pendaftaran']), 'LBR', 1, 'C', true);
$pdf->Ln(6);

$baris = function ($label, $nilai, $lebarNilai) use ($pdf) {
    $pdf->SetFont('Arial', '', 10);
    $pdf->Cell(40, 6, pdf_txt($label), 0, 0);
    $pdf->Cell(4, 6, ':', 0, 0);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->MultiCell($lebarNilai, 6, pdf_txt($nilai), 0, 'L');
};

$y0 = $pdf->GetY();
$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(110, 7, 'DATA CALON SISWA', 0, 1);
$baris('Nama lengkap', $p['nama_lengkap'], 66);
$baris('NISN', $p['nisn'], 66);
$baris('Jenis kelamin', $jk[$p['jenis_kelamin']] ?? '-', 66);
$baris('Tempat, tgl lahir', $p['tempat_lahir'] . ', ' . date('d-m-Y', strtotime($p['tanggal_lahir'])), 66);
$baris('Asal sekolah', $p['asal_sekolah'], 66);
$baris('Nomor HP', $p['no_hp'], 66);
$baris('Email', $p['email'], 66);
$baris('Alamat', $p['alamat'], 66);
$yAkhirBiodata = $pdf->GetY();

$fotoX = 160; $fotoW = 30; $fotoH = 40;      
$fotoPath = $p['foto'] ? __DIR__ . '/../uploads/foto/' . basename($p['foto']) : '';
if ($fotoPath && is_file($fotoPath)) {
    $pdf->Image($fotoPath, $fotoX, $y0, $fotoW, $fotoH);
    $pdf->Rect($fotoX, $y0, $fotoW, $fotoH);
} else {
    $pdf->Rect($fotoX, $y0, $fotoW, $fotoH);
    $pdf->SetXY($fotoX, $y0 + 17);
    $pdf->SetFont('Arial', '', 8);
    $pdf->Cell($fotoW, 5, 'Foto belum ada', 0, 0, 'C');
}
$pdf->SetY(max($yAkhirBiodata, $y0 + $fotoH) + 6);

$pdf->SetFont('Arial', 'B', 11);
$pdf->Cell(170, 7, 'INFORMASI PENDAFTARAN', 0, 1);
$baris('Pilihan jurusan', $p['kode_jurusan'] . ' - ' . $p['nama_jurusan'], 126);
$baris('Tanggal pendaftaran', date('d-m-Y H:i', strtotime($p['tanggal_daftar'])) . ' WIB', 126);
$baris('Status saat dicetak', $p['status'], 126);
$baris('Berkas terunggah', $ada ? implode(', ', $ada) : 'Belum ada berkas', 126);

$pdf->Ln(6);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(90, 90, 90);
$pdf->MultiCell(170, 5, pdf_txt('Bukti ini bukan surat keputusan penerimaan. Keputusan akhir mengikuti hasil verifikasi dan seleksi sekolah. Pantau status melalui menu Status pada akun Anda.'), 0, 'L');
$pdf->SetTextColor(0, 0, 0);

$namaFile = 'Bukti-Pendaftaran-' . preg_replace('/[^A-Za-z0-9_-]/', '', $p['nomor_pendaftaran']) . '.pdf';
pdf_kirim($pdf, $namaFile, isset($_GET['download']));

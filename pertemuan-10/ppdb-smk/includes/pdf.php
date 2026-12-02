<?php
require_once __DIR__ . '/../libs/fpdf/fpdf.php';

function pdf_txt($s): string {
    $s = (string)$s;
    $c = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $s);
    return $c === false ? $s : $c;
}

function pdf_fit(FPDF $pdf, $teks, float $lebar): string {
    $teks = pdf_txt($teks);
    $maks = $lebar - 2;
    if ($pdf->GetStringWidth($teks) <= $maks) return $teks;
    while ($teks !== '' && $pdf->GetStringWidth($teks . '...') > $maks) $teks = substr($teks, 0, -1);
    return $teks . '...';
}

function pdf_kirim(FPDF $pdf, string $namaFile, bool $unduh): void {
    while (ob_get_level() > 0) ob_end_clean();   
    $pdf->Output($unduh ? 'D' : 'I', $namaFile);
    exit;
}

class PdfPpdb extends FPDF
{
    public $judul = '';
    public $sub = '';
    public $dicetakOleh = '';
    public $tabelHeader = null;  

    function Header()
    {
        $w = $this->GetPageWidth() - $this->lMargin - $this->rMargin;
        $this->SetFont('Arial', 'B', 15);
        $this->Cell($w, 7, 'SMK NUSANTARA', 0, 1, 'C');
        $this->SetFont('Arial', 'B', 11);
        $this->Cell($w, 6, pdf_txt($this->judul), 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->Cell($w, 5, pdf_txt($this->sub), 0, 1, 'C');
        $this->Ln(2);
        $y = $this->GetY();
        $this->SetLineWidth(0.6);
        $this->Line($this->lMargin, $y, $this->lMargin + $w, $y);
        $this->SetLineWidth(0.2);
        $this->Ln(5);
        if ($this->tabelHeader) call_user_func($this->tabelHeader);
    }

    function Footer()
    {
        $w = $this->GetPageWidth() - $this->lMargin - $this->rMargin;
        $this->SetY(-14);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $kiri = 'Dicetak: ' . date('d-m-Y H:i') . ' WIB' . ($this->dicetakOleh ? ' oleh ' . pdf_txt($this->dicetakOleh) : '');
        $this->Cell($w / 2, 5, $kiri, 0, 0, 'L');
        $this->Cell($w / 2, 5, 'Halaman ' . $this->PageNo() . ' dari {nb}', 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);
    }
}

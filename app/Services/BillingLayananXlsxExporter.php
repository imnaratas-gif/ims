<?php

namespace App\Services;

use Carbon\Carbon;
use RuntimeException;
use ZipArchive;

class BillingLayananXlsxExporter
{
    /**
     * Generate a native OOXML (.xlsx) file for Billing Layanan and return its temp path.
     */
    public function generate(iterable $invoices, string $userAuth, array $appliedFilters = []): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak aktif di server.');
        }

        $rows = [];
        $totalTagihan = 0.0;
        $totalPotongan = 0.0;
        $totalDenda = 0.0;
        $totalDibayar = 0.0;

        foreach ($invoices as $inv) {
            $rows[] = $inv;
            $totalTagihan += (float)($inv->total_layanan ?? 0);
            $totalPotongan += (float)($inv->potongan ?? 0);
            $totalDenda += (float)($inv->denda ?? 0);
            $totalDibayar += (float)($inv->amount_paid ?? 0);
        }

        $rowCount = count($rows);
        $columns = $this->buildColumns();
        $totalCols = count($columns);
        $lastColLetter = $this->colLetter($totalCols);

        $tmpFile = tempnam(sys_get_temp_dir(), 'cjp_bill_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk export Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpFile);
            throw new RuntimeException('Gagal membuat arsip XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            $this->sheetXml($rows, $rowCount, $columns, $totalCols, $lastColLetter, $totalTagihan, $totalPotongan, $totalDenda, $totalDibayar, $userAuth, $appliedFilters)
        );

        $zip->close();

        return $tmpFile;
    }

    private function buildColumns(): array
    {
        return [
            ['label' => 'NO', 'width' => 6],
            ['label' => 'KODE BILLING', 'width' => 24],
            ['label' => 'NO. INTERNET', 'width' => 16],
            ['label' => 'NAMA PELANGGAN', 'width' => 28],
            ['label' => 'KATEGORI LAYANAN', 'width' => 20],
            ['label' => 'BANDWIDTH', 'width' => 14],
            ['label' => 'PERIODE', 'width' => 14],
            ['label' => 'WILAYAH / KOTA', 'width' => 22],
            ['label' => 'TAGIHAN (Rp)', 'width' => 18],
            ['label' => 'POTONGAN (Rp)', 'width' => 16],
            ['label' => 'DENDA (Rp)', 'width' => 15],
            ['label' => 'DIBAYAR (Rp)', 'width' => 18],
            ['label' => 'STATUS TAGIHAN', 'width' => 20],
            ['label' => 'METODE BAYAR', 'width' => 20],
            ['label' => 'BANK / REKENING', 'width' => 20],
            ['label' => 'TGL PUBLISH', 'width' => 18],
            ['label' => 'JATUH TEMPO', 'width' => 18],
            ['label' => 'TGL BAYAR', 'width' => 18],
        ];
    }

    private function sheetXml(
        array $rows,
        int $rowCount,
        array $columns,
        int $totalCols,
        string $lastColLetter,
        float $totalTagihan,
        float $totalPotongan,
        float $totalDenda,
        float $totalDibayar,
        string $userAuth,
        array $appliedFilters
    ): string {
        $bulanFilter = !empty($appliedFilters['bulan']) ? $appliedFilters['bulan'] : 'Semua Bulan';
        $tahunFilter = !empty($appliedFilters['tahun']) ? $appliedFilters['tahun'] : 'Semua Tahun';
        $layananFilter = !empty($appliedFilters['layanan']) ? $appliedFilters['layanan'] : 'Semua Layanan';
        $filterLine = "Periode: {$bulanFilter} / {$tahunFilter}  |  Layanan: {$layananFilter}";
        if (!empty($appliedFilters['search'])) {
            $filterLine .= '  |  Pencarian: "' . $appliedFilters['search'] . '"';
        }
        $metaLine = 'Tanggal Export: ' . date('d F Y, H:i:s') . ' WIB  |  Dicetak Oleh: ' . strtoupper($userAuth);

        $merges = [
            'A1:R1',
            'A2:R2',
            'A3:R3',
            'A4:R4',
            'A6:C6', 'A7:C7',
            'D6:G6', 'D7:G7',
            'H6:K6', 'H7:K7',
        ];

        $lastDataRow = 9 + $rowCount;
        $totalRow = $rowCount > 0 ? ($lastDataRow + 1) : 11;

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';
        $xml .= '<dimension ref="A1:' . $lastColLetter . $totalRow . '"/>';
        $xml .= '<sheetViews><sheetView tabSelected="1" workbookViewId="0">';
        $xml .= '<pane ySplit="9" topLeftCell="A10" activePane="bottomLeft" state="frozen"/>';
        $xml .= '<selection pane="bottomLeft" activeCell="A10" sqref="A10"/>';
        $xml .= '</sheetView></sheetViews>';
        $xml .= '<sheetFormatPr defaultRowHeight="22"/>';

        $xml .= '<cols>';
        foreach ($columns as $idx => $col) {
            $cNum = $idx + 1;
            $xml .= '<col min="' . $cNum . '" max="' . $cNum . '" width="' . $col['width'] . '" customWidth="1"/>';
        }
        $xml .= '</cols>';

        $xml .= '<sheetData>';
        $xml .= '<row r="1" ht="28" customHeight="1">' . $this->strCell('A1', 'PT CONNECTI JELAJAH PRIANGAN', 1) . '</row>';
        $xml .= '<row r="2" ht="22" customHeight="1">' . $this->strCell('A2', 'LAPORAN DATA BILLING LAYANAN BULANAN', 2) . '</row>';
        $xml .= '<row r="3" ht="18" customHeight="1">' . $this->strCell('A3', $metaLine, 3) . '</row>';
        $xml .= '<row r="4" ht="18" customHeight="1">' . $this->strCell('A4', $filterLine, 3) . '</row>';
        $xml .= '<row r="5" ht="10" customHeight="1"/>';

        // KPI Summary Row
        $xml .= '<row r="6" ht="20" customHeight="1">'
            . $this->strCell('A6', 'TOTAL INVOICE', 4) . $this->emptyCell('B6', 4) . $this->emptyCell('C6', 4)
            . $this->strCell('D6', 'TOTAL TAGIHAN', 4) . $this->emptyCell('E6', 4) . $this->emptyCell('F6', 4) . $this->emptyCell('G6', 4)
            . $this->strCell('H6', 'TOTAL KAS MASUK (DIBAYAR)', 7) . $this->emptyCell('I6', 7) . $this->emptyCell('J6', 7) . $this->emptyCell('K6', 7)
            . '</row>';

        $xml .= '<row r="7" ht="28" customHeight="1">'
            . $this->numCell('A7', $rowCount, 5) . $this->emptyCell('B7', 5) . $this->emptyCell('C7', 5)
            . $this->numCell('D7', $totalTagihan, 6) . $this->emptyCell('E7', 6) . $this->emptyCell('F7', 6) . $this->emptyCell('G7', 6)
            . $this->numCell('H7', $totalDibayar, 8) . $this->emptyCell('I7', 8) . $this->emptyCell('J7', 8) . $this->emptyCell('K7', 8)
            . '</row>';

        $xml .= '<row r="8" ht="12" customHeight="1"/>';

        // Table Header Row 9
        $xml .= '<row r="9" ht="32" customHeight="1">';
        foreach ($columns as $idx => $col) {
            $xml .= $this->strCell($this->colLetter($idx + 1) . '9', $col['label'], 9);
        }
        $xml .= '</row>';

        $payMap = ['1' => 'Manual Transfer', '2' => 'Manual Transfer', '3' => 'Cash To Collector'];
        $currentRow = 10;

        if ($rowCount > 0) {
            foreach ($rows as $idx => $inv) {
                $isEven = ($idx % 2 === 1);
                $sLeft = $isEven ? 16 : 11;
                $sCenter = $isEven ? 17 : 12;
                $sBoldNavy = $isEven ? 18 : 13;
                $sCurrency = $isEven ? 19 : 14;

                $statusCode = (string)($inv->status_bill_lay ?? '');
                $statusDesc = $inv->desc_bill_lay ?: ($statusCode === '15' ? 'Paid' : ($statusCode === '14' ? 'Waiting Payment' : ($statusCode === '13' ? 'Publish Billing' : 'Draft')));
                $statusStyle = ($statusCode === '15') ? 21 : $sCenter;

                $rawPayDesc = (string)($inv->desc_payment_type ?? '');
                $paymentName = ($rawPayDesc !== '' && stripos($rawPayDesc, 'midtrans') === false)
                    ? $rawPayDesc
                    : ($payMap[(string)($inv->payment_type ?? '')] ?? 'Manual Transfer');
                $bw = !empty($inv->nominal_bandwith) ? ($inv->nominal_bandwith . ' Mbps') : '-';
                $periode = $inv->periode_tagihan ?: (($inv->bulan_tagihan ?? '') . '/' . ($inv->tahun_tagihan ?? ''));

                $tglPublish = $this->fmtDate($inv->payment_publish ?? null);
                $tglExpiry = $this->fmtDate($inv->expiry ?? null);
                $tglPaid = $this->fmtDate($inv->payment_paid ?? null);

                $c = 1;
                $xml .= '<row r="' . $currentRow . '" ht="22" customHeight="1">';
                $xml .= $this->numCell($this->colLetter($c++) . $currentRow, $idx + 1, $sCenter);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, (string)($inv->kode_billing_layanan ?? '-'), $sBoldNavy);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, (string)($inv->nomor_internet ?? '-'), $sCenter);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, (string)($inv->nama_pelanggan ?: ($inv->nama_penduduk ?? '-')), $sLeft);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, (string)($inv->nama_kategori_bandwith ?? '-'), $sLeft);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, $bw, $sCenter);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, $periode, $sCenter);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, (string)($inv->nama_kota_pasang ?? '-'), $sLeft);
                $xml .= $this->numCell($this->colLetter($c++) . $currentRow, (float)($inv->total_layanan ?? 0), $sCurrency);
                $xml .= $this->numCell($this->colLetter($c++) . $currentRow, (float)($inv->potongan ?? 0), $sCurrency);
                $xml .= $this->numCell($this->colLetter($c++) . $currentRow, (float)($inv->denda ?? 0), $sCurrency);
                $xml .= $this->numCell($this->colLetter($c++) . $currentRow, (float)($inv->amount_paid ?? 0), $sCurrency);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, $statusDesc, $statusStyle);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, $paymentName, $sCenter);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, (string)($inv->nama_bank ?: ($inv->no_rekening ?? '-')), $sLeft);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, $tglPublish, $sCenter);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, $tglExpiry, $sCenter);
                $xml .= $this->strCell($this->colLetter($c++) . $currentRow, $tglPaid, $sCenter);
                $xml .= '</row>';

                $currentRow++;
            }
        } else {
            $merges[] = "A10:{$lastColLetter}10";
            $xml .= '<row r="10" ht="28" customHeight="1">' . $this->strCell('A10', 'Tidak ada data billing layanan.', 26);
            for ($col = 2; $col <= $totalCols; $col++) {
                $xml .= $this->emptyCell($this->colLetter($col) . '10', 26);
            }
            $xml .= '</row>';
            $currentRow = 11;
        }

        // Total Row
        $merges[] = "A{$totalRow}:H{$totalRow}";
        $xml .= '<row r="' . $totalRow . '" ht="26" customHeight="1">';
        $xml .= $this->strCell("A{$totalRow}", 'TOTAL KESELURUHAN (' . number_format($rowCount, 0, ',', '.') . ' INVOICE)', 22);
        for ($col = 2; $col <= 8; $col++) {
            $xml .= $this->emptyCell($this->colLetter($col) . $totalRow, 22);
        }

        if ($rowCount > 0) {
            $xml .= $this->formulaNumCell("I{$totalRow}", "SUM(I10:I{$lastDataRow})", $totalTagihan, 23);
            $xml .= $this->formulaNumCell("J{$totalRow}", "SUM(J10:J{$lastDataRow})", $totalPotongan, 23);
            $xml .= $this->formulaNumCell("K{$totalRow}", "SUM(K10:K{$lastDataRow})", $totalDenda, 23);
            $xml .= $this->formulaNumCell("L{$totalRow}", "SUM(L10:L{$lastDataRow})", $totalDibayar, 24);
        } else {
            $xml .= $this->numCell("I{$totalRow}", 0, 23);
            $xml .= $this->numCell("J{$totalRow}", 0, 23);
            $xml .= $this->numCell("K{$totalRow}", 0, 23);
            $xml .= $this->numCell("L{$totalRow}", 0, 24);
        }

        for ($col = 13; $col <= $totalCols; $col++) {
            $xml .= $this->emptyCell($this->colLetter($col) . $totalRow, 25);
        }
        $xml .= '</row>';

        $xml .= '</sheetData>';
        if ($rowCount > 0) {
            $xml .= '<autoFilter ref="A9:' . $lastColLetter . $lastDataRow . '"/>';
        }
        $xml .= '<mergeCells count="' . count($merges) . '">';
        foreach ($merges as $ref) {
            $xml .= '<mergeCell ref="' . $ref . '"/>';
        }
        $xml .= '</mergeCells>';
        $xml .= '<pageMargins left="0.4" right="0.4" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>';
        $xml .= '<pageSetup orientation="landscape" paperSize="9"/>';
        $xml .= '</worksheet>';

        return $xml;
    }

    private function fmtDate(?string $val): string
    {
        if (empty($val)) {
            return '-';
        }
        try {
            return Carbon::parse($val)->format('d/m/Y H:i');
        } catch (\Throwable $e) {
            return (string)$val;
        }
    }

    private function strCell(string $ref, string $value, int $style): string
    {
        return '<c r="' . $ref . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . $this->escapeXml($value) . '</t></is></c>';
    }

    private function numCell(string $ref, float|int $value, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"><v>' . $this->formatXmlNumber($value) . '</v></c>';
    }

    private function formulaNumCell(string $ref, string $formula, float|int $cachedValue, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"><f>' . $formula . '</f><v>' . $this->formatXmlNumber($cachedValue) . '</v></c>';
    }

    private function emptyCell(string $ref, int $style): string
    {
        return '<c r="' . $ref . '" s="' . $style . '"/>';
    }

    private function formatXmlNumber(float|int $value): string
    {
        if (is_int($value)) {
            return (string)$value;
        }
        $formatted = rtrim(rtrim(sprintf('%.4F', $value), '0'), '.');
        return $formatted === '-0' ? '0' : $formatted;
    }

    private function escapeXml(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        if ($clean === null) {
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
        }
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colLetter(int $num): string
    {
        $letter = '';
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - $mod, 26);
        }
        return $letter;
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Billing Layanan" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="&quot;Rp &quot;#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0"/>'
            . '</numFmts>'
            . '<fonts count="14">'
            . '<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="15"/><color rgb="FF065B70"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FF334155"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="9.5"/><color rgb="FF64748B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF047857"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF059669"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF065B70"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF047857"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9.5"/><color rgb="FF166534"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><color rgb="FF94A3B8"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="11">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFECFDF5"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF065B70"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF047857"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="6">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFA7F3D0"/></left><right style="thin"><color rgb="FFA7F3D0"/></right><top style="thin"><color rgb="FFA7F3D0"/></top><bottom style="thin"><color rgb="FFA7F3D0"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF334155"/></left><right style="thin"><color rgb="FF334155"/></right><top style="thin"><color rgb="FF334155"/></top><bottom style="thin"><color rgb="FF334155"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="medium"><color rgb="FF065B70"/></top><bottom style="double"><color rgb="FF065B70"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="27">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="5" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="5" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="6" fillId="4" borderId="3" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="7" fillId="4" borderId="3" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="8" fillId="5" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="8" fillId="6" borderId="4" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="9" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="10" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="9" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="10" fillId="8" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="11" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="12" fillId="9" borderId="5" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="12" fillId="9" borderId="5" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="10" fillId="10" borderId="5" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="12" fillId="9" borderId="5" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="13" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }
}

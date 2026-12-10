<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $billing->kode_billing_layanan ?? 'INVOICE' }}</title>
    <style>
        @page {
            margin: 0px;
            size: a4 portrait;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0px;
            padding: 0px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9.5px;
            line-height: 1.4;
            color: #111827;
            background-color: #ffffff;
        }
        .bg-kop {
            position: fixed;
            top: 0px;
            left: 0px;
            width: 100%;
            height: 100%;
            z-index: -1000;
        }
        .content-container {
            padding-top: 142px;
            padding-left: 44px;
            padding-right: 44px;
            padding-bottom: 50px;
        }
        .top-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .top-left {
            width: 52%;
            vertical-align: top;
            padding-right: 20px;
        }
        .top-right {
            width: 48%;
            vertical-align: top;
        }
        .sale-to-label {
            font-size: 9.5px;
            color: #374151;
            margin-bottom: 6px;
        }
        .cust-name {
            font-size: 10px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 3px;
        }
        .cust-addr {
            font-size: 9px;
            color: #1f2937;
            line-height: 1.45;
        }
        .invoice-heading {
            text-align: right;
            font-size: 11px;
            font-weight: bold;
            color: #111827;
            letter-spacing: 0.5px;
            padding-bottom: 4px;
            border-bottom: 1px solid #cbd5e1;
            margin-bottom: 6px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            font-size: 9px;
            padding: 2px 0;
            vertical-align: top;
        }
        .meta-lbl {
            width: 112px;
            font-weight: bold;
            color: #111827;
        }
        .meta-sep {
            width: 12px;
            text-align: center;
            color: #111827;
        }
        .meta-val {
            text-align: right;
            color: #111827;
        }
        .total-bar {
            width: 100%;
            border-collapse: collapse;
            background-color: #d7e9f2;
            margin-top: 8px;
        }
        .total-bar td {
            padding: 5px 8px;
            font-size: 9.5px;
            font-weight: bold;
            color: #111827;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            border-top: 1.5px solid #1e293b;
            border-bottom: 1.5px solid #1e293b;
            padding: 6px 6px;
            font-size: 9.5px;
            font-weight: bold;
            color: #111827;
        }
        .items-table td {
            border-bottom: 1px solid #cbd5e1;
            padding: 8px 6px;
            font-size: 9px;
            color: #111827;
            vertical-align: middle;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .bottom-split {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        .split-left {
            width: 56%;
            vertical-align: top;
            padding-top: 8px;
            padding-right: 18px;
        }
        .split-right {
            width: 44%;
            vertical-align: top;
        }
        .pesan-title {
            font-size: 9px;
            font-weight: bold;
            color: #111827;
            margin-bottom: 3px;
        }
        .pesan-text {
            font-size: 8.8px;
            color: #1f2937;
            line-height: 1.5;
            margin-bottom: 14px;
        }
        .bank-block {
            font-size: 8.8px;
            color: #1f2937;
            line-height: 1.5;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .summary-table td {
            font-size: 9px;
            padding: 3px 6px;
        }
        .summary-label {
            color: #1f2937;
            text-align: left;
        }
        .summary-val {
            text-align: right;
            color: #111827;
        }
        .summary-total td {
            font-weight: bold;
            color: #dc2626;
            font-size: 9.5px;
            padding-top: 4px;
        }
        .terbilang-block {
            margin-bottom: 24px;
        }
        .terbilang-label {
            font-size: 9px;
            color: #111827;
            margin-bottom: 2px;
        }
        .terbilang-value {
            font-size: 9px;
            color: #111827;
            text-transform: uppercase;
        }
        .signature-wrap {
            width: 100%;
            border-collapse: collapse;
        }
        .signature-box {
            width: 220px;
            text-align: center;
            font-size: 9px;
            color: #111827;
        }
        .sig-company {
            font-weight: bold;
            margin-top: 2px;
        }
        .sig-space {
            height: 58px;
        }
        .sig-name {
            font-weight: bold;
            text-decoration: underline;
        }
        .sig-role {
            font-size: 8.8px;
            color: #1f2937;
            margin-top: 1px;
        }
    </style>
</head>
<body>

    @php
        $bgPath = public_path('img/kop-surat.png');
        $bgBase64 = file_exists($bgPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($bgPath)) : null;

        $namaPelanggan = ($billing->nama_pelanggan ?? null) ?: (($billing->nama_penduduk ?? null) ?: 'Pelanggan');
        $alamatJalan   = ($billing->alamat_pasang ?? null) ?: (($billing->alamat_p ?? null) ?: (($billing->alamat_ktp ?? null) ?: '-'));

        $wilayahParts = array_filter([
            !empty($billing->nama_kelurahan_pasang) ? $billing->nama_kelurahan_pasang : null,
            !empty($billing->nama_kecamatan_pasang) ? $billing->nama_kecamatan_pasang : null,
        ]);
        $wilayahLine = implode(' - ', $wilayahParts);
        $kotaProvParts = array_filter([
            !empty($billing->nama_kota_pasang) ? $billing->nama_kota_pasang : null,
            !empty($billing->nama_provinsi_pasang) ? $billing->nama_provinsi_pasang : null,
        ]);
        if (!empty($kotaProvParts)) {
            $wilayahLine = ($wilayahLine ? $wilayahLine . ', ' : '') . implode(' - ', $kotaProvParts);
        }

        // Format Tanggal Bahasa Indonesia
        $bulanIndoMap = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $fmtIndoDate = function ($dateVal) use ($bulanIndoMap) {
            if (empty($dateVal)) return '-';
            try {
                $dt = \Carbon\Carbon::parse($dateVal);
                return $dt->format('d') . ' ' . ($bulanIndoMap[(int)$dt->format('n')] ?? $dt->format('F')) . ' ' . $dt->format('Y');
            } catch (\Throwable $e) {
                return (string)$dateVal;
            }
        };

        $tanggalTerbit = !empty($billing->payment_publish)
            ? $fmtIndoDate($billing->payment_publish)
            : $fmtIndoDate($billing->date_create ?? now());

        $jatuhTempoText = !empty($billing->expiry)
            ? $fmtIndoDate($billing->expiry)
            : $fmtIndoDate(now()->endOfMonth());

        $bulanNum = (int)($billing->bulan_tagihan ?? date('n'));
        $tahunStr = (string)($billing->tahun_tagihan ?? date('Y'));
        $bulanTahunIndo = ($bulanIndoMap[$bulanNum] ?? date('F')) . ' ' . $tahunStr;

        // Metode Pembayaran
        $isCash = ($billing->payment_type == '3' || str_contains(strtolower($billing->desc_payment_type ?? ''), 'cash') || str_contains(strtolower($billing->desc_payment_type ?? ''), 'collector'));
        $metodeBayarText = $isCash ? 'Cash' : 'Net. 30';

        // Perhitungan Nominal
        $nominalTotal    = (float)($billing->total_layanan ?? 0);
        $nominalPotongan = (float)($billing->potongan ?? 0);
        $nominalDenda    = (float)($billing->denda ?? 0);
        $subtotal        = max(0, $nominalTotal + $nominalPotongan - $nominalDenda);

        $nominalPPN = 0;
        if (!empty($billing->ppn) && (float)$billing->ppn > 0 && (string)($billing->tax ?? '') === '1') {
            $nominalPPN = round($subtotal * (float)$billing->ppn);
        }

        // Layanan & Keterangan
        $kategoriRaw = trim((string)(($billing->nama_kategori_bandwith ?? null) ?: 'LocalLoop'));
        $kategoriFmt = ucwords(strtolower($kategoriRaw));
        if (strtolower($kategoriRaw) === 'localloop') {
            $kategoriFmt = 'LocalLoop';
        }
        $bwText = !empty($billing->nominal_bandwith) ? ($billing->nominal_bandwith . ' Mbps') : '';
        $namaBarangText = trim($kategoriFmt . ' ' . $bwText) . ' ( Bulan ' . $bulanTahunIndo . ' )';
        $keteranganItem = ($billing->site_lokasi ?? null) ?: (($billing->note_request ?? null) ?: (($billing->nama_pop ?? null) ?: '-'));

        // Bank
        $rawRek = trim((string)($billing->no_rekening ?? ''));
        $isDefaultBank = ($rawRek === '' || strtoupper($rawRek) === 'CASH');
        $bankDisplay = $isDefaultBank ? 'Mandiri' : (($billing->nama_bank ?? null) ?: 'Mandiri');
        $rekeningDisplay = $isDefaultBank ? '131-00-5556664-2' : $rawRek;
    @endphp

    @if($bgBase64)
        <img src="{{ $bgBase64 }}" class="bg-kop" alt="Kop Surat">
    @endif

    <div class="content-container">

        {{-- Header Info: Sale To & Invoice Metadata --}}
        <table class="top-grid">
            <tr>
                <td class="top-left">
                    <div class="sale-to-label">Sale To :</div>
                    <div class="cust-name">{{ $namaPelanggan }}</div>
                    <div class="cust-addr">
                        {{ $alamatJalan }}
                        @if(!empty($wilayahLine))
                            <br>{{ $wilayahLine }}
                        @endif
                    </div>
                </td>
                <td class="top-right">
                    <div class="invoice-heading">INVOICE</div>
                    <table class="meta-table">
                        <tr>
                            <td class="meta-lbl">Faktur #</td>
                            <td class="meta-sep">:</td>
                            <td class="meta-val">{{ $billing->kode_billing_layanan }}</td>
                        </tr>
                        <tr>
                            <td class="meta-lbl">Tanggal</td>
                            <td class="meta-sep">:</td>
                            <td class="meta-val">{{ $tanggalTerbit }}</td>
                        </tr>
                        <tr>
                            <td class="meta-lbl">Jatuh Tempo</td>
                            <td class="meta-sep">:</td>
                            <td class="meta-val">{{ $jatuhTempoText }}</td>
                        </tr>
                        <tr>
                            <td class="meta-lbl">Metode Pembayaran</td>
                            <td class="meta-sep">:</td>
                            <td class="meta-val">{{ $metodeBayarText }}</td>
                        </tr>
                    </table>

                    <table class="total-bar">
                        <tr>
                            <td class="text-left">Total</td>
                            <td class="text-right">{{ number_format($nominalTotal, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Tabel Item Tagihan --}}
        <table class="items-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 28%;">Nama Barang</th>
                    <th class="text-center" style="width: 24%;">Keterangan</th>
                    <th class="text-center" style="width: 10%;">Qty</th>
                    <th class="text-right" style="width: 19%;">Harga Satuan (Rp.)</th>
                    <th class="text-right" style="width: 19%;">Jumlah (Rp.)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-left">{{ $namaBarangText }}</td>
                    <td class="text-left">{{ $keteranganItem }}</td>
                    <td class="text-center">1</td>
                    <td class="text-right">{{ number_format($subtotal, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($subtotal, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        {{-- Pesan, Info Bank & Ringkasan Subtotal/PPN/Total --}}
        <table class="bottom-split">
            <tr>
                <td class="split-left">
                    <div class="pesan-title">Pesan</div>
                    <div class="pesan-text">
                        Pelanggan yang terhormat,<br>
                        Mohon melakukan pembayaran melalui rekening yang tertera.<br>
                        Kirimkan konfirmasi melalui email billing@connectijp.co.id
                    </div>

                    <div class="bank-block">
                        Bank :<br>
                        {{ $bankDisplay }} A/N : PT. Connecti Jelajah Priangan<br>
                        Nomor : {{ $rekeningDisplay }}
                    </div>
                </td>
                <td class="split-right">
                    <table class="summary-table">
                        <tr>
                            <td class="summary-label">Subtotal</td>
                            <td class="summary-val">{{ number_format($subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if($nominalPotongan > 0)
                            <tr>
                                <td class="summary-label">Potongan</td>
                                <td class="summary-val">-{{ number_format($nominalPotongan, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if($nominalDenda > 0)
                            <tr>
                                <td class="summary-label">Denda</td>
                                <td class="summary-val">+{{ number_format($nominalDenda, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="summary-label">PPN 11.0%</td>
                            <td class="summary-val">{{ $nominalPPN > 0 ? number_format($nominalPPN, 0, ',', '.') : '-' }}</td>
                        </tr>
                        <tr class="summary-total">
                            <td class="summary-label" style="color: #dc2626; font-weight: bold;">TOTAL</td>
                            <td class="summary-val" style="color: #dc2626; font-weight: bold;">{{ number_format($nominalTotal, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Terbilang --}}
        <div class="terbilang-block">
            <div class="terbilang-label">TERBILANG</div>
            <div class="terbilang-value">{{ strtoupper($terbilangText) }}</div>
        </div>

        {{-- Tanda Tangan Direktur --}}
        <table class="signature-wrap">
            <tr>
                <td></td>
                <td class="signature-box">
                    <div>Hormat kami,</div>
                    <div class="sig-company">PT. CONNECTI JELAJAH PRIANGAN</div>
                    <div class="sig-space"></div>
                    <div class="sig-name">Levandri Ahmad Fauzan Ajmal</div>
                    <div class="sig-role">Direktur</div>
                </td>
            </tr>
        </table>

    </div>

</body>
</html>

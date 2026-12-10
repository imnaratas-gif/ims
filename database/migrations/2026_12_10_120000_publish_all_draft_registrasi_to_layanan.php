<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $expiry = $now->copy()->endOfMonth()->setTime(23, 59, 0);

        if (Schema::hasTable('trx_billing_layanan')) {
            DB::table('trx_billing_layanan')
                ->whereIn('status_bill_lay', ['11', '12'])
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->update([
                    'status_bill_lay' => '13',
                    'payment_publish' => DB::raw('COALESCE(payment_publish, NOW())'),
                    'expiry'          => DB::raw("COALESCE(expiry, '" . $expiry->format('Y-m-d H:i:s') . "')"),
                    'date_update'     => $now,
                    'user_update'     => 'MIGRATION',
                ]);
        }

        if (Schema::hasTable('trx_billing_registrasi') && Schema::hasTable('trx_billing_layanan')) {
            $draftRegs = DB::table('view_billing_reg')
                ->where('status_bill_reg', '11')
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->get();

            $bulanTagihan   = $now->format('m');
            $tahunTagihan   = $now->format('Y');
            $periodeTagihan = $now->translatedFormat('M Y');

            foreach ($draftRegs as $billReg) {
                $payType = ($billReg->payment_type == '1' || empty($billReg->payment_type)) ? '2' : $billReg->payment_type;
                $totalLayanan = $billReg->harga_bandwith ?: ($billReg->total_reg ?: '200000');
                $slugNama = strtoupper(Str::slug($billReg->nama_pelanggan ?: ($billReg->nama_penduduk ?: 'PELANGGAN')));
                $invoiceFile = $slugNama . '-(PERIODE-' . strtoupper($now->format('M-Y')) . ')-' . rand(1000, 9999) . '.pdf';

                $existingLay = DB::table('trx_billing_layanan')
                    ->where('nomor_internet', $billReg->nomor_internet)
                    ->where('bulan_tagihan', $bulanTagihan)
                    ->where('tahun_tagihan', $tahunTagihan)
                    ->first();

                if ($existingLay) {
                    if (in_array((string)$existingLay->status_bill_lay, ['11', '12'], true)) {
                        DB::table('trx_billing_layanan')
                            ->where('kode_billing_layanan', $existingLay->kode_billing_layanan)
                            ->update([
                                'status_bill_lay' => '13',
                                'payment_publish' => $now,
                                'expiry'          => $expiry,
                                'payment_type'    => $payType,
                                'no_rekening'     => $billReg->no_rekening ?: ($existingLay->no_rekening ?: 'CASH'),
                                'total_layanan'   => $totalLayanan,
                                'date_update'     => $now,
                                'user_update'     => 'MIGRATION',
                                'hide'            => '0',
                            ]);
                    }
                } else {
                    DB::table('trx_billing_layanan')->insert([
                        'kode_billing_layanan' => 'INV/' . $billReg->nomor_internet . '/' . $bulanTagihan . '/' . $tahunTagihan,
                        'nomor_internet'       => $billReg->nomor_internet,
                        'kode_bandwith'        => $billReg->kode_bandwith,
                        'nominal_bandwith'     => $billReg->nominal_bandwith ?: '10',
                        'bulan_tagihan'        => $bulanTagihan,
                        'tahun_tagihan'        => $tahunTagihan,
                        'periode_tagihan'      => $periodeTagihan,
                        'potongan'             => '0',
                        'desc_potongan'        => '-',
                        'ppn'                  => '0.11',
                        'tax'                  => '2',
                        'voucher'              => '-',
                        'total_layanan'        => $totalLayanan,
                        'notif_mail'           => '0',
                        'notif_wa'             => '0',
                        'status_bill_lay'      => '13',
                        'denda'                => '0',
                        'invoice_file'         => $invoiceFile,
                        'payment_type'         => $payType,
                        'no_rekening'          => $billReg->no_rekening ?: 'CASH',
                        'payment_publish'      => $now,
                        'expiry'               => $expiry,
                        'date_create'          => $now,
                        'user_create'          => 'MIGRATION',
                        'hide'                 => '0',
                    ]);
                }

                DB::table('trx_billing_registrasi')
                    ->where('kode_billing_registrasi', $billReg->kode_billing_registrasi)
                    ->update([
                        'status_bill_reg' => '12',
                        'payment_publish' => $now,
                        'expiry'          => $expiry,
                        'date_update'     => $now,
                        'user_update'     => 'MIGRATION',
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Tidak ada rollback otomatis untuk data yang sudah dipublish
    }
};

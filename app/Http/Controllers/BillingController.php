<?php

namespace App\Http\Controllers;

use App\Services\BillingLayananXlsxExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class BillingController extends Controller
{
    private function authorizeFinance()
    {
        $u = session('user', []);
        $userLevel = strtoupper($u['level'] ?? '');
        $kodeLevel = $u['kode_level'] ?? '';
        $levelNum  = $u['level_num'] ?? null;
        $isFinance = ($userLevel === 'FINANCE' || $kodeLevel === 'lv33501' || $levelNum == 6);

        if (!$isFinance) {
            abort(403, 'Akses menu Billing hanya diizinkan untuk role Finance.');
        }
    }

    /**
     * Halaman Invoice Registrasi
     */
    public function registrasi(Request $request)
    {
        $this->authorizeFinance();

        $query = DB::table('view_billing_reg')
            ->where(function ($q) {
                $q->where('hide', '0')->orWhereNull('hide');
            });

        // Filter: Layanan
        if ($request->filled('layanan')) {
            $query->where('nama_kategori_bandwith', $request->layanan)
                  ->orWhere('kode_kategori_bandwith', $request->layanan);
        }

        // Filter: Nama / Nomor Pelanggan
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                  ->orWhere('nomor_internet', 'like', "%{$search}%")
                  ->orWhere('kode_billing_registrasi', 'like', "%{$search}%");
            });
        }

        // Filter: Status Bayar
        if ($request->filled('status_bayar')) {
            if ($request->status_bayar !== 'all') {
                $query->where('status_bill_reg', $request->status_bayar);
            }
        } else {
            // Default tampilkan yang Draft / Belum diPublish (11)
            $query->where('status_bill_reg', '11');
        }

        // Filter: Metode Bayar
        if ($request->filled('metode_bayar')) {
            $query->where('payment_type', $request->metode_bayar);
        }

        // Filter: Bank / Rekening
        if ($request->filled('bank')) {
            $query->where('no_rekening', $request->bank);
        }

        // Filter: Wilayah
        if ($request->filled('wilayah')) {
            $query->where('alamat_p', 'like', "%{$request->wilayah}%");
        }

        $query->orderBy('kode_billing_registrasi', 'desc');

        $rows = $query->paginate(10)->withQueryString();

        // Filter Master Data Dropdowns
        $layananList     = DB::table('m_bandwith_kategori')->pluck('nama_kategori_bandwith')->filter()->unique();
        $statusBayarList = DB::table('m_status_bill_reg')->get();
        $metodeBayarList = DB::table('m_payment_type')
            ->where(function ($q) {
                $q->where('hide', '0')->orWhereNull('hide');
            })
            ->where('payment_type', '!=', '1')
            ->whereRaw("LOWER(COALESCE(desc_payment_type, '')) NOT LIKE '%midtrans%'")
            ->get();
        $bankList        = DB::table('m_bank')->get();
        $wilayahList     = DB::table('m_wilayah')->select('nama_kota')->distinct()->whereNotNull('nama_kota')->where('nama_kota', '!=', '')->orderBy('nama_kota')->pluck('nama_kota');

        return view('billing.registrasi', compact(
            'rows',
            'layananList',
            'statusBayarList',
            'metodeBayarList',
            'bankList',
            'wilayahList'
        ));
    }

    /**
     * Publish Invoice Registrasi -> Pindah ke Invoice Layanan
     */
    public function publishRegistrasi(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');

        $billReg = DB::table('view_billing_reg')
            ->where('kode_billing_registrasi', $kode_billing)
            ->first();

        if (!$billReg) {
            return back()->with('error', 'Data billing registrasi tidak ditemukan.');
        }

        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);
        $now = now();
        $expiry = $now->copy()->endOfMonth()->setTime(23, 59, 0);

        // 1. Update trx_billing_registrasi
        DB::table('trx_billing_registrasi')
            ->where('kode_billing_registrasi', $kode_billing)
            ->update([
                'status_bill_reg' => '12', // Publish Billing
                'payment_publish' => $now,
                'expiry'          => $expiry,
                'date_update'     => $now,
                'user_update'     => $uName,
            ]);

        // 2. Buat atau update record di trx_billing_layanan
        $bulanTagihan   = $now->format('m');
        $tahunTagihan   = $now->format('Y');
        $periodeTagihan = $now->translatedFormat('M Y');
        $slugNama       = strtoupper(Str::slug($billReg->nama_pelanggan ?: ($billReg->nama_penduduk ?: 'PELANGGAN')));
        $invoiceFile    = $slugNama . '-(PERIODE-' . strtoupper($now->format('M-Y')) . ')-' . rand(1000, 9999) . '.pdf';

        $totalLayanan = $billReg->harga_bandwith ?: ($billReg->total_reg ?: '200000');

        $existingLay = DB::table('trx_billing_layanan')
            ->where('nomor_internet', $billReg->nomor_internet)
            ->where('bulan_tagihan', $bulanTagihan)
            ->where('tahun_tagihan', $tahunTagihan)
            ->first();

        if ($existingLay) {
            DB::table('trx_billing_layanan')
                ->where('kode_billing_layanan', $existingLay->kode_billing_layanan)
                ->update([
                    'status_bill_lay' => '13', // Publish Billing
                    'payment_publish' => $now,
                    'expiry'          => $expiry,
                    'payment_type'    => $billReg->payment_type ?: ($existingLay->payment_type ?: '1'),
                    'no_rekening'     => $billReg->no_rekening ?: $existingLay->no_rekening,
                    'total_layanan'   => $totalLayanan,
                    'date_update'     => $now,
                    'user_update'     => $uName,
                    'hide'            => '0',
                ]);
        } else {
            $kodeBillingLayanan = 'INV/' . $billReg->nomor_internet . '/' . $bulanTagihan . '/' . $tahunTagihan;

            DB::table('trx_billing_layanan')->insert([
                'kode_billing_layanan' => $kodeBillingLayanan,
                'nomor_internet'       => $billReg->nomor_internet,
                'kode_bandwith'        => $billReg->kode_bandwith,
                'nominal_bandwith'     => $billReg->nominal_bandwith,
                'bulan_tagihan'        => $bulanTagihan,
                'tahun_tagihan'        => $tahunTagihan,
                'periode_tagihan'      => $periodeTagihan,
                'potongan'             => '0',
                'desc_potongan'        => '-',
                'ppn'                  => '0.11',
                'tax'                  => '2',
                'voucher'              => '-',
                'total_layanan'        => $totalLayanan,
                'notif_mail'           => '1',
                'notif_wa'             => '1',
                'status_bill_lay'      => '13', // Publish Billing
                'denda'                => '0',
                'invoice_file'         => $invoiceFile,
                'payment_type'         => $billReg->payment_type ?: '1',
                'no_rekening'          => $billReg->no_rekening ?: 'CASH',
                'payment_publish'      => $now,
                'expiry'               => $expiry,
                'date_create'          => $now,
                'user_create'          => $uName,
                'hide'                 => '0',
            ]);
        }

        return redirect()->route('billing.layanan')->with('success', "Invoice registrasi {$billReg->nomor_internet} ({$billReg->nama_pelanggan}) berhasil di-publish dan dipindahkan ke Invoice Layanan.");
    }

    /**
     * Hapus Invoice Registrasi
     */
    public function destroyRegistrasi(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');
        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);

        DB::table('trx_billing_registrasi')
            ->where('kode_billing_registrasi', $kode_billing)
            ->update([
                'hide'        => '1',
                'date_update' => now(),
                'user_update' => $uName,
            ]);

        return back()->with('success', "Invoice registrasi {$kode_billing} berhasil dihapus.");
    }

    /**
     * Query builder terpusat untuk filter Billing Layanan (dipakai index & export)
     */
    private function buildLayananFilterQuery(Request $request)
    {
        $query = DB::table('view_billing_layanan')
            ->where(function ($q) {
                $q->where('hide', '0')->orWhereNull('hide');
            });

        if ($request->filled('bulan')) {
            $query->where('bulan_tagihan', sprintf("%02d", $request->bulan));
        }

        if ($request->filled('tahun')) {
            $query->where('tahun_tagihan', $request->tahun);
        }

        if ($request->filled('layanan')) {
            $query->where('nama_kategori_bandwith', $request->layanan);
        }

        if ($request->filled('status_user')) {
            $su = strtolower(trim((string) $request->status_user));
            if (in_array($su, ['aktif', '20', '23'], true)) {
                $query->whereIn('status_reg', ['20', '20.0', '20.1', '23']);
            } elseif (in_array($su, ['suspend', '21'], true)) {
                $query->whereIn('status_reg', ['21', '21.1', '22']);
            } else {
                $query->where('status_reg', $request->status_user);
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                  ->orWhere('nomor_internet', 'like', "%{$search}%")
                  ->orWhere('kode_billing_layanan', 'like', "%{$search}%")
                  ->orWhere('invoice_file', 'like', "%{$search}%");
            });
        }

        if ($request->filled('wilayah')) {
            $query->where('nama_kota_pasang', $request->wilayah);
        }

        if ($request->filled('metode_bayar')) {
            $query->where('payment_type', $request->metode_bayar);
        }

        if ($request->filled('bank')) {
            $query->where('no_rekening', $request->bank);
        }

        if ($request->filled('status_bayar')) {
            $query->where('status_bill_lay', $request->status_bayar);
        }

        return $query;
    }

    /**
     * Sinkronisasi otomatis: ubah semua invoice registrasi & layanan yang masih Draft menjadi Publish Billing (13)
     */
    private function syncDraftRegistrasiToLayanan(): void
    {
        try {
            $now = now();
            $expiry = $now->copy()->endOfMonth()->setTime(23, 59, 0);
            $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'SYSTEM', 0, 20);

            // 1. Ubah semua draft di trx_billing_layanan (status 11/12) langsung menjadi Publish Billing (13)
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
                    'user_update'     => $uName,
                ]);

            // 1b. Pastikan seluruh metode pembayaran memakai Manual Transfer (2) dan tidak memakai 'CASH' sebagai no_rekening
            DB::table('trx_billing_layanan')
                ->where('payment_type', '!=', '2')
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->update([
                    'payment_type' => '2',
                ]);

            DB::table('trx_billing_layanan')
                ->where('no_rekening', 'CASH')
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->update([
                    'no_rekening' => null,
                ]);

            // 2. Pindahkan semua draft di trx_billing_registrasi (status 11) langsung ke trx_billing_layanan berstatus Publish Billing (13)
            $draftRegs = DB::table('view_billing_reg')
                ->where('status_bill_reg', '11')
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->get();

            if ($draftRegs->isEmpty()) {
                return;
            }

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
                                'user_update'     => $uName,
                                'hide'            => '0',
                            ]);
                    }
                } else {
                    $kodeBillingLayanan = 'INV/' . $billReg->nomor_internet . '/' . $bulanTagihan . '/' . $tahunTagihan;

                    DB::table('trx_billing_layanan')->insert([
                        'kode_billing_layanan' => $kodeBillingLayanan,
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
                        'no_rekening'          => ($billReg->no_rekening && strtoupper($billReg->no_rekening) !== 'CASH') ? $billReg->no_rekening : null,
                        'payment_publish'      => $now,
                        'expiry'               => $expiry,
                        'date_create'          => $now,
                        'user_create'          => $uName,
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
                        'user_update'     => $uName,
                    ]);
            }
        } catch (\Throwable $e) {
            // Abaikan error agar halaman tetap dapat dibuka
        }
    }

    /**
     * Halaman Invoice Layanan
     */
    public function layanan(Request $request)
    {
        $this->authorizeFinance();
        $this->syncDraftRegistrasiToLayanan();

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = $this->buildLayananFilterQuery($request);

        // Ringkasan Statistik (ikuti filter bulan & tahun jika dipilih)
        $kpiQuery = DB::table('view_billing_layanan')
            ->where(function ($q) {
                $q->where('hide', '0')->orWhereNull('hide');
            });

        if ($request->filled('bulan')) {
            $kpiQuery->where('bulan_tagihan', sprintf("%02d", $request->bulan));
        }
        if ($request->filled('tahun')) {
            $kpiQuery->where('tahun_tagihan', $request->tahun);
        }

        $allBilling = $kpiQuery->select('status_bill_lay', 'desc_bill_lay', 'total_layanan')->get();

        $statAutoPublish = [
            'count'  => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'auto publish') || str_contains(strtolower($r->desc_bill_lay ?? ''), 'generating') || in_array((string)$r->status_bill_lay, ['11', '12'], true))->count(),
            'amount' => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'auto publish') || str_contains(strtolower($r->desc_bill_lay ?? ''), 'generating') || in_array((string)$r->status_bill_lay, ['11', '12'], true))->sum(fn($r) => (float)($r->total_layanan ?? 0)),
        ];

        $statPublish = [
            'count'  => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'publish billing') || (string)$r->status_bill_lay === '13')->count(),
            'amount' => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'publish billing') || (string)$r->status_bill_lay === '13')->sum(fn($r) => (float)($r->total_layanan ?? 0)),
        ];

        $statWaiting = [
            'count'  => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'waiting') || (string)$r->status_bill_lay === '14')->count(),
            'amount' => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'waiting') || (string)$r->status_bill_lay === '14')->sum(fn($r) => (float)($r->total_layanan ?? 0)),
        ];

        $statPaid = [
            'count'  => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'paid') || (string)$r->status_bill_lay === '15')->count(),
            'amount' => $allBilling->filter(fn($r) => str_contains(strtolower($r->desc_bill_lay ?? ''), 'paid') || (string)$r->status_bill_lay === '15')->sum(fn($r) => (float)($r->total_layanan ?? 0)),
        ];

        $query->orderBy('kode_billing_layanan', 'desc');

        $rows = $query->paginate($perPage)->withQueryString();

        // Lengkapi kolom tambahan (payment_respond_post, notif_wa, notif_mail, denda) dari trx_billing_layanan jika tersedia
        $kodeBillings = collect($rows->items())->pluck('kode_billing_layanan')->filter()->values()->toArray();
        if (!empty($kodeBillings)) {
            try {
                $trxExtra = DB::table('trx_billing_layanan')
                    ->whereIn('kode_billing_layanan', $kodeBillings)
                    ->get()
                    ->keyBy('kode_billing_layanan');

                foreach ($rows as $row) {
                    $trx = $trxExtra->get($row->kode_billing_layanan);
                    if ($trx) {
                        $row->payment_respond_post = $row->payment_respond_post ?? ($trx->payment_respond_post ?? null);
                        $row->notif_wa = $row->notif_wa ?? ($trx->notif_wa ?? '0');
                        $row->notif_mail = $row->notif_mail ?? ($trx->notif_mail ?? '0');
                        $row->denda = $row->denda ?? ($trx->denda ?? '0');
                        $row->amount_paid = $row->amount_paid ?? ($trx->amount_paid ?? '0');
                    }
                }
            } catch (\Throwable $e) {
                // Abaikan jika kolom opsional tidak ada
            }
        }

        // Dropdowns data
        $layananList     = DB::table('m_bandwith_kategori')->pluck('nama_kategori_bandwith')->filter()->unique();
        $statusBayarList = DB::table('m_status_bill_lay')->get();
        $metodeBayarList = DB::table('m_payment_type')
            ->where(function ($q) {
                $q->where('hide', '0')->orWhereNull('hide');
            })
            ->where('payment_type', '!=', '1')
            ->whereRaw("LOWER(COALESCE(desc_payment_type, '')) NOT LIKE '%midtrans%'")
            ->get();
        $bankList        = DB::table('m_bank')->get();
        $wilayahList     = DB::table('view_billing_layanan')->whereNotNull('nama_kota_pasang')->distinct()->orderBy('nama_kota_pasang')->pluck('nama_kota_pasang');
        $bulanList       = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $currentYear = (int) date('Y');
        $tahunList = collect(range(2023, max(2026, $currentYear + 1)))->map(fn($y) => (string)$y)->all();

        return view('billing.layanan', compact(
            'rows',
            'statAutoPublish',
            'statPublish',
            'statWaiting',
            'statPaid',
            'layananList',
            'statusBayarList',
            'metodeBayarList',
            'bankList',
            'wilayahList',
            'bulanList',
            'tahunList'
        ));
    }

    /**
     * JSON Kandidat Pelanggan untuk Modal Generate Invoice
     */
    public function getGenerateCandidatesJson(Request $request)
    {
        $this->authorizeFinance();

        $bulan = str_pad((string)$request->query('bulan', date('m')), 2, '0', STR_PAD_LEFT);
        $tahun = (string)$request->query('tahun', date('Y'));
        $search = trim((string)$request->query('search', ''));
        $layanan = trim((string)$request->query('layanan', ''));

        $bulanInt = (int)$bulan;
        $tahunInt = (int)$tahun;
        $prevMonthInt = ($bulanInt === 1) ? 12 : ($bulanInt - 1);
        $prevYearInt = ($bulanInt === 1) ? ($tahunInt - 1) : $tahunInt;

        $namaBulanShort = Carbon::createFromDate($tahunInt, $bulanInt, 1)->format('M');
        $periodeStr = "{$namaBulanShort} {$tahun}";

        $query = DB::table('trx_batchjob_register as reg')
            ->leftJoin('m_bandwith as b', 'reg.kode_bandwith', '=', 'b.kode_bandwith')
            ->leftJoin('m_bandwith_kategori as bk', 'b.kode_kategori_bandwith', '=', 'bk.kode_kategori_bandwith')
            ->leftJoin('m_pelanggan as mp', 'reg.nik_penduduk', '=', 'mp.nik_penduduk')
            ->whereIn('reg.status_reg', ['20', '20.0', '20.1', '21', '21.1', '22', '23'])
            ->where(function ($q) {
                $q->where('reg.hide', '0')->orWhereNull('reg.hide')->orWhere('reg.hide', '');
            })
            ->whereNotNull('reg.nomor_internet')
            ->where('reg.nomor_internet', '!=', '');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reg.nama_pelanggan', 'like', "%{$search}%")
                  ->orWhere('reg.nomor_internet', 'like', "%{$search}%")
                  ->orWhere('mp.nomor_hp', 'like', "%{$search}%");
            });
        }

        if ($layanan !== '' && $layanan !== 'ALL' && $layanan !== 'Semua Layanan') {
            $query->where('bk.nama_kategori_bandwith', 'like', "%{$layanan}%");
        }

        $pelanggans = $query->select([
            'reg.nomor_internet',
            'reg.nama_pelanggan',
            'mp.nama_penduduk',
            'bk.kode_kategori_bandwith',
            'bk.nama_kategori_bandwith',
            'b.nominal_bandwith',
            'b.harga_bandwith',
            'reg.potongan',
            'reg.status_reg',
            'reg.last_month_billing',
            'reg.last_year_billing',
        ])->orderBy('reg.nama_pelanggan', 'asc')->limit(250)->get()->unique('nomor_internet');

        $pelanggans = $pelanggans->filter(function ($p) {
            $kodeKat = strtoupper(trim($p->kode_kategori_bandwith ?? ''));
            $namaKat = strtoupper(trim($p->nama_kategori_bandwith ?? ''));
            return !($kodeKat === 'BF' || str_contains($namaKat, 'BROADBAND FREE'));
        })->values();

        $noInternets = $pelanggans->pluck('nomor_internet')->filter()->values();
        $existingInvoices = $noInternets->isNotEmpty()
            ? DB::table('trx_billing_layanan')
                ->whereIn('bulan_tagihan', array_unique([$bulan, (string)$bulanInt]))
                ->where('tahun_tagihan', $tahun)
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->whereIn('nomor_internet', $noInternets)
                ->pluck('status_bill_lay', 'nomor_internet')
            : collect();

        $priorInvoices = $noInternets->isNotEmpty()
            ? DB::table('trx_billing_layanan')
                ->whereIn('nomor_internet', $noInternets)
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->pluck('nomor_internet')
                ->flip()
            : collect();

        $expectedPrevStr = Carbon::createFromDate($prevYearInt, $prevMonthInt, 1)->format('M Y');

        $data = $pelanggans->map(function ($p) use ($existingInvoices, $priorInvoices, $periodeStr, $prevMonthInt, $prevYearInt, $expectedPrevStr) {
            $hasInv = $existingInvoices->has($p->nomor_internet);
            $harga = (float)($p->harga_bandwith ?? 0);
            $pot = (float)($p->potongan ?? 0);
            $pendingNominal = max(0, $harga - $pot);

            $custLastMonth = (int)($p->last_month_billing ?? 0);
            $custLastYear = (int)($p->last_year_billing ?? 0);

            $isFirstBilling = false;
            if ($custLastYear <= 1970 || $custLastMonth <= 0) {
                if (!$priorInvoices->has($p->nomor_internet)) {
                    $isFirstBilling = true;
                    $custLastMonth = $prevMonthInt;
                    $custLastYear = $prevYearInt;
                }
            }

            $lastBillingDisplay = '-';
            if ($isFirstBilling) {
                $lastBillingDisplay = 'Pelanggan Baru';
            } elseif ($custLastMonth > 0 && $custLastYear > 1970) {
                try {
                    $lastBillingDisplay = Carbon::createFromDate($custLastYear, $custLastMonth, 1)->format('M Y');
                } catch (\Throwable $e) {
                    $lastBillingDisplay = "{$custLastMonth}/{$custLastYear}";
                }
            }

            $isSequentialValid = ($custLastMonth === $prevMonthInt && $custLastYear === $prevYearInt);

            return [
                'nomor_internet'        => $p->nomor_internet,
                'nama_pelanggan'        => $p->nama_pelanggan ?: ($p->nama_penduduk ?? 'Pelanggan'),
                'layanan'               => $p->nama_kategori_bandwith ?? '-',
                'bandwidth'             => $p->nominal_bandwith ? ($p->nominal_bandwith . ' Mbps') : '-',
                'periode'               => $periodeStr,
                'last_billing'          => $lastBillingDisplay,
                'expected_prev_billing' => $expectedPrevStr,
                'is_sequential_valid'   => $isSequentialValid,
                'can_generate'          => !$hasInv && $isSequentialValid,
                'pending_nominal'       => $pendingNominal,
                'pending_formatted'     => 'Rp ' . number_format($pendingNominal, 0, ',', '.'),
                'is_generated'          => $hasInv,
                'status_bill_lay'       => $existingInvoices[$p->nomor_internet] ?? null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'total'   => $data->count(),
            'data'    => $data,
        ]);
    }

    /**
     * Generate Invoice Layanan (Single & Massal)
     */
    public function generateLayanan(Request $request)
    {
        $this->authorizeFinance();

        $request->validate([
            'bulan' => 'required',
            'tahun' => 'required',
        ]);

        $bulan = str_pad((string)$request->input('bulan'), 2, '0', STR_PAD_LEFT);
        $tahun = (string)$request->input('tahun');
        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'FINANCE', 0, 20);
        $jenisGenerate = $request->input('jenis_generate', 'single');
        $nomorInternet = trim((string)$request->input('nomor_internet', ''));
        $autoPublish = $request->input('auto_publish', 'yes');
        $ignoreSequential = $request->boolean('ignore_sequential');
        $layananFilter = trim((string)$request->input('layanan', ''));

        $bulanInt = (int)$bulan;
        $tahunInt = (int)$tahun;
        $prevMonthInt = ($bulanInt === 1) ? 12 : ($bulanInt - 1);
        $prevYearInt = ($bulanInt === 1) ? ($tahunInt - 1) : $tahunInt;
        $namaBulanShort = Carbon::createFromDate($tahunInt, $bulanInt, 1)->format('M');
        $periodeTagihan = "{$namaBulanShort} {$tahun}";
        $now = now();
        $expiry = Carbon::createFromDate($tahunInt, $bulanInt, 1)->endOfMonth()->setTime(23, 59, 0);
        $statusBill = ($autoPublish === 'yes') ? '13' : '12';

        $createForCustomer = function ($p) use ($bulan, $tahun, $periodeTagihan, $statusBill, $autoPublish, $now, $expiry, $uName) {
            $kodeBilling = "INV/{$p->nomor_internet}/{$bulan}/{$tahun}";
            $exists = DB::table('trx_billing_layanan')
                ->where('kode_billing_layanan', $kodeBilling)
                ->where(function ($q) {
                    $q->where('hide', '0')->orWhereNull('hide');
                })
                ->exists();
            if ($exists) {
                return ['created' => false, 'kode' => $kodeBilling];
            }

            $hargaBandwith = (float)($p->harga_bandwith ?? 0);
            $potongan = (float)($p->potongan ?? 0);
            $totalLayanan = max(0, $hargaBandwith - $potongan);
            $invoiceFile = Str::slug(($p->nama_kategori_bandwith ?: 'INV') . '-PERIODE-' . strtoupper($nama = str_replace(' ', '-', $periodeTagihan))) . '-' . rand(1000, 9999) . '.pdf';

            DB::table('trx_billing_layanan')->insert([
                'kode_billing_layanan' => $kodeBilling,
                'nomor_internet'       => $p->nomor_internet,
                'kode_bandwith'        => $p->kode_bandwith ?? null,
                'nominal_bandwith'     => $p->nominal_bandwith ?? '0',
                'bulan_tagihan'        => $bulan,
                'tahun_tagihan'        => $tahun,
                'periode_tagihan'      => $periodeTagihan,
                'potongan'             => (string)$potongan,
                'desc_potongan'        => $p->potongan_note ?? '-',
                'ppn'                  => $p->ppn_nom ?? '0.11',
                'tax'                  => $p->ppn ?? '2',
                'voucher'              => '-',
                'total_layanan'        => (string)$totalLayanan,
                'notif_mail'           => '0',
                'notif_wa'             => '0',
                'status_bill_lay'      => $statusBill,
                'denda'                => '0',
                'invoice_file'         => $invoiceFile,
                'payment_type'         => '2',
                'no_rekening'          => null,
                'payment_publish'      => ($autoPublish === 'yes') ? $now : null,
                'expiry'               => $expiry,
                'date_create'          => $now,
                'user_create'          => $uName,
                'date_update'          => $now,
                'user_update'          => $uName,
                'hide'                 => '0',
            ]);

            try {
                if (Schema::hasTable('trx_billing_layanan_detail')) {
                    DB::table('trx_billing_layanan_detail')->insertOrIgnore([
                        'kode_billing_lay_detail' => "D-{$p->nomor_internet}-{$bulan}/{$tahun}-T11",
                        'kode_billing_layanan'    => $kodeBilling,
                        'kode_item'               => 'T11',
                        'komponen'                => 'LAYANAN ' . ($p->nama_kategori_bandwith ?? 'INTERNET') . ' ' . ($p->nominal_bandwith ?? '') . ' Mbps',
                        'qty'                     => 1,
                        'biaya'                   => (string)$hargaBandwith,
                        'date_create'             => $now,
                        'user_create'             => $uName,
                        'hide'                    => '0',
                    ]);
                }
            } catch (\Throwable $e) {}

            try {
                if (Schema::hasTable('trx_billing_layanan_log')) {
                    DB::table('trx_billing_layanan_log')->insert([
                        'kode_billing_lay_log' => "LOG-{$p->nomor_internet}-{$bulan}/{$tahun}-" . time(),
                        'kode_billing_layanan' => $kodeBilling,
                        'status_bill_lay'      => $statusBill,
                        'note_billing_lay'     => "Invoice Generated by {$uName}",
                        'date_create'          => $now,
                        'user_create'          => $uName,
                        'hide'                 => '0',
                    ]);
                }
            } catch (\Throwable $e) {}

            try {
                DB::table('trx_batchjob_register')
                    ->where('nomor_internet', $p->nomor_internet)
                    ->update([
                        'last_month_billing' => $bulan,
                        'last_year_billing'  => $tahun,
                    ]);
            } catch (\Throwable $e) {}

            return ['created' => true, 'kode' => $kodeBilling];
        };

        if ($jenisGenerate === 'single' && $nomorInternet !== '') {
            $p = DB::table('trx_batchjob_register as reg')
                ->leftJoin('m_bandwith as b', 'reg.kode_bandwith', '=', 'b.kode_bandwith')
                ->leftJoin('m_bandwith_kategori as bk', 'b.kode_kategori_bandwith', '=', 'bk.kode_kategori_bandwith')
                ->where('reg.nomor_internet', $nomorInternet)
                ->select('reg.*', 'b.nominal_bandwith', 'b.harga_bandwith', 'bk.kode_kategori_bandwith', 'bk.nama_kategori_bandwith')
                ->first();

            if (!$p) {
                return back()->with('error', "Pelanggan dengan nomor internet {$nomorInternet} tidak ditemukan.");
            }

            $custLastMonth = (int)($p->last_month_billing ?? 0);
            $custLastYear = (int)($p->last_year_billing ?? 0);
            if ($custLastYear <= 1970 || $custLastMonth <= 0) {
                $hasPrior = DB::table('trx_billing_layanan')
                    ->where('nomor_internet', $p->nomor_internet)
                    ->where(function ($q) { $q->where('hide', '0')->orWhereNull('hide'); })
                    ->exists();
                if (!$hasPrior) {
                    $custLastMonth = $prevMonthInt;
                    $custLastYear = $prevYearInt;
                }
            }

            if (!$ignoreSequential && ($custLastMonth !== $prevMonthInt || $custLastYear !== $prevYearInt)) {
                $expectedName = Carbon::createFromDate($prevYearInt, $prevMonthInt, 1)->format('M Y');
                return back()->with('error', "Invoice periode {$periodeTagihan} belum dapat dibuat karena periode sebelumnya ({$expectedName}) belum di-generate. Centang 'Abaikan Urutan Bulan' bila perlu.");
            }

            $res = $createForCustomer($p);
            if (!$res['created']) {
                return back()->with('error', "Invoice {$res['kode']} sudah pernah diterbitkan sebelumnya.");
            }

            return redirect()->route('billing.layanan', ['bulan' => $bulan, 'tahun' => $tahun])
                ->with('success', "Invoice {$res['kode']} berhasil diterbitkan.");
        }

        // Mass generate
        $massQuery = DB::table('trx_batchjob_register as reg')
            ->leftJoin('m_bandwith as b', 'reg.kode_bandwith', '=', 'b.kode_bandwith')
            ->leftJoin('m_bandwith_kategori as bk', 'b.kode_kategori_bandwith', '=', 'bk.kode_kategori_bandwith')
            ->whereIn('reg.status_reg', ['20', '20.0', '20.1', '23'])
            ->where(function ($q) { $q->where('reg.hide', '0')->orWhereNull('reg.hide')->orWhere('reg.hide', ''); })
            ->whereNotNull('reg.nomor_internet')
            ->where('reg.nomor_internet', '!=', '');

        if ($layananFilter !== '' && $layananFilter !== 'ALL' && $layananFilter !== 'Semua Layanan') {
            $massQuery->where('bk.nama_kategori_bandwith', 'like', "%{$layananFilter}%");
        }

        $candidates = $massQuery->select('reg.*', 'b.nominal_bandwith', 'b.harga_bandwith', 'bk.kode_kategori_bandwith', 'bk.nama_kategori_bandwith')
            ->get()
            ->unique('nomor_internet');

        $createdCount = 0;
        $skippedCount = 0;
        foreach ($candidates as $p) {
            $kodeKat = strtoupper(trim($p->kode_kategori_bandwith ?? ''));
            $namaKat = strtoupper(trim($p->nama_kategori_bandwith ?? ''));
            if ($kodeKat === 'BF' || str_contains($namaKat, 'BROADBAND FREE')) {
                continue;
            }
            $res = $createForCustomer($p);
            if ($res['created']) {
                $createdCount++;
            } else {
                $skippedCount++;
            }
        }

        return redirect()->route('billing.layanan', ['bulan' => $bulan, 'tahun' => $tahun])
            ->with('success', "Generate massal selesai: {$createdCount} invoice baru diterbitkan, {$skippedCount} dilewati (sudah ada).");
    }

    /**
     * JSON Detail Breakdown Invoice Layanan
     */
    public function detailLayanan(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $decodedKode = $request->input('kode_billing') ?: ($request->input('kode') ?: urldecode((string)$kode_billing));

        $invoice = DB::table('view_billing_layanan')
            ->where('kode_billing_layanan', $decodedKode)
            ->first();

        if (!$invoice) {
            return response()->json(['error' => 'Invoice tidak ditemukan.'], 404);
        }

        try {
            $trx = DB::table('trx_billing_layanan')->where('kode_billing_layanan', $decodedKode)->first();
            if ($trx) {
                $invoice->payment_respond_post = $invoice->payment_respond_post ?? ($trx->payment_respond_post ?? null);
                $invoice->denda = $invoice->denda ?? ($trx->denda ?? '0');
                $invoice->amount_paid = $invoice->amount_paid ?? ($trx->amount_paid ?? '0');
                $invoice->note_adjusment = $invoice->note_adjusment ?? ($trx->note_adjusment ?? null);
            }
        } catch (\Throwable $e) {}

        $items = collect();
        try {
            if (Schema::hasTable('trx_billing_layanan_detail')) {
                $items = DB::table('trx_billing_layanan_detail')
                    ->where('kode_billing_layanan', $decodedKode)
                    ->get();
            }
        } catch (\Throwable $e) {}

        $logs = collect();
        try {
            if (Schema::hasTable('trx_billing_layanan_log')) {
                $logs = DB::table('trx_billing_layanan_log')
                    ->where('kode_billing_layanan', $decodedKode)
                    ->orderBy('date_create', 'desc')
                    ->limit(10)
                    ->get();
            }
        } catch (\Throwable $e) {}

        return response()->json([
            'invoice' => $invoice,
            'items'   => $items,
            'logs'    => $logs,
        ]);
    }

    /**
     * Export Excel (.xlsx) Data Billing Layanan sesuai filter aktif
     */
    public function exportLayanan(Request $request)
    {
        $this->authorizeFinance();

        try {
            $invoices = $this->buildLayananFilterQuery($request)
                ->orderBy('kode_billing_layanan', 'desc')
                ->get();

            $u = session('user', []);
            $userAuth = $u['username'] ?? ($u['nama_karyawan'] ?? 'FINANCE');
            $appliedFilters = [
                'bulan'   => $request->bulan ?? null,
                'tahun'   => $request->tahun ?? null,
                'layanan' => $request->layanan ?? null,
                'search'  => $request->search ?? null,
            ];

            $exporter = new BillingLayananXlsxExporter();
            $tmpFile = $exporter->generate($invoices, $userAuth, $appliedFilters);
            $filename = 'Laporan_Billing_Layanan_' . date('Ymd_His') . '.xlsx';

            return response()->download($tmpFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal mengekspor data billing: ' . $e->getMessage());
        }
    }

    /**
     * Publish Invoice Layanan
     */
    public function publishLayanan(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');
        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);
        $now = now();
        $expiry = $now->copy()->endOfMonth()->setTime(23, 59, 0);

        DB::table('trx_billing_layanan')
            ->where('kode_billing_layanan', $kode_billing)
            ->update([
                'status_bill_lay' => '13', // Publish Billing
                'payment_publish' => $now,
                'expiry'          => $expiry,
                'date_update'     => $now,
                'user_update'     => $uName,
            ]);

        return back()->with('success', "Invoice {$kode_billing} berhasil di-publish.");
    }

    /**
     * Renew Payment Link (Khusus Midtrans)
     */
    public function renewLinkLayanan(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');
        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);
        $now = now();
        $expiry = $now->copy()->addDays(3)->setTime(23, 59, 0);

        DB::table('trx_billing_layanan')
            ->where('kode_billing_layanan', $kode_billing)
            ->update([
                'status_bill_lay' => '13', // Publish Billing / Active
                'payment_publish' => $now,
                'expiry'          => $expiry,
                'date_update'     => $now,
                'user_update'     => $uName,
            ]);

        return back()->with('success', "Link payment invoice {$kode_billing} berhasil diperbarui (Renew Link).");
    }

    /**
     * Accept Pembayaran (Manual Transfer & Cash To Collector)
     */
    public function acceptLayanan(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');
        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);
        $now = now();

        $request->validate([
            'bukti_transfer' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $bill = DB::table('trx_billing_layanan')->where('kode_billing_layanan', $kode_billing)->first();
        if (!$bill) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Data invoice tidak ditemukan.'], 404);
            }
            return back()->with('error', 'Data invoice tidak ditemukan.');
        }

        $buktiPath = null;
        if ($request->hasFile('bukti_transfer')) {
            $buktiPath = $request->file('bukti_transfer')->store('bukti_transfer', 'public');
        }

        $nominalBayar = $request->filled('nominal_bayar')
            ? preg_replace('/[^0-9]/', '', (string)$request->input('nominal_bayar'))
            : $bill->total_layanan;

        $updateData = [
            'status_bill_lay' => '15', // Paid
            'payment_type'    => '2',  // Manual Transfer
            'payment_paid'    => $now,
            'amount_paid'     => $nominalBayar !== '' ? $nominalBayar : $bill->total_layanan,
            'date_update'     => $now,
            'user_update'     => $uName,
        ];

        if ($request->filled('no_rekening')) {
            $updateData['no_rekening'] = $request->input('no_rekening');
        }

        if ($buktiPath) {
            foreach (['bukti_transfer', 'bukti_bayar', 'payment_proof'] as $proofCol) {
                try {
                    if (Schema::hasColumn('trx_billing_layanan', $proofCol)) {
                        $updateData[$proofCol] = 'storage/' . $buktiPath;
                        break;
                    }
                } catch (\Throwable $e) {}
            }
        }

        DB::table('trx_billing_layanan')
            ->where('kode_billing_layanan', $kode_billing)
            ->update($updateData);

        try {
            if ($buktiPath && Schema::hasTable('payment_confirmations')) {
                DB::table('payment_confirmations')->insert([
                    'kode_billing_layanan' => $kode_billing,
                    'proof_file'           => 'storage/' . $buktiPath,
                    'notes'                => $request->input('catatan'),
                    'status'               => 'approved',
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('trx_billing_layanan_log')) {
                $noteParts = array_filter([
                    'Pembayaran Manual Transfer diverifikasi oleh ' . $uName,
                    $request->filled('no_kwitansi') ? 'Ref: ' . $request->input('no_kwitansi') : null,
                    $request->filled('catatan') ? $request->input('catatan') : null,
                    $buktiPath ? 'Bukti: storage/' . $buktiPath : null,
                ]);
                DB::table('trx_billing_layanan_log')->insert([
                    'kode_billing_lay_log' => 'LOG-' . ($bill->nomor_internet ?? 'INV') . '-' . time(),
                    'kode_billing_layanan' => $kode_billing,
                    'status_bill_lay'      => '15',
                    'note_billing_lay'     => substr(implode(' | ', $noteParts), 0, 250),
                    'date_create'          => $now,
                    'user_create'          => $uName,
                    'hide'                 => '0',
                ]);
            }
        } catch (\Throwable $e) {}

        $msg = "Pembayaran invoice {$kode_billing} berhasil diverifikasi (Status: Paid).";
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'kode_billing' => $kode_billing]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Rollback Pembayaran (Kembalikan dari Paid ke Publish Billing)
     */
    public function rollbackLayanan(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');
        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);

        DB::table('trx_billing_layanan')
            ->where('kode_billing_layanan', $kode_billing)
            ->update([
                'status_bill_lay' => '13', // Revert to Publish Billing
                'payment_paid'    => null,
                'amount_paid'     => null,
                'date_update'     => now(),
                'user_update'     => $uName,
            ]);

        try {
            if (Schema::hasTable('trx_billing_layanan_log')) {
                $alasan = trim((string)$request->input('alasan', ''));
                DB::table('trx_billing_layanan_log')->insert([
                    'kode_billing_lay_log' => 'LOG-RB-' . time(),
                    'kode_billing_layanan' => $kode_billing,
                    'status_bill_lay'      => '13',
                    'note_billing_lay'     => substr('Rollback pembayaran oleh ' . $uName . ($alasan !== '' ? ' (' . $alasan . ')' : ''), 0, 250),
                    'date_create'          => now(),
                    'user_create'          => $uName,
                    'hide'                 => '0',
                ]);
            }
        } catch (\Throwable $e) {}

        $msg = "Invoice {$kode_billing} berhasil di-rollback ke status Publish Billing.";
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => $msg, 'kode_billing' => $kode_billing]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Penyesuaian / Adjust Nilai Invoice Layanan
     */
    public function adjustLayanan(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');

        $validated = $request->validate([
            'total_layanan'  => 'required|string',
            'potongan'       => 'nullable|string',
            'desc_potongan'  => 'nullable|string|max:100',
            'note_adjusment' => 'nullable|string|max:150',
        ]);

        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);

        $parsedTotal = preg_replace('/[^0-9]/', '', $validated['total_layanan']);
        $parsedPotongan = !empty($validated['potongan']) ? preg_replace('/[^0-9]/', '', $validated['potongan']) : '0';

        $updateData = [
            'total_layanan'  => $parsedTotal,
            'potongan'       => $parsedPotongan,
            'desc_potongan'  => $request->input('desc_potongan', '-'),
            'note_adjusment' => $request->input('note_adjusment'),
            'date_update'    => now(),
            'user_update'    => $uName,
        ];

        // Jika status Paid, update amount_paid juga
        $bill = DB::table('trx_billing_layanan')->where('kode_billing_layanan', $kode_billing)->first();
        if ($bill && $bill->status_bill_lay == '15') {
            $updateData['amount_paid'] = $parsedTotal;
        }

        DB::table('trx_billing_layanan')
            ->where('kode_billing_layanan', $kode_billing)
            ->update($updateData);

        return back()->with('success', "Penyesuaian (Adjust) invoice {$kode_billing} berhasil disimpan.");
    }

    /**
     * Hapus Invoice Layanan
     */
    public function destroyLayanan(Request $request, $kode_billing = null)
    {
        $this->authorizeFinance();
        $kode_billing = $kode_billing ?: $request->input('kode_billing');
        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);

        DB::table('trx_billing_layanan')
            ->where('kode_billing_layanan', $kode_billing)
            ->update([
                'hide'        => '1',
                'date_update' => now(),
                'user_update' => $uName,
            ]);

        return back()->with('success', "Invoice {$kode_billing} berhasil dihapus.");
    }

    /**
     * Update Payment Type Modal Handler
     */
    public function updatePaymentType(Request $request)
    {
        $this->authorizeFinance();

        $validated = $request->validate([
            'billing_type' => 'required|in:layanan,registrasi',
            'kode_billing' => 'required|string',
            'payment_type' => 'required|string',
            'no_rekening'  => 'nullable|string',
        ]);

        $table  = ($validated['billing_type'] === 'registrasi') ? 'trx_billing_registrasi' : 'trx_billing_layanan';
        $keyCol = ($validated['billing_type'] === 'registrasi') ? 'kode_billing_registrasi' : 'kode_billing_layanan';

        $uName = substr(session('user.username') ?? session('user.nama_karyawan') ?? 'ADMIN', 0, 20);

        $updateData = [
            'payment_type' => $validated['payment_type'],
            'date_update'  => now()->format('Y-m-d H:i:s'),
            'user_update'  => $uName,
        ];

        if ($request->has('no_rekening')) {
            $updateData['no_rekening'] = $validated['no_rekening'];
        }

        $affected = DB::table($table)
            ->where($keyCol, $validated['kode_billing'])
            ->update($updateData);

        if ($affected === 0) {
            $exists = DB::table($table)->where($keyCol, $validated['kode_billing'])->exists();
            if (!$exists) {
                if ($request->wantsJson()) {
                    return response()->json(['success' => false, 'message' => 'Kode billing ' . $validated['kode_billing'] . ' tidak ditemukan.'], 442);
                }
                return back()->with('error', 'Kode billing ' . $validated['kode_billing'] . ' tidak ditemukan.');
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Payment Method berhasil diperbarui.'
            ]);
        }

        return back()->with('success', 'Payment Method berhasil diperbarui.');
    }

    /**
     * Download / Stream PDF Invoice Layanan
     */
    public function downloadPdf($kode_billing)
    {
        $this->authorizeFinance();

        $billing = DB::table('view_billing_layanan')
            ->where('kode_billing_layanan', $kode_billing)
            ->first();

        if (!$billing) {
            // fallback jika kode_billing berupa nomor_internet atau di trx_billing_layanan
            $billing = DB::table('trx_billing_layanan as bl')
                ->leftJoin('view_batchjob as vb', 'bl.nomor_internet', '=', 'vb.nomor_internet')
                ->leftJoin('m_status_bill_lay as sbl', 'bl.status_bill_lay', '=', 'sbl.status_bill_lay')
                ->leftJoin('m_payment_type as pt', 'bl.payment_type', '=', 'pt.payment_type')
                ->leftJoin('m_bank as mb', 'mb.no_rekening', '=', 'bl.no_rekening')
                ->where('bl.kode_billing_layanan', $kode_billing)
                ->orWhere('bl.nomor_internet', $kode_billing)
                ->first();
        }

        if (!$billing) {
            abort(404, 'Data Invoice Layanan tidak ditemukan.');
        }

        // Lengkapi data tambahan (site_lokasi, denda, nama_bank, no_rekening) secara aman
        try {
            $trx = DB::table('trx_billing_layanan')
                ->where('kode_billing_layanan', $billing->kode_billing_layanan)
                ->first();
            if ($trx) {
                $billing->denda = $billing->denda ?? ($trx->denda ?? 0);
                $billing->no_rekening = $billing->no_rekening ?? ($trx->no_rekening ?? null);
                $billing->payment_publish = $billing->payment_publish ?? ($trx->payment_publish ?? null);
                $billing->expiry = $billing->expiry ?? ($trx->expiry ?? null);
            }
            if (!empty($billing->no_rekening) && strtoupper((string)$billing->no_rekening) !== 'CASH' && empty($billing->nama_bank)) {
                $bankName = DB::table('m_bank')->where('no_rekening', $billing->no_rekening)->value('nama_bank');
                if ($bankName) {
                    $billing->nama_bank = $bankName;
                }
            }
            if (empty($billing->site_lokasi) && !empty($billing->nomor_internet)) {
                $regExtra = DB::table('trx_batchjob_register')
                    ->where('nomor_internet', $billing->nomor_internet)
                    ->select('site_lokasi', 'note_request')
                    ->first();
                if ($regExtra) {
                    $billing->site_lokasi = $regExtra->site_lokasi ?? null;
                    $billing->note_request = $billing->note_request ?? ($regExtra->note_request ?? null);
                }
            }
        } catch (\Throwable $e) {}

        $totalLayanan = (float)($billing->total_layanan ?? 0);
        $terbilangText = $this->terbilang($totalLayanan);

        // PIC Keuangan selalu IDA MAYASARI
        $financeName = 'IDA MAYASARI';

        // Payment URL
        $isManualOrCash = ($billing->payment_type == '2' || $billing->payment_type == '3' || str_contains(strtolower($billing->desc_payment_type ?? ''), 'manual') || str_contains(strtolower($billing->desc_payment_type ?? ''), 'collector') || str_contains(strtolower($billing->desc_payment_type ?? ''), 'cash'));
        
        if ($isManualOrCash || empty($billing->payment_post)) {
            $paymentUrl = route('payment.info', ['kode_billing' => $billing->kode_billing_layanan]);
        } else {
            $paymentUrl = $billing->payment_post;
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice-layanan', compact(
            'billing',
            'terbilangText',
            'financeName',
            'paymentUrl'
        ));

        $pdf->setPaper('a4', 'portrait');

        $slugFile = !empty($billing->invoice_file) ? $billing->invoice_file : ('Invoice_' . str_replace('/', '_', $billing->kode_billing_layanan) . '.pdf');

        return $pdf->stream($slugFile);
    }

    /**
     * JSON Pencarian Invoice untuk Modal Print Invoices (Cetak Massal)
     */
    public function searchBatchInvoiceJson(Request $request)
    {
        $this->authorizeFinance();

        $bulan = $request->query('bulan', '');
        $tahun = $request->query('tahun', '');
        $search = trim((string)$request->query('search', ''));
        $statusBayar = $request->query('status_bayar', '');

        $query = DB::table('view_billing_layanan')
            ->where(function ($q) {
                $q->where('hide', '0')->orWhereNull('hide');
            })
            ->where('status_bill_lay', '!=', '15');

        if ($bulan !== '' && $bulan !== null) {
            $bulanPad = str_pad((string)$bulan, 2, '0', STR_PAD_LEFT);
            $query->where('bulan_tagihan', $bulanPad);
        }
        if ($tahun !== '' && $tahun !== null) {
            $query->where('tahun_tagihan', (string)$tahun);
        }
        if ($statusBayar !== '' && $statusBayar !== null) {
            $query->where('status_bill_lay', $statusBayar);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_pelanggan', 'like', "%{$search}%")
                  ->orWhere('nomor_internet', 'like', "%{$search}%")
                  ->orWhere('kode_billing_layanan', 'like', "%{$search}%");
            });
        }

        $invoices = $query->select([
            'kode_billing_layanan',
            'nomor_internet',
            'nama_pelanggan',
            'nama_penduduk',
            'nama_kategori_bandwith',
            'nominal_bandwith',
            'total_layanan',
            'bulan_tagihan',
            'tahun_tagihan',
            'periode_tagihan',
            'status_bill_lay',
            'desc_bill_lay',
        ])->orderBy('nama_pelanggan', 'asc')->limit(250)->get();

        $data = $invoices->map(function ($inv) {
            $statusKey = (string)($inv->status_bill_lay ?? '');
            $statusDesc = $inv->desc_bill_lay ?: ($statusKey === '13' ? 'Publish Billing' : ($statusKey === '14' ? 'Waiting Payment' : 'Draft'));

            return [
                'kode_billing_layanan' => $inv->kode_billing_layanan ?? '',
                'nomor_internet'       => $inv->nomor_internet ?? '-',
                'nama_pelanggan'       => strtoupper($inv->nama_pelanggan ?: ($inv->nama_penduduk ?: 'PELANGGAN')),
                'layanan'              => strtoupper($inv->nama_kategori_bandwith ?: 'LOCALLOOP') . ($inv->nominal_bandwith ? ' ' . $inv->nominal_bandwith . ' Mbps' : ''),
                'total_layanan'        => (float)($inv->total_layanan ?? 0),
                'periode_tagihan'      => $inv->periode_tagihan ?: (($inv->bulan_tagihan ?? '') . '/' . ($inv->tahun_tagihan ?? '')),
                'status_bill_lay'      => $statusKey,
                'status_desc'          => $statusDesc,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'total'   => $data->count(),
            'data'    => $data,
        ]);
    }

    /**
     * Cetak Massal PDF Invoice Layanan
     */
    public function batchDokumenInvoice(Request $request)
    {
        $this->authorizeFinance();

        $kodes = $request->input('kodes', $request->query('kodes'));
        if (is_string($kodes)) {
            $kodes = explode(',', $kodes);
        }
        $kodes = array_values(array_filter(array_map('trim', (array)$kodes)));

        $bulan = $request->input('bulan', $request->query('bulan'));
        $tahun = $request->input('tahun', $request->query('tahun'));
        $statusBayar = $request->input('status_bayar', $request->query('status_bayar'));

        $query = DB::table('view_billing_layanan')
            ->where(function ($q) {
                $q->where('hide', '0')->orWhereNull('hide');
            });

        if (!empty($kodes)) {
            $query->whereIn('kode_billing_layanan', $kodes);
        } else {
            $query->where('status_bill_lay', '!=', '15');
            if ($bulan !== '' && $bulan !== null) {
                $query->where('bulan_tagihan', str_pad((string)$bulan, 2, '0', STR_PAD_LEFT));
            }
            if ($tahun !== '' && $tahun !== null) {
                $query->where('tahun_tagihan', (string)$tahun);
            }
            if ($statusBayar !== '' && $statusBayar !== null) {
                $query->where('status_bill_lay', (string)$statusBayar);
            }
        }

        $rawInvoices = $query->orderBy('nama_pelanggan', 'asc')->limit(150)->get();

        if ($rawInvoices->isEmpty()) {
            return back()->with('error', 'Tidak ada data invoice yang ditemukan untuk dicetak.');
        }

        // Lengkapi data tambahan secara batch
        $allKodes = $rawInvoices->pluck('kode_billing_layanan')->filter()->all();
        $allNoInt = $rawInvoices->pluck('nomor_internet')->filter()->unique()->all();

        $trxMap = collect();
        $regMap = collect();
        $bankMap = collect();
        try {
            if (!empty($allKodes)) {
                $trxMap = DB::table('trx_billing_layanan')->whereIn('kode_billing_layanan', $allKodes)->get()->keyBy('kode_billing_layanan');
            }
            if (!empty($allNoInt)) {
                $regMap = DB::table('trx_batchjob_register')->whereIn('nomor_internet', $allNoInt)->select('nomor_internet', 'site_lokasi', 'note_request')->get()->keyBy('nomor_internet');
            }
            $bankMap = DB::table('m_bank')->pluck('nama_bank', 'no_rekening');
        } catch (\Throwable $e) {}

        foreach ($rawInvoices as $billing) {
            $trx = $trxMap->get($billing->kode_billing_layanan);
            if ($trx) {
                $billing->denda = $billing->denda ?? ($trx->denda ?? 0);
                $billing->no_rekening = $billing->no_rekening ?? ($trx->no_rekening ?? null);
                $billing->payment_publish = $billing->payment_publish ?? ($trx->payment_publish ?? null);
                $billing->expiry = $billing->expiry ?? ($trx->expiry ?? null);
            }
            if (!empty($billing->no_rekening) && strtoupper((string)$billing->no_rekening) !== 'CASH' && empty($billing->nama_bank)) {
                $billing->nama_bank = $bankMap[$billing->no_rekening] ?? null;
            }
            $reg = $regMap->get($billing->nomor_internet);
            if ($reg && empty($billing->site_lokasi)) {
                $billing->site_lokasi = $reg->site_lokasi ?? null;
                $billing->note_request = $billing->note_request ?? ($reg->note_request ?? null);
            }
            $billing->terbilang_text = $this->terbilang((float)($billing->total_layanan ?? 0));
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.batch-invoice-layanan', [
            'invoices' => $rawInvoices,
        ]);
        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream('Batch_Invoices_' . date('Ymd_His') . '.pdf');
    }

    /**
     * Halaman / Pesan Instruksi Pembayaran (Manual Transfer / Cash to Collector)
     */
    public function paymentInfo(Request $request, $kode_billing = null)
    {
        $message = "Pembayaran anda kami rubah menjadi transfer ke rekening Bank Mandiri 1310055566642 a.n. CONNECTI JELAJAH PRIANGAN (dicek manual), lakukan konfirmasi pembayaran dengan cara kirim bukti transfer ke nomor wa 085220137627";

        return response($message, 200)
            ->header('Content-Type', 'text/html; charset=utf-8');
    }

    /**
     * Helper Konversi Angka ke Terbilang Bahasa Indonesia
     */
    private function terbilang($nilai)
    {
        $nilai = abs((float)$nilai);
        $huruf = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
        $temp = "";

        if ($nilai < 12) {
            $temp = " " . ($huruf[(int)$nilai] ?? '');
        } else if ($nilai < 20) {
            $temp = $this->terbilang($nilai - 10) . " Belas";
        } else if ($nilai < 100) {
            $temp = $this->terbilang(floor($nilai / 10)) . " Puluh " . $this->terbilang($nilai % 10);
        } else if ($nilai < 200) {
            $temp = " Seratus " . $this->terbilang($nilai - 100);
        } else if ($nilai < 1000) {
            $temp = $this->terbilang(floor($nilai / 100)) . " Ratus " . $this->terbilang($nilai % 100);
        } else if ($nilai < 2000) {
            $temp = " Seribu " . $this->terbilang($nilai - 1000);
        } else if ($nilai < 1000000) {
            $temp = $this->terbilang(floor($nilai / 1000)) . " Ribu " . $this->terbilang(fmod($nilai, 1000));
        } else if ($nilai < 1000000000) {
            $temp = $this->terbilang(floor($nilai / 1000000)) . " Juta " . $this->terbilang(fmod($nilai, 1000000));
        } else if ($nilai < 1000000000000) {
            $temp = $this->terbilang(floor($nilai / 1000000000)) . " Milyar " . $this->terbilang(fmod($nilai, 1000000000));
        } else if ($nilai < 1000000000000000) {
            $temp = $this->terbilang(floor($nilai / 1000000000000)) . " Triliun " . $this->terbilang(fmod($nilai, 1000000000000));
        }

        $cleaned = trim(preg_replace('/\s+/', ' ', str_replace('Rupiah', '', $temp)));
        if (empty($cleaned)) {
            $cleaned = "Nol";
        }
        return $cleaned . " Rupiah";
    }
}

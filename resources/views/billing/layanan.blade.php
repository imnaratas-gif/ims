@extends('layouts.app')

@section('content')
@php
    $hasAdvancedFilter = request()->filled('wilayah') || request()->filled('status_user') || request()->filled('bank');
    $currentPerPage = (int) request('per_page', 10);
@endphp

<div class="space-y-5">

    {{-- Top Navy Blue Header Banner (Sesuai Tema Sidebar FastConnect) --}}
    <div class="relative rounded-2xl p-4 sm:p-5 shadow-md border border-blue-500/20"
         style="background: linear-gradient(135deg, #1e3a5f 0%, #0f2647 50%, #162d4a 100%); box-shadow: 0 4px 24px rgba(59,130,246,0.16), inset 0 1px 0 rgba(255,255,255,0.07);">
        <div class="pointer-events-none absolute inset-0 overflow-hidden rounded-2xl">
            <div class="absolute -right-10 -bottom-10 w-48 h-48 rounded-full opacity-15"
                 style="background: radial-gradient(circle, #60a5fa, transparent 70%);"></div>
        </div>

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-1.5 mb-1.5">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold bg-white text-slate-800 shadow-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-600"></span>
                        Finance &amp; Billing
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-[#0b1b34]/85 text-blue-200 border border-blue-400/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-blue-400 animate-pulse"></span>
                        Recurring Invoicing
                    </span>
                </div>
                <h1 class="text-lg sm:text-xl font-bold text-white tracking-tight">Billing Layanan Bulanan</h1>
                <p class="text-xs text-blue-100/90 mt-0.5 max-w-2xl leading-relaxed">
                    Penerbitan tagihan berkala, pemantauan pembayaran pelanggan, serta verifikasi transfer masuk.
                </p>
            </div>

            {{-- Top Right Actions --}}
            <div class="flex flex-wrap items-center gap-2 relative z-20">
                <div class="relative" id="actionMenuWrapper">
                    <button type="button" onclick="toggleActionDropdown()"
                            class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white border border-white/20 text-xs font-semibold inline-flex items-center gap-2 backdrop-blur-xs transition cursor-pointer">
                        <i class="fa-solid fa-bars text-xs"></i>
                        <span>Menu Aksi</span>
                        <i class="fa-solid fa-chevron-down text-[10px] opacity-80"></i>
                    </button>

                    <div id="actionDropdownMenu" class="hidden absolute right-0 mt-2 w-56 rounded-xl bg-white border border-slate-200 shadow-xl py-1.5 z-50 divide-y divide-slate-100">
                        <div class="py-1">
                            <button type="button" onclick="closeActionDropdown(); openGenerateModal();"
                                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-blue-50 hover:text-blue-700 transition text-left cursor-pointer">
                                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-plus text-xs"></i>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-bold">Generate Invoice</span>
                                    <span class="text-[10px] text-slate-400">Terbitkan tagihan baru / massal</span>
                                </span>
                            </button>

                            <button type="button" onclick="closeActionDropdown(); openBatchPrintModal();"
                                    class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-cyan-50 hover:text-cyan-700 transition text-left cursor-pointer">
                                <span class="w-7 h-7 rounded-lg bg-cyan-100 text-cyan-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-print text-xs"></i>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-bold">Print Invoices</span>
                                    <span class="text-[10px] text-slate-400">Cetak massal invoice</span>
                                </span>
                            </button>
                        </div>
                        <div class="py-1">
                            <a href="{{ route('billing.layanan.export', request()->query()) }}"
                               onclick="closeActionDropdown();"
                               class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 transition">
                                <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-file-excel text-xs"></i>
                                </span>
                                <span class="flex flex-col">
                                    <span class="font-bold">Export Excel (.xlsx)</span>
                                    <span class="text-[10px] text-slate-400">Sesuai filter yang aktif</span>
                                </span>
                            </a>
                        </div>
                    </div>
                </div>

                <button type="button" onclick="openGenerateModal()"
                        class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white text-xs font-semibold inline-flex items-center gap-1.5 shadow-md shadow-blue-900/25 border border-blue-400/20 transition cursor-pointer">
                    <i class="fa-solid fa-plus text-xs"></i>
                    <span>Generate Invoice</span>
                </button>
            </div>
        </div>
    </div>

    {{-- 3 KPI Financial Metric Cards (Compact) --}}
    <div id="kpiCardsContainer" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        {{-- 1. Publish Billing --}}
        <a href="{{ route('billing.layanan', array_merge(request()->except('page', 'status_bayar'), ['status_bayar' => '13'])) }}"
           class="py-2 px-3.5 rounded-xl bg-blue-50/70 border border-blue-200 shadow-xs group hover:border-blue-400 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-blue-700 tracking-wide uppercase truncate">Publish Billing</div>
                <div class="text-sm font-extrabold text-slate-900 tracking-tight tabular-nums leading-tight mt-0.5">
                    Rp {{ number_format($statPublish['amount'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-blue-700/90 font-medium flex items-center gap-1.5 mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                    <span>{{ number_format($statPublish['count']) }} Invoice Terbit</span>
                </div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 border border-blue-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-paper-plane text-xs"></i>
            </span>
        </a>

        {{-- 2. Waiting Payment --}}
        <a href="{{ route('billing.layanan', array_merge(request()->except('page', 'status_bayar'), ['status_bayar' => '14'])) }}"
           class="py-2 px-3.5 rounded-xl bg-cyan-50/70 border border-cyan-200 shadow-xs group hover:border-cyan-400 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-cyan-700 tracking-wide uppercase truncate">Waiting Payment</div>
                <div class="text-sm font-extrabold text-slate-900 tracking-tight tabular-nums leading-tight mt-0.5">
                    Rp {{ number_format($statWaiting['amount'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-cyan-700/90 font-medium flex items-center gap-1.5 mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-500"></span>
                    <span>{{ number_format($statWaiting['count']) }} Invoice Menunggu</span>
                </div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-cyan-100 text-cyan-700 border border-cyan-200 flex items-center justify-center shrink-0">
                <i class="fa-regular fa-clock text-xs"></i>
            </span>
        </a>

        {{-- 3. Paid (Kas Masuk) --}}
        <a href="{{ route('billing.layanan', array_merge(request()->except('page', 'status_bayar'), ['status_bayar' => '15'])) }}"
           class="py-2 px-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 shadow-xs group hover:border-emerald-400 transition flex items-center justify-between gap-3">
            <div class="min-w-0">
                <div class="text-[10px] font-bold text-emerald-700 tracking-wide uppercase truncate">Paid (Kas Masuk)</div>
                <div class="text-sm font-extrabold text-slate-900 tracking-tight tabular-nums leading-tight mt-0.5">
                    Rp {{ number_format($statPaid['amount'], 0, ',', '.') }}
                </div>
                <div class="text-[10px] text-emerald-700/90 font-medium flex items-center gap-1.5 mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                    <span>{{ number_format($statPaid['count']) }} Invoice Terbayar</span>
                </div>
            </div>
            <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 border border-emerald-200 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-circle-check text-xs"></i>
            </span>
        </a>
    </div>

    {{-- Filter Bar Card --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 space-y-3">
        <form method="GET" action="{{ route('billing.layanan') }}" id="billingFilterForm" class="space-y-3">
            @if(request('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif

            {{-- Row 1: Primary Quick Filters --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                {{-- 1. Search --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Pencarian</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="Nama / No Layanan / Inv..."
                               class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg pl-8 pr-7 py-2 focus:bg-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 outline-none transition">
                        <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                        @if(request('search'))
                            <a href="{{ route('billing.layanan', request()->except('search', 'page')) }}" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- 2. Bulan --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Bulan</label>
                    <select name="bulan" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-2 focus:bg-white focus:border-blue-500 outline-none transition">
                        <option value="">Semua Bulan</option>
                        @foreach($bulanList as $k => $v)
                            <option value="{{ $k }}" {{ request('bulan') == $k ? 'selected' : '' }}>{{ $k }} - {{ $v }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 3. Tahun --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Tahun</label>
                    <select name="tahun" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-2 focus:bg-white focus:border-blue-500 outline-none transition">
                        <option value="">Semua Tahun</option>
                        @foreach($tahunList as $t)
                            <option value="{{ $t }}" {{ request('tahun') == $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 4. Layanan --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Kategori Layanan</label>
                    <select name="layanan" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-2 focus:bg-white focus:border-blue-500 outline-none transition">
                        <option value="">Semua Layanan</option>
                        @foreach($layananList as $l)
                            <option value="{{ $l }}" {{ request('layanan') == $l ? 'selected' : '' }}>{{ strtoupper($l) }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- 5. Status Bayar --}}
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Status Bayar</label>
                    <select name="status_bayar" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-2 focus:bg-white focus:border-blue-500 outline-none transition">
                        <option value="">Semua Status Bayar</option>
                        @foreach($statusBayarList as $sb)
                            <option value="{{ $sb->status_bill_lay }}" {{ request('status_bayar') == $sb->status_bill_lay ? 'selected' : '' }}>
                                {{ $sb->desc_bill_lay }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Row 2: Collapsible Advanced Filters --}}
            <div id="advancedFiltersBox" class="{{ $hasAdvancedFilter ? '' : 'hidden' }} pt-2.5 border-t border-slate-100">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Wilayah / Kota</label>
                        <select name="wilayah" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-2 focus:bg-white focus:border-blue-500 outline-none transition">
                            <option value="">Semua Wilayah</option>
                            @foreach($wilayahList as $w)
                                <option value="{{ $w }}" {{ request('wilayah') == $w ? 'selected' : '' }}>{{ strtoupper($w) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Status User</label>
                        <select name="status_user" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-2 focus:bg-white focus:border-blue-500 outline-none transition">
                            <option value="">Semua Status User</option>
                            <option value="aktif" {{ in_array(request('status_user'), ['aktif', '20', '23']) ? 'selected' : '' }}>User Aktif</option>
                            <option value="suspend" {{ in_array(request('status_user'), ['suspend', '21']) ? 'selected' : '' }}>User Suspend</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Bank / Rekening</label>
                        <select name="bank" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-2 focus:bg-white focus:border-blue-500 outline-none transition">
                            <option value="">Semua Bank</option>
                            @foreach($bankList as $b)
                                <option value="{{ $b->no_rekening }}" {{ request('bank') == $b->no_rekening ? 'selected' : '' }}>
                                    {{ $b->nama_bank }} ({{ $b->no_rekening }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Filter Footer Controls --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <button type="button" onclick="toggleAdvancedFilters()"
                        class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 inline-flex items-center gap-1.5 cursor-pointer">
                    <i id="advancedFiltersIcon" class="fa-solid fa-chevron-down text-[10px] transition-transform {{ $hasAdvancedFilter ? 'rotate-180' : '' }}"></i>
                    <span id="advancedFiltersLabel">{{ $hasAdvancedFilter ? 'Sembunyikan Filter Lanjutan' : 'Tampilkan Filter Lanjutan (Wilayah, Status User, Bank)' }}</span>
                </button>

                <div class="flex items-center gap-2">
                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-filter text-[10px]"></i>
                        <span>Terapkan</span>
                    </button>
                    <a href="{{ route('billing.layanan') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold border border-slate-200 transition">
                        Reset Filter
                    </a>
                </div>
            </div>
        </form>
    </div>

    {{-- Data Table & Mobile Cards Container --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        {{-- Table Info & Per Page Selector --}}
        <div class="py-3 px-4 sm:px-5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 bg-slate-50/70">
            <div class="text-xs text-slate-600 font-medium">
                Menampilkan <span class="text-slate-900 font-bold">{{ $rows->firstItem() ?? 0 }}</span> sampai <span class="text-slate-900 font-bold">{{ $rows->lastItem() ?? 0 }}</span> dari <span class="text-slate-900 font-bold">{{ $rows->total() }}</span> total invoice
            </div>

            <form method="GET" action="{{ route('billing.layanan') }}" class="flex items-center gap-2 text-xs">
                @foreach(request()->except('per_page', 'page') as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <label for="perPageSelect" class="text-slate-600">Tampilkan:</label>
                <select id="perPageSelect" name="per_page" onchange="this.form.submit()" class="bg-white border border-slate-200 text-slate-800 text-xs rounded-lg px-2.5 py-1 font-medium outline-none focus:border-blue-500 cursor-pointer">
                    <option value="10" {{ $currentPerPage === 10 ? 'selected' : '' }}>10</option>
                    <option value="25" {{ $currentPerPage === 25 ? 'selected' : '' }}>25</option>
                    <option value="50" {{ $currentPerPage === 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ $currentPerPage === 100 ? 'selected' : '' }}>100</option>
                </select>
                <span class="text-slate-600">entri</span>
            </form>
        </div>

        {{-- Desktop Table View (Hidden on Mobile) --}}
        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/80 text-[10px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-2.5 px-3">Billing Info</th>
                        <th class="py-2.5 px-2.5">Tanggal &amp; Jatuh Tempo</th>
                        <th class="py-2.5 px-2.5">Periode</th>
                        <th class="py-2.5 px-2.5">Nominal Tagihan</th>
                        <th class="py-2.5 px-2.5">Status &amp; Wilayah</th>
                        <th class="py-2.5 px-2.5">Metode Bayar &amp; Notif</th>
                        <th class="py-2.5 px-2.5 text-center w-[120px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($rows as $row)
                        @php
                            $jkStr = ($row->jenis_kelamin == 1) ? 'L' : (($row->jenis_kelamin == 2) ? 'P' : '-');
                            $namaPel = strtoupper($row->nama_pelanggan ?: ($row->nama_penduduk ?: 'PELANGGAN'));
                            $descState = $row->desc_bill_lay ?: 'Publish Billing';
                            $payMap = ['1' => 'Manual Transfer', '2' => 'Manual Transfer', '3' => 'Cash To Collector'];
                            $rawPayDesc = (string)($row->desc_payment_type ?? '');
                            $paymentName = ($rawPayDesc !== '' && stripos($rawPayDesc, 'midtrans') === false)
                                ? $rawPayDesc
                                : ($payMap[(string)$row->payment_type] ?? 'Manual Transfer');

                            $isCash = ($row->payment_type == '3' || str_contains(strtolower($row->desc_payment_type ?? ''), 'collector') || str_contains(strtolower($row->desc_payment_type ?? ''), 'cash'));
                            $isTransfer = !$isCash;
                            $isBelumPublish = (empty($row->payment_publish) || in_array((string)$row->status_bill_lay, ['11', '12'], true));
                            $isPaid = ((string)$row->status_bill_lay === '15');
                            $isSuspendUser = str_starts_with(strtoupper($row->desc_registrasi ?? ''), 'SUSPEND');

                            $totalTagihanNum = (float)($row->total_layanan ?? 0);
                            $potonganNum = (float)($row->potongan ?? 0);
                            $dendaNum = (float)($row->denda ?? 0);
                            $paidNum = (float)($row->amount_paid ?? ($isPaid ? $totalTagihanNum : 0));

                            $cleanHp = preg_replace('/[^0-9]/', '', (string)($row->telp_pelanggan ?? $row->nomor_hp ?? ''));
                            if (str_starts_with($cleanHp, '0')) {
                                $cleanHp = '62' . substr($cleanHp, 1);
                            }
                            $periodeText = $row->periode_tagihan ?: ($row->bulan_tagihan . ' ' . $row->tahun_tagihan);
                            $waText = "Halo Pelanggan Yth. {$namaPel},\nTagihan Internet Periode {$periodeText} sebesar Rp " . number_format($totalTagihanNum, 0, ',', '.') . " telah terbit (No Inv: {$row->kode_billing_layanan}).\n\nTerima kasih.";
                            $waUrl = !empty($cleanHp) ? "https://wa.me/{$cleanHp}?text=" . urlencode($waText) : '';
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition duration-150" data-kode="{{ $row->kode_billing_layanan }}">
                            {{-- 1. Billing Info --}}
                            <td class="py-3 px-3 align-top">
                                <div class="font-bold text-slate-900 font-mono text-[11.5px] tracking-tight whitespace-nowrap">
                                    {{ $row->kode_billing_layanan }}
                                </div>
                                <div class="font-bold text-blue-600 mt-0.5 flex items-center gap-1 text-xs">
                                    <span class="truncate max-w-[150px]" title="{{ $namaPel }}">{{ $namaPel }}</span>
                                    @if($jkStr !== '-')
                                        <span class="text-[9px] px-1 py-0.2 rounded bg-slate-100 text-slate-700 border border-slate-200 font-bold shrink-0">{{ $jkStr }}</span>
                                    @endif
                                </div>
                                <div class="text-[10px] text-slate-500 mt-1 flex items-center gap-1 flex-wrap">
                                    <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200 text-[9px] font-semibold whitespace-nowrap">
                                        {{ strtoupper($row->nama_kategori_bandwith ?: 'LOCALLOOP') }}{{ $row->nominal_bandwith ? ' ' . $row->nominal_bandwith . ' Mbps' : '' }}
                                    </span>
                                    <span class="text-slate-400 font-mono text-[9.5px]">#{{ $row->nomor_internet }}</span>
                                </div>
                            </td>

                            {{-- 2. Tanggal & Jatuh Tempo --}}
                            <td class="py-3 px-2.5 align-top whitespace-nowrap">
                                @if($row->payment_publish)
                                    <div class="text-slate-600 text-[11px]">
                                        <span class="text-slate-400">Terbit:</span>
                                        <span class="text-slate-800 font-medium">{{ \Carbon\Carbon::parse($row->payment_publish)->format('d M Y H:i') }}</span>
                                    </div>
                                    <div class="text-slate-600 text-[11px] mt-0.5">
                                        <span class="text-slate-400">Jth Tempo:</span>
                                        <span class="text-amber-600 font-bold">{{ $row->expiry ? \Carbon\Carbon::parse($row->expiry)->format('d M Y') : '-' }}</span>
                                    </div>
                                @else
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9.5px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        Billing Belum di-Publish
                                    </span>
                                @endif

                                <div class="mt-1.5">
                                    <a href="{{ route('billing.layanan.pdf', $row->kode_billing_layanan) }}" target="_blank"
                                       class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-[10px] font-bold transition shadow-2xs"
                                       title="Lihat &amp; Cetak PDF Invoice">
                                        <i class="fa-solid fa-file-pdf text-[10px]"></i>
                                        <span>PDF Invoice</span>
                                    </a>
                                </div>
                            </td>

                            {{-- 3. Periode --}}
                            <td class="py-3 px-2.5 align-top whitespace-nowrap">
                                <span class="inline-flex items-center px-2 py-1 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-[10.5px] font-bold font-mono">
                                    {{ $periodeText }}
                                </span>
                            </td>

                            {{-- 4. Nominal Tagihan --}}
                            <td class="py-3 px-2.5 align-top whitespace-nowrap">
                                <div class="space-y-0.5">
                                    <div class="text-[11px] font-medium text-slate-600">
                                        Tagihan: <span class="text-slate-900 font-bold font-mono">Rp {{ number_format($totalTagihanNum, 0, ',', '.') }}</span>
                                    </div>
                                    @if($potonganNum > 0)
                                        <div class="text-[10px] text-emerald-600 font-medium font-mono">
                                            Diskon: -Rp {{ number_format($potonganNum, 0, ',', '.') }}
                                        </div>
                                    @endif
                                    @if($dendaNum > 0)
                                        <div class="text-[10px] text-rose-600 font-medium font-mono">
                                            Denda: +Rp {{ number_format($dendaNum, 0, ',', '.') }}
                                        </div>
                                    @endif
                                    <div class="text-[10px] text-slate-500 flex items-center gap-1 pt-0.5">
                                        <span>Dibayar:</span>
                                        <span class="font-mono {{ $isPaid ? 'text-emerald-600 font-bold' : 'text-slate-600' }}">
                                            Rp {{ number_format($paidNum, 0, ',', '.') }}
                                        </span>
                                        @if($isPaid)
                                            <i class="fa-solid fa-check text-emerald-600 text-[9px]"></i>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- 5. Status & Wilayah --}}
                            <td class="py-3 px-2.5 align-top whitespace-nowrap">
                                <div class="space-y-1.5">
                                    <div class="text-[11px] text-slate-600 font-medium flex items-center gap-1">
                                        <span class="{{ $isSuspendUser ? 'text-amber-600' : 'text-blue-600' }} font-bold">{{ $isSuspendUser ? 'Suspend' : 'Aktif' }}</span>
                                        <span class="text-slate-300">&bull;</span>
                                        <span class="text-slate-500 truncate max-w-[115px]" title="{{ strtoupper($row->nama_kota_pasang ?: 'BANDUNG') }}">{{ strtoupper($row->nama_kota_pasang ?: 'BANDUNG') }}</span>
                                    </div>

                                    <div>
                                        @if($row->status_bill_lay == '15')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                PAID (Lunas)
                                            </span>
                                        @elseif($row->status_bill_lay == '14')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-cyan-50 text-cyan-700 border border-cyan-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-cyan-500"></span>
                                                WAITING PAYMENT
                                            </span>
                                        @elseif($row->status_bill_lay == '13')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                PUBLISH BILLING
                                            </span>
                                        @elseif($row->status_bill_lay == '16')
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                CANCEL BILLING
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                {{ strtoupper($descState) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            {{-- 6. Metode Bayar & Notif --}}
                            <td class="py-3 px-2.5 align-top whitespace-nowrap">
                                <div class="space-y-1.5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @php
                                            $bankBadgeLabel = (strtoupper(trim($row->nama_bank ?? '')) !== '' && strtoupper(trim($row->nama_bank ?? '')) !== 'CASH')
                                                ? $row->nama_bank
                                                : 'Manual Transfer';
                                        @endphp
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                            <i class="fa-solid fa-building-columns text-[9px]"></i>
                                            <span>{{ $bankBadgeLabel }}</span>
                                        </span>
                                    </div>

                                    {{-- Notification Badges --}}
                                    <div class="inline-flex items-center rounded-md border border-slate-200 overflow-hidden text-[9px] font-bold">
                                        <span class="px-1.5 py-0.5 {{ ($row->notif_wa ?? 0) > 0 ? 'bg-emerald-500 text-white' : 'bg-slate-100 text-slate-500' }}">
                                            WA: {{ ($row->notif_wa ?? 0) > 0 ? 'Sent' : 'UnSend' }}
                                        </span>
                                        <span class="px-1.5 py-0.5 border-l border-slate-200 {{ ($row->notif_mail ?? 0) > 0 ? 'bg-blue-500 text-white' : 'bg-slate-100 text-slate-500' }}">
                                            Mail: {{ ($row->notif_mail ?? 0) > 0 ? 'Sent' : 'UnSend' }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            {{-- 7. Aksi (2-Tier Compact ala IMSv2) --}}
                            <td class="py-3 px-2.5 align-middle text-center w-[120px]">
                                <div class="flex flex-col gap-1.5 w-full max-w-[112px] mx-auto">
                                    {{-- Tier 1: Status / Primary Action --}}
                                    @if($isPaid)
                                        <div class="h-6 w-full flex items-center gap-1">
                                            <div class="flex-1 h-full inline-flex items-center justify-center gap-1 px-1.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                                                <i class="fa-solid fa-check text-[9px]"></i>
                                                <span>Lunas</span>
                                            </div>
                                            <button type="button" onclick="openRollbackModal('{{ $row->kode_billing_layanan }}', '{{ addslashes($namaPel) }}')" title="Rollback Pembayaran" class="h-6 w-6 inline-flex items-center justify-center rounded-md bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 transition cursor-pointer">
                                                <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                            </button>
                                        </div>
                                    @elseif($isBelumPublish)
                                        <form method="POST" action="{{ route('billing.layanan.publish') }}" class="m-0">
                                            @csrf
                                            <input type="hidden" name="kode_billing" value="{{ $row->kode_billing_layanan }}">
                                            <button type="submit" class="h-6 w-full inline-flex items-center justify-center gap-1 px-2 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition cursor-pointer">
                                                <i class="fa-solid fa-wand-magic-sparkles text-[9px]"></i>
                                                <span>Publish</span>
                                            </button>
                                        </form>
                                    @else
                                        <button type="button" onclick="openPayModal('{{ $row->kode_billing_layanan }}', '{{ addslashes($namaPel) }}', '{{ $totalTagihanNum }}', '{{ $row->no_rekening ?? '' }}')"
                                                class="h-6 w-full inline-flex items-center justify-center gap-1 px-2 rounded-md bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition cursor-pointer shadow-2xs" title="Approve Pembayaran Lunas">
                                            <i class="fa-solid fa-circle-check text-[9px]"></i>
                                            <span>Approve</span>
                                        </button>
                                    @endif

                                    {{-- Tier 2: Compact Icon Buttons (Detail, Adjust, Hapus) --}}
                                    <div class="flex items-center justify-center gap-1 w-full">
                                        <button type="button" onclick="openDetailModal('{{ $row->kode_billing_layanan }}')"
                                                title="Lihat Detail Tagihan"
                                                class="h-6 flex-1 inline-flex items-center justify-center rounded-md bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 transition cursor-pointer">
                                            <i class="fa-regular fa-eye text-[10px]"></i>
                                        </button>

                                        <button type="button" onclick="openAdjustModal('{{ $row->kode_billing_layanan }}', '{{ addslashes($namaPel) }}', '{{ $totalTagihanNum }}', '{{ $potonganNum }}', '{{ addslashes($row->desc_potongan ?? '-') }}', '{{ addslashes($row->note_adjusment ?? '') }}')"
                                                title="Penyesuaian (Adjust / Diskon)"
                                                class="h-6 flex-1 inline-flex items-center justify-center rounded-md bg-amber-50 hover:bg-amber-600 text-amber-700 hover:text-white border border-amber-200 transition cursor-pointer">
                                            <i class="fa-solid fa-pen text-[10px]"></i>
                                        </button>

                                        @if(!$isPaid)
                                            <button type="button" onclick="openDeleteModal('{{ $row->kode_billing_layanan }}', '{{ addslashes($namaPel) }}')" title="Hapus Tagihan"
                                                    class="h-6 flex-1 inline-flex items-center justify-center rounded-md bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 transition cursor-pointer">
                                                <i class="fa-solid fa-trash-can text-[10px]"></i>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-folder-open text-3xl mb-2 block text-slate-300"></i>
                                <p class="text-sm font-semibold text-slate-600">Tidak ada data invoice ditemukan</p>
                                <p class="text-xs text-slate-400 mt-0.5">Coba sesuaikan filter atau gunakan tombol Generate Invoice.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Cards View (Hidden on Desktop) --}}
        <div class="block md:hidden p-3 space-y-3.5">
            @forelse($rows as $row)
                @php
                    $jkStr = ($row->jenis_kelamin == 1) ? 'L' : (($row->jenis_kelamin == 2) ? 'P' : '-');
                    $namaPel = strtoupper($row->nama_pelanggan ?: ($row->nama_penduduk ?: 'PELANGGAN'));
                    $custInitial = mb_substr($namaPel, 0, 1);
                    $payMap = ['1' => 'Manual Transfer', '2' => 'Manual Transfer', '3' => 'Cash To Collector'];
                    $paymentName = $row->desc_payment_type ?: ($payMap[(string)$row->payment_type] ?? 'Manual Transfer');
                    $isCash = ($row->payment_type == '3' || str_contains(strtolower($row->desc_payment_type ?? ''), 'collector') || str_contains(strtolower($row->desc_payment_type ?? ''), 'cash'));
                    $isTransfer = !$isCash;
                    $isBelumPublish = (empty($row->payment_publish) || in_array((string)$row->status_bill_lay, ['11', '12'], true));
                    $isPaid = ((string)$row->status_bill_lay === '15');
                    $totalTagihanNum = (float)($row->total_layanan ?? 0);
                    $potonganNum = (float)($row->potongan ?? 0);
                    $periodeText = $row->periode_tagihan ?: ($row->bulan_tagihan . ' ' . $row->tahun_tagihan);
                @endphp
                <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-sm space-y-3">
                    {{-- Top Row: Avatar + Name + Status Badge --}}
                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-black text-sm flex items-center justify-center shrink-0">
                                {{ $custInitial }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h4 class="font-bold text-slate-900 text-sm truncate">{{ $namaPel }}</h4>
                                    @if($jkStr !== '-')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold {{ $jkStr === 'P' ? 'bg-pink-50 text-pink-700 border border-pink-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">{{ $jkStr }}</span>
                                    @endif
                                </div>
                                <div class="font-mono text-[11px] font-semibold text-slate-500 mt-0.5 truncate">
                                    <span class="text-blue-600">{{ $row->kode_billing_layanan }}</span> &bull; #{{ $row->nomor_internet }}
                                </div>
                            </div>
                        </div>

                        <div class="shrink-0">
                            @if($isPaid)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">PAID</span>
                            @elseif($row->status_bill_lay == '14')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-cyan-50 text-cyan-700 border border-cyan-200">WAITING</span>
                            @elseif($row->status_bill_lay == '13')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">PUBLISH</span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">DRAFT</span>
                            @endif
                        </div>
                    </div>

                    {{-- 2x2 Info Tiles --}}
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                            <div class="text-[10px] font-semibold text-slate-400 uppercase">Paket Layanan</div>
                            <div class="font-bold text-slate-800 truncate">{{ strtoupper($row->nama_kategori_bandwith ?: 'LOCALLOOP') }}</div>
                            <span class="inline-block px-1.5 py-0.2 rounded text-[10px] font-bold bg-blue-100 text-blue-800">{{ $row->nominal_bandwith ?: '-' }} Mbps</span>
                        </div>

                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                            <div class="text-[10px] font-semibold text-slate-400 uppercase">Periode &amp; Wilayah</div>
                            <div class="font-bold text-slate-800 truncate">{{ $periodeText }}</div>
                            <div class="text-[10px] text-slate-500 truncate">{{ strtoupper($row->nama_kota_pasang ?: 'BANDUNG') }}</div>
                        </div>

                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-0.5">
                            <div class="text-[10px] font-semibold text-slate-400 uppercase">Total Tagihan</div>
                            <div class="text-sm font-black text-slate-900">Rp {{ number_format($totalTagihanNum, 0, ',', '.') }}</div>
                            @if($potonganNum > 0)
                                <div class="text-[10px] text-emerald-600 font-medium">Disc: -Rp {{ number_format($potonganNum, 0, ',', '.') }}</div>
                            @endif
                        </div>

                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                            <div class="text-[10px] font-semibold text-slate-400 uppercase">Jatuh Tempo</div>
                            <div class="text-[11px] font-bold text-amber-600">{{ $row->expiry ? \Carbon\Carbon::parse($row->expiry)->format('d M Y') : '-' }}</div>
                            <a href="{{ route('billing.layanan.pdf', $row->kode_billing_layanan) }}" target="_blank" class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200 text-[10px] font-semibold">
                                <i class="fa-solid fa-file-pdf"></i> Cetak PDF
                            </a>
                        </div>
                    </div>

                    {{-- Payment & Notif Strip --}}
                    @php
                        $mobBankLabel = ($isTransfer && strtoupper(trim($row->nama_bank ?? '')) !== '' && strtoupper(trim($row->nama_bank ?? '')) !== 'CASH')
                            ? $row->nama_bank
                            : $paymentName;
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 p-2 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold {{ $isTransfer ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($isCash ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200') }}">
                            {{ $mobBankLabel }}
                        </span>
                        <div class="flex items-center gap-1 text-[10px]">
                            <span class="px-2 py-0.5 rounded font-medium {{ ($row->notif_wa ?? 0) > 0 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-200/70 text-slate-500' }}">
                                WA: {{ ($row->notif_wa ?? 0) > 0 ? 'Sent' : 'UnSend' }}
                            </span>
                            <span class="px-2 py-0.5 rounded font-medium {{ ($row->notif_mail ?? 0) > 0 ? 'bg-blue-50 text-blue-700 border border-blue-200' : 'bg-slate-200/70 text-slate-500' }}">
                                Mail: {{ ($row->notif_mail ?? 0) > 0 ? 'Sent' : 'UnSend' }}
                            </span>
                        </div>
                    </div>

                    {{-- Mobile Actions --}}
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="openDetailModal('{{ $row->kode_billing_layanan }}')"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold border border-slate-200 cursor-pointer">
                            <i class="fa-regular fa-eye"></i> Detail
                        </button>
                        <button type="button" onclick="openAdjustModal('{{ $row->kode_billing_layanan }}', '{{ addslashes($namaPel) }}', '{{ $totalTagihanNum }}', '{{ $potonganNum }}', '{{ addslashes($row->desc_potongan ?? '-') }}', '{{ addslashes($row->note_adjusment ?? '') }}')"
                                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 text-xs font-bold border border-amber-200 cursor-pointer">
                            <i class="fa-solid fa-pen"></i> Adjust
                        </button>
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-slate-400">
                    <i class="fa-solid fa-folder-open text-3xl mb-2 block text-slate-300"></i>
                    Tidak ada data billing layanan yang ditemukan.
                </div>
            @endforelse
        </div>

        {{-- Pagination Footer --}}
        @if($rows->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100">
                {{ $rows->links() }}
            </div>
        @endif
    </div>
</div>

{{-- 1. MODAL GENERATE INVOICE (SINGLE & MASSAL) --}}
<div id="generateInvoiceModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                    <i class="fa-solid fa-file-invoice-dollar text-xs"></i>
                </span>
                <span>Generate Invoice Layanan Bulanan</span>
            </h3>
            <button type="button" onclick="closeGenerateModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('billing.layanan.generate') }}" id="generateInvoiceForm" class="flex-1 overflow-y-auto p-5 space-y-4">
            @csrf
            <input type="hidden" name="jenis_generate" id="genJenis" value="mass">
            <input type="hidden" name="nomor_internet" id="genNomorInternet" value="">

            {{-- Parameter Periode & Opsi --}}
            <input type="hidden" name="auto_publish" value="yes">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Bulan Tagihan</label>
                    <select name="bulan" id="genBulan" onchange="loadGenerateCandidates()" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs font-medium outline-none focus:border-blue-500">
                        @foreach($bulanList as $k => $v)
                            <option value="{{ $k }}" {{ date('m') == $k ? 'selected' : '' }}>{{ $k }} - {{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Tahun Tagihan</label>
                    <select name="tahun" id="genTahun" onchange="loadGenerateCandidates()" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs font-medium outline-none focus:border-blue-500">
                        @foreach($tahunList as $t)
                            <option value="{{ $t }}" {{ date('Y') == $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Kategori Layanan</label>
                    <select name="layanan" id="genLayanan" onchange="loadGenerateCandidates()" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs font-medium outline-none focus:border-blue-500">
                        <option value="ALL">Semua Layanan</option>
                        @foreach($layananList as $l)
                            <option value="{{ $l }}">{{ strtoupper($l) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Search Kandidat & Bypass Sequential --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="relative flex-1">
                    <input type="text" id="genSearchInput" oninput="debouncedLoadCandidates()" placeholder="Cari nama / no. internet pelanggan untuk generate satuan..."
                           class="w-full bg-slate-50 border border-slate-200 rounded-lg pl-8 pr-3 py-2 text-xs outline-none focus:bg-white focus:border-blue-500">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 text-[11px] absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer select-none">
                    <input type="checkbox" name="ignore_sequential" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span>Abaikan Urutan Bulan</span>
                </label>
            </div>

            {{-- Tabel Kandidat --}}
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <div class="max-h-[280px] overflow-y-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold text-slate-500 uppercase sticky top-0">
                            <tr>
                                <th class="py-2.5 px-3">Pelanggan</th>
                                <th class="py-2.5 px-3">Paket</th>
                                <th class="py-2.5 px-3">Billing Terakhir</th>
                                <th class="py-2.5 px-3 text-right">Nominal</th>
                                <th class="py-2.5 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="genCandidatesBody" class="divide-y divide-slate-100">
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">Memuat daftar kandidat pelanggan...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Footer Actions --}}
            <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <p id="genSummaryText" class="text-[11px] text-slate-500">Menampilkan kandidat pelanggan aktif.</p>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeGenerateModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition cursor-pointer">
                        Tutup
                    </button>
                    <button type="submit" onclick="document.getElementById('genJenis').value='mass'; document.getElementById('genNomorInternet').value=''; return confirm('Terbitkan invoice secara massal untuk seluruh pelanggan aktif pada periode ini?');"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 transition shadow-sm cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-bolt"></i>
                        <span>Generate Massal Periode Ini</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- 2. MODAL DETAIL BREAKDOWN INVOICE --}}
<div id="detailInvoiceModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-xl w-full max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-receipt text-blue-600"></i>
                <span>Rincian Breakdown Tagihan</span>
            </h3>
            <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <div id="detailModalBody" class="p-5 overflow-y-auto text-xs space-y-4">
            <div class="py-8 text-center text-slate-400">Memuat rincian invoice...</div>
        </div>
        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex justify-end">
            <button type="button" onclick="closeDetailModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white border border-slate-200 hover:bg-slate-100 cursor-pointer">
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- 4. MODAL PRINT INVOICES (CETAK MASSAL) --}}
<div id="batchPrintModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 sm:p-6">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-4xl w-full max-h-[84vh] flex flex-col overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-cyan-100 text-cyan-600 border border-cyan-200 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-print text-sm"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Cetak Massal Invoice Tagihan</h3>
                    <p class="text-[11px] text-slate-500">Pilih periode, centang tagihan yang ingin dicetak, lalu cetak serentak ke PDF.</p>
                </div>
            </div>
            <button type="button" onclick="closeBatchPrintModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <div class="p-4 border-b border-slate-100 bg-slate-50/50 grid grid-cols-1 sm:grid-cols-12 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Bulan</label>
                <select id="bpBulan" onchange="loadBatchInvoices()" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-700 outline-none focus:border-cyan-500">
                    <option value="">Semua</option>
                    @foreach($bulanList as $k => $v)
                        <option value="{{ $k }}">{{ $k }} - {{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Tahun</label>
                <select id="bpTahun" onchange="loadBatchInvoices()" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-700 outline-none focus:border-cyan-500">
                    <option value="">Semua</option>
                    @foreach($tahunList as $t)
                        <option value="{{ $t }}" {{ date('Y') == $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Status Tagihan</label>
                <select id="bpStatus" onchange="loadBatchInvoices()" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-xs font-medium text-slate-700 outline-none focus:border-cyan-500">
                    <option value="">Semua Belum Lunas</option>
                    <option value="13">Publish Billing (13)</option>
                    <option value="14">Waiting Payment (14)</option>
                </select>
            </div>
            <div class="sm:col-span-5">
                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-wide mb-1">Cari Pelanggan</label>
                <div class="flex gap-1.5">
                    <input type="text" id="bpSearch" onkeydown="if(event.key==='Enter'){event.preventDefault();loadBatchInvoices();}" placeholder="Nama / No. Internet / Kode Invoice..."
                           class="flex-1 min-w-0 bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-700 outline-none focus:border-cyan-500">
                    <button type="button" onclick="loadBatchInvoices()" class="px-3.5 py-2 rounded-lg bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold shrink-0 cursor-pointer inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-magnifying-glass text-[11px]"></i>
                        <span>Cari</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-100 border-b border-slate-200 text-[10px] font-bold text-slate-600 uppercase tracking-wider sticky top-0 z-10">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">
                            <input type="checkbox" id="bpSelectAll" onchange="toggleBatchSelectAll(this.checked)" class="rounded border-slate-300 text-cyan-600 w-4 h-4 cursor-pointer">
                        </th>
                        <th class="py-3 px-3">Pelanggan &amp; Invoice</th>
                        <th class="py-3 px-3 text-center">No. Internet</th>
                        <th class="py-3 px-3 text-center">Periode</th>
                        <th class="py-3 px-3 text-right">Nominal</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody id="bpTableBody" class="divide-y divide-slate-100">
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-400">Memuat data invoice...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('billing.layanan.batch-invoice') }}" target="_blank" id="batchPrintForm" class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
            @csrf
            <input type="hidden" name="kodes" id="bpKodesInput" value="">
            <input type="hidden" name="bulan" id="bpBulanInput" value="">
            <input type="hidden" name="tahun" id="bpTahunInput" value="">
            <input type="hidden" name="status_bayar" id="bpStatusInput" value="">

            <div class="flex items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-lg bg-cyan-50 text-cyan-700 border border-cyan-200 font-bold">
                    <span id="bpSelectedCount">0</span> tagihan dipilih
                </span>
                <button type="button" onclick="resetBatchSelection()" id="bpResetBtn" class="hidden text-rose-600 hover:underline font-semibold cursor-pointer">
                    Reset Pilihan
                </button>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="closeBatchPrintModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 cursor-pointer">
                    Batal
                </button>
                <button type="button" onclick="submitBatchPrint(true)" class="px-4 py-2 rounded-xl text-xs font-bold text-cyan-700 bg-cyan-50 hover:bg-cyan-100 border border-cyan-200 cursor-pointer">
                    Cetak Semua (Filter Ini)
                </button>
                <button type="button" onclick="submitBatchPrint(false)" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-cyan-600 hover:bg-cyan-700 shadow-sm cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-print"></i> Cetak Terpilih
                </button>
            </div>
        </form>
    </div>
</div>

{{-- 5. MODAL KONFIRMASI BAYAR: MANUAL TRANSFER (ALA IMSv2) --}}
<div id="payConfirmModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-xl w-full overflow-hidden">
        <form method="POST" action="{{ route('billing.layanan.accept') }}" id="payConfirmForm" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="kode_billing" id="payKodeBillingInput" value="">

            {{-- Header --}}
            <div class="px-6 py-4 bg-[#061d28] border-b border-[#0d2a38] flex items-center justify-between text-white">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center">
                        <i class="fa-solid fa-circle-check text-base"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-white tracking-wide">Konfirmasi Bayar: Manual Transfer</h3>
                        <p class="text-[11px] text-slate-300">Verifikasi pelunasan tagihan invoice pelanggan</p>
                    </div>
                </div>
                <button type="button" onclick="closePayModal()" class="text-slate-400 hover:text-white text-xl leading-none cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-6 space-y-4">
                {{-- Info Ringkasan & Nominal --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1.5 flex flex-col justify-center">
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-slate-500">No. Invoice:</span>
                            <span id="payKodeText" class="font-bold text-slate-900 font-mono"></span>
                        </div>
                        <div class="flex justify-between items-center gap-2">
                            <span class="text-slate-500">Pelanggan:</span>
                            <span id="payNamaText" class="font-bold text-blue-600 truncate max-w-[160px]"></span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nominal Diterima (Rp)</label>
                        <input type="number" name="nominal_bayar" id="payNominalInput" required min="1"
                               class="w-full bg-slate-50 border border-slate-200 text-emerald-600 font-bold text-base rounded-xl px-3.5 py-2.5 focus:bg-white focus:border-emerald-500 outline-none">
                    </div>
                </div>

                {{-- Detail Transfer --}}
                <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Bank Tujuan</label>
                        <input type="hidden" name="no_rekening" value="131-00-5556664-2">
                        <div class="w-full bg-white border border-slate-200 text-slate-800 text-xs font-semibold rounded-xl px-3 py-2.5 flex items-center gap-2">
                            <i class="fa-solid fa-building-columns text-blue-600"></i>
                            <span>Bank Mandiri</span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">No. Ref Transfer <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="text" name="no_kwitansi" id="payRefInput" placeholder="Contoh: REF123456 / A.N Pengirim"
                               class="w-full bg-white border border-slate-200 text-slate-800 text-xs rounded-xl px-3 py-2.5 outline-none focus:border-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Catatan Verifikasi</label>
                        <input type="text" name="catatan" id="payCatatanInput" value="Pembayaran Manual Transfer Terverifikasi"
                               class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-xl px-3.5 py-2.5 outline-none focus:bg-white focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Upload Bukti Transfer <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="file" name="bukti_transfer" id="payBuktiInput" accept="image/*,.pdf"
                               class="w-full bg-slate-50 border border-slate-200 text-slate-700 text-[11px] rounded-xl px-2.5 py-2 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 cursor-pointer">
                    </div>
                </div>
            </div>

            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closePayModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Approve &amp; Tandai Lunas</span>
                </button>
            </div>
        </form>
    </div>
</div>

{{-- 6. MODAL ROLLBACK PEMBAYARAN --}}
<div id="rollbackModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
        <form method="POST" action="{{ route('billing.layanan.rollback') }}" id="rollbackForm">
            @csrf
            <input type="hidden" name="kode_billing" id="rbKodeInput" value="">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center">
                            <i class="fa-solid fa-rotate-left"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Batalkan Pembayaran</h3>
                            <p class="text-[11px] text-slate-500">Rollback pelunasan jika salah approve</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeRollbackModal()" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 leading-relaxed">
                    Yakin ingin membatalkan status lunas invoice <strong id="rbKodeText" class="font-mono text-slate-900"></strong> milik <strong id="rbNamaText" class="text-slate-900"></strong>? Status akan dikembalikan ke <strong>Publish Billing</strong>.
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Alasan Pembatalan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                    <input type="text" name="alasan" placeholder="Contoh: Salah klik approve / nominal belum masuk..."
                           class="w-full bg-slate-50 border border-slate-200 text-slate-800 text-xs rounded-xl px-3 py-2.5 outline-none focus:border-rose-500">
                </div>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeRollbackModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-rotate-left"></i> Ya, Batalkan
                </button>
            </div>
        </form>
    </div>
</div>

{{-- 7. MODAL HAPUS TAGIHAN --}}
<div id="deleteBillModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
        <form method="POST" action="{{ route('billing.layanan.destroy') }}">
            @csrf
            @method('DELETE')
            <input type="hidden" name="kode_billing" id="delKodeInput" value="">
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Hapus Tagihan</h3>
                            <p class="text-[11px] text-slate-500">Konfirmasi penghapusan invoice</p>
                        </div>
                    </div>
                    <button type="button" onclick="closeDeleteModal()" class="text-slate-400 hover:text-slate-600 text-lg cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 leading-relaxed">
                    Apakah Anda yakin ingin menghapus tagihan <strong id="delKodeText" class="font-mono text-slate-900"></strong> milik <strong id="delNamaText" class="text-slate-900"></strong>?
                </div>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-trash-can"></i> Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>

{{-- 3. MODAL ADJUST / PENYESUAIAN INVOICE LAYANAN --}}
<div id="adjustModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/40 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-gray-100 max-w-md w-full p-6 relative space-y-4">
        <form method="POST" action="{{ route('billing.layanan.adjust') }}" id="adjustForm" class="space-y-4">
            @csrf
            <input type="hidden" name="kode_billing" id="adjustHiddenKodeBilling" value="">

            <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                <h3 class="text-sm font-bold text-gray-800 flex items-center gap-2">
                    <i class="fa-solid fa-coins text-teal-600"></i>
                    <span>Penyesuaian (Adjust) Tagihan</span>
                </h3>
                <button type="button" onclick="closeAdjustModal()" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="bg-slate-50 border border-slate-100 p-3 rounded-xl space-y-1 text-xs">
                <p class="text-slate-500 font-medium">Nomor Invoice: <span id="adjustKodeBilling" class="font-mono font-bold text-slate-800"></span></p>
                <p class="text-slate-500 font-medium">Nama Pelanggan: <span id="adjustNamaPelanggan" class="font-bold text-slate-800"></span></p>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-semibold text-gray-700">Total Tagihan Layanan (Rp):</label>
                <input type="text" name="total_layanan" id="adjustTotalLayanan" required class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-bold text-gray-800 focus:bg-white focus:border-teal-500 outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="block text-xs font-semibold text-gray-700">Potongan / Diskon (Rp):</label>
                    <input type="text" name="potongan" id="adjustPotongan" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-medium text-gray-800 focus:bg-white focus:border-teal-500 outline-none" placeholder="0">
                </div>
                <div class="space-y-1">
                    <label class="block text-xs font-semibold text-gray-700">Alasan Potongan:</label>
                    <input type="text" name="desc_potongan" id="adjustDescPotongan" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3 py-2 text-xs font-medium text-gray-800 focus:bg-white focus:border-teal-500 outline-none" placeholder="Misal: Diskon Promo">
                </div>
            </div>

            <div class="space-y-1">
                <label class="block text-xs font-semibold text-gray-700">Catatan Penyesuaian (Note Adjustment):</label>
                <textarea name="note_adjusment" id="adjustNote" rows="2" class="w-full bg-gray-50 border border-gray-200 rounded-xl p-3 text-xs font-medium text-gray-800 focus:bg-white focus:border-teal-500 outline-none resize-none" placeholder="Catatan penyesuaian oleh finance..."></textarea>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                <button type="button" onclick="closeAdjustModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-gray-700 bg-gray-100 hover:bg-gray-200 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-teal-600 hover:bg-teal-700 transition cursor-pointer inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-floppy-disk text-xs"></i> Simpan Adjust
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleActionDropdown() {
        document.getElementById('actionDropdownMenu').classList.toggle('hidden');
    }
    function closeActionDropdown() {
        document.getElementById('actionDropdownMenu').classList.add('hidden');
    }
    document.addEventListener('click', function (e) {
        const wrapper = document.getElementById('actionMenuWrapper');
        if (wrapper && !wrapper.contains(e.target)) {
            closeActionDropdown();
        }
    });

    function toggleAdvancedFilters() {
        const box = document.getElementById('advancedFiltersBox');
        const icon = document.getElementById('advancedFiltersIcon');
        const label = document.getElementById('advancedFiltersLabel');
        const isHidden = box.classList.toggle('hidden');
        icon.classList.toggle('rotate-180', !isHidden);
        label.textContent = isHidden
            ? 'Tampilkan Filter Lanjutan (Wilayah, Status User, Bank)'
            : 'Sembunyikan Filter Lanjutan';
    }

    // Generate Invoice Modal
    let genDebounceTimer = null;
    function openGenerateModal() {
        document.getElementById('generateInvoiceModal').classList.remove('hidden');
        loadGenerateCandidates();
    }
    function closeGenerateModal() {
        document.getElementById('generateInvoiceModal').classList.add('hidden');
    }
    function debouncedLoadCandidates() {
        clearTimeout(genDebounceTimer);
        genDebounceTimer = setTimeout(loadGenerateCandidates, 350);
    }
    function loadGenerateCandidates() {
        const bulan = document.getElementById('genBulan').value;
        const tahun = document.getElementById('genTahun').value;
        const layanan = document.getElementById('genLayanan').value;
        const search = document.getElementById('genSearchInput').value;
        const tbody = document.getElementById('genCandidatesBody');
        const summary = document.getElementById('genSummaryText');

        tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Memuat kandidat pelanggan...</td></tr>';

        const url = `{{ route('billing.layanan.generate-candidates') }}?bulan=${encodeURIComponent(bulan)}&tahun=${encodeURIComponent(tahun)}&layanan=${encodeURIComponent(layanan)}&search=${encodeURIComponent(search)}`;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                const items = res.data || [];
                summary.textContent = `Ditemukan ${items.length} kandidat pelanggan aktif.`;
                if (!items.length) {
                    tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-slate-400">Tidak ada kandidat pelanggan ditemukan.</td></tr>';
                    return;
                }
                tbody.innerHTML = items.map(item => {
                    let actionHtml = '';
                    if (item.is_generated) {
                        actionHtml = '<span class="inline-flex px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">Sudah Ada</span>';
                    } else {
                        actionHtml = `<button type="button" onclick="submitSingleGenerate('${escapeAttr(item.nomor_internet)}')" class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[10px] font-bold cursor-pointer">Generate</button>`;
                    }
                    const seqBadge = item.is_sequential_valid
                        ? `<span class="text-slate-600">${escapeHtml(item.last_billing)}</span>`
                        : `<span class="text-amber-600 font-semibold">${escapeHtml(item.last_billing)}</span>`;
                    return `<tr class="hover:bg-slate-50">
                        <td class="py-2 px-3">
                            <div class="font-bold text-slate-800">${escapeHtml(item.nama_pelanggan)}</div>
                            <div class="font-mono text-[10px] text-slate-500">#${escapeHtml(item.nomor_internet)}</div>
                        </td>
                        <td class="py-2 px-3">
                            <div class="font-semibold text-slate-700">${escapeHtml(item.layanan)}</div>
                            <div class="text-[10px] text-slate-400">${escapeHtml(item.bandwidth)}</div>
                        </td>
                        <td class="py-2 px-3">${seqBadge}</td>
                        <td class="py-2 px-3 text-right font-mono font-bold text-slate-800">${escapeHtml(item.pending_formatted)}</td>
                        <td class="py-2 px-3 text-center">${actionHtml}</td>
                    </tr>`;
                }).join('');
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-rose-500">Gagal memuat kandidat pelanggan.</td></tr>';
            });
    }
    function submitSingleGenerate(nomorInternet) {
        document.getElementById('genJenis').value = 'single';
        document.getElementById('genNomorInternet').value = nomorInternet;
        document.getElementById('generateInvoiceForm').submit();
    }

    // Detail Invoice Modal
    function openDetailModal(kodeBilling) {
        const modal = document.getElementById('detailInvoiceModal');
        const body = document.getElementById('detailModalBody');
        modal.classList.remove('hidden');
        body.innerHTML = '<div class="py-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Memuat rincian invoice...</div>';

        fetch(`{{ route('billing.layanan.detail.query') }}?kode_billing=${encodeURIComponent(kodeBilling)}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                if (res.error || !res.invoice) {
                    body.innerHTML = `<div class="py-6 text-center text-rose-500">${escapeHtml(res.error || 'Data tidak ditemukan')}</div>`;
                    return;
                }
                const inv = res.invoice;
                const items = res.items || [];
                const logs = res.logs || [];
                const fmtRp = v => 'Rp ' + Number(v || 0).toLocaleString('id-ID');

                let itemsHtml = items.length
                    ? items.map(it => `<div class="flex justify-between py-1.5 border-b border-slate-100"><span>${escapeHtml(it.komponen || it.kode_item)}</span><strong class="font-mono">${fmtRp(it.biaya)}</strong></div>`).join('')
                    : `<div class="flex justify-between py-1.5 border-b border-slate-100"><span>Layanan ${escapeHtml(inv.nama_kategori_bandwith || 'Broadband')} ${escapeHtml(inv.nominal_bandwith || '')} Mbps</span><strong class="font-mono">${fmtRp(inv.total_layanan)}</strong></div>`;

                let logsHtml = logs.length
                    ? logs.map(lg => `<div class="text-[11px] py-1 border-b border-slate-100 flex justify-between gap-2"><span class="text-slate-600">${escapeHtml(lg.note_billing_lay || '-')}</span><span class="text-slate-400 shrink-0">${escapeHtml(lg.date_create || '')}</span></div>`).join('')
                    : '<p class="text-[11px] text-slate-400 italic">Belum ada riwayat log.</p>';

                body.innerHTML = `
                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 grid grid-cols-2 gap-2">
                        <div><span class="text-slate-400 block text-[10px]">No. Invoice</span><strong class="font-mono text-slate-800">${escapeHtml(inv.kode_billing_layanan)}</strong></div>
                        <div><span class="text-slate-400 block text-[10px]">Periode</span><strong class="text-slate-800">${escapeHtml(inv.periode_tagihan || '-')}</strong></div>
                        <div><span class="text-slate-400 block text-[10px]">Pelanggan</span><strong class="text-slate-800">${escapeHtml(inv.nama_pelanggan || '-')}</strong></div>
                        <div><span class="text-slate-400 block text-[10px]">No. Internet</span><strong class="font-mono text-slate-800">#${escapeHtml(inv.nomor_internet || '-')}</strong></div>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-700 mb-1.5 uppercase text-[10px] tracking-wider">Komponen Tagihan</h4>
                        <div class="bg-white border border-slate-200 rounded-xl p-3 space-y-1">
                            ${itemsHtml}
                            <div class="flex justify-between pt-1.5 text-emerald-600"><span>Potongan / Diskon</span><span class="font-mono">-${fmtRp(inv.potongan)}</span></div>
                            <div class="flex justify-between text-rose-600"><span>Denda</span><span class="font-mono">+${fmtRp(inv.denda)}</span></div>
                            <div class="flex justify-between pt-2 border-t border-slate-200 font-extrabold text-slate-900 text-sm"><span>Total Tagihan</span><span class="font-mono">${fmtRp(inv.total_layanan)}</span></div>
                            <div class="flex justify-between text-slate-500 text-[11px]"><span>Sudah Dibayar</span><span class="font-mono">${fmtRp(inv.amount_paid)}</span></div>
                        </div>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-700 mb-1.5 uppercase text-[10px] tracking-wider">Riwayat Aktivitas</h4>
                        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 max-h-36 overflow-y-auto">${logsHtml}</div>
                    </div>
                `;
            })
            .catch(() => {
                body.innerHTML = '<div class="py-6 text-center text-rose-500">Gagal memuat rincian invoice.</div>';
            });
    }
    function closeDetailModal() {
        document.getElementById('detailInvoiceModal').classList.add('hidden');
    }

    // Batch Print Invoices Modal
    let bpItems = [];
    let bpSelected = new Set();

    function openBatchPrintModal() {
        document.body.classList.add('has-modal');
        document.getElementById('batchPrintModal').classList.remove('hidden');
        loadBatchInvoices();
    }
    function closeBatchPrintModal() {
        document.getElementById('batchPrintModal').classList.add('hidden');
        document.body.classList.remove('has-modal');
    }
    function loadBatchInvoices() {
        const bulan = document.getElementById('bpBulan').value;
        const tahun = document.getElementById('bpTahun').value;
        const status = document.getElementById('bpStatus').value;
        const search = document.getElementById('bpSearch').value;
        const tbody = document.getElementById('bpTableBody');

        tbody.innerHTML = '<tr><td colspan="6" class="py-10 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Memuat data invoice...</td></tr>';

        const url = `{{ route('billing.layanan.batch-invoice.search') }}?bulan=${encodeURIComponent(bulan)}&tahun=${encodeURIComponent(tahun)}&status_bayar=${encodeURIComponent(status)}&search=${encodeURIComponent(search)}`;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                bpItems = res.data || [];
                renderBatchTable();
            })
            .catch(() => {
                tbody.innerHTML = '<tr><td colspan="6" class="py-10 text-center text-rose-500">Gagal memuat daftar invoice.</td></tr>';
            });
    }
    function renderBatchTable() {
        const tbody = document.getElementById('bpTableBody');
        if (!bpItems.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-10 text-center text-slate-400">Tidak ada invoice yang ditemukan.</td></tr>';
            updateBatchCounter();
            return;
        }
        tbody.innerHTML = bpItems.map(inv => {
            const checked = bpSelected.has(inv.kode_billing_layanan) ? 'checked' : '';
            const rowBg = bpSelected.has(inv.kode_billing_layanan) ? 'bg-cyan-50/50' : '';
            const rp = 'Rp ' + Number(inv.total_layanan || 0).toLocaleString('id-ID');
            return `<tr class="hover:bg-slate-50 cursor-pointer ${rowBg}" onclick="toggleBatchRow('${escapeAttr(inv.kode_billing_layanan)}')">
                <td class="py-2.5 px-4 text-center" onclick="event.stopPropagation()">
                    <input type="checkbox" ${checked} onchange="toggleBatchRow('${escapeAttr(inv.kode_billing_layanan)}')" class="rounded border-slate-300 text-cyan-600 w-4 h-4 cursor-pointer">
                </td>
                <td class="py-2.5 px-3">
                    <div class="font-bold text-slate-800">${escapeHtml(inv.nama_pelanggan)}</div>
                    <div class="font-mono text-[10px] text-slate-500 mt-0.5">${escapeHtml(inv.kode_billing_layanan)}</div>
                </td>
                <td class="py-2.5 px-3 text-center font-mono text-blue-600 font-semibold">${escapeHtml(inv.nomor_internet)}</td>
                <td class="py-2.5 px-3 text-center text-slate-600 font-medium">${escapeHtml(inv.periode_tagihan)}</td>
                <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800">${rp}</td>
                <td class="py-2.5 px-4 text-center">
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-semibold whitespace-nowrap">${escapeHtml(inv.status_desc)}</span>
                </td>
            </tr>`;
        }).join('');
        updateBatchCounter();
    }
    function toggleBatchRow(kode) {
        if (bpSelected.has(kode)) bpSelected.delete(kode);
        else bpSelected.add(kode);
        renderBatchTable();
    }
    function toggleBatchSelectAll(isChecked) {
        bpItems.forEach(inv => {
            if (isChecked) bpSelected.add(inv.kode_billing_layanan);
            else bpSelected.delete(inv.kode_billing_layanan);
        });
        renderBatchTable();
    }
    function resetBatchSelection() {
        bpSelected.clear();
        document.getElementById('bpSelectAll').checked = false;
        renderBatchTable();
    }
    function updateBatchCounter() {
        document.getElementById('bpSelectedCount').textContent = bpSelected.size;
        document.getElementById('bpResetBtn').classList.toggle('hidden', bpSelected.size === 0);
        const allChecked = bpItems.length > 0 && bpItems.every(i => bpSelected.has(i.kode_billing_layanan));
        document.getElementById('bpSelectAll').checked = allChecked;
    }
    function submitBatchPrint(printAllFiltered) {
        if (!printAllFiltered && bpSelected.size === 0) {
            alert('Pilih minimal satu invoice terlebih dahulu, atau klik "Cetak Semua (Filter Ini)".');
            return;
        }
        document.getElementById('bpKodesInput').value = printAllFiltered ? '' : Array.from(bpSelected).join(',');
        document.getElementById('bpBulanInput').value = document.getElementById('bpBulan').value;
        document.getElementById('bpTahunInput').value = document.getElementById('bpTahun').value;
        document.getElementById('bpStatusInput').value = document.getElementById('bpStatus').value;
        document.getElementById('batchPrintForm').submit();
    }

    // Pay / Approve Modal
    function openPayModal(kodeBilling, namaPelanggan, nominal, noRekening) {
        document.body.classList.add('has-modal');
        document.getElementById('payKodeBillingInput').value = kodeBilling;
        document.getElementById('payKodeText').textContent = kodeBilling;
        document.getElementById('payNamaText').textContent = namaPelanggan;
        document.getElementById('payNominalInput').value = Math.round(Number(nominal || 0));
        document.getElementById('payRefInput').value = '';
        const buktiInput = document.getElementById('payBuktiInput');
        if (buktiInput) buktiInput.value = '';
        document.getElementById('payConfirmModal').classList.remove('hidden');
    }
    function closePayModal() {
        document.getElementById('payConfirmModal').classList.add('hidden');
        document.body.classList.remove('has-modal');
    }

    // Rollback Modal
    function openRollbackModal(kodeBilling, namaPelanggan) {
        document.body.classList.add('has-modal');
        document.getElementById('rbKodeInput').value = kodeBilling;
        document.getElementById('rbKodeText').textContent = kodeBilling;
        document.getElementById('rbNamaText').textContent = namaPelanggan;
        document.getElementById('rollbackModal').classList.remove('hidden');
    }
    function closeRollbackModal() {
        document.getElementById('rollbackModal').classList.add('hidden');
        document.body.classList.remove('has-modal');
    }

    // Delete Modal
    function openDeleteModal(kodeBilling, namaPelanggan) {
        document.body.classList.add('has-modal');
        document.getElementById('delKodeInput').value = kodeBilling;
        document.getElementById('delKodeText').textContent = kodeBilling;
        document.getElementById('delNamaText').textContent = namaPelanggan;
        document.getElementById('deleteBillModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deleteBillModal').classList.add('hidden');
        document.body.classList.remove('has-modal');
    }

    // Adjust Modal

    function openAdjustModal(kodeBilling, namaPelanggan, totalLayanan, potongan, descPotongan, note) {
        document.getElementById('adjustHiddenKodeBilling').value = kodeBilling;
        document.getElementById('adjustKodeBilling').textContent = kodeBilling;
        document.getElementById('adjustNamaPelanggan').textContent = namaPelanggan;
        document.getElementById('adjustTotalLayanan').value = totalLayanan ? parseInt(totalLayanan).toLocaleString('id-ID') : '0';
        document.getElementById('adjustPotongan').value = potongan ? parseInt(potongan).toLocaleString('id-ID') : '0';
        document.getElementById('adjustDescPotongan').value = descPotongan || '';
        document.getElementById('adjustNote').value = note || '';
        document.getElementById('adjustModal').classList.remove('hidden');
    }
    function closeAdjustModal() {
        document.getElementById('adjustModal').classList.add('hidden');
    }

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }
    function escapeAttr(str) {
        return String(str ?? '').replace(/['"\\]/g, '');
    }

    // Simpan posisi scroll & kode invoice sebelum Adjust, dan AJAX tanpa reload untuk Approve / Rollback
    function saveScrollFocus(kode) {
        try {
            sessionStorage.setItem('billingScrollY', String(window.scrollY || window.pageYOffset || 0));
            if (kode) sessionStorage.setItem('billingFocusKode', kode);
        } catch (e) {}
    }

    async function refreshRowAndKpiInPlace(kode) {
        try {
            const resp = await fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const html = await resp.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');

            const newKpi = doc.getElementById('kpiCardsContainer');
            const oldKpi = document.getElementById('kpiCardsContainer');
            if (newKpi && oldKpi) {
                oldKpi.innerHTML = newKpi.innerHTML;
            }

            if (kode) {
                const newRow = Array.from(doc.querySelectorAll('tr[data-kode]')).find(el => el.getAttribute('data-kode') === kode);
                const oldRow = Array.from(document.querySelectorAll('tr[data-kode]')).find(el => el.getAttribute('data-kode') === kode);
                if (newRow && oldRow) {
                    oldRow.innerHTML = newRow.innerHTML;
                    oldRow.classList.add('bg-emerald-50/80');
                    setTimeout(() => oldRow.classList.remove('bg-emerald-50/80'), 2000);
                }
            }
        } catch (e) {
            window.location.reload();
        }
    }

    function handleAjaxActionForm(formEl, closeModalFn, getKodeFn) {
        if (!formEl) return;
        formEl.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = formEl.querySelector('button[type="submit"]');
            const origHtml = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...';
            }

            const kode = getKodeFn();
            try {
                const res = await fetch(formEl.action, {
                    method: 'POST',
                    body: new FormData(formEl),
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Terjadi kesalahan saat memproses data.');
                }

                closeModalFn();
                await refreshRowAndKpiInPlace(kode);

                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil',
                    text: data.message,
                    timer: 2600,
                    showConfirmButton: false,
                    timerProgressBar: true,
                    heightAuto: false,
                    returnFocus: false
                });
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: err.message || 'Gagal memproses permintaan.',
                    confirmButtonColor: '#e11d48',
                    heightAuto: false,
                    returnFocus: false
                });
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origHtml;
                }
            }
        });
    }

    handleAjaxActionForm(
        document.getElementById('payConfirmForm'),
        closePayModal,
        () => document.getElementById('payKodeBillingInput')?.value || ''
    );
    handleAjaxActionForm(
        document.getElementById('rollbackForm'),
        closeRollbackModal,
        () => document.getElementById('rbKodeInput')?.value || ''
    );

    document.getElementById('adjustForm')?.addEventListener('submit', function () {
        saveScrollFocus(document.getElementById('adjustHiddenKodeBilling')?.value || '');
    });

    document.addEventListener('DOMContentLoaded', function () {
        try {
            const focusKode = sessionStorage.getItem('billingFocusKode');
            const savedY = sessionStorage.getItem('billingScrollY');
            if (focusKode) {
                sessionStorage.removeItem('billingFocusKode');
                sessionStorage.removeItem('billingScrollY');
                const rowEl = Array.from(document.querySelectorAll('tr[data-kode]')).find(
                    el => el.getAttribute('data-kode') === focusKode
                );
                if (rowEl) {
                    rowEl.scrollIntoView({ behavior: 'instant', block: 'center' });
                    rowEl.classList.add('bg-emerald-50/80');
                    setTimeout(() => rowEl.classList.remove('bg-emerald-50/80'), 2200);
                } else if (savedY !== null) {
                    window.scrollTo(0, parseInt(savedY, 10) || 0);
                }
            }
        } catch (e) {}
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@if (session('success'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: @json(session('success')),
            timer: 2800,
            showConfirmButton: false,
            timerProgressBar: true
        });
    });
</script>
@endif
@if (session('error'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: @json(session('error')),
            confirmButtonColor: '#e11d48'
        });
    });
</script>
@endif
@endsection

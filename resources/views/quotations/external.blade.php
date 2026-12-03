<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Penawaran CNG — {{ $data['client']['nama'] }} ({{ $data['document']['nomor'] }})</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bumigas-glass.css') }}">
</head>
<body class="external-doc-body">

{{-- Toolbar ramah cetak (tersembunyi otomatis saat print / PDF) --}}
<div class="external-toolbar no-print">
    <div class="doc-toolbar-left">
        <a href="{{ route('quotations.show', $data['document']['id']) }}" class="btn btn-secondary btn-sm">
            &larr; Kembali ke Portal
        </a>
        @if($data['document']['is_price_temporary'])
            <span class="temp-price-badge">{{ $data['document']['price_badge_text'] }}</span>
        @else
            <span class="final-price-badge">{{ $data['document']['price_badge_text'] }}</span>
        @endif
    </div>
    <div class="doc-toolbar-right">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
            Cetak / Simpan PDF
        </button>
    </div>
</div>

{{-- LEMBAR PENAWARAN EKSTERNAL (BERSIH ALA BROSUR — TANPA KACA, TANPA DATA INTERNAL) --}}
<article class="external-sheet" aria-label="Dokumen Penawaran CNG untuk Klien">
    @if(!empty($data['document']['watermark_text']))
        <div class="external-watermark" aria-hidden="true">
            <span>{{ $data['document']['watermark_text'] }}</span>
        </div>
    @endif

    <div class="external-sheet-inner">
        {{-- KOP PERUSAHAAN DARI PENGATURAN --}}
        <header class="doc-letterhead">
            <div>
                <img src="{{ asset('images/logo.png') }}" alt="{{ $data['company']['nama'] }}" class="doc-logo-img">
                <div class="fw-700 text-secondary doc-company-title">
                    {{ $data['company']['nama'] }}
                </div>
                @if(!empty($data['company']['alamat_baris_1']))
                    <div class="xs-text">{{ $data['company']['alamat_baris_1'] }}</div>
                @endif
                @if(!empty($data['company']['alamat_baris_2']))
                    <div class="xs-text">{{ $data['company']['alamat_baris_2'] }}</div>
                @endif
                @if(!empty($data['company']['telepon']) || !empty($data['company']['fax']))
                    <div class="xs-text">
                        @if(!empty($data['company']['telepon']))Telp. {{ $data['company']['telepon'] }}@endif
                        @if(!empty($data['company']['telepon']) && !empty($data['company']['fax'])), @endif
                        @if(!empty($data['company']['fax']))Fax. {{ $data['company']['fax'] }}@endif
                    </div>
                @endif
                @if(!empty($data['company']['email']))
                    <div class="xs-text">Email: {{ $data['company']['email'] }}</div>
                @endif
            </div>

            <div class="text-right">
                <div class="fw-700 text-secondary doc-header-title">
                    PENAWARAN ALTERNATIF CNG
                </div>
                <div class="xs-text doc-header-meta">No. {{ $data['document']['nomor'] }} ({{ $data['document']['version_code'] }})</div>
                <div class="xs-text">Tanggal: {{ $data['document']['tanggal'] }}</div>
                <div class="doc-header-badge">
                    @if($data['document']['is_price_temporary'])
                        <span class="temp-price-badge">HARGA SEMENTARA</span>
                    @else
                        <span class="final-price-badge">PENAWARAN RESMI</span>
                    @endif
                </div>
            </div>
        </header>

        {{-- 1. DATA KLIEN --}}
        <div class="doc-section-bar">DATA KLIEN</div>
        <table class="doc-table">
            <tbody>
                <tr>
                    <td class="fw-500 doc-cell-label-sm">Nama Klien</td>
                    <td class="fw-700 text-secondary">{{ $data['client']['nama'] }}</td>
                </tr>
                <tr>
                    <td class="fw-500">Bergerak di Bidang</td>
                    <td>{{ $data['client']['bidang_usaha'] }}</td>
                </tr>
                <tr>
                    <td class="fw-500">Alamat</td>
                    <td>{{ $data['client']['alamat'] }}</td>
                </tr>
                <tr>
                    <td class="fw-500">- Kota</td>
                    <td>{{ $data['client']['kota'] }}</td>
                </tr>
                <tr>
                    <td class="fw-500">Kontak Person</td>
                    <td>{{ $data['client']['kontak_pic'] }}</td>
                </tr>
                <tr>
                    <td class="fw-500">No. WA / HP</td>
                    <td>{{ $data['client']['no_wa'] }}</td>
                </tr>
            </tbody>
        </table>

        {{-- 2. DATA PEMAKAIAN --}}
        <div class="doc-section-bar">DATA PEMAKAIAN ENERGI</div>
        <table class="doc-table">
            <tbody>
                @if($data['usage']['has_fuel_comparison'])
                <tr>
                    <td class="fw-500 doc-cell-label">Bahan Bakar Saat Ini</td>
                    <td class="fw-600">{{ $data['usage']['current_fuel_name'] }}</td>
                </tr>
                <tr>
                    <td class="fw-500">Volume Pemakaian per Bulan</td>
                    <td class="num fw-600">
                        {{ num_id($data['usage']['current_fuel_volume'], 2, true) }} {{ $data['usage']['current_fuel_unit'] }}
                        @if(!empty($data['usage']['current_fuel_volume_detail']))
                            <div class="xs-text">{{ $data['usage']['current_fuel_volume_detail'] }}</div>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="fw-500">Harga Satuan Bahan Bakar Saat Ini</td>
                    <td class="num">{{ rp_exact($data['usage']['current_fuel_unit_price']) }} /{{ $data['usage']['current_fuel_unit'] }}</td>
                </tr>
                <tr class="row-soft">
                    <td>Total Pengeluaran Bahan Bakar Saat Ini (Per Bulan)</td>
                    <td class="num">{{ rp_exact($data['usage']['current_fuel_total_bulan']) }}</td>
                </tr>
                @endif
                <tr class="row-emphasis">
                    <td rowspan="2" class="doc-cell-emphasis-label">Kebutuhan Energi Setara CNG Per Bulan</td>
                    <td class="num">{{ num_id($data['usage']['mmbtu_bulan'], 4) }} MMBTU</td>
                </tr>
                <tr class="row-emphasis">
                    <td class="num">{{ num_id($data['usage']['m3_bulan'], 2) }} m3</td>
                </tr>
            </tbody>
        </table>

        {{-- 3. ALTERNATIF CNG --}}
        <div class="doc-section-bar">ALTERNATIF CNG</div>
        <table class="doc-table">
            <tbody>
                <tr>
                    <td class="fw-500 doc-cell-label">Kurs Dolar Saat Ini</td>
                    <td class="num fw-600">{{ rp_exact($data['cng_offer']['kurs_usd']) }}</td>
                </tr>
                <tr>
                    <td rowspan="2" class="fw-500">
                        Harga CNG per MMBTU
                        @if($data['document']['is_price_temporary'])
                            <div class="xs-text text-warning fw-600">(HARGA SEMENTARA — menunggu persetujuan akhir)</div>
                        @endif
                    </td>
                    <td class="num fw-600">
                        {{ usd($data['cng_offer']['harga_jual_usd_mmbtu'], 4) }}
                        <span class="xs-text doc-inline-note">(Setara {{ rp_exact($data['cng_offer']['harga_jual_rp_m3']) }} /m3)</span>
                    </td>
                </tr>
                <tr class="row-soft">
                    <td class="num">{{ rp_exact($data['cng_offer']['harga_jual_rp_mmbtu']) }} /MMBTU</td>
                </tr>
                <tr class="row-emphasis">
                    <td>Total Pengeluaran jika Dengan CNG (Per Bulan)</td>
                    <td class="num">{{ rp_exact($data['cng_offer']['biaya_cng_bulan']) }}</td>
                </tr>
            </tbody>
        </table>

        {{-- 4. PERBANDINGAN & PENGHEMATAN KLIEN (JIKA MODE BAHAN BAKAR) --}}
        @if($data['client_savings']['available'])
            <div class="doc-savings-banner {{ $data['client_savings']['is_negative'] ? 'is-negative' : '' }}">
                <div>
                    <div class="xs-text fw-700 doc-savings-kicker">
                        {{ $data['client_savings']['is_negative'] ? 'Selisih Biaya Energi (CNG vs ' . $data['usage']['current_fuel_name'] . ')' : 'Estimasi Penghematan Biaya Bahan Bakar Anda' }}
                    </div>
                    <div class="num fw-700 doc-savings-amount {{ $data['client_savings']['is_negative'] ? 'text-danger' : 'text-success' }}">
                        {{ rp_exact($data['client_savings']['per_bulan']) }} / bulan
                    </div>
                    <div class="xs-text doc-savings-annual">
                        Estimasi per tahun (12 bulan): <strong class="num">{{ rp_exact($data['client_savings']['per_tahun']) }}</strong>
                    </div>
                </div>
                <div class="text-right">
                    <div class="xs-text">Persentase Penghematan</div>
                    <div class="num fw-700 doc-savings-pct {{ $data['client_savings']['is_negative'] ? 'text-danger' : 'text-success' }}">
                        {{ pct_id($data['client_savings']['persen'], 2) }}
                    </div>
                </div>
            </div>
        @endif

        <footer class="doc-footer">
            <div class="xs-text doc-footer-notes">
                <strong>Catatan:</strong>
                <ul class="doc-footer-list">
                    <li>Seluruh nilai pada dokumen ini {{ strtolower($data['cng_offer']['tax_note']) }}.</li>
                    <li>Perhitungan estimasi mengacu pada nilai kalor standar dan volume pemakaian yang disampaikan.</li>
                    @if($data['document']['is_price_temporary'])
                        <li><strong>HARGA SEMENTARA:</strong> Dokumen ini masih berstatus draft dan belum memperoleh persetujuan resmi.</li>
                    @endif
                </ul>
            </div>
            <div class="text-right xs-text">
                <div>Hormat kami,</div>
                <div class="fw-700 text-secondary doc-footer-sign">{{ $data['company']['nama'] }}</div>
            </div>
        </footer>
    </div>
</article>
</body>
</html>

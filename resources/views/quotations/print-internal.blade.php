<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Studi Kelayakan Internal — {{ $quotation->prospect?->nama }} ({{ $quotation->nomor }})</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bumigas-glass.css') }}">
</head>
<body class="external-doc-body">

<div class="external-toolbar no-print">
    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('quotations.show', $quotation) }}" class="btn btn-secondary btn-sm">&larr; Kembali ke Detail</a>
        <span class="status-chip status-danger">INTERNAL — JANGAN DIBAGIKAN KE KLIEN</span>
        @if($quotation->isPriceTemporary())
            <span class="temp-price-badge">HARGA SEMENTARA</span>
        @endif
    </div>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Cetak / Simpan PDF Internal</button>
</div>

<article class="external-sheet">
    @if($quotation->isPriceTemporary())
        <div class="external-watermark" aria-hidden="true">
            <span>DRAFT — BELUM DISETUJUI</span>
        </div>
    @endif

    <div class="external-sheet-inner">
        <header class="doc-letterhead">
            <div>
                <img src="{{ asset('images/logo.png') }}" alt="{{ $company['nama'] }}" style="height: 44px; width: auto; margin-bottom: 8px;">
                <div class="fw-700 text-secondary">{{ $company['nama'] }}</div>
                <div class="xs-text">{{ $company['alamat_baris_1'] }} &middot; {{ $company['alamat_baris_2'] }}</div>
            </div>
            <div class="text-right">
                <div class="fw-700 text-danger" style="font-size: 0.78rem; letter-spacing: 0.05em;">DOKUMEN INTERNAL — RAHASIA</div>
                <div class="fw-700 text-secondary" style="font-size: 1.05rem;">STUDI KELAYAKAN PENAWARAN CNG</div>
                <div class="xs-text">{{ $quotation->nomor }} ({{ $quotation->versionCode() }}) &middot; Status: {{ $quotation->statusLabel() }}</div>
            </div>
        </header>

        <div class="doc-section-bar">DATA KLIEN &amp; PEMAKAIAN</div>
        <table class="doc-table">
            <tbody>
                <tr><td style="width: 44%;">Nama Klien / Judul</td><td class="fw-700 text-secondary">{{ $quotation->prospect?->nama }} — {{ $quotation->judul }}</td></tr>
                <tr><td>Kota / Jarak Sekali Jalan</td><td>{{ $quotation->lokasi_kota ?: '-' }} &middot; <strong class="num">{{ num_id($quotation->jarak_km, 2) }} km</strong> ({{ $quotation->jarak_source }})</td></tr>
                @if($quotation->input_mode === 'fuel')
                    <tr><td>Bahan Bakar Sekarang</td><td>{{ $quotation->fuelReference?->nama }}: <strong class="num">{{ num_id($quotation->fuel_volume_bulan, 2) }} {{ $quotation->fuelReference?->satuan }}</strong> &times; {{ rp_exact($quotation->fuel_harga_satuan) }} = <strong class="num">{{ rp_exact($quotation->calc_biaya_bbm_sekarang_bulan) }}</strong></td></tr>
                @endif
                <tr class="row-soft"><td>Kebutuhan Energi / Volume CNG per Bulan</td><td class="num">{{ num_id($quotation->calc_mmbtu_bulan, 4) }} MMBTU &nbsp;/&nbsp; {{ num_id($quotation->calc_m3_bulan, 4) }} m3 ({{ num_id($quotation->calc_m3_per_jam, 2) }} m3/jam)</td></tr>
            </tbody>
        </table>

        <div class="doc-section-bar">ALTERNATIF CNG (OMZET TANPA PPN)</div>
        <table class="doc-table">
            <tbody>
                <tr><td style="width: 44%;">Kurs Dolar Saat Ini</td><td class="num fw-600">{{ rp_exact($quotation->kurs_usd) }}</td></tr>
                <tr><td>Faktor Konversi Volume / Harga</td><td class="num">{{ num_id($quotation->faktor_volume, 2) }} / {{ num_id($quotation->faktor_harga, 2) }} m3/MMBTU</td></tr>
                <tr><td>Harga CNG per MMBTU ({{ $quotation->isPriceTemporary() ? 'HARGA SEMENTARA' : 'FINAL' }})</td><td class="num fw-600">{{ usd($quotation->calc_harga_jual_usd_mmbtu, 4) }} &nbsp;|&nbsp; {{ rp_exact($quotation->calc_harga_jual_rp_mmbtu) }} &nbsp;|&nbsp; ({{ rp_exact($quotation->harga_jual_rp_m3) }}/m3)</td></tr>
                <tr class="row-emphasis"><td>Total Pengeluaran Klien dengan CNG / Omzet (Per Bulan)</td><td class="num">{{ rp_exact($quotation->calc_biaya_cng_klien_bulan) }}</td></tr>
                @if($quotation->calc_penghematan_klien_bulan !== null)
                    <tr>
                        <td class="fw-600">Penghematan Klien (BBM Sekarang &minus; CNG)</td>
                        <td class="num fw-700 {{ $quotation->hasNegativeClientSavings() ? 'text-danger' : 'text-success' }}">
                            {{ rp_exact($quotation->calc_penghematan_klien_bulan) }} ({{ pct_id($quotation->calc_penghematan_klien_persen, 2) }})
                            @if($quotation->hasNegativeClientSavings()) — PERINGATAN NEGATIF @endif
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>

        <div class="doc-section-bar">OPERASIONAL PT. BMS — NATURAL GAS</div>
        <table class="doc-table">
            <tbody>
                <tr><td style="width: 44%;">Harga Beli Natural Gas per MMBTU (USD)</td><td class="num">{{ usd($quotation->harga_beli_usd_mmbtu, 4) }} <span class="xs-text">({{ rp_exact($hargaBeliRpM3) }}/m3)</span></td></tr>
                <tr><td>Harga Pokok Produksi per MMBTU (USD)</td><td class="num">{{ usd($totalHppUsd, 4) }} <span class="xs-text">(HPP tambahan: {{ usd($quotation->hpp_usd_mmbtu, 4) }})</span></td></tr>
                <tr class="row-soft"><td>Margin per MMBTU</td><td class="num">{{ usd($quotation->calc_margin_usd_mmbtu, 4) }} &nbsp;|&nbsp; {{ rp_exact($quotation->calc_margin_rp_mmbtu) }}</td></tr>
                <tr class="row-emphasis"><td>Margin Kotor per Bulan</td><td class="num">{{ rp_exact($quotation->calc_margin_kotor_bulan) }}</td></tr>
            </tbody>
        </table>

        <div class="doc-section-bar">PENGELUARAN PT. BMS (PER BULAN)</div>
        <table class="doc-table">
            <tbody>
                @foreach($quotation->costItems as $item)
                <tr>
                    <td style="width: 58%;">
                        {{ $item->nama }}
                        @if($item->penerima_fee)<span class="xs-text"> ({{ $item->penerima_fee }})</span>@endif
                    </td>
                    <td class="num xs-text">{{ num_id($item->qty, 2, true) }} &times; {{ rp($item->tarif, 0) }}</td>
                    <td class="num fw-600">{{ rp_exact($item->total) }}</td>
                </tr>
                @endforeach
                <tr class="row-emphasis">
                    <td colspan="2">Total Pengeluaran PT. BMS</td>
                    <td class="num">{{ rp_exact($quotation->calc_total_biaya_bulan) }}</td>
                </tr>
            </tbody>
        </table>

        <div class="doc-savings-banner {{ (float) $quotation->calc_untung_bersih_bulan < 0 ? 'is-negative' : '' }}">
            <div>
                <div class="xs-text fw-700">UNTUNG BERSIH (SAVING untuk PT. BMS)</div>
                <div class="num fw-700 {{ (float) $quotation->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}" style="font-family: var(--font-headings); font-size: 1.55rem;">
                    {{ rp_exact($quotation->calc_untung_bersih_bulan) }}
                </div>
                <div class="xs-text">Break-Even Harga Jual: <strong class="num">{{ rp_exact($quotation->calc_breakeven_rp_m3) }} /m3</strong></div>
            </div>
            <div class="text-right">
                <div class="xs-text">Margin Bersih</div>
                <div class="num fw-700 {{ (float) $quotation->calc_margin_persen < 0 ? 'text-danger' : 'text-success' }}" style="font-family: var(--font-headings); font-size: 1.65rem;">
                    {{ pct_id($quotation->calc_margin_persen, 2) }}
                </div>
            </div>
        </div>

        {{-- BLOK TANDA TANGAN PERSETUJUAN --}}
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 28px; text-align: center; font-size: 0.82rem;">
            <div>
                <div class="text-muted">Diajukan oleh (Marketing)</div>
                <div style="height: 52px;"></div>
                <div class="fw-600 text-secondary" style="border-top: 1px solid var(--color-border); padding-top: 6px;">{{ $quotation->creator?->name }}</div>
            </div>
            <div>
                <div class="text-muted">Diperiksa oleh (Finance)</div>
                <div style="height: 52px;"></div>
                <div class="fw-600 text-secondary" style="border-top: 1px solid var(--color-border); padding-top: 6px;">Tim Finance / Keuangan</div>
            </div>
            <div>
                <div class="text-muted">Disetujui oleh (Manajemen)</div>
                <div style="height: 52px;"></div>
                <div class="fw-600 text-secondary" style="border-top: 1px solid var(--color-border); padding-top: 6px;">{{ $quotation->approver?->name ?? 'Manajemen PT. BMS' }}</div>
            </div>
        </div>
    </div>
</article>
</body>
</html>

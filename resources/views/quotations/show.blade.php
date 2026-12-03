@extends('layouts.app')

@section('title', $quotation->nomor . ' (' . $quotation->versionCode() . ') — ' . ($quotation->prospect?->nama ?? $quotation->judul))

@section('internal_ribbon')
<div class="internal-ribbon glass-dark">
    <div class="internal-ribbon-left">
        <span class="internal-ribbon-pill">INTERNAL</span>
        <span>INTERNAL — jangan dibagikan ke klien &middot; Buka "Tampilan Eksternal" untuk versi klien</span>
    </div>
    <div>
        @if($quotation->isPriceTemporary())
            <span class="temp-price-badge">HARGA SEMENTARA — BELUM DISETUJUI MANAJEMEN</span>
        @else
            <span class="final-price-badge">HARGA DISETUJUI MANAJEMEN</span>
        @endif
    </div>
</div>
@endsection

@section('breadcrumb')
    <a href="{{ route('quotations.index') }}">Daftar Penawaran</a>
    <span>/</span>
    <span>{{ $quotation->nomor }} ({{ $quotation->versionCode() }})</span>
@endsection

@section('content')
{{-- HEADER + AKSI UTAMA --}}
<div class="page-header">
    <div>
        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 6px;">
            <span class="version-pill">{{ $quotation->nomor }} &middot; {{ $quotation->versionCode() }}</span>
            <span class="status-chip status-{{ $quotation->statusTone() }}">{{ $quotation->statusLabel() }}</span>
            @if($quotation->isPriceTemporary())
                <span class="temp-price-badge">HARGA SEMENTARA</span>
            @else
                <span class="final-price-badge">HARGA FINAL</span>
            @endif
            @if(!$quotation->is_latest_version)
                <span class="status-chip status-neutral">Arsip Hanya-Baca</span>
            @endif
        </div>
        <h1 class="page-title with-underline">{{ $quotation->judul }}</h1>
        <p class="page-subtitle">
            Klien: <strong>{{ $quotation->prospect?->nama }}</strong> ({{ $quotation->lokasi_kota ?: ($quotation->prospect?->kota ?: '-') }})
            &middot; Dibuat oleh <strong>{{ $quotation->creator?->name }}</strong>
            &middot; Diperbarui {{ tgl_id($quotation->updated_at, true) }}
        </p>
    </div>

    <div class="page-actions">
        <a href="{{ route('quotations.external', $quotation) }}" class="btn btn-secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            Tampilan Eksternal (Klien)
        </a>
        @if($canInternal)
            <a href="{{ route('quotations.print-internal', $quotation) }}" class="btn btn-ghost">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Cetak Internal
            </a>
        @endif
        @can('update', $quotation)
            <a href="{{ route('quotations.edit', $quotation) }}" class="btn btn-primary">Ubah Draft</a>
        @endcan
    </div>
</div>

{{-- SWITCHER VERSI (v1, v2, ...) --}}
@if($versions->count() > 1)
<div class="glass-card" style="padding: 12px 18px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
    <div class="small-label fw-600 text-secondary">Riwayat Versi Dokumen {{ $quotation->nomor }}:</div>
    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
        @foreach($versions as $ver)
            <a href="{{ route('quotations.show', $ver) }}"
               class="btn btn-sm {{ $ver->id === $quotation->id ? 'btn-primary' : 'btn-secondary' }}">
                {{ $ver->versionCode() }} ({{ $ver->statusLabel() }})
            </a>
        @endforeach
    </div>
</div>
@endif

{{-- PERINGATAN PENGHEMATAN KLIEN NEGATIF (HANYA INTERNAL, JANGAN DISEMBUNYIKAN!) --}}
@if($quotation->hasNegativeClientSavings())
<div class="alert alert-danger" role="alert">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    <div>
        <strong>PERINGATAN PENGHEMATAN KLIEN NEGATIF ({{ rp_exact($quotation->calc_penghematan_klien_bulan) }} / bulan, {{ pct_id($quotation->calc_penghematan_klien_persen, 2) }}):</strong>
        Biaya CNG bulanan klien ({{ rp_exact($quotation->calc_biaya_cng_klien_bulan) }}) lebih mahal dibandingkan biaya bahan bakar klien saat ini ({{ rp_exact($quotation->calc_biaya_bbm_sekarang_bulan) }}). Evaluasi ulang harga jual atau kelayakan prospek sebelum dilanjutkan.
    </div>
</div>
@endif

{{-- STEPPER ALUR PERSETUJUAN + PANEL AKSI PERAN --}}
@php
    $steps = [
        ['key' => 'draft', 'label' => 'Draft'],
        ['key' => 'diajukan', 'label' => 'Diajukan'],
        ['key' => 'review_finance', 'label' => 'Review Finance'],
        ['key' => 'acc_finance', 'label' => 'ACC Finance'],
        ['key' => 'menunggu_manajemen', 'label' => 'Menunggu Manajemen'],
        ['key' => 'disetujui', 'label' => $quotation->status === 'ditolak' ? 'Ditolak' : 'Disetujui'],
    ];
    $orderMap = [
        'draft' => 0,
        'diajukan' => 1,
        'review_finance' => 2,
        'revisi' => 2,
        'acc_finance' => 3,
        'menunggu_manajemen' => 4,
        'disetujui' => 5,
        'ditolak' => 5,
    ];
    $currIdx = $orderMap[$quotation->status] ?? 0;
@endphp

<section class="glass-card" style="padding: 18px 22px; margin-bottom: 20px;">
    <div class="workflow-stepper" aria-label="Tahap Persetujuan Penawaran">
        @foreach($steps as $i => $st)
            @php
                $nodeClass = '';
                if ($quotation->status === 'ditolak' && $i === 5) {
                    $nodeClass = 'is-danger';
                } elseif ($quotation->status === 'revisi' && $i === 2) {
                    $nodeClass = 'is-danger';
                } elseif ($i < $currIdx || ($quotation->status === 'disetujui' && $i === 5)) {
                    $nodeClass = 'is-done';
                } elseif ($i === $currIdx) {
                    $nodeClass = 'is-active';
                }
            @endphp
            <div class="stepper-node {{ $nodeClass }}">
                <span class="stepper-dot">{{ $nodeClass === 'is-done' ? '✓' : ($i + 1) }}</span>
                <div>
                    <div class="fw-600" style="font-size: 0.8rem; color: var(--color-dark-text);">
                        {{ $quotation->status === 'revisi' && $i === 2 ? 'Perlu Revisi' : $st['label'] }}
                    </div>
                </div>
                @if($i < count($steps) - 1)
                    <span class="stepper-line"></span>
                @endif
            </div>
        @endforeach
    </div>

    {{-- TOMBOL AKSI WORKFLOW SESUAI PERAN & STATUS --}}
    <div class="divider-top-soft" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
        <div class="xs-text">
            @if($quotation->isReadOnly())
                Dokumen dalam status <strong>{{ $quotation->statusLabel() }}</strong> bersifat <strong>hanya-baca</strong>.
                @if($quotation->status === 'revisi' && $quotation->is_latest_version)
                    Buat versi baru untuk memperbaiki sesuai catatan Finance.
                @endif
            @else
                Draft masih dapat diubah. Tekan <strong>Ajukan ke Finance</strong> apabila angka sudah siap direview.
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            @can('submit', $quotation)
                <form action="{{ route('quotations.submit', $quotation) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-accent">Ajukan ke Finance</button>
                </form>
            @endcan

            @can('createRevision', $quotation)
                <form action="{{ route('quotations.create-revision', $quotation) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        Buat Versi Revisi (v{{ $quotation->version + 1 }})
                    </button>
                </form>
            @endcan

            @can('financeReview', $quotation)
                @if($quotation->status === 'diajukan')
                    <form action="{{ route('quotations.start-review', $quotation) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-secondary">Mulai Review</button>
                    </form>
                @endif
                @if(in_array($quotation->status, ['diajukan', 'review_finance'], true))
                    <button type="button" class="btn btn-accent" data-modal-open="modalFinanceApprove">ACC Finance</button>
                    <button type="button" class="btn btn-danger" data-modal-open="modalFinanceRevision">Minta Revisi</button>
                @elseif($quotation->status === 'acc_finance')
                    <form action="{{ route('quotations.send-management', $quotation) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary">Teruskan ke Manajemen</button>
                    </form>
                @endif
            @endcan

            @can('managementDecide', $quotation)
                <button type="button" class="btn btn-accent" data-modal-open="modalMgmtApprove">Accept (Setujui)</button>
                <button type="button" class="btn btn-danger" data-modal-open="modalMgmtReject">Decline (Tolak)</button>
            @endcan
        </div>
    </div>
</section>

{{-- TABS: RINGKASAN | BIAYA | RIWAYAT --}}
<nav class="tabs-bar" aria-label="Tab Detail Penawaran">
    <a href="{{ route('quotations.show', ['quotation' => $quotation, 'tab' => 'ringkasan']) }}"
       class="tab-link {{ $activeTab === 'ringkasan' ? 'is-active' : '' }}">Ringkasan Kelayakan</a>
    @if($canInternal)
        <a href="{{ route('quotations.show', ['quotation' => $quotation, 'tab' => 'biaya']) }}"
           class="tab-link {{ $activeTab === 'biaya' ? 'is-active' : '' }}">Biaya Operasional &amp; Sensitivitas</a>
    @endif
    <a href="{{ route('quotations.show', ['quotation' => $quotation, 'tab' => 'riwayat']) }}"
       class="tab-link {{ $activeTab === 'riwayat' ? 'is-active' : '' }}">Riwayat Status ({{ $quotation->events->count() }})</a>
</nav>

{{-- TAB 1: RINGKASAN --}}
@if($activeTab === 'ringkasan')
    {{-- KPI RINGKASAN --}}
    <section class="kpi-grid">
        <article class="glass-card kpi-card">
            <span class="kpi-label">Biaya CNG Klien / Bln (Omzet)</span>
            <div class="kpi-value" style="font-size: 1.32rem;">{{ rp_exact($quotation->calc_biaya_cng_klien_bulan) }}</div>
            <div class="xs-text">Harga Jual: <strong class="num">{{ rp($quotation->harga_jual_rp_m3, 0) }}/m3</strong> ({{ usd($quotation->calc_harga_jual_usd_mmbtu, 4) }}/MMBTU)</div>
        </article>

        <article class="glass-card kpi-card">
            <span class="kpi-label">PENGHEMATAN KLIEN / Bln</span>
            @if($quotation->calc_penghematan_klien_bulan !== null)
                <div class="kpi-value {{ $quotation->hasNegativeClientSavings() ? 'text-danger' : 'text-success' }}" style="font-size: 1.32rem;">
                    {{ rp_exact($quotation->calc_penghematan_klien_bulan) }}
                </div>
                <div class="xs-text {{ $quotation->hasNegativeClientSavings() ? 'text-danger fw-600' : 'text-success fw-600' }}">
                    {{ pct_id($quotation->calc_penghematan_klien_persen, 2) }} dari {{ $quotation->fuelReference?->nama }} ({{ rp($quotation->calc_biaya_bbm_sekarang_bulan) }})
                </div>
            @else
                <div class="kpi-value text-muted" style="font-size: 1.15rem;">Mode Langsung m3</div>
                <div class="xs-text">Tanpa input bahan bakar pembanding</div>
            @endif
        </article>

        @if($canInternal)
        <article class="glass-card kpi-card">
            <span class="kpi-label">UNTUNG BERSIH PT. BMS (SAVING)</span>
            <div class="kpi-value {{ (float) $quotation->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 1.32rem;">
                {{ rp_exact($quotation->calc_untung_bersih_bulan) }}
            </div>
            <div class="xs-text">
                Margin Bersih: <strong class="num">{{ pct_id($quotation->calc_margin_persen, 2) }}</strong> &middot;
                Margin Kotor: <span class="num">{{ rp_exact($quotation->calc_margin_kotor_bulan) }}</span>
            </div>
        </article>

        <article class="glass-card kpi-card">
            <span class="kpi-label">Total Biaya Operasional &amp; Break-Even</span>
            <div class="kpi-value" style="font-size: 1.32rem;">{{ rp_exact($quotation->calc_total_biaya_bulan) }}</div>
            <div class="xs-text">
                Break-Even Jual: <strong class="num text-secondary">{{ rp_exact($quotation->calc_breakeven_rp_m3) }}/m3</strong>
            </div>
        </article>
        @else
        <article class="glass-card kpi-card">
            <span class="kpi-label">Kebutuhan Energi / Bulan</span>
            <div class="kpi-value" style="font-size: 1.32rem;">{{ num_id($quotation->calc_mmbtu_bulan, 4) }} MMBTU</div>
            <div class="xs-text">{{ num_id($quotation->calc_m3_bulan, 2) }} m3/bln ({{ num_id($quotation->calc_m3_per_jam, 2) }} m3/jam)</div>
        </article>
        <article class="glass-card kpi-card">
            <span class="kpi-label">Kapasitas PRS</span>
            <div class="kpi-value" style="font-size: 1.15rem;">{{ $quotation->prsTariff?->nama ?? ($recommendedPrs?->nama ?? '-') }}</div>
            <div class="xs-text">Operasi {{ num_id($quotation->jam_operasi_hari, 0) }} jam/hari &times; {{ $quotation->hari_operasi_bulan }} hari</div>
        </article>
        @endif
    </section>

    <div class="grid-12">
        {{-- KIRI: PARAMETER KLIEN & ENERGI --}}
        <section class="glass-dense col-span-6">
            <div class="card-header">
                <h2 class="card-title">Data Klien &amp; Kebutuhan Energi</h2>
            </div>
            <div class="card-body">
                <div class="sim-metric-list">
                    <div class="sim-metric-row"><span class="text-muted">Nama Klien</span><strong class="text-right">{{ $quotation->prospect?->nama }}</strong></div>
                    <div class="sim-metric-row"><span class="text-muted">Bidang Usaha</span><span class="text-right">{{ $quotation->prospect?->bidang_usaha ?: '-' }}</span></div>
                    <div class="sim-metric-row"><span class="text-muted">Alamat &amp; Kota</span><span class="text-right">{{ $quotation->lokasi_alamat ?: ($quotation->prospect?->alamat ?: '-') }} ({{ $quotation->lokasi_kota ?: ($quotation->prospect?->kota ?: '-') }})</span></div>
                    <div class="sim-metric-row"><span class="text-muted">Kontak PIC / No. WA</span><span class="text-right">{{ $quotation->prospect?->kontak_pic ?: '-' }} &middot; {{ $quotation->prospect?->no_wa ?: '-' }}</span></div>
                    <div class="sim-metric-row">
                        <span class="text-muted">Jarak Sekali Jalan</span>
                        <span class="text-right num fw-600">
                            {{ num_id($quotation->jarak_km, 2) }} km
                            <span class="xs-text">({{ $quotation->jarak_source === 'google' ? 'Google Maps' : 'Manual' }})</span>
                        </span>
                    </div>
                    <div class="sim-metric-row"><span class="text-muted">Mode Input</span><strong class="text-right">{{ $quotation->input_mode === 'fuel' ? 'Mode (a) Bahan Bakar Saat Ini' : 'Mode (b) Langsung m3 CNG/bln' }}</strong></div>

                    @if($quotation->input_mode === 'fuel')
                        <div class="sim-metric-row">
                            <span class="text-muted">Bahan Bakar Saat Ini</span>
                            <strong class="text-right">{{ $quotation->fuelReference?->nama }} ({{ num_id($quotation->fuelReference?->btu_per_unit, 0) }} BTU/{{ $quotation->fuelReference?->satuan }})</strong>
                        </div>
                        <div class="sim-metric-row">
                            <span class="text-muted">Volume / Bulan</span>
                            <strong class="text-right num">{{ num_id($quotation->fuel_volume_bulan, 2) }} {{ $quotation->fuelReference?->satuan }}</strong>
                        </div>
                        @if($quotation->fuel_volume_detail)
                            <div class="sim-metric-row"><span class="text-muted">Rincian Volume</span><span class="text-right xs-text">{{ $quotation->fuel_volume_detail }}</span></div>
                        @endif
                        <div class="sim-metric-row">
                            <span class="text-muted">Harga Satuan Sekarang</span>
                            <span class="text-right num">{{ rp_exact($quotation->fuel_harga_satuan) }} /{{ $quotation->fuelReference?->satuan }}</span>
                        </div>
                        <div class="sim-metric-row">
                            <span class="text-muted">Total Biaya BBM Sekarang</span>
                            <strong class="text-right num text-secondary">{{ rp_exact($quotation->calc_biaya_bbm_sekarang_bulan) }}</strong>
                        </div>
                    @endif

                    <div class="sim-metric-row"><span class="text-muted">Kebutuhan MMBTU / Bulan</span><strong class="text-right num">{{ num_id($quotation->calc_mmbtu_bulan, 4) }} MMBTU</strong></div>
                    <div class="sim-metric-row"><span class="text-muted">Kebutuhan CNG / Bulan</span><strong class="text-right num">{{ num_id($quotation->calc_m3_bulan, 6, true) }} m3</strong></div>
                    <div class="sim-metric-row">
                        <span class="text-muted">Kebutuhan per Jam</span>
                        <span class="text-right num fw-600">
                            {{ num_id($quotation->calc_m3_per_jam, 2) }} m3/jam
                            <span class="xs-text">({{ num_id($quotation->jam_operasi_hari, 0) }} jam/hari &times; {{ $quotation->hari_operasi_bulan }} hari)</span>
                        </span>
                    </div>
                    <div class="sim-metric-row">
                        <span class="text-muted">Rekomendasi / Pilihan PRS</span>
                        <span class="text-right fw-600">{{ $quotation->prsTariff?->nama ?? ($recommendedPrs?->nama ?? '-') }}</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- KANAN: PARAMETER HARGA & MARGIN INTERNAL --}}
        <section class="glass-dense col-span-6">
            <div class="card-header">
                <h2 class="card-title">{{ $canInternal ? 'Struktur Harga & Profitabilitas Internal' : 'Struktur Harga CNG' }}</h2>
                @if($quotation->isPriceTemporary())
                    <span class="temp-price-badge">HARGA SEMENTARA</span>
                @endif
            </div>
            <div class="card-body">
                <div class="sim-metric-list">
                    <div class="sim-metric-row"><span class="text-muted">Kurs USD</span><strong class="text-right num">{{ rp_exact($quotation->kurs_usd) }}</strong></div>
                    <div class="sim-metric-row"><span class="text-muted">Faktor Volume / Faktor Harga</span><span class="text-right num">{{ num_id($quotation->faktor_volume, 2) }} / {{ num_id($quotation->faktor_harga, 2) }} m3/MMBTU</span></div>
                    <div class="sim-metric-row"><span class="text-muted">Harga Jual CNG (Rp/m3)</span><strong class="text-right num">{{ rp_exact($quotation->harga_jual_rp_m3) }}</strong></div>
                    <div class="sim-metric-row"><span class="text-muted">Harga Jual CNG (USD/MMBTU)</span><strong class="text-right num">{{ usd($quotation->calc_harga_jual_usd_mmbtu, 4) }}</strong></div>
                    <div class="sim-metric-row"><span class="text-muted">Harga Jual CNG (Rp/MMBTU)</span><span class="text-right num">{{ rp_exact($quotation->calc_harga_jual_rp_mmbtu) }}</span></div>
                    <div class="sim-metric-row"><span class="text-muted">Omzet / Biaya CNG Klien (tanpa PPN)</span><strong class="text-right num text-secondary">{{ rp_exact($quotation->calc_biaya_cng_klien_bulan) }}</strong></div>

                    @if($canInternal)
                        <div class="sim-metric-row"><span class="text-muted">Harga Beli Natural Gas (USD/MMBTU)</span><strong class="text-right num">{{ usd($quotation->harga_beli_usd_mmbtu, 4) }}</strong></div>
                        <div class="sim-metric-row"><span class="text-muted">HPP Tambahan (USD/MMBTU)</span><span class="text-right num">{{ usd($quotation->hpp_usd_mmbtu, 4) }}</span></div>
                        <div class="sim-metric-row"><span class="text-muted">Margin per MMBTU</span><strong class="text-right num">{{ usd($quotation->calc_margin_usd_mmbtu, 4) }} ({{ rp_exact($quotation->calc_margin_rp_mmbtu) }})</strong></div>
                        <div class="sim-metric-row"><span class="text-muted">Margin Kotor / Bulan</span><strong class="text-right num">{{ rp_exact($quotation->calc_margin_kotor_bulan) }}</strong></div>
                        <div class="sim-metric-row"><span class="text-muted">Total Biaya Operasional PT. BMS</span><strong class="text-right num">{{ rp_exact($quotation->calc_total_biaya_bulan) }}</strong></div>
                        <div class="sim-metric-row">
                            <span class="fw-700 text-secondary">UNTUNG BERSIH / Bulan (SAVING PT. BMS)</span>
                            <strong class="text-right num {{ (float) $quotation->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 1.05rem;">
                                {{ rp_exact($quotation->calc_untung_bersih_bulan) }} ({{ pct_id($quotation->calc_margin_persen, 2) }})
                            </strong>
                        </div>
                        <div class="sim-metric-row">
                            <span class="text-muted">Harga Jual Break-Even (Untung = 0)</span>
                            <strong class="text-right num text-secondary">{{ rp_exact($quotation->calc_breakeven_rp_m3) }} /m3</strong>
                        </div>
                    @endif
                </div>

                @if($quotation->catatan_marketing)
                    <div style="margin-top: 16px; padding: 12px 14px; border-radius: var(--radius-md); background: var(--color-light-gray); border: 1px solid var(--color-border);">
                        <div class="xs-text fw-600 text-secondary" style="margin-bottom: 4px;">Catatan Marketing</div>
                        <div style="font-size: 0.85rem;">{{ $quotation->catatan_marketing }}</div>
                    </div>
                @endif
            </div>
        </section>
    </div>

{{-- TAB 2: BIAYA OPERASIONAL & SENSITIVITAS (INTERNAL ONLY) --}}
@elseif($activeTab === 'biaya' && $canInternal)
    <section class="glass-dense" style="overflow: hidden; margin-bottom: 22px;">
        <div class="card-header">
            <div>
                <h2 class="card-title">Rincian Item Biaya Operasional PT. BMS per Bulan</h2>
                <div class="card-subtitle">
                    Basis GTM: {{ $gtmCostLabel }} &middot; Solar &amp; Ritase: {{ $quotation->solar_mode === 'otomatis' ? 'Otomatis (' . num_id($quotation->jarak_km, 1) . ' km, ' . num_id($quotation->solar_km_per_liter, 1) . ' km/L, ' . rp($quotation->solar_harga_liter) . '/L, makan ' . rp($quotation->solar_uang_makan) . ', ' . $quotation->solar_hari . ' hari x ' . num_id($quotation->solar_jumlah_unit, 1, true) . ' ' . $solarMultiplierLabel . ')' : 'Manual (' . rp($quotation->solar_tarif_harian) . '/hari x ' . $quotation->solar_hari . ' hari)' }}
                </div>
            </div>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Nama Item Biaya</th>
                        <th>Basis</th>
                        <th class="num">Qty</th>
                        <th class="num">Tarif (Rp)</th>
                        <th>Keterangan / Penerima Fee</th>
                        <th class="num">Total / Bulan (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($quotation->costItems as $item)
                        <tr>
                            <td><span class="version-pill">{{ $item->categoryLabel() }}</span></td>
                            <td class="fw-600">{{ $item->nama }}</td>
                            <td>{{ $item->basisLabel() }}</td>
                            <td class="num">{{ num_id($item->qty, 4, true) }}</td>
                            <td class="num">{{ rp_exact($item->tarif) }}</td>
                            <td class="xs-text">
                                @if($item->penerima_fee)
                                    Penerima: <strong>{{ $item->penerima_fee }}</strong>
                                @elseif($item->is_manual_override)
                                    Override manual
                                @else
                                    —
                                @endif
                            </td>
                            <td class="num fw-600">{{ rp_exact($item->total) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted" style="padding: 24px;">Belum ada rincian biaya.</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right">Total Pengeluaran PT. BMS per Bulan</td>
                        <td class="num">{{ rp_exact($quotation->calc_total_biaya_bulan) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    {{-- TABEL SENSITIVITAS (KURS, HARGA BELI, VOLUME) --}}
    @if($sensitivity)
    <div class="grid-12">
        <section class="glass-dense col-span-4" style="overflow: hidden;">
            <div class="card-header">
                <div>
                    <h3 class="card-title" style="font-size: 1rem;">Sensitivitas Kurs USD</h3>
                    <div class="xs-text">Dampak fluktuasi kurs (&plusmn;5%, &plusmn;10%)</div>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table is-compact">
                    <thead>
                        <tr>
                            <th>Skenario</th>
                            <th class="num">Kurs</th>
                            <th class="num">Untung Bersih</th>
                            <th class="num">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sensitivity['kurs'] as $row)
                            <tr class="{{ $row['is_base'] ? 'row-highlight' : '' }}">
                                <td>{{ $row['label'] }}</td>
                                <td class="num">{{ rp($row['parameter'], 0, false) }}</td>
                                <td class="num {{ (float) $row['untung'] < 0 ? 'text-danger' : 'text-success' }}">{{ rp($row['untung']) }}</td>
                                <td class="num">{{ pct_id($row['margin_persen'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-dense col-span-4" style="overflow: hidden;">
            <div class="card-header">
                <div>
                    <h3 class="card-title" style="font-size: 1rem;">Sensitivitas Harga Beli Gas</h3>
                    <div class="xs-text">Perubahan &plusmn;US$ 0,50 &amp; &plusmn;US$ 1,00 /MMBTU</div>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table is-compact">
                    <thead>
                        <tr>
                            <th>Skenario</th>
                            <th class="num">Beli (US$)</th>
                            <th class="num">Untung Bersih</th>
                            <th class="num">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sensitivity['harga_beli'] as $row)
                            <tr class="{{ $row['is_base'] ? 'row-highlight' : '' }}">
                                <td>{{ $row['label'] }}</td>
                                <td class="num">{{ num_id($row['parameter'], 2) }}</td>
                                <td class="num {{ (float) $row['untung'] < 0 ? 'text-danger' : 'text-success' }}">{{ rp($row['untung']) }}</td>
                                <td class="num">{{ pct_id($row['margin_persen'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="glass-dense col-span-4" style="overflow: hidden;">
            <div class="card-header">
                <div>
                    <h3 class="card-title" style="font-size: 1rem;">Sensitivitas Volume</h3>
                    <div class="xs-text">Realisasi pemakaian (&plusmn;10%, &plusmn;20%)</div>
                </div>
            </div>
            <div class="table-scroll">
                <table class="data-table is-compact">
                    <thead>
                        <tr>
                            <th>Skenario</th>
                            <th class="num">m3 / Bln</th>
                            <th class="num">Untung Bersih</th>
                            <th class="num">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sensitivity['volume'] as $row)
                            <tr class="{{ $row['is_base'] ? 'row-highlight' : '' }}">
                                <td>{{ $row['label'] }}</td>
                                <td class="num">{{ num_id($row['m3_bulan'], 0) }}</td>
                                <td class="num {{ (float) $row['untung'] < 0 ? 'text-danger' : 'text-success' }}">{{ rp($row['untung']) }}</td>
                                <td class="num">{{ pct_id($row['margin_persen'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    @endif

{{-- TAB 3: RIWAYAT STATUS & AUDIT TRAIL PERMANEN --}}
@elseif($activeTab === 'riwayat')
    <section class="glass-card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Riwayat Perpindahan Status (Audit Trail Permanen)</h2>
                <div class="card-subtitle">Setiap perpindahan tahap tercatat otomatis beserta snapshot angka utama dan tidak dapat diubah atau dihapus.</div>
            </div>
        </div>
        <div class="card-body">
            <div class="timeline">
                @forelse($quotation->events as $ev)
                    @php
                        $tone = \App\Models\Quotation::STATUS_TONES[$ev->to_status] ?? 'neutral';
                    @endphp
                    <article class="timeline-item tone-{{ $tone }}">
                        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-bottom: 6px;">
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <strong class="text-secondary">{{ $ev->actionLabel() }}</strong>
                                @if($ev->from_status)
                                    <span class="xs-text">{{ \App\Models\Quotation::STATUSES[$ev->from_status] ?? $ev->from_status }} &rarr;</span>
                                @endif
                                <span class="status-chip status-{{ $tone }}">{{ \App\Models\Quotation::STATUSES[$ev->to_status] ?? $ev->to_status }}</span>
                            </div>
                            <span class="xs-text">{{ tgl_id($ev->created_at, true) }}</span>
                        </div>
                        <div class="xs-text" style="margin-bottom: 6px;">
                            Oleh: <strong class="text-dark">{{ $ev->user?->name ?? 'Sistem' }}</strong> ({{ $ev->user?->roleLabel() ?? '-' }})
                        </div>
                        @if($ev->notes)
                            <div style="padding: 9px 12px; border-radius: var(--radius-sm); background: var(--color-light-gray); font-size: 0.85rem; margin-bottom: 10px;">
                                "{{ $ev->notes }}"
                            </div>
                        @endif
                        <div style="display: flex; gap: 16px; flex-wrap: wrap; font-size: 0.78rem; color: var(--text-muted);">
                            <span>Snapshot Omzet: <strong class="num text-dark">{{ rp_exact($ev->snapshot_omzet) }}</strong></span>
                            @if($canInternal)
                                <span>Biaya: <strong class="num text-dark">{{ rp_exact($ev->snapshot_biaya) }}</strong></span>
                                <span>Untung: <strong class="num {{ (float) $ev->snapshot_untung < 0 ? 'text-danger' : 'text-success' }}">{{ rp_exact($ev->snapshot_untung) }}</strong> ({{ pct_id($ev->snapshot_margin_persen, 2) }})</span>
                            @endif
                            <span>Harga Jual: <strong class="num text-dark">{{ usd($ev->snapshot_harga_jual_usd, 4) }}/MMBTU</strong></span>
                        </div>
                    </article>
                @empty
                    <div class="text-muted">Belum ada catatan riwayat.</div>
                @endforelse
            </div>
        </div>
    </section>
@endif

{{-- MODALS WORKFLOW --}}
@can('financeReview', $quotation)
<div id="modalFinanceApprove" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="titleFinanceApprove">
    <div class="modal-panel glass-dense">
        <h3 id="titleFinanceApprove" class="card-title" style="margin-bottom: 8px;">ACC Penawaran (Finance)</h3>
        <p class="xs-text" style="margin-bottom: 14px;">Berikan persetujuan Finance untuk <strong>{{ $quotation->nomor }}</strong>. Anda dapat langsung meneruskannya ke antrian Manajemen.</p>
        <form action="{{ route('quotations.finance-approve', $quotation) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label for="notesFinanceAcc" class="form-label">Catatan Finance (Opsional)</label>
                <textarea id="notesFinanceAcc" name="notes" class="form-textarea" placeholder="Contoh: Margin dan biaya operasional sudah diverifikasi sesuai standar."></textarea>
            </div>
            <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                <input type="checkbox" name="forward_to_management" value="1" checked style="accent-color: var(--color-primary);">
                <span>Langsung teruskan ke antrian Persetujuan Manajemen</span>
            </label>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-accent">Konfirmasi ACC Finance</button>
            </div>
        </form>
    </div>
</div>

<div id="modalFinanceRevision" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="titleFinanceRev">
    <div class="modal-panel glass-dense">
        <h3 id="titleFinanceRev" class="card-title text-danger" style="margin-bottom: 8px;">Minta Revisi Penawaran</h3>
        <p class="xs-text" style="margin-bottom: 14px;">Catatan revisi <strong>wajib diisi</strong> agar Marketing dapat membuat versi baru (v{{ $quotation->version + 1 }}).</p>
        <form action="{{ route('quotations.finance-revision', $quotation) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label for="notesFinanceRev" class="form-label">Catatan Revisi <span class="req">*</span></label>
                <textarea id="notesFinanceRev" name="notes" class="form-textarea" required minlength="3" placeholder="Jelaskan komponen harga, volume, atau biaya yang perlu diperbaiki..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">Kirim Permintaan Revisi</button>
            </div>
        </form>
    </div>
</div>
@endcan

@can('managementDecide', $quotation)
<div id="modalMgmtApprove" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="titleMgmtAcc">
    <div class="modal-panel glass-dense">
        <h3 id="titleMgmtAcc" class="card-title text-success" style="margin-bottom: 8px;">Accept — Setujui Penawaran Akhir</h3>
        <p class="xs-text" style="margin-bottom: 14px;">Setelah disetujui, harga jual CNG berstatus <strong>FINAL</strong> dan watermark DRAFT akan hilang pada dokumen eksternal klien.</p>
        <form action="{{ route('quotations.management-approve', $quotation) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label for="notesMgmtAcc" class="form-label">Catatan Manajemen (Opsional)</label>
                <textarea id="notesMgmtAcc" name="notes" class="form-textarea" placeholder="Catatan persetujuan (opsional)..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-accent">Accept / Setujui Penawaran</button>
            </div>
        </form>
    </div>
</div>

<div id="modalMgmtReject" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="titleMgmtRej">
    <div class="modal-panel glass-dense">
        <h3 id="titleMgmtRej" class="card-title text-danger" style="margin-bottom: 8px;">Decline — Tolak Penawaran</h3>
        <p class="xs-text" style="margin-bottom: 14px;">Penawaran yang ditolak akan terkunci permanen dalam riwayat audit.</p>
        <form action="{{ route('quotations.management-reject', $quotation) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label for="notesMgmtRej" class="form-label">Catatan Penolakan (Opsional)</label>
                <textarea id="notesMgmtRej" name="notes" class="form-textarea" placeholder="Alasan penolakan (opsional)..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">Decline / Tolak Penawaran</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection

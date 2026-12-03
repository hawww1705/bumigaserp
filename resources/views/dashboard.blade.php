@extends('layouts.app')

@section('title', 'Dashboard Penawaran CNG')

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title with-underline">Dashboard Studi Kelayakan CNG</h1>
        <p class="page-subtitle">
            Ringkasan pipeline penawaran, antrian persetujuan, dan kinerja margin sesuai peran <strong>{{ auth()->user()->roleLabel() }}</strong>.
        </p>
    </div>
    <div class="page-actions">
        @can('create', \App\Models\Quotation::class)
            <a href="{{ route('quotations.create') }}" class="btn btn-accent">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Buat Penawaran Baru
            </a>
        @endcan
        @if(auth()->user()->isRole('finance', 'admin'))
            <a href="{{ route('queues.finance') }}" class="btn btn-secondary">
                Antrian Finance ({{ $kpis['pending_finance'] }})
            </a>
        @endif
        @if(auth()->user()->isRole('management', 'admin'))
            <a href="{{ route('queues.management') }}" class="btn btn-primary">
                Persetujuan Manajemen ({{ $kpis['pending_management'] }})
            </a>
        @endif
    </div>
</div>

{{-- BARIS KPI (GLASS) --}}
<section class="kpi-grid" aria-label="Ringkasan KPI">
    <article class="glass-card kpi-card hover-lift">
        <div class="kpi-head">
            <span class="kpi-label">Total Penawaran Aktif</span>
            <span class="kpi-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            </span>
        </div>
        <div class="kpi-value">{{ $kpis['total'] }}</div>
        <div class="kpi-footer">
            <span class="kpi-chip kpi-chip-up">&#9650; {{ $kpis['approved'] }} Disetujui</span>
            <svg class="kpi-sparkline" viewBox="0 0 68 24" fill="none" aria-hidden="true">
                <polyline points="2,18 14,15 26,17 38,10 50,12 66,5" stroke="var(--color-primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </article>

    <article class="glass-card kpi-card hover-lift">
        <div class="kpi-head">
            <span class="kpi-label">Menunggu Review / Persetujuan</span>
            <span class="kpi-icon kpi-icon-warning">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            </span>
        </div>
        <div class="kpi-value">{{ $kpis['pending_finance'] + $kpis['pending_management'] }}</div>
        <div class="kpi-footer">
            <span class="kpi-chip kpi-chip-neutral">Finance: {{ $kpis['pending_finance'] }} &middot; Mgmt: {{ $kpis['pending_management'] }}</span>
            <svg class="kpi-sparkline" viewBox="0 0 68 24" fill="none" aria-hidden="true">
                <polyline points="2,14 16,12 30,15 44,9 56,11 66,8" stroke="var(--fill-warning)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </article>

    <article class="glass-card kpi-card hover-lift">
        <div class="kpi-head">
            <span class="kpi-label">Potensi Omzet / Bulan</span>
            <span class="kpi-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </span>
        </div>
        <div class="kpi-value" style="font-size: 1.38rem;">{{ rp($kpis['omzet_pipeline'], 0) }}</div>
        <div class="kpi-footer">
            <span class="kpi-chip kpi-chip-neutral">Tanpa PPN (versi terbaru)</span>
            <svg class="kpi-sparkline" viewBox="0 0 68 24" fill="none" aria-hidden="true">
                <polyline points="2,20 15,16 28,14 42,10 54,8 66,4" stroke="var(--color-primary)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </article>

    @if($canInternal)
    <article class="glass-card kpi-card hover-lift">
        <div class="kpi-head">
            <span class="kpi-label">Estimasi Untung Bersih / Bulan</span>
            <span class="kpi-icon kpi-icon-accent">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
            </span>
        </div>
        <div class="kpi-value {{ ($kpis['untung_pipeline'] ?? 0) < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 1.38rem;">
            {{ rp($kpis['untung_pipeline'], 0) }}
        </div>
        <div class="kpi-footer">
            <span class="kpi-chip {{ ($kpis['avg_margin'] ?? 0) >= 0 ? 'kpi-chip-up' : 'kpi-chip-down' }}">
                {{ ($kpis['avg_margin'] ?? 0) >= 0 ? '▲' : '▼' }} Margin {{ pct_id($kpis['avg_margin'] ?? 0, 2) }}
            </span>
            <svg class="kpi-sparkline" viewBox="0 0 68 24" fill="none" aria-hidden="true">
                <polyline points="2,19 16,17 28,13 42,11 54,7 66,4" stroke="var(--color-accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
    </article>
    @else
    <article class="glass-card kpi-card hover-lift">
        <div class="kpi-head">
            <span class="kpi-label">Master Prospek Klien</span>
            <span class="kpi-icon kpi-icon-accent">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            </span>
        </div>
        <div class="kpi-value">{{ $kpis['prospects'] }}</div>
        <div class="kpi-footer">
            <span class="kpi-chip kpi-chip-neutral">Draft: {{ $kpis['draft'] }} &middot; Revisi: {{ $kpis['revisi'] }}</span>
        </div>
    </article>
    @endif
</section>

@if($kpis['negative_savings'] > 0 && $canInternal)
    <div class="alert alert-warning">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        <div>
            <strong>Peringatan Penghematan Klien Negatif:</strong> Terdapat {{ $kpis['negative_savings'] }} penawaran di mana biaya CNG lebih tinggi daripada bahan bakar klien saat ini. Periksa rincian internal sebelum mengajukan ke klien.
        </div>
    </div>
@endif

{{-- GRID 12 KOLOM: GRAFIK + PERLU TINDAKAN SAYA --}}
<div class="grid-12" style="margin-bottom: 22px;">
    <section class="glass-card col-span-7">
        <div class="card-header">
            <div>
                <h2 class="card-title">{{ $canInternal ? 'Omzet, Biaya Operasional & Untung Bersih' : 'Nilai Omzet Penawaran per Klien' }}</h2>
                <div class="card-subtitle">6 penawaran terbesar (dalam Juta Rupiah / bulan, tanpa PPN)</div>
            </div>
        </div>
        <div class="card-body">
            <div style="height: 290px; position: relative;">
                <canvas id="financialChartCanvas" aria-label="Grafik perbandingan finansial penawaran"></canvas>
            </div>
        </div>
    </section>

    <section class="glass-card col-span-5">
        <div class="card-header">
            <div>
                <h2 class="card-title">Perlu Tindakan Saya</h2>
                <div class="card-subtitle">Antrian prioritas untuk {{ auth()->user()->name }} ({{ auth()->user()->roleLabel() }})</div>
            </div>
            <span class="status-chip status-info">{{ $actionQueue->count() }} item</span>
        </div>
        <div class="card-body" style="padding: 12px 16px;">
            @forelse($actionQueue as $q)
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding: 12px 6px; border-bottom: 1px solid rgba(220,229,242,.7);">
                    <div style="min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 3px;">
                            <a href="{{ route('quotations.show', $q) }}" class="fw-600 text-secondary">{{ $q->prospect?->nama ?? $q->judul }}</a>
                            <span class="version-pill">{{ $q->versionCode() }}</span>
                            <span class="status-chip status-{{ $q->statusTone() }}">{{ $q->statusLabel() }}</span>
                        </div>
                        <div class="xs-text">
                            {{ $q->nomor }} &middot; Omzet <strong class="num">{{ rp($q->calc_biaya_cng_klien_bulan) }}</strong>
                            @if($canInternal)
                                &middot; Untung <strong class="num {{ (float) $q->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}">{{ rp($q->calc_untung_bersih_bulan) }}</strong> ({{ pct_id($q->calc_margin_persen, 2) }})
                            @endif
                        </div>
                        @if($q->hasNegativeClientSavings())
                            <div class="xs-text text-danger fw-600" style="margin-top: 2px;">Peringatan: Penghematan klien negatif ({{ rp($q->calc_penghematan_klien_bulan) }})</div>
                        @endif
                    </div>
                    <div style="flex-shrink: 0;">
                        <a href="{{ route('quotations.show', $q) }}" class="btn btn-secondary btn-sm">Buka</a>
                    </div>
                </div>
            @empty
                <div class="empty-state" style="padding: 28px 12px;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div class="fw-600 text-secondary">Semua antrian sudah ditangani</div>
                    <div class="xs-text">Tidak ada penawaran yang menunggu tindakan Anda saat ini.</div>
                </div>
            @endforelse
        </div>
    </section>
</div>

{{-- BARIS BAWAH: DISTRIBUSI STATUS + PENAWARAN TERBARU --}}
<div class="grid-12">
    <section class="glass-card col-span-4">
        <div class="card-header">
            <div>
                <h2 class="card-title">Sebaran Status</h2>
                <div class="card-subtitle">Distribusi penawaran versi terbaru</div>
            </div>
        </div>
        <div class="card-body">
            <div style="height: 240px; position: relative;">
                <canvas id="statusChartCanvas" aria-label="Grafik sebaran status penawaran"></canvas>
            </div>
        </div>
    </section>

    <section class="glass-dense col-span-8" style="overflow: hidden;">
        <div class="card-header">
            <div>
                <h2 class="card-title">Penawaran Terbaru</h2>
                <div class="card-subtitle">Termasuk kasus acuan FS RS. Wongsonegoro dan Garmen Palur</div>
            </div>
            <a href="{{ route('quotations.index') }}" class="btn btn-ghost btn-sm">Lihat Semua &rarr;</a>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th class="sticky-col">Prospek / Nomor</th>
                        <th>Status</th>
                        <th class="num">Volume m3</th>
                        <th class="num">Omzet / Bln</th>
                        @if($canInternal)
                            <th class="num">Untung &amp; Margin</th>
                        @endif
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentQuotations as $q)
                        <tr>
                            <td class="sticky-col">
                                <a href="{{ route('quotations.show', $q) }}" class="fw-600 text-secondary">{{ $q->prospect?->nama }}</a>
                                <div class="xs-text">{{ $q->nomor }} <span class="version-pill">{{ $q->versionCode() }}</span></div>
                            </td>
                            <td>
                                <span class="status-chip status-{{ $q->statusTone() }}">{{ $q->statusLabel() }}</span>
                                @if($q->isPriceTemporary())
                                    <div class="xs-text text-warning fw-600" style="margin-top: 2px;">HARGA SEMENTARA</div>
                                @endif
                            </td>
                            <td class="num">{{ num_id($q->calc_m3_bulan, 2) }}</td>
                            <td class="num fw-600">{{ rp($q->calc_biaya_cng_klien_bulan) }}</td>
                            @if($canInternal)
                                <td class="num">
                                    <div class="fw-600 {{ (float) $q->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}">
                                        {{ rp($q->calc_untung_bersih_bulan) }}
                                    </div>
                                    <div class="xs-text">Margin {{ pct_id($q->calc_margin_persen, 2) }}</div>
                                </td>
                            @endif
                            <td>
                                <a href="{{ route('quotations.show', $q) }}" class="btn btn-secondary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canInternal ? 6 : 5 }}" class="text-center text-muted" style="padding: 28px;">Belum ada penawaran.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    var styles = getComputedStyle(document.documentElement);
    var cPrimary = styles.getPropertyValue('--color-primary').trim();
    var cAccent = styles.getPropertyValue('--color-accent').trim();
    var cSecondary = styles.getPropertyValue('--color-secondary').trim();
    var cPrimaryRgb = styles.getPropertyValue('--color-primary-rgb').trim();
    var cDarkRgb = styles.getPropertyValue('--color-dark-text-rgb').trim();
    var cBody = styles.getPropertyValue('--text-body').trim();
    var gridColor = 'rgba(' + cDarkRgb + ', 0.08)';

    var finData = @json($financialChart);
    var canInternal = @json($canInternal);

    var finCtx = document.getElementById('financialChartCanvas');
    if (finCtx && finData.labels.length > 0) {
        var datasets = [
            {
                label: 'Omzet CNG (Jt Rp)',
                data: finData.omzet,
                backgroundColor: cPrimary,
                borderRadius: 6
            }
        ];
        if (canInternal) {
            datasets.push({
                label: 'Untung Bersih (Jt Rp)',
                data: finData.untung,
                backgroundColor: cAccent,
                borderRadius: 6
            });
            datasets.push({
                label: 'Biaya Operasional (Jt Rp)',
                data: finData.biaya,
                backgroundColor: cSecondary,
                borderRadius: 6
            });
        }

        new Chart(finCtx, {
            type: 'bar',
            data: { labels: finData.labels, datasets: datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { color: cBody, usePointStyle: true, padding: 14 } },
                    tooltip: {
                        backgroundColor: 'rgba(255,255,255,0.95)',
                        titleColor: cSecondary,
                        bodyColor: cBody,
                        borderColor: 'rgba(' + cPrimaryRgb + ', 0.25)',
                        borderWidth: 1,
                        callbacks: {
                            label: function (ctx) {
                                return ctx.dataset.label + ': Rp ' + window.BumigasFmt.number(ctx.raw, 2) + ' jt';
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: cBody, font: { size: 11 } } },
                    y: {
                        grid: { color: gridColor },
                        ticks: {
                            color: cBody,
                            callback: function (v) { return 'Rp ' + window.BumigasFmt.number(v, 0) + ' jt'; }
                        }
                    }
                }
            }
        });
    }

    var stData = @json($statusChart);
    var stCtx = document.getElementById('statusChartCanvas');
    if (stCtx) {
        new Chart(stCtx, {
            type: 'bar',
            data: {
                labels: stData.labels,
                datasets: [{
                    label: 'Jumlah Penawaran',
                    data: stData.values,
                    backgroundColor: 'rgba(' + cPrimaryRgb + ', 0.65)',
                    borderColor: cPrimary,
                    borderWidth: 1,
                    borderRadius: 5
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: gridColor }, ticks: { stepSize: 1, color: cBody } },
                    y: { grid: { display: false }, ticks: { color: cBody, font: { size: 11 } } }
                }
            }
        });
    }
});
</script>
@endpush

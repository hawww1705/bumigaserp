@extends('layouts.app')

@section('title', 'Daftar Penawaran CNG')

@section('breadcrumb')
    <span>Daftar Penawaran</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title with-underline">Daftar Penawaran CNG</h1>
        <p class="page-subtitle">Kelola seluruh penawaran studi kelayakan, versi revisi, dan status persetujuan.</p>
    </div>
    <div class="page-actions">
        @can('create', \App\Models\Quotation::class)
            <a href="{{ route('quotations.create') }}" class="btn btn-accent">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Buat Penawaran Baru
            </a>
        @endcan
    </div>
</div>

{{-- FILTER BAR (GLASS-CARD) --}}
<section class="glass-card" style="padding: 16px 20px; margin-bottom: 18px;">
    <form method="GET" action="{{ route('quotations.index') }}" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; align-items: end;">
        <div class="form-group">
            <label for="filter_q" class="form-label">Pencarian</label>
            <input id="filter_q" type="search" name="q" value="{{ $filters['q'] }}" class="form-control form-control-sm" placeholder="Nomor, judul, klien, kota...">
        </div>

        <div class="form-group">
            <label for="filter_status" class="form-label">Status</label>
            <select id="filter_status" name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach($statuses as $code => $label)
                    <option value="{{ $code }}" @selected($filters['status'] === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="filter_versi" class="form-label">Versi Dokumen</label>
            <select id="filter_versi" name="versi" class="form-select form-select-sm">
                <option value="terbaru" @selected($filters['versi'] === 'terbaru')>Versi Terbaru Saja</option>
                <option value="semua" @selected($filters['versi'] === 'semua')>Semua Versi (v1, v2, ...)</option>
                <option value="lama" @selected($filters['versi'] === 'lama')>Arsip Versi Lama</option>
            </select>
        </div>

        @if(!auth()->user()->isMarketing())
        <div class="form-group">
            <label for="filter_marketing" class="form-label">Marketing</label>
            <select id="filter_marketing" name="marketing_id" class="form-select form-select-sm">
                <option value="">Semua Marketing</option>
                @foreach($marketingUsers as $mu)
                    <option value="{{ $mu->id }}" @selected((string) $filters['marketing_id'] === (string) $mu->id)>{{ $mu->name }}</option>
                @endforeach
            </select>
        </div>
        @endif

        <div style="display: flex; gap: 8px;">
            <button type="submit" class="btn btn-primary btn-sm" style="flex: 1;">Terapkan Filter</button>
            <a href="{{ route('quotations.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        </div>
    </form>
</section>

{{-- TABEL PENAWARAN (GLASS-DENSE) --}}
<section class="glass-dense" style="overflow: hidden;">
    <div class="table-toolbar">
        <div>
            <span class="fw-600 text-secondary">Total {{ $quotations->total() }} penawaran</span>
            <span class="xs-text" style="margin-left: 8px;">Semua nominal dalam Rupiah tanpa PPN</span>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <span class="xs-text">Kepadatan tabel:</span>
            <div class="density-toggle" role="group" aria-label="Kepadatan Tabel">
                <button type="button" class="density-btn is-active" data-density-target="quotationsTable" data-density="comfortable">Nyaman</button>
                <button type="button" class="density-btn" data-density-target="quotationsTable" data-density="compact">Padat</button>
            </div>
        </div>
    </div>

    <div class="table-scroll">
        <table id="quotationsTable" class="data-table">
            <thead>
                <tr>
                    <th class="sticky-col">Nomor &amp; Klien</th>
                    <th>Status &amp; Harga</th>
                    <th class="num">Volume / Bln</th>
                    <th class="num">{{ $canInternal ? 'Omzet & Biaya' : 'Omzet / Bln' }}</th>
                    @if($canInternal)
                        <th class="num">Untung &amp; Margin</th>
                    @endif
                    <th class="num">Hemat Klien</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($quotations as $q)
                    <tr>
                        <td class="sticky-col">
                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                <a href="{{ route('quotations.show', $q) }}" class="fw-600 text-secondary">{{ $q->prospect?->nama }}</a>
                                <span class="version-pill">{{ $q->versionCode() }}</span>
                                @if(!$q->is_latest_version)
                                    <span class="xs-text">(Arsip)</span>
                                @endif
                            </div>
                            <div class="xs-text">{{ $q->nomor }} &middot; {{ $q->creator?->name }} &middot; {{ tgl_id($q->updated_at) }}</div>
                        </td>
                        <td>
                            <span class="status-chip status-{{ $q->statusTone() }}">{{ $q->statusLabel() }}</span>
                            <div style="margin-top: 4px;">
                                @if($q->isPriceTemporary())
                                    <span class="xs-text text-warning fw-600">HARGA SEMENTARA</span>
                                @else
                                    <span class="xs-text text-success fw-600">HARGA FINAL</span>
                                @endif
                            </div>
                        </td>
                        <td class="num">
                            {{ num_id($q->calc_m3_bulan, 2) }} m3
                            <div class="xs-text">{{ num_id($q->calc_mmbtu_bulan, 2) }} MMBTU</div>
                        </td>
                        <td class="num">
                            <div class="fw-600">{{ rp($q->calc_biaya_cng_klien_bulan, 2) }}</div>
                            @if($canInternal)
                                <div class="xs-text">Biaya {{ rp($q->calc_total_biaya_bulan, 0) }}</div>
                            @endif
                        </td>
                        @if($canInternal)
                            <td class="num">
                                <div class="fw-600 {{ (float) $q->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ rp($q->calc_untung_bersih_bulan, 2) }}
                                </div>
                                <div class="xs-text fw-600 {{ (float) $q->calc_margin_persen < 0 ? 'text-danger' : '' }}">
                                    Margin {{ pct_id($q->calc_margin_persen, 2) }}
                                </div>
                            </td>
                        @endif
                        <td class="num">
                            @if($q->calc_penghematan_klien_bulan !== null)
                                <span class="fw-600 {{ (float) $q->calc_penghematan_klien_bulan < 0 ? 'text-danger' : 'text-success' }}">
                                    {{ rp($q->calc_penghematan_klien_bulan, 2) }}
                                </span>
                                <div class="xs-text {{ (float) $q->calc_penghematan_klien_bulan < 0 ? 'text-danger fw-600' : '' }}">
                                    {{ pct_id($q->calc_penghematan_klien_persen, 2) }}
                                    @if($q->hasNegativeClientSavings())
                                        (Negatif)
                                    @endif
                                </div>
                            @else
                                <span class="xs-text">Mode m3 langsung</span>
                            @endif
                        </td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: nowrap;">
                                <a href="{{ route('quotations.show', $q) }}" class="btn btn-primary btn-sm">Detail</a>
                                <a href="{{ route('quotations.external', $q) }}" class="btn btn-secondary btn-sm" title="Tampilan khusus Klien">Klien</a>
                                @can('update', $q)
                                    <a href="{{ route('quotations.edit', $q) }}" class="btn btn-ghost btn-sm">Ubah</a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $canInternal ? 7 : 6 }}">
                            <div class="empty-state">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                <div class="fw-600 text-secondary">Belum ada penawaran yang cocok</div>
                                <div class="xs-text">Ubah filter pencarian atau buat penawaran CNG baru.</div>
                                @can('create', \App\Models\Quotation::class)
                                    <a href="{{ route('quotations.create') }}" class="btn btn-accent btn-sm" style="margin-top: 6px;">Buat Penawaran Baru</a>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('components.pagination', ['paginator' => $quotations])
</section>
@endsection

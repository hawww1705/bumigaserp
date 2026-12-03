@extends('layouts.app')

@section('title', 'Antrian Review Finance')

@section('internal_ribbon')
<div class="internal-ribbon glass-dark">
    <div class="internal-ribbon-left">
        <span class="internal-ribbon-pill">FINANCE REVIEW</span>
        <span>INTERNAL — Antrian verifikasi margin, biaya operasional, dan kelayakan studi CNG</span>
    </div>
</div>
@endsection

@section('breadcrumb')
    <span>Antrian Review Finance</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title with-underline">Antrian Review Finance</h1>
        <p class="page-subtitle">Periksa kelayakan finansial penawaran dari Marketing. Catatan wajib diisi saat meminta revisi.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('queues.finance') }}" class="btn btn-sm {{ $statusFilter === '' ? 'btn-primary' : 'btn-secondary' }}">Semua ({{ $counts['all'] }})</a>
        <a href="{{ route('queues.finance', ['status' => 'diajukan']) }}" class="btn btn-sm {{ $statusFilter === 'diajukan' ? 'btn-primary' : 'btn-secondary' }}">Baru Diajukan ({{ $counts['diajukan'] }})</a>
        <a href="{{ route('queues.finance', ['status' => 'review_finance']) }}" class="btn btn-sm {{ $statusFilter === 'review_finance' ? 'btn-primary' : 'btn-secondary' }}">Sedang Review ({{ $counts['review_finance'] }})</a>
        <a href="{{ route('queues.finance', ['status' => 'acc_finance']) }}" class="btn btn-sm {{ $statusFilter === 'acc_finance' ? 'btn-primary' : 'btn-secondary' }}">ACC Finance ({{ $counts['acc_finance'] }})</a>
    </div>
</div>

@forelse($items as $q)
<article class="glass-dense" style="padding: 20px 22px; margin-bottom: 16px;">
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 14px; margin-bottom: 14px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                <span class="version-pill">{{ $q->nomor }} &middot; {{ $q->versionCode() }}</span>
                <span class="status-chip status-{{ $q->statusTone() }}">{{ $q->statusLabel() }}</span>
                <span class="temp-price-badge">HARGA SEMENTARA</span>
            </div>
            <h2 class="card-title" style="font-size: 1.15rem;">
                <a href="{{ route('quotations.show', $q) }}" class="text-secondary">{{ $q->prospect?->nama }} — {{ $q->judul }}</a>
            </h2>
            <div class="xs-text" style="margin-top: 3px;">
                Marketing: <strong>{{ $q->creator?->name }}</strong> &middot;
                Diajukan: {{ tgl_id($q->submitted_at ?? $q->updated_at, true) }} &middot;
                Jarak: <strong class="num">{{ num_id($q->jarak_km, 1) }} km</strong> ({{ $q->jarak_source }})
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('quotations.show', $q) }}" class="btn btn-secondary btn-sm">Lihat Rincian</a>
            @if($q->status === 'diajukan')
                <form action="{{ route('quotations.start-review', $q) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-ghost btn-sm">Mulai Review</button>
                </form>
            @endif
            @if(in_array($q->status, ['diajukan', 'review_finance'], true))
                <button type="button" class="btn btn-accent btn-sm" data-modal-open="finAcc-{{ $q->id }}">ACC Finance</button>
                <button type="button" class="btn btn-danger btn-sm" data-modal-open="finRev-{{ $q->id }}">Minta Revisi</button>
            @elseif($q->status === 'acc_finance')
                <form action="{{ route('quotations.send-management', $q) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Teruskan ke Manajemen</button>
                </form>
            @endif
        </div>
    </div>

    @if($q->hasNegativeClientSavings())
        <div class="alert alert-danger" style="margin-bottom: 12px; padding: 10px 14px;">
            <strong>Peringatan Penghematan Klien Negatif:</strong> {{ rp_exact($q->calc_penghematan_klien_bulan) }}/bulan ({{ pct_id($q->calc_penghematan_klien_persen, 2) }}).
        </div>
    @endif

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; padding-top: 12px; border-top: 1px solid var(--color-border);">
        <div>
            <div class="xs-text">Volume &amp; Harga Jual</div>
            <div class="fw-600 num text-dark">{{ num_id($q->calc_m3_bulan, 2) }} m3</div>
            <div class="xs-text num">{{ rp($q->harga_jual_rp_m3) }}/m3 ({{ usd($q->calc_harga_jual_usd_mmbtu, 4) }}/MMBTU)</div>
        </div>
        <div>
            <div class="xs-text">Omzet / Bulan</div>
            <div class="fw-700 num text-secondary">{{ rp_exact($q->calc_biaya_cng_klien_bulan) }}</div>
            <div class="xs-text">Harga beli: {{ usd($q->harga_beli_usd_mmbtu, 2) }}/MMBTU</div>
        </div>
        <div>
            <div class="xs-text">Total Biaya Internal</div>
            <div class="fw-600 num text-dark">{{ rp_exact($q->calc_total_biaya_bulan) }}</div>
            <div class="xs-text num">Break-Even: {{ rp($q->calc_breakeven_rp_m3, 0) }}/m3</div>
        </div>
        <div>
            <div class="xs-text">UNTUNG BERSIH (PT. BMS)</div>
            <div class="fw-700 num {{ (float) $q->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}">
                {{ rp_exact($q->calc_untung_bersih_bulan) }}
            </div>
            <div class="xs-text fw-600">Margin {{ pct_id($q->calc_margin_persen, 2) }}</div>
        </div>
        <div>
            <div class="xs-text">PENGHEMATAN KLIEN</div>
            @if($q->calc_penghematan_klien_bulan !== null)
                <div class="fw-700 num {{ $q->hasNegativeClientSavings() ? 'text-danger' : 'text-success' }}">
                    {{ rp_exact($q->calc_penghematan_klien_bulan) }}
                </div>
                <div class="xs-text">{{ pct_id($q->calc_penghematan_klien_persen, 2) }} vs {{ $q->fuelReference?->nama }}</div>
            @else
                <div class="xs-text fw-600">Mode langsung m3</div>
            @endif
        </div>
    </div>
</article>

{{-- Modals per item --}}
@if(in_array($q->status, ['diajukan', 'review_finance'], true))
<div id="finAcc-{{ $q->id }}" class="modal-backdrop" role="dialog" aria-modal="true">
    <div class="modal-panel glass-dense">
        <h3 class="card-title" style="margin-bottom: 8px;">ACC Finance — {{ $q->prospect?->nama }}</h3>
        <p class="xs-text" style="margin-bottom: 12px;">Nomor {{ $q->nomor }} ({{ $q->versionCode() }}) &middot; Untung Bersih {{ rp_exact($q->calc_untung_bersih_bulan) }} ({{ pct_id($q->calc_margin_persen, 2) }}).</p>
        <form action="{{ route('quotations.finance-approve', $q) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label class="form-label">Catatan Finance (Opsional)</label>
                <textarea name="notes" class="form-textarea" placeholder="Catatan hasil verifikasi biaya & margin..."></textarea>
            </div>
            <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                <input type="checkbox" name="forward_to_management" value="1" checked style="accent-color: var(--color-primary);">
                <span>Langsung teruskan ke antrian Persetujuan Manajemen</span>
            </label>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-accent">Konfirmasi ACC</button>
            </div>
        </form>
    </div>
</div>

<div id="finRev-{{ $q->id }}" class="modal-backdrop" role="dialog" aria-modal="true">
    <div class="modal-panel glass-dense">
        <h3 class="card-title text-danger" style="margin-bottom: 8px;">Minta Revisi — {{ $q->prospect?->nama }}</h3>
        <p class="xs-text" style="margin-bottom: 12px;">Catatan revisi <strong>wajib diisi</strong>. Marketing akan membuat versi v{{ $q->version + 1 }} berdasarkan catatan ini.</p>
        <form action="{{ route('quotations.finance-revision', $q) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label class="form-label">Catatan Revisi <span class="req">*</span></label>
                <textarea name="notes" class="form-textarea" required minlength="3" placeholder="Tuliskan poin revisi yang diperlukan..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">Kirim Permintaan Revisi</button>
            </div>
        </form>
    </div>
</div>
@endif
@empty
<div class="glass-card empty-state">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    <div class="fw-600 text-secondary">Antrian Review Finance kosong</div>
    <div class="xs-text">Semua penawaran yang diajukan Marketing telah selesai diperiksa.</div>
</div>
@endforelse
@endsection

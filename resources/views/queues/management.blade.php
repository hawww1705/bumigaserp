@extends('layouts.app')

@section('title', 'Persetujuan Manajemen')

@section('internal_ribbon')
<div class="internal-ribbon glass-dark">
    <div class="internal-ribbon-left">
        <span class="internal-ribbon-pill">PERSETUJUAN MANAJEMEN</span>
        <span>INTERNAL — Persetujuan akhir menjadikan harga jual CNG FINAL dan menghapus watermark draft eksternal</span>
    </div>
</div>
@endsection

@section('breadcrumb')
    <span>Persetujuan Manajemen</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title with-underline">Antrian Persetujuan Manajemen</h1>
        <p class="page-subtitle">Penawaran yang sudah lolos verifikasi Finance. Berikan keputusan akhir lewat tombol Accept atau Decline.</p>
    </div>
    <div class="page-actions">
        <span class="status-chip status-warning">{{ $items->count() }} Menunggu Keputusan</span>
    </div>
</div>

@forelse($items as $q)
@php
    $lastFinanceEvent = $q->events->whereIn('action', ['acc_finance', 'kirim_manajemen'])->last();
@endphp
<article class="glass-card" style="padding: 22px 24px; margin-bottom: 18px;">
    <div style="display: flex; align-items: flex-start; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 16px;">
        <div>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                <span class="version-pill">{{ $q->nomor }} &middot; {{ $q->versionCode() }}</span>
                <span class="status-chip status-warning">Menunggu Manajemen</span>
                <span class="temp-price-badge">HARGA SEMENTARA</span>
            </div>
            <h2 class="card-title" style="font-size: 1.25rem;">
                <a href="{{ route('quotations.show', $q) }}" class="text-secondary">{{ $q->prospect?->nama }}</a>
            </h2>
            <div class="small-label">{{ $q->judul }} &middot; Marketing: <strong>{{ $q->creator?->name }}</strong></div>
            @if($lastFinanceEvent && $lastFinanceEvent->notes)
                <div class="xs-text" style="margin-top: 6px; padding: 8px 12px; border-radius: var(--radius-sm); background: var(--color-light-blue); color: var(--color-secondary);">
                    <strong>Catatan Finance ({{ $lastFinanceEvent->user?->name }}):</strong> "{{ $lastFinanceEvent->notes }}"
                </div>
            @endif
        </div>

        <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
            <a href="{{ route('quotations.show', $q) }}" class="btn btn-secondary">Rincian Lengkap</a>
            <button type="button" class="btn btn-accent" data-modal-open="mgmtAcc-{{ $q->id }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                Accept
            </button>
            <button type="button" class="btn btn-danger" data-modal-open="mgmtRej-{{ $q->id }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                Decline
            </button>
        </div>
    </div>

    @if($q->hasNegativeClientSavings())
        <div class="alert alert-danger" style="margin-bottom: 14px;">
            <strong>Peringatan Penghematan Klien Negatif:</strong> Klien membayar {{ rp_exact(abs((float) $q->calc_penghematan_klien_bulan)) }} lebih mahal/bulan dibanding {{ $q->fuelReference?->nama }} saat ini.
        </div>
    @endif

    <div class="surface-soft-panel" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px;">
        <div>
            <div class="xs-text">Harga Jual CNG</div>
            <div class="fw-700 num text-secondary">{{ rp_exact($q->harga_jual_rp_m3) }} /m3</div>
            <div class="xs-text num">{{ usd($q->calc_harga_jual_usd_mmbtu, 4) }}/MMBTU &middot; Kurs {{ rp($q->kurs_usd) }}</div>
        </div>
        <div>
            <div class="xs-text">Omzet / Bulan (tanpa PPN)</div>
            <div class="fw-700 num text-secondary">{{ rp_exact($q->calc_biaya_cng_klien_bulan) }}</div>
            <div class="xs-text num">{{ num_id($q->calc_m3_bulan, 2) }} m3 ({{ num_id($q->calc_mmbtu_bulan, 2) }} MMBTU)</div>
        </div>
        <div>
            <div class="xs-text">Total Biaya PT. BMS</div>
            <div class="fw-600 num text-dark">{{ rp_exact($q->calc_total_biaya_bulan) }}</div>
            <div class="xs-text num">Break-Even: {{ rp_exact($q->calc_breakeven_rp_m3) }}/m3</div>
        </div>
        <div>
            <div class="xs-text">UNTUNG BERSIH (PT. BMS)</div>
            <div class="fw-700 num {{ (float) $q->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }}" style="font-size: 1.05rem;">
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
                <div class="xs-text">{{ pct_id($q->calc_penghematan_klien_persen, 2) }} dari {{ $q->fuelReference?->nama }}</div>
            @else
                <div class="xs-text fw-600">Mode langsung m3</div>
            @endif
        </div>
    </div>
</article>

<div id="mgmtAcc-{{ $q->id }}" class="modal-backdrop" role="dialog" aria-modal="true">
    <div class="modal-panel glass-dense">
        <h3 class="card-title text-success" style="margin-bottom: 8px;">Accept — {{ $q->prospect?->nama }}</h3>
        <p class="xs-text" style="margin-bottom: 12px;">Menyetujui penawaran ini mengubah harga jual CNG menjadi <strong>FINAL</strong> dan membuka dokumen eksternal resmi tanpa watermark DRAFT.</p>
        <form action="{{ route('quotations.management-approve', $q) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label class="form-label">Catatan Persetujuan (Opsional)</label>
                <textarea name="notes" class="form-textarea" placeholder="Catatan opsional untuk tim Marketing & Finance..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-accent">Accept (Setujui)</button>
            </div>
        </form>
    </div>
</div>

<div id="mgmtRej-{{ $q->id }}" class="modal-backdrop" role="dialog" aria-modal="true">
    <div class="modal-panel glass-dense">
        <h3 class="card-title text-danger" style="margin-bottom: 8px;">Decline — {{ $q->prospect?->nama }}</h3>
        <p class="xs-text" style="margin-bottom: 12px;">Tolak penawaran {{ $q->nomor }} ({{ $q->versionCode() }}). Catatan bersifat opsional.</p>
        <form action="{{ route('quotations.management-reject', $q) }}" method="POST" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label class="form-label">Catatan Penolakan (Opsional)</label>
                <textarea name="notes" class="form-textarea" placeholder="Alasan penolakan (opsional)..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                <button type="submit" class="btn btn-danger">Decline (Tolak)</button>
            </div>
        </form>
    </div>
</div>
@empty
<div class="glass-card empty-state" style="margin-bottom: 22px;">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
    <div class="fw-600 text-secondary">Tidak ada penawaran menunggu persetujuan Manajemen</div>
    <div class="xs-text">Semua keputusan akhir telah diproses.</div>
</div>
@endforelse

{{-- KEPUTUSAN TERAKHIR --}}
<section class="glass-dense" style="overflow: hidden; margin-top: 22px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Keputusan Manajemen Terakhir</h2>
            <div class="card-subtitle">Riwayat penawaran yang telah disetujui atau ditolak</div>
        </div>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="sticky-col">Prospek / Nomor</th>
                    <th>Keputusan</th>
                    <th class="num">Omzet / Bln</th>
                    <th class="num">Untung Bersih</th>
                    <th class="num">Margin</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentDecisions as $dec)
                    <tr>
                        <td class="sticky-col">
                            <div class="fw-600 text-secondary">{{ $dec->prospect?->nama }}</div>
                            <div class="xs-text">{{ $dec->nomor }} ({{ $dec->versionCode() }})</div>
                        </td>
                        <td><span class="status-chip status-{{ $dec->statusTone() }}">{{ $dec->statusLabel() }}</span></td>
                        <td class="num fw-600">{{ rp($dec->calc_biaya_cng_klien_bulan) }}</td>
                        <td class="num {{ (float) $dec->calc_untung_bersih_bulan < 0 ? 'text-danger' : 'text-success' }} fw-600">{{ rp($dec->calc_untung_bersih_bulan) }}</td>
                        <td class="num">{{ pct_id($dec->calc_margin_persen, 2) }}</td>
                        <td class="xs-text">{{ tgl_id($dec->approved_at ?? $dec->updated_at, true) }}</td>
                        <td>
                            <div style="display: flex; gap: 6px;">
                                <a href="{{ route('quotations.show', $dec) }}" class="btn btn-secondary btn-sm">Detail</a>
                                <a href="{{ route('quotations.external', $dec) }}" class="btn btn-ghost btn-sm">Eksternal</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted" style="padding: 24px;">Belum ada riwayat keputusan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection

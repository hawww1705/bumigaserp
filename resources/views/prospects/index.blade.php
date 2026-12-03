@extends('layouts.app')

@section('title', 'Master Prospek Klien')

@section('breadcrumb')
    <span>Master Prospek</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title with-underline">Master Prospek Klien</h1>
        <p class="page-subtitle">Daftar calon klien industri, rumah sakit, hotel, dan usaha komersial lengkap dengan koordinat lokasi.</p>
    </div>
    <div class="page-actions">
        <a href="{{ route('prospects.create') }}" class="btn btn-accent">+ Tambah Prospek</a>
    </div>
</div>

<section class="glass-card" style="padding: 14px 18px; margin-bottom: 18px;">
    <form method="GET" action="{{ route('prospects.index') }}" style="display: flex; gap: 10px; flex-wrap: wrap;">
        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" style="flex: 1; min-width: 220px;" placeholder="Cari nama klien, bidang usaha, kota, atau PIC...">
        <button type="submit" class="btn btn-primary btn-sm">Cari</button>
        @if($search !== '')
            <a href="{{ route('prospects.index') }}" class="btn btn-secondary btn-sm">Reset</a>
        @endif
    </form>
</section>

<section class="glass-dense" style="overflow: hidden;">
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th class="sticky-col">Nama Klien</th>
                    <th>Bidang Usaha</th>
                    <th>Kota &amp; Alamat</th>
                    <th>Kontak PIC &amp; WA</th>
                    <th class="num">Penawaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($prospects as $p)
                    <tr>
                        <td class="sticky-col">
                            <div class="fw-600 text-secondary">{{ $p->nama }}</div>
                            @if($p->lat && $p->lng)
                                <div class="xs-text num">Lat {{ num_id($p->lat, 4) }}, Lng {{ num_id($p->lng, 4) }}</div>
                            @endif
                        </td>
                        <td>{{ $p->bidang_usaha ?: '-' }}</td>
                        <td>
                            <div class="fw-500">{{ $p->kota ?: '-' }}</div>
                            <div class="xs-text">{{ \Illuminate\Support\Str::limit($p->alamat ?: '-', 55) }}</div>
                        </td>
                        <td>
                            <div>{{ $p->kontak_pic ?: '-' }}</div>
                            <div class="xs-text">{{ $p->no_wa ?: '-' }}</div>
                        </td>
                        <td class="num fw-600">{{ $p->quotations_count }}</td>
                        <td>
                            <div style="display: flex; gap: 6px; flex-wrap: nowrap;">
                                @can('create', \App\Models\Quotation::class)
                                    <a href="{{ route('quotations.create', ['prospect_id' => $p->id]) }}" class="btn btn-accent btn-sm">Buat Penawaran</a>
                                @endcan
                                <a href="{{ route('prospects.edit', $p) }}" class="btn btn-secondary btn-sm">Ubah</a>
                                @if($p->quotations_count === 0)
                                    <form action="{{ route('prospects.destroy', $p) }}" method="POST" onsubmit="return confirm('Hapus prospek ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-ghost btn-sm text-danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <div class="empty-state">
                                <div class="fw-600 text-secondary">Belum ada data prospek</div>
                                <a href="{{ route('prospects.create') }}" class="btn btn-accent btn-sm">Tambah Prospek Pertama</a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('components.pagination', ['paginator' => $prospects])
</section>
@endsection

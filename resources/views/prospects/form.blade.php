@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Prospek — ' . $prospect->nama : 'Tambah Prospek Klien')

@section('breadcrumb')
    <a href="{{ route('prospects.index') }}">Master Prospek</a>
    <span>/</span>
    <span>{{ $isEdit ? 'Ubah Prospek' : 'Tambah Baru' }}</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title with-underline">{{ $isEdit ? 'Ubah Data Prospek' : 'Tambah Prospek Klien Baru' }}</h1>
        <p class="page-subtitle">Data prospek akan langsung tersedia pada form penawaran dan lembar cetak eksternal.</p>
    </div>
    <a href="{{ route('prospects.index') }}" class="btn btn-secondary">Kembali</a>
</div>

<section class="glass-dense" style="max-width: 860px; padding: 24px;">
    <form method="POST" action="{{ $isEdit ? route('prospects.update', $prospect) : route('prospects.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="form-grid">
            <div class="form-group span-2">
                <label for="nama" class="form-label">Nama Klien / Perusahaan <span class="req">*</span></label>
                <input id="nama" type="text" name="nama" class="form-control" required value="{{ old('nama', $prospect->nama) }}" placeholder="Contoh: RSUD K.R.M.T. Wongsonegoro Semarang">
            </div>

            <div class="form-group">
                <label for="bidang_usaha" class="form-label">Bergerak di Bidang</label>
                <input id="bidang_usaha" type="text" name="bidang_usaha" class="form-control" value="{{ old('bidang_usaha', $prospect->bidang_usaha) }}" placeholder="Rumah Sakit / Tekstil / Makanan / Hotel">
            </div>

            <div class="form-group">
                <label for="kota" class="form-label">Kota / Kabupaten</label>
                <input id="kota" type="text" name="kota" class="form-control" value="{{ old('kota', $prospect->kota) }}" placeholder="Semarang">
            </div>

            <div class="form-group span-2">
                <label for="alamat" class="form-label">Alamat Lengkap Lokasi</label>
                <input id="alamat" type="text" name="alamat" class="form-control" value="{{ old('alamat', $prospect->alamat) }}" placeholder="Jl. ...">
            </div>

            <div class="form-group">
                <label for="lat" class="form-label">Latitude (Opsional — untuk Google Maps)</label>
                <input id="lat" type="number" step="0.0000001" name="lat" class="form-control num" value="{{ old('lat', $prospect->lat) }}" placeholder="-7.0339400">
            </div>

            <div class="form-group">
                <label for="lng" class="form-label">Longitude (Opsional — untuk Google Maps)</label>
                <input id="lng" type="number" step="0.0000001" name="lng" class="form-control num" value="{{ old('lng', $prospect->lng) }}" placeholder="110.4660100">
            </div>

            <div class="form-group">
                <label for="kontak_pic" class="form-label">Kontak Person (PIC)</label>
                <input id="kontak_pic" type="text" name="kontak_pic" class="form-control" value="{{ old('kontak_pic', $prospect->kontak_pic) }}" placeholder="Nama PIC">
            </div>

            <div class="form-group">
                <label for="no_wa" class="form-label">No. WA / HP</label>
                <input id="no_wa" type="text" name="no_wa" class="form-control" value="{{ old('no_wa', $prospect->no_wa) }}" placeholder="0812-xxxx-xxxx">
            </div>

            <div class="form-group span-2">
                <label for="catatan" class="form-label">Catatan Tambahan</label>
                <textarea id="catatan" name="catatan" class="form-textarea">{{ old('catatan', $prospect->catatan) }}</textarea>
            </div>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
            <a href="{{ route('prospects.index') }}" class="btn btn-secondary">Batal</a>
            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Prospek' }}</button>
        </div>
    </form>
</section>
@endsection

@extends('layouts.app')

@section('title', $isEdit ? 'Ubah Draft ' . $quotation->nomor : 'Buat Penawaran CNG Baru')

@section('internal_ribbon')
<div class="internal-ribbon glass-dark">
    <div class="internal-ribbon-left">
        <span class="internal-ribbon-pill">INTERNAL</span>
        <span>INTERNAL — jangan dibagikan ke klien &middot; Gunakan halaman Tampilan Eksternal untuk klien</span>
    </div>
    <div>
        <span class="temp-price-badge">HARGA SEMENTARA — BELUM DISETUJUI MANAJEMEN</span>
    </div>
</div>
@endsection

@section('breadcrumb')
    <a href="{{ route('quotations.index') }}">Daftar Penawaran</a>
    <span>/</span>
    <span>{{ $isEdit ? 'Ubah Draft ' . $quotation->nomor . ' (' . $quotation->versionCode() . ')' : 'Buat Penawaran Baru' }}</span>
@endsection

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title with-underline">
            {{ $isEdit ? 'Ubah Draft Penawaran ' . $quotation->nomor . ' (' . $quotation->versionCode() . ')' : 'Buat Penawaran & Studi Kelayakan CNG' }}
        </h1>
        <p class="page-subtitle">
            Simulasi di sebelah kanan diperbarui real-time. Seluruh perhitungan resmi dihitung ulang di server saat disimpan.
        </p>
    </div>
    <div class="page-actions">
        <a href="{{ $isEdit ? route('quotations.show', $quotation) : route('quotations.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</div>

@php
    $fuelMap = $fuels->mapWithKeys(fn ($f) => [$f->id => ['code' => $f->code, 'nama' => $f->nama, 'satuan' => $f->satuan, 'btu' => (float) $f->btu_per_unit]]);
    $prsMap = $prsTariffs->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama, 'kapasitas' => (float) $p->kapasitas_m3_jam, 'tarif' => (float) $p->tarif_bulanan])->values();
    $prospectMap = $prospects->mapWithKeys(fn ($p) => [$p->id => ['nama' => $p->nama, 'kota' => $p->kota, 'alamat' => $p->alamat, 'lat' => $p->lat, 'lng' => $p->lng]]);
    $initialCostItems = old('cost_items', $costItems);
@endphp

<form id="quotationForm"
      method="POST"
      action="{{ $isEdit ? route('quotations.update', $quotation) : route('quotations.store') }}"
      class="quotation-builder">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    {{-- KOLOM KIRI: BAGIAN FORM DALAM AKORDEON --}}
    <div>
        {{-- BAGIAN 1: DATA KLIEN & LOKASI GOOGLE MAPS --}}
        <section class="glass-dense accordion-section">
            <button type="button" class="accordion-header" data-accordion-toggle aria-expanded="true">
                <span class="accordion-title-wrap">
                    <span class="accordion-step">1</span>
                    <span>
                        <span class="card-title" style="display: block;">Data Prospek &amp; Lokasi Pengiriman (Google Maps)</span>
                        <span class="xs-text">Pilih prospek klien, alamat lokasi, dan hitung jarak jalan dari Mother Station</span>
                    </span>
                </span>
                <svg class="accordion-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="accordion-body">
                <div class="form-grid" style="margin-top: 14px;">
                    <div class="form-group">
                        <label for="prospect_id" class="form-label">
                            <span>Prospek / Calon Klien <span class="req">*</span></span>
                            <a href="{{ route('prospects.create') }}" class="xs-text text-primary" target="_blank">+ Prospek Baru</a>
                        </label>
                        <select id="prospect_id" name="prospect_id" class="form-select" required>
                            <option value="">— Pilih Prospek Klien —</option>
                            @foreach($prospects as $p)
                                <option value="{{ $p->id }}" @selected((string) old('prospect_id', $quotation->prospect_id) === (string) $p->id)>
                                    {{ $p->nama }} {{ $p->kota ? '(' . $p->kota . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('prospect_id')<span class="form-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group">
                        <label for="judul" class="form-label">Judul Penawaran / Studi Kelayakan <span class="req">*</span></label>
                        <input id="judul" type="text" name="judul" class="form-control" required
                               value="{{ old('judul', $quotation->judul) }}"
                               placeholder="Contoh: FS RS. Wongsonegoro Semarang">
                        @error('judul')<span class="form-error">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-group span-2">
                        <label for="lokasi_alamat" class="form-label">
                            <span>Alamat Lokasi Klien (Google Places Autocomplete)</span>
                            <span class="xs-text" id="mapsKeyBadge">
                                {{ $mapsBrowserKey ? 'Places Autocomplete aktif' : 'Mode input manual (API key kosong)' }}
                            </span>
                        </label>
                        <input id="lokasi_alamat" type="text" name="lokasi_alamat" class="form-control"
                               value="{{ old('lokasi_alamat', $quotation->lokasi_alamat) }}"
                               placeholder="Ketik alamat pabrik / RS / hotel calon klien...">
                    </div>

                    <div class="form-group">
                        <label for="lokasi_kota" class="form-label">Kota / Kabupaten</label>
                        <input id="lokasi_kota" type="text" name="lokasi_kota" class="form-control"
                               value="{{ old('lokasi_kota', $quotation->lokasi_kota) }}" placeholder="Semarang / Solo / Kendal">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Koordinat Lokasi (Lat / Lng)</label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                            <input id="lokasi_lat" type="number" step="0.0000001" name="lokasi_lat" class="form-control"
                                   value="{{ old('lokasi_lat', $quotation->lokasi_lat) }}" placeholder="Latitude (-7.03)">
                            <input id="lokasi_lng" type="number" step="0.0000001" name="lokasi_lng" class="form-control"
                                   value="{{ old('lokasi_lng', $quotation->lokasi_lng) }}" placeholder="Longitude (110.46)">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="jarak_km" class="form-label">
                            <span>Jarak Sekali Jalan (km)</span>
                            <span id="jarakSourceChip" class="status-chip status-{{ old('jarak_source', $quotation->jarak_source) === 'google' ? 'success' : 'neutral' }}">
                                Sumber: {{ old('jarak_source', $quotation->jarak_source) === 'google' ? 'Google Maps' : 'Manual' }}
                            </span>
                        </label>
                        <div style="display: flex; gap: 8px;">
                            <div class="input-addon-wrap" style="flex: 1;">
                                <input id="jarak_km" type="number" step="0.01" min="0" name="jarak_km" class="form-control has-right num"
                                       value="{{ old('jarak_km', $quotation->jarak_km ?? 0) }}">
                                <span class="input-addon input-addon-right">km</span>
                            </div>
                            <button type="button" id="btnRecalcDistance" class="btn btn-secondary btn-sm" title="Hitung ulang jarak jalan lewat server Google Routes API">
                                Hitung Ulang
                            </button>
                        </div>
                        <input type="hidden" id="jarak_source" name="jarak_source" value="{{ old('jarak_source', $quotation->jarak_source ?? 'manual') }}">
                        <input type="hidden" id="jarak_calculated_at" name="jarak_calculated_at" value="{{ old('jarak_calculated_at', $quotation->jarak_calculated_at?->toIso8601String()) }}">
                        <input type="hidden" id="route_duration_text" name="route_duration_text" value="{{ old('route_duration_text', $quotation->route_duration_text) }}">
                        <input type="hidden" id="route_polyline" name="route_polyline" value="{{ old('route_polyline', $quotation->route_polyline) }}">
                        <span id="distanceStatusNote" class="form-help">
                            Boleh diubah manual kapan saja. Biaya toll tetap diinput manual pada bagian biaya operasional.
                        </span>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Titik Asal (Mother Station)</label>
                        <div style="padding: 10px 12px; border-radius: var(--radius-md); background: var(--color-light-gray); border: 1px solid var(--color-border); font-size: 0.82rem;">
                            <div class="fw-600 text-secondary">{{ $origin['nama'] }}</div>
                            <div class="xs-text">{{ $origin['alamat'] ?: 'Atur di menu Pengaturan' }}</div>
                            @if($origin['lat'] && $origin['lng'])
                                <div class="xs-text num">Lat {{ $origin['lat'] }}, Lng {{ $origin['lng'] }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- BAGIAN 2: KEBUTUHAN ENERGI & HARGA CNG --}}
        <section class="glass-dense accordion-section">
            <button type="button" class="accordion-header" data-accordion-toggle aria-expanded="true">
                <span class="accordion-title-wrap">
                    <span class="accordion-step">2</span>
                    <span>
                        <span class="card-title" style="display: block;">Kebutuhan Bahan Bakar &amp; Penetapan Harga CNG</span>
                        <span class="xs-text">Pilih mode perbandingan bahan bakar sekarang atau input langsung m3 CNG/bulan</span>
                    </span>
                </span>
                <svg class="accordion-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="accordion-body">
                @php $currentMode = old('input_mode', $quotation->input_mode ?? 'fuel'); @endphp
                <div class="form-group" style="margin-top: 14px; margin-bottom: 16px;">
                    <label class="form-label">Mode Perhitungan Kebutuhan Klien <span class="req">*</span></label>
                    <div class="mode-switch">
                        <label class="mode-option">
                            <input type="radio" name="input_mode" value="fuel" @checked($currentMode === 'fuel')>
                            <div>
                                <div class="fw-600 text-secondary">Mode (a) Dari Bahan Bakar Saat Ini</div>
                                <div class="xs-text">Konversi LPG / Solar / Batu Bara ke MMBTU &amp; m3, hitung penghematan klien</div>
                            </div>
                        </label>
                        <label class="mode-option">
                            <input type="radio" name="input_mode" value="cng_direct" @checked($currentMode === 'cng_direct')>
                            <div>
                                <div class="fw-600 text-secondary">Mode (b) Langsung m3 CNG / Bulan</div>
                                <div class="xs-text">Input langsung volume kebutuhan CNG (contoh: Garmen Palur 100.000 m3/bln)</div>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- Panel Mode (a) Fuel --}}
                <div id="fuelModeFields" class="form-grid" style="margin-bottom: 16px; {{ $currentMode === 'cng_direct' ? 'display:none;' : '' }}">
                    <div class="form-group">
                        <label for="fuel_reference_id" class="form-label">Jenis Bahan Bakar Sekarang <span class="req">*</span></label>
                        <select id="fuel_reference_id" name="fuel_reference_id" class="form-select">
                            <option value="">— Pilih Referensi Bahan Bakar —</option>
                            @foreach($fuels as $f)
                                <option value="{{ $f->id }}" @selected((string) old('fuel_reference_id', $quotation->fuel_reference_id) === (string) $f->id)>
                                    {{ $f->nama }} ({{ num_id($f->btu_per_unit, 0) }} BTU/{{ $f->satuan }})
                                </option>
                            @endforeach
                        </select>
                        <span class="form-help">Nilai kalor dikunci dari tabel referensi resmi.</span>
                    </div>

                    <div class="form-group">
                        <label for="fuel_volume_bulan" class="form-label">Volume Bahan Bakar / Bulan <span class="req">*</span></label>
                        <div class="input-addon-wrap">
                            <input id="fuel_volume_bulan" type="number" step="0.0001" min="0" name="fuel_volume_bulan" class="form-control has-right num"
                                   value="{{ old('fuel_volume_bulan', $quotation->fuel_volume_bulan) }}" placeholder="3600">
                            <span id="fuelUnitAddon" class="input-addon input-addon-right">unit</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fuel_harga_satuan" class="form-label">Harga Satuan Bahan Bakar Sekarang <span class="req">*</span></label>
                        <div class="input-addon-wrap">
                            <span class="input-addon input-addon-left">Rp</span>
                            <input id="fuel_harga_satuan" type="number" step="0.01" min="0" name="fuel_harga_satuan" class="form-control has-left num"
                                   value="{{ old('fuel_harga_satuan', $quotation->fuel_harga_satuan) }}" placeholder="22000">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fuel_volume_detail" class="form-label">Rincian Pemakaian (Opsional)</label>
                        <input id="fuel_volume_detail" type="text" name="fuel_volume_detail" class="form-control"
                               value="{{ old('fuel_volume_detail', $quotation->fuel_volume_detail) }}"
                               placeholder="Contoh: 7 tbg/mgg x 4 x 50 kg + 11 tbg/mgg x 4 x 50 kg">
                    </div>
                </div>

                {{-- Panel Mode (b) CNG Direct --}}
                <div id="cngModeFields" class="form-grid" style="margin-bottom: 16px; {{ $currentMode === 'fuel' ? 'display:none;' : '' }}">
                    <div class="form-group span-2">
                        <label for="cng_m3_input" class="form-label">Kebutuhan Volume CNG Langsung per Bulan <span class="req">*</span></label>
                        <div class="input-addon-wrap">
                            <input id="cng_m3_input" type="number" step="0.0001" min="0" name="cng_m3_input" class="form-control has-right num"
                                   value="{{ old('cng_m3_input', $quotation->cng_m3_input) }}" placeholder="100000">
                            <span class="input-addon input-addon-right">m3 / bulan</span>
                        </div>
                    </div>
                </div>

                <hr style="border: 0; border-top: 1px solid var(--color-border); margin: 14px 0 16px;">

                {{-- Parameter Harga & Konversi --}}
                <div class="form-grid-3">
                    <div class="form-group">
                        <label for="harga_jual_rp_m3" class="form-label">
                            <span>Harga Jual CNG <span class="req">*</span></span>
                            <span class="xs-text text-warning fw-600">SEMENTARA</span>
                        </label>
                        <div class="input-addon-wrap">
                            <span class="input-addon input-addon-left">Rp</span>
                            <input id="harga_jual_rp_m3" type="number" step="0.01" min="0" name="harga_jual_rp_m3" class="form-control has-left has-right num" required
                                   value="{{ old('harga_jual_rp_m3', $quotation->harga_jual_rp_m3) }}">
                            <span class="input-addon input-addon-right">/m3</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="kurs_usd" class="form-label">Kurs USD <span class="req">*</span></label>
                        <div class="input-addon-wrap">
                            <span class="input-addon input-addon-left">Rp</span>
                            <input id="kurs_usd" type="number" step="0.01" min="1" name="kurs_usd" class="form-control has-left num" required
                                   value="{{ old('kurs_usd', $quotation->kurs_usd) }}">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="harga_beli_usd_mmbtu" class="form-label">Harga Beli Gas <span class="req">*</span></label>
                        <div class="input-addon-wrap">
                            <span class="input-addon input-addon-left">US$</span>
                            <input id="harga_beli_usd_mmbtu" type="number" step="0.0001" min="0" name="harga_beli_usd_mmbtu" class="form-control has-left has-right num" required
                                   value="{{ old('harga_beli_usd_mmbtu', $quotation->harga_beli_usd_mmbtu) }}">
                            <span class="input-addon input-addon-right">/MMBTU</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="hpp_usd_mmbtu" class="form-label">HPP Tambahan (Default 0)</label>
                        <div class="input-addon-wrap">
                            <span class="input-addon input-addon-left">US$</span>
                            <input id="hpp_usd_mmbtu" type="number" step="0.0001" min="0" name="hpp_usd_mmbtu" class="form-control has-left has-right num"
                                   value="{{ old('hpp_usd_mmbtu', $quotation->hpp_usd_mmbtu ?? 0) }}">
                            <span class="input-addon input-addon-right">/MMBTU</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="faktor_volume" class="form-label">Faktor Volume (m3/MMBTU) <span class="req">*</span></label>
                        <input id="faktor_volume" type="number" step="0.0001" min="1" name="faktor_volume" class="form-control num" required
                               value="{{ old('faktor_volume', $quotation->faktor_volume ?? 27.85) }}"
                               @readonly(!$allowFactorOverride)>
                        <span class="form-help">Default 27,85 (Excel: 27,84 / 27,85).</span>
                    </div>

                    <div class="form-group">
                        <label for="faktor_harga" class="form-label">Faktor Harga (m3/MMBTU) <span class="req">*</span></label>
                        <input id="faktor_harga" type="number" step="0.0001" min="1" name="faktor_harga" class="form-control num" required
                               value="{{ old('faktor_harga', $quotation->faktor_harga ?? 27.85) }}"
                               @readonly(!$allowFactorOverride)>
                        <span class="form-help">Default 27,85 (Excel: 27,75 / 28).</span>
                    </div>

                    <div class="form-group">
                        <label for="jam_operasi_hari" class="form-label">Jam Operasi / Hari <span class="req">*</span></label>
                        <div class="input-addon-wrap">
                            <input id="jam_operasi_hari" type="number" step="0.5" min="1" max="24" name="jam_operasi_hari" class="form-control has-right num" required
                                   value="{{ old('jam_operasi_hari', $quotation->jam_operasi_hari ?? 8) }}">
                            <span class="input-addon input-addon-right">jam</span>
                        </div>
                        <span class="form-help">Default 8 jam (RS bisa 24 jam).</span>
                    </div>

                    <div class="form-group">
                        <label for="hari_operasi_bulan" class="form-label">Hari Operasi / Bulan <span class="req">*</span></label>
                        <div class="input-addon-wrap">
                            <input id="hari_operasi_bulan" type="number" step="1" min="1" max="31" name="hari_operasi_bulan" class="form-control has-right num" required
                                   value="{{ old('hari_operasi_bulan', $quotation->hari_operasi_bulan ?? 30) }}">
                            <span class="input-addon input-addon-right">hari</span>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="prs_tariff_id" class="form-label">Kapasitas PRS (Master Tarif)</label>
                        <select id="prs_tariff_id" name="prs_tariff_id" class="form-select">
                            <option value="">— Pilih Kapasitas PRS —</option>
                            @foreach($prsTariffs as $prs)
                                <option value="{{ $prs->id }}" data-tarif="{{ $prs->tarif_bulanan }}" data-nama="{{ $prs->nama }}"
                                    @selected((string) old('prs_tariff_id', $quotation->prs_tariff_id) === (string) $prs->id)>
                                    {{ $prs->nama }} ({{ rp($prs->tarif_bulanan) }}/bln)
                                </option>
                            @endforeach
                        </select>
                        <span id="prsRecommendHint" class="form-help">Otomatis mengisi baris Biaya PRS saat dipilih.</span>
                    </div>
                </div>

                @if($takeOrPayEnabledSetting || old('take_or_pay_active', $quotation->take_or_pay_active))
                <div style="margin-top: 14px; padding: 12px 14px; border-radius: var(--radius-md); background: var(--color-light-gray); border: 1px solid var(--color-border);">
                    <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600; font-size: 0.85rem; cursor: pointer;">
                        <input type="checkbox" name="take_or_pay_active" value="1" @checked(old('take_or_pay_active', $quotation->take_or_pay_active)) style="accent-color: var(--color-primary);">
                        Aktifkan Klausul Volume Minimum (Take-or-Pay)
                    </label>
                    <div class="form-group" style="margin-top: 8px; max-width: 260px;">
                        <label for="take_or_pay_min_m3" class="form-label">Volume Minimum (m3/bln)</label>
                        <input id="take_or_pay_min_m3" type="number" step="0.01" min="0" name="take_or_pay_min_m3" class="form-control form-control-sm num"
                               value="{{ old('take_or_pay_min_m3', $quotation->take_or_pay_min_m3) }}">
                    </div>
                </div>
                @endif
            </div>
        </section>

        {{-- BAGIAN 3: RINCIAN BIAYA OPERASIONAL INTERNAL --}}
        <section class="glass-dense accordion-section">
            <button type="button" class="accordion-header" data-accordion-toggle aria-expanded="true">
                <span class="accordion-title-wrap">
                    <span class="accordion-step">3</span>
                    <span>
                        <span class="card-title" style="display: block;">Item Biaya Operasional Internal per Bulan</span>
                        <span class="xs-text">PRS, Gaji Operator, {{ $gtmCostLabel }}, Solar &amp; Ritase, Toll manual, Fee per m3</span>
                    </span>
                </span>
                <svg class="accordion-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="accordion-body">
                {{-- Template Biaya Bar --}}
                <div style="display: flex; align-items: end; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-top: 14px; padding: 12px 14px; border-radius: var(--radius-md); background: var(--color-light-blue);">
                    <div style="display: flex; align-items: end; gap: 8px; flex-wrap: wrap; flex: 1;">
                        <div class="form-group" style="min-width: 240px; flex: 1;">
                            <label for="costTemplateSelect" class="form-label">Salin dari Template Biaya</label>
                            <select id="costTemplateSelect" class="form-select form-select-sm">
                                <option value="">— Pilih Template Biaya —</option>
                                @foreach($templates as $tpl)
                                    <option value="{{ $tpl->id }}">{{ $tpl->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" id="btnApplyTemplate" class="btn btn-primary btn-sm">Terapkan Template</button>
                    </div>
                    <label style="display: inline-flex; align-items: center; gap: 7px; font-size: 0.82rem; font-weight: 600; color: var(--color-secondary); cursor: pointer;">
                        <input type="checkbox" id="toggleZeroRows" style="accent-color: var(--color-primary);">
                        Tampilkan item bernilai Rp 0
                    </label>
                </div>

                {{-- Konfigurasi Solar & Ritase (Otomatis vs Manual) --}}
                @php $solarMode = old('solar_mode', $quotation->solar_mode ?? 'manual'); @endphp
                <div style="margin-top: 14px; padding: 14px 16px; border-radius: var(--radius-md); background: var(--color-light-gray); border: 1px solid var(--color-border);">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 12px;">
                        <div>
                            <div class="fw-600 text-secondary" style="font-size: 0.9rem;">Kalkulator Solar &amp; Ritase</div>
                            <div class="xs-text">Hasil otomatis mengisi baris biaya "Solar &amp; Ritase" di bawah (kecuali di-override manual).</div>
                        </div>
                        <div style="display: inline-flex; gap: 14px; font-size: 0.84rem; font-weight: 600;">
                            <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                                <input type="radio" name="solar_mode" value="otomatis" @checked($solarMode === 'otomatis') style="accent-color: var(--color-primary);">
                                Otomatis (Jarak km)
                            </label>
                            <label style="display: inline-flex; align-items: center; gap: 6px; cursor: pointer;">
                                <input type="radio" name="solar_mode" value="manual" @checked($solarMode === 'manual') style="accent-color: var(--color-primary);">
                                Manual (Tarif Harian)
                            </label>
                        </div>
                    </div>

                    <div id="solarAutoFields" class="form-grid-3" style="{{ $solarMode === 'manual' ? 'display:none;' : '' }}">
                        <div class="form-group">
                            <label for="solar_km_per_liter" class="form-label">Konsumsi (km/liter)</label>
                            <input id="solar_km_per_liter" type="number" step="0.1" min="0.1" name="solar_km_per_liter" class="form-control form-control-sm num"
                                   value="{{ old('solar_km_per_liter', $quotation->solar_km_per_liter ?? 5) }}">
                        </div>
                        <div class="form-group">
                            <label for="solar_harga_liter" class="form-label">Harga Solar (Rp/liter)</label>
                            <input id="solar_harga_liter" type="number" step="100" min="0" name="solar_harga_liter" class="form-control form-control-sm num"
                                   value="{{ old('solar_harga_liter', $quotation->solar_harga_liter ?? 6800) }}">
                        </div>
                        <div class="form-group">
                            <label for="solar_uang_makan" class="form-label">Uang Makan / Rit (Rp)</label>
                            <input id="solar_uang_makan" type="number" step="1000" min="0" name="solar_uang_makan" class="form-control form-control-sm num"
                                   value="{{ old('solar_uang_makan', $quotation->solar_uang_makan ?? 250000) }}">
                        </div>
                        <div class="form-group">
                            <label for="solar_hari_auto" class="form-label">Hari Operasi / Bulan</label>
                            <input id="solar_hari_auto" type="number" step="1" min="0" max="31" class="form-control form-control-sm num"
                                   value="{{ old('solar_hari', $quotation->solar_hari ?? 30) }}">
                        </div>
                        <div class="form-group">
                            <label for="solar_jumlah_unit" class="form-label">{{ $solarMultiplierLabel }}</label>
                            <input id="solar_jumlah_unit" type="number" step="0.5" min="0" name="solar_jumlah_unit" class="form-control form-control-sm num"
                                   value="{{ old('solar_jumlah_unit', $quotation->solar_jumlah_unit ?? 1) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estimasi Solar &amp; Ritase</label>
                            <div id="solarAutoPreview" class="fw-700 text-secondary num" style="padding-top: 8px;">Rp 0</div>
                        </div>
                    </div>

                    <div id="solarManualFields" class="form-grid-3" style="{{ $solarMode === 'otomatis' ? 'display:none;' : '' }}">
                        <div class="form-group">
                            <label for="solar_tarif_harian" class="form-label">Tarif Harian (Rp/hari)</label>
                            <input id="solar_tarif_harian" type="number" step="1000" min="0" name="solar_tarif_harian" class="form-control form-control-sm num"
                                   value="{{ old('solar_tarif_harian', $quotation->solar_tarif_harian ?? 0) }}">
                        </div>
                        <div class="form-group">
                            <label for="solar_hari_manual" class="form-label">Jumlah Hari / Bulan</label>
                            <input id="solar_hari_manual" type="number" step="1" min="0" max="31" class="form-control form-control-sm num"
                                   value="{{ old('solar_hari', $quotation->solar_hari ?? 30) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Total Solar &amp; Ritase</label>
                            <div id="solarManualPreview" class="fw-700 text-secondary num" style="padding-top: 8px;">Rp 0</div>
                        </div>
                    </div>
                    <input type="hidden" id="solar_hari" name="solar_hari" value="{{ old('solar_hari', $quotation->solar_hari ?? 30) }}">
                </div>

                {{-- Tabel Item Biaya --}}
                <div class="table-scroll" style="margin-top: 14px; border: 1px solid var(--color-border); border-radius: var(--radius-md);">
                    <table class="data-table is-compact" id="costItemsTable">
                        <thead>
                            <tr>
                                <th>Kategori &amp; Nama Item</th>
                                <th>Basis</th>
                                <th class="num" style="width: 96px;">Qty</th>
                                <th class="num" style="width: 145px;">Tarif (Rp)</th>
                                <th class="num" style="width: 155px;">Total / Bln (Rp)</th>
                                <th style="width: 78px;">Manual</th>
                                <th style="width: 44px;"></th>
                            </tr>
                        </thead>
                        <tbody id="costItemsBody">
                            @foreach($initialCostItems as $idx => $item)
                                @php
                                    $itemTotal = (float) ($item['total'] ?? 0);
                                    $isZeroRow = $itemTotal <= 0 && ($item['kategori'] ?? '') !== 'solar_ritase';
                                @endphp
                                <tr class="cost-item-row {{ $isZeroRow ? 'is-zero-row' : '' }}" data-index="{{ $idx }}" style="{{ $isZeroRow ? 'display:none;' : '' }}">
                                    <td>
                                        <select name="cost_items[{{ $idx }}][kategori]" class="form-select form-select-sm cost-kategori" style="margin-bottom: 5px;">
                                            @foreach($categories as $cKey => $cLabel)
                                                <option value="{{ $cKey }}" @selected(($item['kategori'] ?? '') === $cKey)>{{ $cLabel }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="cost_items[{{ $idx }}][nama]" class="form-control form-control-sm cost-nama"
                                               value="{{ $item['nama'] ?? '' }}" placeholder="Nama item biaya" required>
                                        <div class="fee-recipient-wrap" style="margin-top: 5px; {{ ($item['kategori'] ?? '') === 'fee' ? '' : 'display:none;' }}">
                                            <input type="text" name="cost_items[{{ $idx }}][penerima_fee]" class="form-control form-control-sm cost-penerima"
                                                   value="{{ $item['penerima_fee'] ?? '' }}" placeholder="Penerima fee (nama / mitra)">
                                        </div>
                                    </td>
                                    <td>
                                        <select name="cost_items[{{ $idx }}][basis]" class="form-select form-select-sm cost-basis">
                                            @foreach($bases as $bKey => $bLabel)
                                                <option value="{{ $bKey }}" @selected(($item['basis'] ?? 'per_bulan') === $bKey)>{{ $bLabel }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="num">
                                        <input type="number" step="0.01" min="0" name="cost_items[{{ $idx }}][qty]" class="form-control form-control-sm num cost-qty"
                                               value="{{ $item['qty'] ?? 1 }}">
                                    </td>
                                    <td class="num">
                                        <input type="number" step="0.01" min="0" name="cost_items[{{ $idx }}][tarif]" class="form-control form-control-sm num cost-tarif"
                                               value="{{ $item['tarif'] ?? 0 }}">
                                    </td>
                                    <td class="num">
                                        <input type="number" step="0.01" min="0" name="cost_items[{{ $idx }}][total]" class="form-control form-control-sm num fw-600 cost-total"
                                               value="{{ $item['total'] ?? 0 }}" @readonly(empty($item['is_manual_override']))>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" name="cost_items[{{ $idx }}][is_manual_override]" value="1" class="cost-override"
                                               @checked(!empty($item['is_manual_override'])) title="Override total manual" style="accent-color: var(--color-primary);">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-ghost btn-sm btn-remove-cost" title="Hapus baris" style="padding: 0 6px;">&times;</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-right">Total Biaya Operasional Internal / Bulan</td>
                                <td class="num" id="tableCostTotal">Rp 0,00</td>
                                <td colspan="2"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="margin-top: 12px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                    <button type="button" id="btnAddCostRow" class="btn btn-secondary btn-sm">+ Tambah Item Biaya</button>
                    <span class="xs-text">Item dengan nilai Rp 0 disembunyikan otomatis sampai dicentang "Tampilkan item bernilai Rp 0".</span>
                </div>
            </div>
        </section>

        {{-- BAGIAN 4: CATATAN & TOMBOL SIMPAN --}}
        <section class="glass-dense accordion-section">
            <button type="button" class="accordion-header" data-accordion-toggle aria-expanded="true">
                <span class="accordion-title-wrap">
                    <span class="accordion-step">4</span>
                    <span>
                        <span class="card-title" style="display: block;">Catatan Marketing &amp; Pengajuan</span>
                        <span class="xs-text">Simpan sebagai draft atau langsung ajukan ke antrian Review Finance</span>
                    </span>
                </span>
                <svg class="accordion-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
            </button>
            <div class="accordion-body">
                <div class="form-group" style="margin-top: 14px;">
                    <label for="catatan_marketing" class="form-label">Catatan Internal Marketing</label>
                    <textarea id="catatan_marketing" name="catatan_marketing" class="form-textarea" placeholder="Asumsi lapangan, jadwal konversi, akses armada GTM, dll...">{{ old('catatan_marketing', $quotation->catatan_marketing) }}</textarea>
                </div>

                <div style="display: flex; align-items: center; justify-content: flex-end; flex-wrap: wrap; gap: 10px; margin-top: 16px;">
                    <input type="hidden" id="submitAfterSaveInput" name="submit_after_save" value="0">
                    <button type="submit" class="btn btn-secondary" onclick="document.getElementById('submitAfterSaveInput').value='0'">
                        Simpan sebagai Draft
                    </button>
                    <button type="submit" class="btn btn-accent" onclick="document.getElementById('submitAfterSaveInput').value='1'">
                        Simpan &amp; Ajukan ke Finance
                    </button>
                </div>
            </div>
        </section>
    </div>

    {{-- KOLOM KANAN STICKY: HASIL SIMULASI REAL-TIME (GLASS) + PETA GOOGLE MAPS (GLASS) --}}
    <aside class="builder-sticky">
        <section class="glass-card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Hasil Simulasi Real-Time</h2>
                    <div class="xs-text">Pratinjau cepat (angka resmi dihitung di server)</div>
                </div>
                <span class="temp-price-badge">HARGA SEMENTARA</span>
            </div>
            <div class="card-body">
                {{-- Penghematan Klien Hero --}}
                <div id="simSavingCard" class="sim-hero-saving">
                    <div class="small-label fw-600" id="simSavingLabel">PENGHEMATAN KLIEN / BULAN</div>
                    <div id="simSavingValue" class="sim-hero-value text-success num">Rp 0</div>
                    <div id="simSavingSub" class="xs-text" style="margin-top: 4px;">Mode perbandingan bahan bakar</div>
                </div>

                {{-- Batang Perbandingan Biaya Sekarang vs CNG --}}
                <div id="simCompareBars" class="compare-bars">
                    <div class="compare-bar-row">
                        <div class="compare-bar-head">
                            <span class="fw-500">Biaya BBM Sekarang</span>
                            <strong id="simBarCurrentVal" class="num">Rp 0</strong>
                        </div>
                        <div class="compare-bar-track">
                            <div id="simBarCurrentFill" class="compare-bar-fill is-current" style="width: 100%;"></div>
                        </div>
                    </div>
                    <div class="compare-bar-row">
                        <div class="compare-bar-head">
                            <span class="fw-500">Biaya CNG Klien (Omzet)</span>
                            <strong id="simBarCngVal" class="num">Rp 0</strong>
                        </div>
                        <div class="compare-bar-track">
                            <div id="simBarCngFill" class="compare-bar-fill is-cng" style="width: 70%;"></div>
                        </div>
                    </div>
                </div>

                {{-- Metrik Kebutuhan & Harga --}}
                <div class="sim-metric-list">
                    <div class="sim-metric-row">
                        <span class="text-muted">Kebutuhan Energi / Bulan</span>
                        <strong id="simMmbtu" class="num">0 MMBTU</strong>
                    </div>
                    <div class="sim-metric-row">
                        <span class="text-muted">Volume CNG / Bulan</span>
                        <strong id="simM3" class="num">0 m3</strong>
                    </div>
                    <div class="sim-metric-row">
                        <span class="text-muted">Kebutuhan per Jam (Dasar PRS)</span>
                        <strong id="simM3Jam" class="num">0 m3/jam</strong>
                    </div>
                    <div class="sim-metric-row">
                        <span class="text-muted">Harga Jual CNG (Sementara)</span>
                        <strong id="simHargaUsd" class="num">US$ 0,0000 /MMBTU</strong>
                    </div>
                    <div class="sim-metric-row">
                        <span class="text-muted">Omzet / Bulan (tanpa PPN)</span>
                        <strong id="simOmzet" class="num text-secondary">Rp 0</strong>
                    </div>
                </div>

                @if($canInternal)
                {{-- Blok Angka Internal --}}
                <div class="sim-internal-box">
                    <div class="xs-text fw-700 text-secondary" style="text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 10px;">
                        Analisis Internal PT. BMS (Rahasia)
                    </div>
                    <div class="sim-metric-list">
                        <div class="sim-metric-row">
                            <span class="text-muted">Margin per MMBTU</span>
                            <strong id="simMarginUsd" class="num">US$ 0,0000</strong>
                        </div>
                        <div class="sim-metric-row">
                            <span class="text-muted">Margin Kotor / Bulan</span>
                            <strong id="simMarginKotor" class="num">Rp 0</strong>
                        </div>
                        <div class="sim-metric-row">
                            <span class="text-muted">Total Biaya Operasional</span>
                            <strong id="simTotalBiaya" class="num">Rp 0</strong>
                        </div>
                        <div class="sim-metric-row" style="padding-top: 4px;">
                            <span class="fw-700 text-secondary">UNTUNG BERSIH (SAVING PT. BMS)</span>
                            <strong id="simUntung" class="num text-success" style="font-size: 1.05rem;">Rp 0</strong>
                        </div>
                        <div class="sim-metric-row">
                            <span class="text-muted">Margin Bersih (%)</span>
                            <strong id="simMarginPct" class="num">0,00%</strong>
                        </div>
                        <div class="sim-metric-row">
                            <span class="text-muted">Harga Jual Break-Even (Untung = 0)</span>
                            <strong id="simBreakeven" class="num text-secondary">Rp 0 /m3</strong>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </section>

        {{-- KARTU PETA GOOGLE MAPS (GLASS SENDIRI) --}}
        <section class="glass-card">
            <div class="card-header">
                <div>
                    <h2 class="card-title">Peta Rute &amp; Lokasi Klien</h2>
                    <div class="xs-text">Dari {{ $origin['nama'] }} ke lokasi klien</div>
                </div>
                <span id="mapDistancePill" class="status-chip status-info num">{{ num_id($quotation->jarak_km ?? 0, 1) }} km</span>
            </div>
            <div class="card-body">
                <div id="googleMapCanvas" class="map-canvas">
                    <div class="map-fallback">
                        <div>
                            <div class="fw-600 text-secondary" style="font-size: 0.9rem;">Pratinjau Rute Pengiriman CNG</div>
                            <div class="xs-text" style="margin-top: 3px;">
                                @if($mapsBrowserKey)
                                    Memuat Google Maps...
                                @else
                                    Isi <code>GOOGLE_MAPS_BROWSER_KEY</code> dan <code>GOOGLE_MAPS_SERVER_KEY</code> di file <code>.env</code> untuk peta interaktif &amp; Places Autocomplete.
                                @endif
                            </div>
                        </div>

                        <svg viewBox="0 0 320 76" style="width: 100%; height: 74px;" aria-hidden="true">
                            <path d="M 32 52 Q 160 8 288 46" fill="none" stroke="var(--color-primary)" stroke-width="2.5" stroke-dasharray="6 5"/>
                            <circle cx="32" cy="52" r="8" fill="var(--color-secondary)"/>
                            <circle cx="288" cy="46" r="8" fill="var(--color-accent)" stroke="var(--color-secondary)" stroke-width="2"/>
                            <text x="16" y="70" font-size="10" fill="var(--color-secondary)" font-weight="600">Mother Station</text>
                            <text x="242" y="68" font-size="10" fill="var(--color-secondary)" font-weight="600">Lokasi Klien</text>
                        </svg>

                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem;">
                            <span id="mapFallbackCoords" class="text-muted num">Koordinat klien belum dipilih</span>
                            <span id="mapFallbackDuration" class="fw-600 text-secondary">{{ $quotation->route_duration_text ?: 'Input manual' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </aside>
</form>
@endsection

@push('scripts')
<script>
window.BUMIGAS_BUILDER_CONFIG = {
    canInternal: @json($canInternal),
    fuels: @json($fuelMap),
    prsTariffs: @json($prsMap),
    prospects: @json($prospectMap),
    categories: @json($categories),
    bases: @json($bases),
    origin: @json($origin),
    mapsBrowserKey: @json($mapsBrowserKey),
    distanceUrl: @json(route('quotations.calculate-distance')),
    templateUrlBase: @json(url('/template-biaya')),
    csrfToken: @json(csrf_token())
};
</script>
<script src="{{ asset('js/quotation-builder.js') }}"></script>
@if($mapsBrowserKey)
<script async defer src="https://maps.googleapis.com/maps/api/js?key={{ urlencode($mapsBrowserKey) }}&libraries=places&callback=initBumigasGoogleMap"></script>
@endif
@endpush

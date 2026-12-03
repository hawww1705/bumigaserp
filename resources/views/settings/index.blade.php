@extends('layouts.app')

@section('title', 'Pengaturan & Master Data')

@section('breadcrumb')
    <span>Pengaturan &amp; Master Data</span>
@endsection

@section('content')
@php
    $canEditSettings = auth()->user()->canManageSettings();
    $canEditFuel = auth()->user()->canManageFuelReferences();
    $isAdmin = auth()->user()->isAdmin();
@endphp

<div class="page-header">
    <div>
        <h1 class="page-title with-underline">Pengaturan Sistem &amp; Master Data</h1>
        <p class="page-subtitle">Kelola identitas perusahaan, titik asal Google Maps, asumsi terbuka, referensi bahan bakar, tarif PRS, template biaya, dan pengguna.</p>
    </div>
</div>

<nav class="tabs-bar" aria-label="Tab Pengaturan">
    <a href="{{ route('settings.index', ['tab' => 'umum']) }}" class="tab-link {{ $activeTab === 'umum' ? 'is-active' : '' }}">Umum, Maps &amp; Asumsi</a>
    <a href="{{ route('settings.index', ['tab' => 'bahan-bakar']) }}" class="tab-link {{ $activeTab === 'bahan-bakar' ? 'is-active' : '' }}">Referensi Bahan Bakar</a>
    <a href="{{ route('settings.index', ['tab' => 'prs']) }}" class="tab-link {{ $activeTab === 'prs' ? 'is-active' : '' }}">Master Tarif PRS</a>
    <a href="{{ route('settings.index', ['tab' => 'template']) }}" class="tab-link {{ $activeTab === 'template' ? 'is-active' : '' }}">Template Biaya</a>
    @if($isAdmin)
        <a href="{{ route('settings.index', ['tab' => 'pengguna']) }}" class="tab-link {{ $activeTab === 'pengguna' ? 'is-active' : '' }}">Pengguna &amp; Peran</a>
    @endif
</nav>

{{-- TAB 1: UMUM, MAPS & 7 ASUMSI TERBUKA --}}
@if($activeTab === 'umum')
<form method="POST" action="{{ route('settings.update-general') }}">
    @csrf
    @method('PUT')

    <div class="grid-12">
        {{-- Identitas Perusahaan --}}
        <section class="glass-dense col-span-6" style="padding: 22px;">
            <h2 class="card-title" style="margin-bottom: 4px;">Identitas Perusahaan (Kop Dokumen)</h2>
            <p class="xs-text" style="margin-bottom: 14px;">Dipakai pada tampilan cetak internal &amp; eksternal klien. Tidak di-hardcode di kode.</p>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach($settingsByGroup['perusahaan'] ?? [] as $s)
                    <div class="form-group">
                        <label class="form-label" for="set_{{ $s->key }}">{{ $s->label }}</label>
                        <input id="set_{{ $s->key }}" type="text" name="settings[{{ $s->key }}]" class="form-control form-control-sm"
                               value="{{ old('settings.' . $s->key, $s->value) }}" @readonly(!$canEditSettings)>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Google Maps & Titik Asal --}}
        <section class="glass-dense col-span-6" style="padding: 22px;">
            <h2 class="card-title" style="margin-bottom: 4px;">Titik Asal (Mother Station) &amp; Google Maps</h2>
            <p class="xs-text" style="margin-bottom: 12px;">Status konfigurasi API key di file <code>.env</code>:</p>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px;">
                <span class="status-chip status-{{ $mapsConfigured['browser'] ? 'success' : 'warning' }}">
                    Browser Key (Places/Map): {{ $mapsConfigured['browser'] ? 'Terpasang' : 'Kosong (Fallback Manual)' }}
                </span>
                <span class="status-chip status-{{ $mapsConfigured['server'] ? 'success' : 'warning' }}">
                    Server Key (Routes API): {{ $mapsConfigured['server'] ? 'Terpasang' : 'Kosong (Fallback Manual)' }}
                </span>
            </div>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach($settingsByGroup['maps'] ?? [] as $s)
                    <div class="form-group">
                        <label class="form-label" for="set_{{ $s->key }}">{{ $s->label }}</label>
                        <input id="set_{{ $s->key }}" type="text" name="settings[{{ $s->key }}]" class="form-control form-control-sm"
                               value="{{ old('settings.' . $s->key, $s->value) }}" @readonly(!$canEditSettings)>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Default Perhitungan & Logistik --}}
        <section class="glass-dense col-span-6" style="padding: 22px;">
            <h2 class="card-title" style="margin-bottom: 4px;">Nilai Default Perhitungan &amp; Logistik</h2>
            <p class="xs-text" style="margin-bottom: 14px;">Nilai awal saat membuat penawaran baru (kurs, faktor 27,85, solar Rp 6.800, 5 km/liter, jam operasi).</p>
            <div class="form-grid">
                @foreach(collect($settingsByGroup['perhitungan'] ?? [])->merge($settingsByGroup['logistik'] ?? []) as $s)
                    <div class="form-group">
                        <label class="form-label" for="set_{{ $s->key }}">{{ $s->label }}</label>
                        <input id="set_{{ $s->key }}" type="text" name="settings[{{ $s->key }}]" class="form-control form-control-sm num"
                               value="{{ old('settings.' . $s->key, $s->value) }}" @readonly(!$canEditSettings)>
                        @if($s->description)<span class="form-help">{{ $s->description }}</span>@endif
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Asumsi Terbuka & Hak Melihat Angka Internal --}}
        <section class="glass-dense col-span-6" style="padding: 22px;">
            <h2 class="card-title" style="margin-bottom: 4px;">Asumsi Terbuka &amp; Hak Akses Angka Internal</h2>
            <p class="xs-text" style="margin-bottom: 14px;">Seluruh asumsi terbuka dijadikan pengaturan agar mudah disepakati bersama Mba Naning &amp; Mas Gavin.</p>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach($settingsByGroup['asumsi'] ?? [] as $s)
                    @if($s->type === 'boolean')
                        <label style="display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border-radius: var(--radius-md); background: var(--color-light-gray); border: 1px solid var(--color-border); cursor: pointer;">
                            <input type="checkbox" name="settings[{{ $s->key }}]" value="1"
                                   @checked((bool) \App\Models\Setting::castValue($s->value, 'boolean'))
                                   @disabled(!$canEditSettings) style="margin-top: 3px; accent-color: var(--color-primary);">
                            <span>
                                <span class="fw-600 text-dark" style="display: block; font-size: 0.85rem;">{{ $s->label }}</span>
                                <span class="xs-text">{{ $s->description }}</span>
                            </span>
                        </label>
                    @else
                        <div class="form-group">
                            <label class="form-label" for="set_{{ $s->key }}">{{ $s->label }}</label>
                            <input id="set_{{ $s->key }}" type="text" name="settings[{{ $s->key }}]" class="form-control form-control-sm"
                                   value="{{ old('settings.' . $s->key, $s->value) }}" @readonly(!$canEditSettings)>
                            @if($s->description)<span class="form-help">{{ $s->description }}</span>@endif
                        </div>
                    @endif
                @endforeach

                <div style="padding: 12px 14px; border-radius: var(--radius-md); background: var(--color-light-blue); border: 1px solid rgba(var(--color-primary-rgb), .2);">
                    <div class="fw-600 text-secondary" style="font-size: 0.85rem; margin-bottom: 6px;">Izin Melihat Angka Internal (Harga Beli, Biaya, Margin, Untung, Break-Even)</div>
                    <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                        @foreach($roles as $rCode => $rLabel)
                            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.84rem; cursor: pointer;">
                                <input type="checkbox" name="internal_view_roles[]" value="{{ $rCode }}"
                                       @checked(in_array($rCode, $internalViewRoles, true) || $rCode === 'admin')
                                       @disabled(!$canEditSettings || $rCode === 'admin')
                                       style="accent-color: var(--color-primary);">
                                <span>{{ $rLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </div>

    @if($canEditSettings)
        <div style="margin-top: 18px; display: flex; justify-content: flex-end;">
            <button type="submit" class="btn btn-primary">Simpan Seluruh Pengaturan</button>
        </div>
    @else
        <div class="alert alert-info" style="margin-top: 18px;">Hanya Admin atau Manajemen yang dapat mengubah pengaturan sistem.</div>
    @endif
</form>

{{-- TAB 2: REFERENSI BAHAN BAKAR (TETAP + AUDIT LOG) --}}
@elseif($activeTab === 'bahan-bakar')
<section class="glass-dense" style="overflow: hidden; margin-bottom: 20px;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Tabel Referensi Nilai Kalor Bahan Bakar (TETAP)</h2>
            <div class="card-subtitle">Hanya Admin atau Manajemen yang diizinkan mengubah nilai BTU. Setiap perubahan wajib disertai alasan dan masuk log audit permanen.</div>
        </div>
    </div>
    <div class="table-scroll">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Bahan Bakar</th>
                    <th>Satuan</th>
                    <th class="num">BTU per Satuan</th>
                    <th>Terakhir Diperbarui</th>
                    @if($canEditFuel)<th>Aksi</th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach($fuels as $fuel)
                <tr>
                    <td><span class="version-pill">{{ strtoupper($fuel->code) }}</span></td>
                    <td class="fw-600 text-secondary">{{ $fuel->nama }}</td>
                    <td>{{ $fuel->satuan }}</td>
                    <td class="num fw-700">{{ num_id($fuel->btu_per_unit, 0) }} BTU/{{ $fuel->satuan }}</td>
                    <td class="xs-text">{{ $fuel->updater?->name ?? 'Sistem' }} &middot; {{ tgl_id($fuel->updated_at, true) }}</td>
                    @if($canEditFuel)
                        <td>
                            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="fuelEdit-{{ $fuel->id }}">Ubah (dengan Audit)</button>
                        </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if($canEditFuel)
    @foreach($fuels as $fuel)
    <div id="fuelEdit-{{ $fuel->id }}" class="modal-backdrop" role="dialog" aria-modal="true">
        <div class="modal-panel glass-dense">
            <h3 class="card-title" style="margin-bottom: 8px;">Ubah Referensi: {{ $fuel->nama }}</h3>
            <p class="xs-text" style="margin-bottom: 12px;">Perubahan nilai kalor akan tercatat permanen di log audit.</p>
            <form method="POST" action="{{ route('settings.fuel-update', $fuel) }}" style="display: flex; flex-direction: column; gap: 12px;">
                @csrf @method('PUT')
                <div class="form-group">
                    <label class="form-label">Nama Bahan Bakar</label>
                    <input type="text" name="nama" class="form-control" value="{{ $fuel->nama }}" required>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Satuan</label>
                        <input type="text" name="satuan" class="form-control" value="{{ $fuel->satuan }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">BTU per Satuan</label>
                        <input type="number" step="0.0001" min="1" name="btu_per_unit" class="form-control num" value="{{ $fuel->btu_per_unit }}" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Alasan Perubahan (Audit Wajib) <span class="req">*</span></label>
                    <textarea name="reason" class="form-textarea" required minlength="5" placeholder="Jelaskan dasar pembaruan nilai kalor..."></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan &amp; Catat Audit</button>
                </div>
            </form>
        </div>
    </div>
    @endforeach
@endif

{{-- Log Audit Bahan Bakar --}}
<section class="glass-card" style="padding: 20px 22px;">
    <h3 class="card-title" style="font-size: 1rem; margin-bottom: 10px;">Log Audit Perubahan Referensi Bahan Bakar</h3>
    @php $allAudits = $fuels->flatMap->audits->sortByDesc('created_at'); @endphp
    @forelse($allAudits as $aud)
        <div style="padding: 10px 0; border-bottom: 1px solid var(--color-border); font-size: 0.85rem;">
            <strong>{{ $aud->new_nama }}</strong>:
            <span class="num">{{ num_id($aud->old_btu_per_unit, 0) }}</span> &rarr;
            <strong class="num text-secondary">{{ num_id($aud->new_btu_per_unit, 0) }} BTU/{{ $aud->new_satuan }}</strong>
            <div class="xs-text">Oleh {{ $aud->user?->name }} pada {{ tgl_id($aud->created_at, true) }} &middot; Alasan: "{{ $aud->reason }}"</div>
        </div>
    @empty
        <div class="xs-text">Belum ada perubahan referensi bahan bakar sejak standar awal ditetapkan.</div>
    @endforelse
</section>

{{-- TAB 3: MASTER TARIF PRS --}}
@elseif($activeTab === 'prs')
<div class="grid-12">
    <section class="glass-dense col-span-8" style="overflow: hidden;">
        <div class="card-header">
            <div>
                <h2 class="card-title">Master Tarif PRS per Bulan (Include Gas Meter)</h2>
                <div class="card-subtitle">Dipakai otomatis sebagai rekomendasi berdasarkan kebutuhan m3/jam klien.</div>
            </div>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama Paket PRS</th>
                        <th class="num">Kapasitas (m3/jam)</th>
                        <th class="num">Tarif / Bulan</th>
                        <th>Status</th>
                        @if($canEditSettings)<th>Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($prsTariffs as $prs)
                    <tr>
                        <td>
                            <div class="fw-600 text-secondary">{{ $prs->nama }}</div>
                            @if($prs->keterangan)<div class="xs-text">{{ $prs->keterangan }}</div>@endif
                        </td>
                        <td class="num fw-600">{{ num_id($prs->kapasitas_m3_jam, 0) }} m3/jam</td>
                        <td class="num fw-700">{{ rp($prs->tarif_bulanan) }}</td>
                        <td><span class="status-chip status-{{ $prs->is_active ? 'success' : 'neutral' }}">{{ $prs->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        @if($canEditSettings)
                        <td>
                            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="prsEdit-{{ $prs->id }}">Ubah</button>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($canEditSettings)
    <section class="glass-dense col-span-4" style="padding: 20px;">
        <h3 class="card-title" style="margin-bottom: 12px;">Tambah Kapasitas PRS</h3>
        <form method="POST" action="{{ route('settings.prs-store') }}" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group">
                <label class="form-label">Nama PRS <span class="req">*</span></label>
                <input type="text" name="nama" class="form-control form-control-sm" required placeholder="PRS 1000 m3/jam (incl. gas meter)">
            </div>
            <div class="form-group">
                <label class="form-label">Kapasitas (m3/jam) <span class="req">*</span></label>
                <input type="number" step="1" min="1" name="kapasitas_m3_jam" class="form-control form-control-sm num" required>
            </div>
            <div class="form-group">
                <label class="form-label">Tarif Bulanan (Rp) <span class="req">*</span></label>
                <input type="number" step="1000" min="0" name="tarif_bulanan" class="form-control form-control-sm num" required>
            </div>
            <div class="form-group">
                <label class="form-label">Keterangan</label>
                <input type="text" name="keterangan" class="form-control form-control-sm">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Tambah Tarif PRS</button>
        </form>
    </section>

    @foreach($prsTariffs as $prs)
    <div id="prsEdit-{{ $prs->id }}" class="modal-backdrop" role="dialog" aria-modal="true">
        <div class="modal-panel glass-dense">
            <h3 class="card-title" style="margin-bottom: 10px;">Ubah Tarif PRS</h3>
            <form method="POST" action="{{ route('settings.prs-update', $prs) }}" style="display: flex; flex-direction: column; gap: 12px;">
                @csrf @method('PUT')
                <div class="form-group"><label class="form-label">Nama</label><input type="text" name="nama" class="form-control" value="{{ $prs->nama }}" required></div>
                <div class="form-grid">
                    <div class="form-group"><label class="form-label">Kapasitas (m3/jam)</label><input type="number" step="1" name="kapasitas_m3_jam" class="form-control num" value="{{ $prs->kapasitas_m3_jam }}" required></div>
                    <div class="form-group"><label class="form-label">Tarif / Bulan (Rp)</label><input type="number" step="1000" name="tarif_bulanan" class="form-control num" value="{{ $prs->tarif_bulanan }}" required></div>
                </div>
                <div class="form-group"><label class="form-label">Keterangan</label><input type="text" name="keterangan" class="form-control" value="{{ $prs->keterangan }}"></div>
                <div style="display: flex; gap: 16px;">
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem;"><input type="checkbox" name="include_gas_meter" value="1" @checked($prs->include_gas_meter)> Include gas meter</label>
                    <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem;"><input type="checkbox" name="is_active" value="1" @checked($prs->is_active)> Aktif</label>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    @endforeach
    @endif
</div>

{{-- TAB 4: TEMPLATE BIAYA --}}
@elseif($activeTab === 'template')
<div class="grid-12">
    @foreach($templates as $tpl)
    <section class="glass-dense col-span-6" style="padding: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; margin-bottom: 10px;">
            <div>
                <h3 class="card-title" style="font-size: 1rem;">{{ $tpl->nama }}</h3>
                <div class="xs-text">{{ $tpl->deskripsi }}</div>
                <div class="xs-text" style="margin-top: 4px;">Mode Solar: <strong>{{ ucfirst($tpl->solar_mode) }}</strong> &middot; PRS: <strong>{{ $tpl->prsTariff?->nama ?? '-' }}</strong></div>
            </div>
            @if($canEditSettings)
                <form method="POST" action="{{ route('settings.template-destroy', $tpl) }}" onsubmit="return confirm('Hapus template ini?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-ghost btn-sm text-danger">Hapus</button>
                </form>
            @endif
        </div>
        <div class="table-scroll">
            <table class="data-table is-compact">
                <thead><tr><th>Item</th><th>Basis</th><th class="num">Qty</th><th class="num">Tarif</th></tr></thead>
                <tbody>
                    @foreach($tpl->items as $ti)
                    <tr>
                        <td>{{ $ti->nama }}</td>
                        <td>{{ $bases[$ti->basis] ?? $ti->basis }}</td>
                        <td class="num">{{ num_id($ti->qty, 2, true) }}</td>
                        <td class="num">{{ rp($ti->tarif) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endforeach
</div>

{{-- TAB 5: PENGGUNA & PERAN (ADMIN ONLY) --}}
@elseif($activeTab === 'pengguna' && $isAdmin)
<div class="grid-12">
    <section class="glass-dense col-span-8" style="overflow: hidden;">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Pengguna &amp; Peran</h2>
                <div class="card-subtitle">Kelola akun Marketing, Finance, Manajemen, dan Administrator</div>
            </div>
        </div>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama &amp; Email</th>
                        <th>Peran</th>
                        <th>Jabatan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                    <tr>
                        <td>
                            <div class="fw-600 text-secondary">{{ $u->name }}</div>
                            <div class="xs-text">{{ $u->email }}</div>
                        </td>
                        <td><span class="version-pill">{{ $u->roleLabel() }}</span></td>
                        <td>{{ $u->jabatan ?: '-' }}</td>
                        <td><span class="status-chip status-{{ $u->is_active ? 'success' : 'danger' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="userEdit-{{ $u->id }}">Ubah</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="glass-dense col-span-4" style="padding: 20px;">
        <h3 class="card-title" style="margin-bottom: 12px;">Tambah Pengguna Baru</h3>
        <form method="POST" action="{{ route('settings.users-store') }}" style="display: flex; flex-direction: column; gap: 12px;">
            @csrf
            <div class="form-group"><label class="form-label">Nama Lengkap <span class="req">*</span></label><input type="text" name="name" class="form-control form-control-sm" required></div>
            <div class="form-group"><label class="form-label">Email <span class="req">*</span></label><input type="email" name="email" class="form-control form-control-sm" required></div>
            <div class="form-group">
                <label class="form-label">Peran <span class="req">*</span></label>
                <select name="role" class="form-select form-select-sm" required>
                    @foreach($roles as $rk => $rl)
                        <option value="{{ $rk }}">{{ $rl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group"><label class="form-label">Jabatan</label><input type="text" name="jabatan" class="form-control form-control-sm"></div>
            <div class="form-group"><label class="form-label">Kata Sandi Awal <span class="req">*</span></label><input type="password" name="password" class="form-control form-control-sm" required minlength="6"></div>
            <button type="submit" class="btn btn-primary btn-sm">Tambah Pengguna</button>
        </form>
    </section>

    @foreach($users as $u)
    <div id="userEdit-{{ $u->id }}" class="modal-backdrop" role="dialog" aria-modal="true">
        <div class="modal-panel glass-dense">
            <h3 class="card-title" style="margin-bottom: 10px;">Ubah Pengguna: {{ $u->name }}</h3>
            <form method="POST" action="{{ route('settings.users-update', $u) }}" style="display: flex; flex-direction: column; gap: 12px;">
                @csrf @method('PUT')
                <div class="form-group"><label class="form-label">Nama Lengkap</label><input type="text" name="name" class="form-control" value="{{ $u->name }}" required></div>
                <div class="form-group">
                    <label class="form-label">Peran</label>
                    <select name="role" class="form-select" required>
                        @foreach($roles as $rk => $rl)
                            <option value="{{ $rk }}" @selected($u->role === $rk)>{{ $rl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Jabatan</label><input type="text" name="jabatan" class="form-control" value="{{ $u->jabatan }}"></div>
                <div class="form-group"><label class="form-label">Ganti Kata Sandi (Opsional)</label><input type="password" name="password" class="form-control" minlength="6" placeholder="Kosongkan jika tidak diganti"></div>
                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 0.85rem;"><input type="checkbox" name="is_active" value="1" @checked($u->is_active)> Akun Aktif</label>
                <div style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button type="button" class="btn btn-secondary" data-modal-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    @endforeach
</div>
@endif
@endsection

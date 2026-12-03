<?php

namespace App\Http\Controllers;

use App\Models\CostTemplate;
use App\Models\FuelReference;
use App\Models\FuelReferenceAudit;
use App\Models\PrsTariff;
use App\Models\QuotationCostItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab = $request->string('tab', 'umum')->toString();
        if (! in_array($activeTab, ['umum', 'bahan-bakar', 'prs', 'template', 'pengguna'], true)) {
            $activeTab = 'umum';
        }

        $settingsByGroup = Setting::query()->orderBy('id')->get()->groupBy('group');
        $fuels = FuelReference::query()->with(['updater', 'audits.user'])->orderBy('id')->get();
        $prsTariffs = PrsTariff::query()->orderBy('kapasitas_m3_jam')->get();
        $templates = CostTemplate::query()->with(['items', 'prsTariff'])->orderBy('nama')->get();
        $users = $request->user()->isAdmin()
            ? User::query()->orderByRaw("FIELD(role, 'admin', 'management', 'finance', 'marketing')")->orderBy('name')->get()
            : collect();

        return view('settings.index', [
            'activeTab' => $activeTab,
            'settingsByGroup' => $settingsByGroup,
            'internalViewRoles' => Setting::internalViewRoles(),
            'fuels' => $fuels,
            'prsTariffs' => $prsTariffs,
            'templates' => $templates,
            'users' => $users,
            'roles' => User::ROLES,
            'categories' => QuotationCostItem::CATEGORIES,
            'bases' => QuotationCostItem::BASES,
            'mapsConfigured' => [
                'browser' => trim((string) config('services.google_maps.browser_key', '')) !== '',
                'server' => trim((string) config('services.google_maps.server_key', '')) !== '',
            ],
        ]);
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        if (! $request->user()->canManageSettings()) {
            abort(403, 'Hanya Admin atau Manajemen yang dapat mengubah pengaturan sistem.');
        }

        $scalarKeys = [
            'company_name', 'company_address_line_1', 'company_address_line_2',
            'company_phone', 'company_fax', 'company_email',
            'origin_name', 'origin_address', 'origin_lat', 'origin_lng',
            'default_kurs_usd', 'default_faktor_volume', 'default_faktor_harga',
            'default_harga_solar', 'default_km_per_liter', 'default_uang_makan',
            'default_hari_operasi', 'default_jam_operasi',
            'gtm_cost_basis_label', 'solar_multiplier_label', 'fee_treatment_note',
            'take_or_pay_min_percent',
        ];

        $booleanKeys = [
            'allow_per_quotation_factor_override',
            'ppn_enabled',
            'take_or_pay_enabled',
        ];

        $request->validate([
            'settings.default_kurs_usd' => ['nullable', 'numeric', 'gt:0'],
            'settings.default_faktor_volume' => ['nullable', 'numeric', 'gt:0'],
            'settings.default_faktor_harga' => ['nullable', 'numeric', 'gt:0'],
            'settings.default_harga_solar' => ['nullable', 'numeric', 'min:0'],
            'settings.default_km_per_liter' => ['nullable', 'numeric', 'gt:0'],
            'settings.origin_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'settings.origin_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'internal_view_roles' => ['nullable', 'array'],
            'internal_view_roles.*' => [Rule::in(array_keys(User::ROLES))],
        ]);

        $inputSettings = $request->input('settings', []);
        $userId = $request->user()->id;

        foreach ($scalarKeys as $key) {
            if (array_key_exists($key, $inputSettings)) {
                Setting::setValue($key, (string) ($inputSettings[$key] ?? ''), $userId);
            }
        }

        foreach ($booleanKeys as $key) {
            Setting::setValue($key, ! empty($inputSettings[$key]), $userId);
        }

        // Izin melihat angka internal per peran (admin selalu diizinkan)
        $roles = $request->input('internal_view_roles', []);
        if (! in_array(User::ROLE_ADMIN, $roles, true)) {
            $roles[] = User::ROLE_ADMIN;
        }
        Setting::setValue('internal_view_roles', array_values(array_unique($roles)), $userId);

        return redirect()
            ->route('settings.index', ['tab' => 'umum'])
            ->with('success', 'Pengaturan sistem dan asumsi perhitungan berhasil disimpan.');
    }

    public function updateFuelReference(Request $request, FuelReference $fuelReference): RedirectResponse
    {
        if (! $request->user()->canManageFuelReferences()) {
            abort(403, 'Hanya Admin atau Manajemen yang boleh mengubah tabel referensi bahan bakar.');
        }

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:30'],
            'btu_per_unit' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Alasan perubahan referensi bahan bakar wajib diisi untuk jejak audit.',
            'reason.min' => 'Alasan perubahan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($fuelReference, $validated, $request) {
            FuelReferenceAudit::query()->create([
                'fuel_reference_id' => $fuelReference->id,
                'user_id' => $request->user()->id,
                'old_nama' => $fuelReference->nama,
                'new_nama' => $validated['nama'],
                'old_satuan' => $fuelReference->satuan,
                'new_satuan' => $validated['satuan'],
                'old_btu_per_unit' => $fuelReference->btu_per_unit,
                'new_btu_per_unit' => $validated['btu_per_unit'],
                'reason' => $validated['reason'],
                'created_at' => now(),
            ]);

            $fuelReference->update([
                'nama' => $validated['nama'],
                'satuan' => $validated['satuan'],
                'btu_per_unit' => $validated['btu_per_unit'],
                'updated_by' => $request->user()->id,
            ]);
        });

        return redirect()
            ->route('settings.index', ['tab' => 'bahan-bakar'])
            ->with('success', "Referensi bahan bakar {$fuelReference->nama} diperbarui dan tercatat di log audit.");
    }

    public function storePrsTariff(Request $request): RedirectResponse
    {
        if (! $request->user()->canManageSettings()) {
            abort(403);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kapasitas_m3_jam' => ['required', 'numeric', 'gt:0'],
            'tarif_bulanan' => ['required', 'numeric', 'min:0'],
            'include_gas_meter' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        PrsTariff::query()->create([
            'nama' => $data['nama'],
            'kapasitas_m3_jam' => $data['kapasitas_m3_jam'],
            'tarif_bulanan' => $data['tarif_bulanan'],
            'include_gas_meter' => $request->boolean('include_gas_meter', true),
            'keterangan' => $data['keterangan'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('settings.index', ['tab' => 'prs'])->with('success', 'Tarif PRS baru berhasil ditambahkan.');
    }

    public function updatePrsTariff(Request $request, PrsTariff $prsTariff): RedirectResponse
    {
        if (! $request->user()->canManageSettings()) {
            abort(403);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'kapasitas_m3_jam' => ['required', 'numeric', 'gt:0'],
            'tarif_bulanan' => ['required', 'numeric', 'min:0'],
            'include_gas_meter' => ['nullable', 'boolean'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $prsTariff->update([
            'nama' => $data['nama'],
            'kapasitas_m3_jam' => $data['kapasitas_m3_jam'],
            'tarif_bulanan' => $data['tarif_bulanan'],
            'include_gas_meter' => $request->boolean('include_gas_meter'),
            'keterangan' => $data['keterangan'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('settings.index', ['tab' => 'prs'])->with('success', "Tarif {$prsTariff->nama} berhasil diperbarui.");
    }

    public function storeCostTemplate(Request $request): RedirectResponse
    {
        if (! $request->user()->canManageSettings() && ! $request->user()->isFinance()) {
            abort(403);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'prs_tariff_id' => ['nullable', 'exists:prs_tariffs,id'],
            'solar_mode' => ['required', Rule::in(['otomatis', 'manual'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kategori' => ['required', Rule::in(array_keys(QuotationCostItem::CATEGORIES))],
            'items.*.nama' => ['required', 'string', 'max:180'],
            'items.*.qty' => ['required', 'numeric', 'min:0'],
            'items.*.tarif' => ['required', 'numeric', 'min:0'],
            'items.*.basis' => ['required', Rule::in(array_keys(QuotationCostItem::BASES))],
            'items.*.penerima_fee' => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $tpl = CostTemplate::query()->create([
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'prs_tariff_id' => $data['prs_tariff_id'] ?? null,
                'solar_mode' => $data['solar_mode'],
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['items'] as $idx => $item) {
                $tpl->items()->create([
                    'kategori' => $item['kategori'],
                    'nama' => $item['nama'],
                    'qty' => $item['qty'],
                    'tarif' => $item['tarif'],
                    'basis' => $item['basis'],
                    'penerima_fee' => $item['penerima_fee'] ?? null,
                    'meta_json' => $item['kategori'] === 'solar_ritase' ? ['use_quotation_solar' => true] : null,
                    'sort_order' => $idx + 1,
                ]);
            }
        });

        return redirect()->route('settings.index', ['tab' => 'template'])->with('success', 'Template biaya baru berhasil disimpan.');
    }

    public function destroyCostTemplate(CostTemplate $costTemplate): RedirectResponse
    {
        if (! request()->user()->canManageSettings()) {
            abort(403);
        }

        $costTemplate->delete();

        return redirect()->route('settings.index', ['tab' => 'template'])->with('success', 'Template biaya telah dihapus.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat mengelola pengguna.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'jabatan' => ['nullable', 'string', 'max:100'],
        ]);

        User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'jabatan' => $data['jabatan'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('settings.index', ['tab' => 'pengguna'])->with('success', "Pengguna {$data['name']} berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Administrator yang dapat mengubah pengguna.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $payload = [
            'name' => $data['name'],
            'role' => $data['role'],
            'jabatan' => $data['jabatan'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $user->update($payload);

        return redirect()->route('settings.index', ['tab' => 'pengguna'])->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }
}

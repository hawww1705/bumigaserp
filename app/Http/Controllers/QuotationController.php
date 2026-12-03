<?php

namespace App\Http\Controllers;

use App\Domain\InvalidQuotationTransitionException;
use App\Domain\QuotationStateMachine;
use App\Http\Requests\SaveQuotationRequest;
use App\Models\CostTemplate;
use App\Models\FuelReference;
use App\Models\Prospect;
use App\Models\PrsTariff;
use App\Models\Quotation;
use App\Models\QuotationCostItem;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleMapsDistanceService;
use App\Services\QuotationCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function __construct(
        private readonly QuotationCalculatorService $calculator,
        private readonly QuotationStateMachine $stateMachine,
        private readonly GoogleMapsDistanceService $mapsDistance
    ) {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $canInternal = $user->canViewInternalNumbers();

        $query = Quotation::query()
            ->visibleFor($user)
            ->with(['prospect', 'creator', 'fuelReference']);

        // Filter versi: default tampilkan versi terbaru saja, atau semua versi
        $versionFilter = $request->string('versi', 'terbaru')->toString();
        if ($versionFilter === 'terbaru') {
            $query->where('is_latest_version', true);
        } elseif ($versionFilter === 'lama') {
            $query->where('is_latest_version', false);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if (! $user->isMarketing() && $request->filled('marketing_id')) {
            $query->where('created_by', (int) $request->input('marketing_id'));
        }

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor', 'like', "%{$search}%")
                    ->orWhere('judul', 'like', "%{$search}%")
                    ->orWhereHas('prospect', fn ($pq) => $pq->where('nama', 'like', "%{$search}%")->orWhere('kota', 'like', "%{$search}%"));
            });
        }

        $quotations = $query->orderByDesc('updated_at')->paginate(12)->withQueryString();

        $marketingUsers = User::query()
            ->whereIn('role', [User::ROLE_MARKETING, User::ROLE_ADMIN])
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('quotations.index', [
            'quotations' => $quotations,
            'canInternal' => $canInternal,
            'marketingUsers' => $marketingUsers,
            'statuses' => Quotation::STATUSES,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'versi' => $versionFilter,
                'marketing_id' => $request->string('marketing_id')->toString(),
                'q' => $request->string('q')->toString(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Quotation::class);

        $quotation = new Quotation([
            'input_mode' => Quotation::MODE_FUEL,
            'kurs_usd' => Setting::getValue('default_kurs_usd', 19000),
            'faktor_volume' => Setting::getValue('default_faktor_volume', 27.85),
            'faktor_harga' => Setting::getValue('default_faktor_harga', 27.85),
            'hpp_usd_mmbtu' => 0,
            'harga_beli_usd_mmbtu' => 10.00,
            'harga_jual_rp_m3' => 12500,
            'jam_operasi_hari' => Setting::getValue('default_jam_operasi', 8),
            'hari_operasi_bulan' => Setting::getValue('default_hari_operasi', 30),
            'solar_mode' => 'manual',
            'solar_km_per_liter' => Setting::getValue('default_km_per_liter', 5),
            'solar_harga_liter' => Setting::getValue('default_harga_solar', 6800),
            'solar_uang_makan' => Setting::getValue('default_uang_makan', 250000),
            'solar_hari' => Setting::getValue('default_hari_operasi', 30),
            'solar_jumlah_unit' => 1,
            'solar_tarif_harian' => 0,
            'jarak_km' => 0,
            'jarak_source' => 'manual',
            'take_or_pay_active' => (bool) Setting::getValue('take_or_pay_enabled', false),
        ]);

        if ($request->filled('prospect_id')) {
            $prospect = Prospect::find((int) $request->input('prospect_id'));
            if ($prospect) {
                $quotation->prospect_id = $prospect->id;
                $quotation->judul = 'Penawaran Suplai CNG — ' . $prospect->nama;
                $quotation->lokasi_alamat = $prospect->alamat;
                $quotation->lokasi_kota = $prospect->kota;
                $quotation->lokasi_lat = $prospect->lat;
                $quotation->lokasi_lng = $prospect->lng;
            }
        }

        return view('quotations.form', $this->formViewData($quotation, false, $request->user()));
    }

    public function store(SaveQuotationRequest $request): RedirectResponse
    {
        $this->authorize('create', Quotation::class);

        $validated = $request->validated();
        $user = $request->user();

        $quotation = DB::transaction(function () use ($validated, $user) {
            $quotation = new Quotation();
            $this->fillQuotationFromInput($quotation, $validated);
            $quotation->nomor = Quotation::generateNomor();
            $quotation->version = 1;
            $quotation->is_latest_version = true;
            $quotation->status = Quotation::STATUS_DRAFT;
            $quotation->created_by = $user->id;
            $quotation->is_price_final = false;
            $quotation->save();

            $quotation->update(['root_id' => $quotation->id]);

            $this->recalculateAndSyncCosts($quotation, $validated['cost_items'] ?? []);
            $this->stateMachine->recordInitialDraft($quotation, $user);

            return $quotation;
        });

        if (! empty($validated['submit_after_save'])) {
            $this->stateMachine->submit($quotation, $user, 'Diajukan langsung saat menyimpan penawaran.');

            return redirect()
                ->route('quotations.show', $quotation)
                ->with('success', "Penawaran {$quotation->nomor} ({$quotation->versionCode()}) berhasil disimpan dan diajukan ke Finance.");
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', "Draft penawaran {$quotation->nomor} ({$quotation->versionCode()}) berhasil disimpan.");
    }

    public function show(Request $request, Quotation $quotation): View
    {
        $this->authorize('view', $quotation);

        $quotation->load([
            'prospect',
            'creator',
            'approver',
            'fuelReference',
            'prsTariff',
            'costItems',
            'events.user',
        ]);

        $user = $request->user();
        $canInternal = $user->canViewInternalNumbers();
        $activeTab = $request->string('tab', 'ringkasan')->toString();
        if (! in_array($activeTab, ['ringkasan', 'biaya', 'riwayat'], true)) {
            $activeTab = 'ringkasan';
        }
        if ($activeTab === 'biaya' && ! $canInternal) {
            $activeTab = 'ringkasan';
        }

        $versions = $quotation->allVersions();
        $sensitivity = $canInternal ? $this->calculator->sensitivityAnalysis($quotation) : null;
        $recommendedPrs = PrsTariff::recommendForHourlyM3((float) $quotation->calc_m3_per_jam);

        return view('quotations.show', [
            'quotation' => $quotation,
            'canInternal' => $canInternal,
            'activeTab' => $activeTab,
            'versions' => $versions,
            'sensitivity' => $sensitivity,
            'recommendedPrs' => $recommendedPrs,
            'origin' => Setting::originStation(),
            'mapsBrowserKey' => (string) config('services.google_maps.browser_key', ''),
            'solarMultiplierLabel' => (string) Setting::getValue('solar_multiplier_label', 'Jumlah Unit / Rit per Hari'),
            'gtmCostLabel' => (string) Setting::getValue('gtm_cost_basis_label', 'Sewa / Cicilan per Bulan'),
        ]);
    }

    public function edit(Request $request, Quotation $quotation): View
    {
        $this->authorize('update', $quotation);

        $quotation->load(['costItems', 'prospect', 'fuelReference', 'prsTariff']);

        return view('quotations.form', $this->formViewData($quotation, true, $request->user()));
    }

    public function update(SaveQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('update', $quotation);

        $validated = $request->validated();
        $user = $request->user();

        DB::transaction(function () use ($quotation, $validated) {
            $this->fillQuotationFromInput($quotation, $validated);
            $quotation->save();

            $this->recalculateAndSyncCosts($quotation, $validated['cost_items'] ?? []);
        });

        if (! empty($validated['submit_after_save'])) {
            $this->stateMachine->submit($quotation, $user, 'Diajukan ke Finance setelah pembaruan draft.');

            return redirect()
                ->route('quotations.show', $quotation)
                ->with('success', "Penawaran {$quotation->nomor} ({$quotation->versionCode()}) diperbarui dan diajukan ke Finance.");
        }

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', "Perubahan draft {$quotation->nomor} ({$quotation->versionCode()}) berhasil disimpan.");
    }

    public function printInternal(Request $request, Quotation $quotation): View
    {
        $this->authorize('viewInternalNumbers', $quotation);

        $quotation->load(['prospect', 'creator', 'approver', 'fuelReference', 'prsTariff', 'costItems']);

        return view('quotations.print-internal', [
            'quotation' => $quotation,
            'company' => Setting::companyProfile(),
            'hargaBeliRpM3' => (float) $quotation->faktor_harga > 0
                ? ((float) $quotation->harga_beli_usd_mmbtu * (float) $quotation->kurs_usd) / (float) $quotation->faktor_harga
                : 0,
            'totalHppUsd' => (float) $quotation->harga_beli_usd_mmbtu + (float) $quotation->hpp_usd_mmbtu,
        ]);
    }

    /**
     * Endpoint pratinjau simulasi server-side (opsional dipanggil form via fetch).
     */
    public function simulate(Request $request): JsonResponse
    {
        $fuelId = $request->input('fuel_reference_id');
        $fuel = $fuelId ? FuelReference::find($fuelId) : null;

        $input = $request->all();
        $input['btu_per_unit'] = $fuel ? (string) $fuel->btu_per_unit : '0';
        $input['sync_solar_item'] = true;

        $result = $this->calculator->calculate($input, $request->input('cost_items', []));
        $recommendedPrs = PrsTariff::recommendForHourlyM3((float) $result['calc_m3_per_jam']);

        $response = [
            'calc_mmbtu_bulan' => (float) $result['calc_mmbtu_bulan'],
            'calc_m3_bulan' => (float) $result['calc_m3_bulan'],
            'calc_m3_per_jam' => (float) $result['calc_m3_per_jam'],
            'calc_harga_jual_usd_mmbtu' => (float) $result['calc_harga_jual_usd_mmbtu'],
            'calc_harga_jual_rp_mmbtu' => (float) $result['calc_harga_jual_rp_mmbtu'],
            'calc_biaya_cng_klien_bulan' => (float) $result['calc_biaya_cng_klien_bulan'],
            'calc_biaya_bbm_sekarang_bulan' => $result['calc_biaya_bbm_sekarang_bulan'] !== null ? (float) $result['calc_biaya_bbm_sekarang_bulan'] : null,
            'calc_penghematan_klien_bulan' => $result['calc_penghematan_klien_bulan'] !== null ? (float) $result['calc_penghematan_klien_bulan'] : null,
            'calc_penghematan_klien_persen' => $result['calc_penghematan_klien_persen'] !== null ? (float) $result['calc_penghematan_klien_persen'] : null,
            'recommended_prs' => $recommendedPrs ? [
                'id' => $recommendedPrs->id,
                'nama' => $recommendedPrs->nama,
                'tarif_bulanan' => (float) $recommendedPrs->tarif_bulanan,
            ] : null,
        ];

        if ($request->user()->canViewInternalNumbers()) {
            $response['calc_margin_usd_mmbtu'] = (float) $result['calc_margin_usd_mmbtu'];
            $response['calc_margin_rp_mmbtu'] = (float) $result['calc_margin_rp_mmbtu'];
            $response['calc_margin_kotor_bulan'] = (float) $result['calc_margin_kotor_bulan'];
            $response['calc_total_biaya_bulan'] = (float) $result['calc_total_biaya_bulan'];
            $response['calc_untung_bersih_bulan'] = (float) $result['calc_untung_bersih_bulan'];
            $response['calc_margin_persen'] = (float) $result['calc_margin_persen'];
            $response['calc_breakeven_rp_m3'] = (float) $result['calc_breakeven_rp_m3'];
            $response['solar_calculation'] = $result['solar_calculation'];
            $response['cost_items'] = $result['cost_items'];
        }

        return response()->json($response);
    }

    /**
     * Endpoint server-side untuk hitung jarak jalan Google Maps dengan cache dan tombol "Hitung Ulang".
     */
    public function calculateDistance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'force_refresh' => ['nullable', 'boolean'],
        ]);

        $result = $this->mapsDistance->calculateDistance(
            (float) $validated['lat'],
            (float) $validated['lng'],
            (bool) ($validated['force_refresh'] ?? false)
        );

        return response()->json($result);
    }

    public function templateItems(CostTemplate $template): JsonResponse
    {
        $template->load('items', 'prsTariff');

        return response()->json([
            'id' => $template->id,
            'nama' => $template->nama,
            'prs_tariff_id' => $template->prs_tariff_id,
            'solar_mode' => $template->solar_mode,
            'items' => $template->items->map(fn ($item) => [
                'kategori' => $item->kategori,
                'nama' => $item->nama,
                'qty' => (float) $item->qty,
                'tarif' => (float) $item->tarif,
                'basis' => $item->basis,
                'penerima_fee' => $item->penerima_fee,
                'meta_json' => $item->meta_json,
            ])->values(),
        ]);
    }

    // =========================================================================
    // AKSI WORKFLOW (SEMUA LEWAT STATE MACHINE)
    // =========================================================================

    public function submit(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('view', $quotation);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->stateMachine->submit($quotation, $request->user(), $data['notes'] ?? null);

            return redirect()
                ->route('quotations.show', $quotation)
                ->with('success', "Penawaran {$quotation->nomor} ({$quotation->versionCode()}) berhasil diajukan ke Finance.");
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function startReview(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->stateMachine->startFinanceReview($quotation, $request->user(), $data['notes'] ?? null);

            return back()->with('success', "Penawaran {$quotation->nomor} sekarang dalam status Review Finance.");
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function financeApprove(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'forward_to_management' => ['nullable', 'boolean'],
        ]);

        $forward = $request->has('forward_to_management')
            ? $request->boolean('forward_to_management')
            : true;

        try {
            $this->stateMachine->financeApprove($quotation, $request->user(), $data['notes'] ?? null, $forward);

            $msg = $forward
                ? "Penawaran {$quotation->nomor} telah di-ACC Finance dan diteruskan ke antrian Manajemen."
                : "Penawaran {$quotation->nomor} telah di-ACC Finance.";

            return back()->with('success', $msg);
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function sendToManagement(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->stateMachine->sendToManagement($quotation, $request->user(), $data['notes'] ?? null);

            return back()->with('success', "Penawaran {$quotation->nomor} diteruskan ke antrian Persetujuan Manajemen.");
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function financeRequestRevision(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'notes.required' => 'Catatan revisi wajib diisi saat meminta revisi penawaran.',
            'notes.min' => 'Catatan revisi minimal 3 karakter agar jelas bagi Marketing.',
        ]);

        try {
            $this->stateMachine->financeRequestRevision($quotation, $request->user(), $data['notes']);

            return back()->with('success', "Permintaan revisi untuk {$quotation->nomor} telah dikirim ke Marketing.");
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function createRevision(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('view', $quotation);

        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $newVersion = $this->stateMachine->createRevisionVersion($quotation, $request->user(), $data['notes'] ?? null);

            return redirect()
                ->route('quotations.edit', $newVersion)
                ->with('success', "Versi baru {$newVersion->nomor} ({$newVersion->versionCode()}) dibuat sebagai draft. Versi {$quotation->versionCode()} tetap tersimpan hanya-baca.");
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function managementApprove(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->stateMachine->managementApprove($quotation, $request->user(), $data['notes'] ?? null);

            return back()->with('success', "Penawaran {$quotation->nomor} ({$quotation->versionCode()}) DISETUJUI. Harga jual CNG sekarang berstatus FINAL.");
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function managementReject(Request $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->stateMachine->managementReject($quotation, $request->user(), $data['notes'] ?? null);

            return back()->with('success', "Penawaran {$quotation->nomor} ({$quotation->versionCode()}) telah ditolak oleh Manajemen.");
        } catch (InvalidQuotationTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function formViewData(Quotation $quotation, bool $isEdit, User $user): array
    {
        $prospects = Prospect::query()->orderBy('nama')->get();
        $fuels = FuelReference::query()->where('is_active', true)->orderBy('id')->get();
        $prsTariffs = PrsTariff::query()->where('is_active', true)->orderBy('kapasitas_m3_jam')->get();
        $templates = CostTemplate::query()->where('is_active', true)->with('items')->orderBy('nama')->get();

        // Bangun daftar item biaya: jika baru, isi katalog lengkap (yang 0 disembunyikan by default oleh UI)
        $existingItems = $isEdit
            ? $quotation->costItems->map(fn ($item) => [
                'kategori' => $item->kategori,
                'nama' => $item->nama,
                'qty' => (float) $item->qty,
                'tarif' => (float) $item->tarif,
                'basis' => $item->basis,
                'total' => (float) $item->total,
                'is_manual_override' => (bool) $item->is_manual_override,
                'penerima_fee' => $item->penerima_fee,
                'meta_json' => $item->meta_json,
            ])->all()
            : [];

        $existingCats = collect($existingItems)->pluck('kategori')->all();
        foreach (QuotationCostItem::defaultCatalog() as $defaultRow) {
            if (! in_array($defaultRow['kategori'], $existingCats, true)) {
                $existingItems[] = array_merge($defaultRow, [
                    'total' => 0,
                    'is_manual_override' => false,
                    'penerima_fee' => null,
                    'meta_json' => $defaultRow['kategori'] === 'solar_ritase' ? ['use_quotation_solar' => true] : null,
                ]);
            }
        }

        return [
            'quotation' => $quotation,
            'isEdit' => $isEdit,
            'canInternal' => $user->canViewInternalNumbers(),
            'prospects' => $prospects,
            'fuels' => $fuels,
            'prsTariffs' => $prsTariffs,
            'templates' => $templates,
            'costItems' => $existingItems,
            'categories' => QuotationCostItem::CATEGORIES,
            'bases' => QuotationCostItem::BASES,
            'origin' => Setting::originStation(),
            'mapsBrowserKey' => (string) config('services.google_maps.browser_key', ''),
            'allowFactorOverride' => (bool) Setting::getValue('allow_per_quotation_factor_override', true),
            'takeOrPayEnabledSetting' => (bool) Setting::getValue('take_or_pay_enabled', false),
            'solarMultiplierLabel' => (string) Setting::getValue('solar_multiplier_label', 'Jumlah Unit / Rit per Hari'),
            'gtmCostLabel' => (string) Setting::getValue('gtm_cost_basis_label', 'Sewa / Cicilan per Bulan'),
        ];
    }

    private function fillQuotationFromInput(Quotation $quotation, array $validated): void
    {
        $quotation->fill([
            'prospect_id' => $validated['prospect_id'],
            'judul' => $validated['judul'],
            'lokasi_alamat' => $validated['lokasi_alamat'] ?? null,
            'lokasi_kota' => $validated['lokasi_kota'] ?? null,
            'lokasi_lat' => $validated['lokasi_lat'] ?? null,
            'lokasi_lng' => $validated['lokasi_lng'] ?? null,
            'jarak_km' => $validated['jarak_km'] ?? 0,
            'jarak_source' => $validated['jarak_source'] ?? 'manual',
            'jarak_calculated_at' => ! empty($validated['jarak_calculated_at'])
                ? Carbon::parse($validated['jarak_calculated_at'])
                : ($quotation->jarak_calculated_at ?? now()),
            'route_duration_text' => $validated['route_duration_text'] ?? null,
            'route_polyline' => $validated['route_polyline'] ?? null,
            'input_mode' => $validated['input_mode'],
            'fuel_reference_id' => $validated['input_mode'] === Quotation::MODE_FUEL ? ($validated['fuel_reference_id'] ?? null) : null,
            'fuel_volume_bulan' => $validated['input_mode'] === Quotation::MODE_FUEL ? ($validated['fuel_volume_bulan'] ?? null) : null,
            'fuel_volume_detail' => $validated['input_mode'] === Quotation::MODE_FUEL ? ($validated['fuel_volume_detail'] ?? null) : null,
            'fuel_harga_satuan' => $validated['input_mode'] === Quotation::MODE_FUEL ? ($validated['fuel_harga_satuan'] ?? null) : null,
            'cng_m3_input' => $validated['input_mode'] === Quotation::MODE_CNG_DIRECT ? ($validated['cng_m3_input'] ?? null) : null,
            'harga_jual_rp_m3' => $validated['harga_jual_rp_m3'],
            'kurs_usd' => $validated['kurs_usd'],
            'harga_beli_usd_mmbtu' => $validated['harga_beli_usd_mmbtu'],
            'hpp_usd_mmbtu' => $validated['hpp_usd_mmbtu'] ?? 0,
            'faktor_volume' => $validated['faktor_volume'],
            'faktor_harga' => $validated['faktor_harga'],
            'jam_operasi_hari' => $validated['jam_operasi_hari'],
            'hari_operasi_bulan' => $validated['hari_operasi_bulan'],
            'prs_tariff_id' => $validated['prs_tariff_id'] ?? null,
            'take_or_pay_active' => (bool) ($validated['take_or_pay_active'] ?? false),
            'take_or_pay_min_m3' => $validated['take_or_pay_min_m3'] ?? null,
            'solar_mode' => $validated['solar_mode'],
            'solar_km_per_liter' => $validated['solar_km_per_liter'] ?? 5,
            'solar_harga_liter' => $validated['solar_harga_liter'] ?? 6800,
            'solar_uang_makan' => $validated['solar_uang_makan'] ?? 250000,
            'solar_hari' => $validated['solar_hari'] ?? 30,
            'solar_jumlah_unit' => $validated['solar_jumlah_unit'] ?? 1,
            'solar_tarif_harian' => $validated['solar_tarif_harian'] ?? 0,
            'catatan_marketing' => $validated['catatan_marketing'] ?? null,
        ]);
    }

    private function recalculateAndSyncCosts(Quotation $quotation, array $rawItems): void
    {
        $normalized = [];
        foreach ($rawItems as $idx => $item) {
            $kategori = $item['kategori'] ?? 'lain_lain';
            $meta = [];
            if ($kategori === 'solar_ritase' && empty($item['is_manual_override'])) {
                $meta['use_quotation_solar'] = true;
            }
            $normalized[] = [
                'kategori' => $kategori,
                'nama' => $item['nama'] ?? (QuotationCostItem::CATEGORIES[$kategori] ?? 'Biaya'),
                'qty' => $item['qty'] ?? 0,
                'tarif' => $item['tarif'] ?? 0,
                'basis' => $item['basis'] ?? QuotationCostItem::BASIS_PER_BULAN,
                'total' => $item['total'] ?? 0,
                'is_manual_override' => ! empty($item['is_manual_override']),
                'penerima_fee' => $item['penerima_fee'] ?? null,
                'meta_json' => $meta ?: null,
                'sort_order' => $idx + 1,
            ];
        }

        $quotation->load('fuelReference');
        $calc = $this->calculator->calculateForQuotation($quotation, $normalized);
        $this->calculator->applyToQuotation($quotation, $calc);
        $quotation->save();

        $quotation->costItems()->delete();
        foreach ($calc['cost_items'] as $idx => $resolved) {
            // Simpan semua item yang bernilai > 0 atau memiliki tarif/nama khusus (hindari sampah kosong)
            if ((float) $resolved['total'] > 0 || (float) $resolved['tarif'] > 0 || $resolved['kategori'] === 'solar_ritase') {
                $quotation->costItems()->create(array_merge($resolved, [
                    'sort_order' => $idx + 1,
                ]));
            }
        }
    }
}

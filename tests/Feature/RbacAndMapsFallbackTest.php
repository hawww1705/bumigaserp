<?php

namespace Tests\Feature;

use App\Models\DistanceCache;
use App\Models\FuelReference;
use App\Models\Quotation;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RbacAndMapsFallbackTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_marketing_can_only_view_own_quotations_and_cannot_access_approval_queues(): void
    {
        $roma = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();
        $rina = User::query()->where('email', 'rina@bumigas.local')->firstOrFail();

        $rinaQuotation = Quotation::query()->where('created_by', $rina->id)->firstOrFail();
        $romaDraft = Quotation::query()->where('created_by', $roma->id)->where('status', Quotation::STATUS_DRAFT)->firstOrFail();
        $romaSubmitted = Quotation::query()->where('created_by', $roma->id)->where('status', Quotation::STATUS_DIAJUKAN)->firstOrFail();

        // Roma tidak boleh melihat penawaran milik Rina (baik internal maupun eksternal)
        $this->actingAs($roma)->get(route('quotations.show', $rinaQuotation))->assertForbidden();
        $this->actingAs($roma)->get(route('quotations.external', $rinaQuotation))->assertForbidden();

        // Roma boleh edit draft miliknya, tapi tidak boleh edit yang sudah diajukan
        $this->actingAs($roma)->get(route('quotations.edit', $romaDraft))->assertOk();
        $this->actingAs($roma)->get(route('quotations.edit', $romaSubmitted))->assertForbidden();

        // Roma tidak boleh masuk antrian Finance maupun Manajemen
        $this->actingAs($roma)->get(route('queues.finance'))->assertForbidden();
        $this->actingAs($roma)->get(route('queues.management'))->assertForbidden();
    }

    public function test_fuel_reference_update_is_restricted_to_admin_and_management_with_audit(): void
    {
        $roma = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();
        $naning = User::query()->where('email', 'naning@bumigas.local')->firstOrFail();
        $gavin = User::query()->where('email', 'gavin@bumigas.local')->firstOrFail();
        $lpg = FuelReference::query()->where('code', 'lpg')->firstOrFail();

        $payload = [
            'nama' => 'LPG',
            'satuan' => 'kg',
            'btu_per_unit' => 44200,
            'reason' => 'Pembaruan hasil uji lab terbaru.',
        ];

        $this->actingAs($roma)->put(route('settings.fuel-update', $lpg), $payload)->assertForbidden();
        $this->actingAs($naning)->put(route('settings.fuel-update', $lpg), $payload)->assertForbidden();

        $this->actingAs($gavin)->put(route('settings.fuel-update', $lpg), $payload)->assertRedirect();
        $lpg->refresh();
        $this->assertEqualsWithDelta(44200.0, (float) $lpg->btu_per_unit, 0.01);
        $this->assertEquals(1, $lpg->audits()->count());
        $this->assertEquals('Pembaruan hasil uji lab terbaru.', $lpg->audits()->first()->reason);
    }

    public function test_internal_view_permission_can_be_toggled_per_role_via_settings(): void
    {
        $roma = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();
        $q = Quotation::query()->where('created_by', $roma->id)->firstOrFail();

        // Default: marketing boleh lihat angka internal
        $this->actingAs($roma)->get(route('quotations.print-internal', $q))->assertOk();

        // Cabut izin marketing dari pengaturan internal_view_roles
        Setting::setValue('internal_view_roles', [User::ROLE_FINANCE, User::ROLE_MANAGEMENT, User::ROLE_ADMIN]);

        $this->actingAs($roma)->get(route('quotations.print-internal', $q))->assertForbidden();
    }

    public function test_google_maps_distance_fallback_and_caching(): void
    {
        $roma = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();

        // 1. Ketika API key kosong -> fallback manual tanpa error 500
        config(['services.google_maps.server_key' => '']);
        $respManual = $this->actingAs($roma)->postJson(route('quotations.calculate-distance'), [
            'lat' => -7.56812,
            'lng' => 110.87584,
        ]);
        $respManual->assertOk()
            ->assertJson(['ok' => false, 'source' => 'manual']);

        // 2. Ketika API key terisi -> panggil Routes API lalu cache di DB
        config(['services.google_maps.server_key' => 'fake-server-key']);
        Http::fake([
            'routes.googleapis.com/*' => Http::response([
                'routes' => [[
                    'distanceMeters' => 241200,
                    'duration' => '11400s',
                    'polyline' => ['encodedPolyline' => 'abc123'],
                ]],
            ], 200),
        ]);

        $resp1 = $this->actingAs($roma)->postJson(route('quotations.calculate-distance'), [
            'lat' => -7.56812,
            'lng' => 110.87584,
        ]);
        $resp1->assertOk()
            ->assertJson([
                'ok' => true,
                'source' => 'google',
                'cached' => false,
                'distance_km' => 241.2,
            ]);
        $this->assertEquals(1, DistanceCache::query()->count());

        // Panggilan kedua tanpa force_refresh mengambil dari cache (tidak call HTTP lagi)
        $resp2 = $this->actingAs($roma)->postJson(route('quotations.calculate-distance'), [
            'lat' => -7.56812,
            'lng' => 110.87584,
        ]);
        $resp2->assertOk()->assertJson(['ok' => true, 'cached' => true, 'distance_km' => 241.2]);
        Http::assertSentCount(1);

        // Panggilan dengan force_refresh=true ("Hitung Ulang") memanggil API lagi
        $resp3 = $this->actingAs($roma)->postJson(route('quotations.calculate-distance'), [
            'lat' => -7.56812,
            'lng' => 110.87584,
            'force_refresh' => true,
        ]);
        $resp3->assertOk()->assertJson(['ok' => true, 'cached' => false]);
        Http::assertSentCount(2);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Quotation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExternalViewIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_external_view_requires_login(): void
    {
        $q = Quotation::query()->firstOrFail();

        $this->get(route('quotations.external', $q))
            ->assertRedirect(route('login'));
    }

    public function test_external_html_never_leaks_margin_profit_purchase_price_or_internal_costs(): void
    {
        $finance = User::query()->where('email', 'naning@bumigas.local')->firstOrFail();

        // Kasus 1: RS. Wongsonegoro (belum disetujui manajemen -> WAJIB ada HARGA SEMENTARA & watermark DRAFT)
        $wongsonegoro = Quotation::query()->where('nomor', 'QUO-202612-0001')->firstOrFail();
        $resp1 = $this->actingAs($finance)->get(route('quotations.external', $wongsonegoro));
        $resp1->assertOk();

        $html1 = $resp1->getContent();
        $lower1 = strtolower($html1);

        // Yang HARUS tampil untuk klien:
        $resp1->assertSee('RSUD K.R.M.T. Wongsonegoro Semarang');
        $resp1->assertSee('HARGA SEMENTARA');
        $resp1->assertSee('DRAFT — BELUM DISETUJUI');
        $resp1->assertSee('56.201.877,86');
        $resp1->assertSee('22.998.122,14');

        // Yang HARUS TIDAK PERNAH muncul di HTML eksternal (kata maupun angka internal!):
        $forbiddenTerms = [
            'margin',
            'untung',
            'harga beli',
            'harga pokok',
            'operasional pt',
            'pengeluaran pt',
            'saving untuk pt',
            'break-even',
            'cradle',
            'ritase',
            'gaji operator',
            '22.963.855',
            '19.885.499',
            '3.078.356',
            '5,48%',
            '12.037,46',
        ];

        foreach ($forbiddenTerms as $term) {
            $this->assertStringNotContainsString(
                $term,
                $lower1,
                "HTML tampilan eksternal RS Wongsonegoro bocor memuat data internal: '{$term}'"
            );
        }

        // Kasus 2: Garmen Palur (SUDAH disetujui manajemen -> TIDAK boleh ada watermark DRAFT)
        $palur = Quotation::query()->where('nomor', 'QUO-202612-0002')->firstOrFail();
        $resp2 = $this->actingAs($finance)->get(route('quotations.external', $palur));
        $resp2->assertOk();

        $html2 = $resp2->getContent();
        $lower2 = strtolower($html2);

        $resp2->assertSee('GARMEN PALUR');
        $resp2->assertSee('1.005.385.996,41');
        $resp2->assertSee('PENAWARAN RESMI');
        $resp2->assertDontSee('DRAFT — BELUM DISETUJUI');
        $resp2->assertDontSee('HARGA SEMENTARA');

        $forbiddenPalur = [
            'margin',
            'untung',
            'harga beli',
            'harga pokok',
            'operasional pt',
            'pengeluaran pt',
            'saving untuk pt',
            'break-even',
            'gtm 10 ft',
            'ritase',
            '391.382.405',
            '279.100.000',
            '112.282.405',
            '111.600.000',
            '137.500.000',
            '8,55',
            '11,17%',
            '8.883,19',
        ];

        foreach ($forbiddenPalur as $term) {
            $this->assertStringNotContainsString(
                $term,
                $lower2,
                "HTML tampilan eksternal Garmen Palur bocor memuat data internal: '{$term}'"
            );
        }
    }
}

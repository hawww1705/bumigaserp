<?php

namespace Tests\Feature;

use App\Domain\InvalidQuotationTransitionException;
use App\Domain\QuotationStateMachine;
use App\Models\Quotation;
use App\Models\QuotationEvent;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class QuotationWorkflowAndStateMachineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_full_happy_path_with_revision_versioning_and_final_approval(): void
    {
        $marketing = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();
        $finance = User::query()->where('email', 'naning@bumigas.local')->firstOrFail();
        $management = User::query()->where('email', 'gavin@bumigas.local')->firstOrFail();

        $draft = Quotation::query()->where('status', Quotation::STATUS_DRAFT)->firstOrFail();
        $this->assertEquals(1, $draft->version);
        $this->assertTrue($draft->isPriceTemporary());

        // 1. Marketing ajukan (draft -> diajukan)
        $this->actingAs($marketing)
            ->post(route('quotations.submit', $draft))
            ->assertRedirect();
        $draft->refresh();
        $this->assertEquals(Quotation::STATUS_DIAJUKAN, $draft->status);
        $this->assertNotNull($draft->snapshot_json);

        // 2. Finance mulai review (diajukan -> review_finance)
        $this->actingAs($finance)
            ->post(route('quotations.start-review', $draft))
            ->assertRedirect();
        $draft->refresh();
        $this->assertEquals(Quotation::STATUS_REVIEW_FINANCE, $draft->status);

        // 3. Finance minta revisi TANPA catatan -> wajib ditolak validasi!
        $this->actingAs($finance)
            ->post(route('quotations.finance-revision', $draft), ['notes' => ''])
            ->assertSessionHasErrors('notes');
        $draft->refresh();
        $this->assertEquals(Quotation::STATUS_REVIEW_FINANCE, $draft->status);

        // 4. Finance minta revisi DENGAN catatan (review_finance -> revisi)
        $this->actingAs($finance)
            ->post(route('quotations.finance-revision', $draft), ['notes' => 'Mohon sesuaikan harga jual menjadi Rp 11.500/m3.'])
            ->assertRedirect();
        $draft->refresh();
        $this->assertEquals(Quotation::STATUS_REVISI, $draft->status);

        // 5. Marketing buat versi baru (v2) -> v1 tetap revisi & hanya-baca!
        $this->actingAs($marketing)
            ->post(route('quotations.create-revision', $draft))
            ->assertRedirect();

        $draft->refresh();
        $this->assertEquals(Quotation::STATUS_REVISI, $draft->status);
        $this->assertFalse($draft->is_latest_version);
        $this->assertTrue($draft->isReadOnly());

        $v2 = Quotation::query()
            ->where('nomor', $draft->nomor)
            ->where('version', 2)
            ->firstOrFail();
        $this->assertEquals(Quotation::STATUS_DRAFT, $v2->status);
        $this->assertTrue($v2->is_latest_version);
        $this->assertEquals($draft->costItems()->count(), $v2->costItems()->count());

        // v1 tidak boleh diedit lagi
        $this->actingAs($marketing)
            ->get(route('quotations.edit', $draft))
            ->assertForbidden();

        // 6. Ajukan v2 -> ACC Finance (otomatis ke review_finance -> acc_finance -> menunggu_manajemen)
        $this->actingAs($marketing)->post(route('quotations.submit', $v2))->assertRedirect();
        $this->actingAs($finance)->post(route('quotations.finance-approve', $v2), [
            'notes' => 'Revisi v2 sudah memenuhi target margin.',
            'forward_to_management' => 1,
        ])->assertRedirect();

        $v2->refresh();
        $this->assertEquals(Quotation::STATUS_MENUNGGU_MANAJEMEN, $v2->status);
        $this->assertTrue($v2->isPriceTemporary());

        // 7. Manajemen Accept (menunggu_manajemen -> disetujui) -> harga menjadi FINAL
        $this->actingAs($management)
            ->post(route('quotations.management-approve', $v2), ['notes' => 'Disetujui untuk dikirim ke klien.'])
            ->assertRedirect();

        $v2->refresh();
        $this->assertEquals(Quotation::STATUS_DISETUJUI, $v2->status);
        $this->assertTrue($v2->is_price_final);
        $this->assertFalse($v2->isPriceTemporary());
        $this->assertGreaterThanOrEqual(5, $v2->events()->count());
    }

    public function test_management_can_decline_quotation(): void
    {
        $management = User::query()->where('email', 'gavin@bumigas.local')->firstOrFail();
        $waiting = Quotation::query()->where('status', Quotation::STATUS_MENUNGGU_MANAJEMEN)->firstOrFail();

        $this->actingAs($management)
            ->post(route('quotations.management-reject', $waiting), ['notes' => 'Harga beli belum final.'])
            ->assertRedirect();

        $waiting->refresh();
        $this->assertEquals(Quotation::STATUS_DITOLAK, $waiting->status);
        $this->assertFalse($waiting->is_price_final);
    }

    public function test_state_machine_rejects_every_illegal_transition(): void
    {
        $sm = app(QuotationStateMachine::class);
        $marketing = User::query()->where('email', 'roma@bumigas.local')->firstOrFail();
        $finance = User::query()->where('email', 'naning@bumigas.local')->firstOrFail();
        $management = User::query()->where('email', 'gavin@bumigas.local')->firstOrFail();

        $illegalPairs = [
            [Quotation::STATUS_DRAFT, Quotation::STATUS_REVIEW_FINANCE],
            [Quotation::STATUS_DRAFT, Quotation::STATUS_ACC_FINANCE],
            [Quotation::STATUS_DRAFT, Quotation::STATUS_MENUNGGU_MANAJEMEN],
            [Quotation::STATUS_DRAFT, Quotation::STATUS_DISETUJUI],
            [Quotation::STATUS_DRAFT, Quotation::STATUS_DITOLAK],
            [Quotation::STATUS_DIAJUKAN, Quotation::STATUS_ACC_FINANCE],
            [Quotation::STATUS_DIAJUKAN, Quotation::STATUS_DISETUJUI],
            [Quotation::STATUS_REVIEW_FINANCE, Quotation::STATUS_DISETUJUI],
            [Quotation::STATUS_REVIEW_FINANCE, Quotation::STATUS_MENUNGGU_MANAJEMEN],
            [Quotation::STATUS_ACC_FINANCE, Quotation::STATUS_DISETUJUI],
            [Quotation::STATUS_REVISI, Quotation::STATUS_DIAJUKAN],
            [Quotation::STATUS_DISETUJUI, Quotation::STATUS_DRAFT],
            [Quotation::STATUS_DISETUJUI, Quotation::STATUS_REVISI],
            [Quotation::STATUS_DITOLAK, Quotation::STATUS_DISETUJUI],
            [Quotation::STATUS_DITOLAK, Quotation::STATUS_DRAFT],
        ];

        foreach ($illegalPairs as [$from, $to]) {
            $this->assertFalse($sm->canTransition($from, $to), "Transisi {$from} -> {$to} harus ditolak.");
        }

        // Uji langsung pemanggilan method state machine pada status yang salah
        $draft = Quotation::query()->where('status', Quotation::STATUS_DRAFT)->firstOrFail();
        $this->expectException(InvalidQuotationTransitionException::class);
        $sm->managementApprove($draft, $management);
    }

    public function test_quotation_events_are_strictly_immutable(): void
    {
        $event = QuotationEvent::query()->firstOrFail();

        try {
            $event->update(['notes' => 'Coba ubah riwayat']);
            $this->fail('QuotationEvent seharusnya tidak boleh bisa diedit.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('permanen', $e->getMessage());
        }

        try {
            $event->delete();
            $this->fail('QuotationEvent seharusnya tidak boleh bisa dihapus.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('permanen', $e->getMessage());
        }
    }
}

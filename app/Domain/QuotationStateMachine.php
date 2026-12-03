<?php

namespace App\Domain;

use App\Models\Quotation;
use App\Models\QuotationEvent;
use App\Models\User;
use App\Services\QuotationCalculatorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * State machine resmi untuk alur persetujuan penawaran CNG:
 *   draft -> diajukan -> review_finance -> [revisi -> draft (versi baru)]
 *                                       atau acc_finance -> menunggu_manajemen -> disetujui | ditolak
 */
class QuotationStateMachine
{
    public const TRANSITIONS = [
        Quotation::STATUS_DRAFT => [
            Quotation::STATUS_DIAJUKAN,
        ],
        Quotation::STATUS_DIAJUKAN => [
            Quotation::STATUS_REVIEW_FINANCE,
        ],
        Quotation::STATUS_REVIEW_FINANCE => [
            Quotation::STATUS_ACC_FINANCE,
            Quotation::STATUS_REVISI,
        ],
        Quotation::STATUS_REVISI => [
            Quotation::STATUS_DRAFT, // Hanya melalui pembuatan versi baru (v2, v3, ...)
        ],
        Quotation::STATUS_ACC_FINANCE => [
            Quotation::STATUS_MENUNGGU_MANAJEMEN,
        ],
        Quotation::STATUS_MENUNGGU_MANAJEMEN => [
            Quotation::STATUS_DISETUJUI,
            Quotation::STATUS_DITOLAK,
        ],
        Quotation::STATUS_DISETUJUI => [],
        Quotation::STATUS_DITOLAK => [],
    ];

    public function __construct(
        private readonly QuotationCalculatorService $calculator
    ) {
    }

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function assertTransitionAllowed(Quotation $quotation, string $toStatus): void
    {
        if (! $this->canTransition($quotation->status, $toStatus)) {
            throw new InvalidQuotationTransitionException(
                sprintf(
                    'Transisi status tidak sah: dari "%s" ke "%s".',
                    Quotation::STATUSES[$quotation->status] ?? $quotation->status,
                    Quotation::STATUSES[$toStatus] ?? $toStatus
                )
            );
        }
    }

    /**
     * Marketing mengajukan draft -> diajukan.
     * Hasil perhitungan dihitung ulang di server dan dibekukan sebagai snapshot.
     */
    public function submit(Quotation $quotation, User $user, ?string $notes = null): Quotation
    {
        if (! $user->isAdmin() && ! ($user->isMarketing() && (int) $quotation->created_by === (int) $user->id)) {
            throw new InvalidQuotationTransitionException('Hanya pemilik penawaran (Marketing) atau Admin yang dapat mengajukan draft.');
        }

        if (! $quotation->is_latest_version) {
            throw new InvalidQuotationTransitionException('Hanya versi terbaru yang dapat diajukan.');
        }

        $this->assertTransitionAllowed($quotation, Quotation::STATUS_DIAJUKAN);

        return DB::transaction(function () use ($quotation, $user, $notes) {
            $quotation->load(['fuelReference', 'costItems', 'prospect', 'prsTariff']);
            $calc = $this->calculator->calculateForQuotation($quotation);
            $this->calculator->applyToQuotation($quotation, $calc);

            // Sinkronkan item biaya terhitung
            foreach ($quotation->costItems as $idx => $item) {
                if (isset($calc['cost_items'][$idx])) {
                    $resolved = $calc['cost_items'][$idx];
                    $item->update([
                        'qty' => $resolved['qty'],
                        'tarif' => $resolved['tarif'],
                        'basis' => $resolved['basis'],
                        'total' => $resolved['total'],
                        'meta_json' => $resolved['meta_json'],
                    ]);
                }
            }

            $fromStatus = $quotation->status;
            $quotation->status = Quotation::STATUS_DIAJUKAN;
            $quotation->is_price_final = false;
            $quotation->submitted_at = now();
            $quotation->snapshot_json = json_encode($this->buildSnapshotPayload($quotation, $calc), JSON_UNESCAPED_UNICODE);
            $quotation->save();

            $this->recordEvent($quotation, $fromStatus, Quotation::STATUS_DIAJUKAN, 'ajukan', $user, $notes);

            return $quotation->fresh(['costItems', 'events.user']);
        });
    }

    /**
     * Finance mengambil penawaran ke tahap review: diajukan -> review_finance.
     */
    public function startFinanceReview(Quotation $quotation, User $user, ?string $notes = null): Quotation
    {
        if (! $user->isRole(User::ROLE_FINANCE, User::ROLE_ADMIN)) {
            throw new InvalidQuotationTransitionException('Hanya Finance atau Admin yang dapat memulai review penawaran.');
        }

        $this->assertTransitionAllowed($quotation, Quotation::STATUS_REVIEW_FINANCE);

        return DB::transaction(function () use ($quotation, $user, $notes) {
            $fromStatus = $quotation->status;
            $quotation->status = Quotation::STATUS_REVIEW_FINANCE;
            $quotation->save();

            $this->recordEvent($quotation, $fromStatus, Quotation::STATUS_REVIEW_FINANCE, 'mulai_review', $user, $notes);

            return $quotation;
        });
    }

    /**
     * Finance menyetujui (ACC): review_finance -> acc_finance (dan opsional langsung -> menunggu_manajemen).
     */
    public function financeApprove(
        Quotation $quotation,
        User $user,
        ?string $notes = null,
        bool $forwardToManagement = true
    ): Quotation {
        if (! $user->isRole(User::ROLE_FINANCE, User::ROLE_ADMIN)) {
            throw new InvalidQuotationTransitionException('Hanya Finance atau Admin yang dapat memberikan ACC Finance.');
        }

        return DB::transaction(function () use ($quotation, $user, $notes, $forwardToManagement) {
            if ($quotation->status === Quotation::STATUS_DIAJUKAN) {
                $quotation = $this->startFinanceReview($quotation, $user, 'Otomatis masuk tahap review Finance.');
            }

            $this->assertTransitionAllowed($quotation, Quotation::STATUS_ACC_FINANCE);

            $fromStatus = $quotation->status;
            $quotation->status = Quotation::STATUS_ACC_FINANCE;
            $quotation->save();

            $this->recordEvent($quotation, $fromStatus, Quotation::STATUS_ACC_FINANCE, 'acc_finance', $user, $notes);

            if ($forwardToManagement) {
                $quotation = $this->sendToManagement($quotation, $user, $notes);
            }

            return $quotation->fresh(['events.user']);
        });
    }

    /**
     * Meneruskan penawaran yang sudah ACC Finance ke antrian Manajemen: acc_finance -> menunggu_manajemen.
     */
    public function sendToManagement(Quotation $quotation, User $user, ?string $notes = null): Quotation
    {
        if (! $user->isRole(User::ROLE_FINANCE, User::ROLE_ADMIN)) {
            throw new InvalidQuotationTransitionException('Hanya Finance atau Admin yang dapat meneruskan penawaran ke Manajemen.');
        }

        $this->assertTransitionAllowed($quotation, Quotation::STATUS_MENUNGGU_MANAJEMEN);

        return DB::transaction(function () use ($quotation, $user, $notes) {
            $fromStatus = $quotation->status;
            $quotation->status = Quotation::STATUS_MENUNGGU_MANAJEMEN;
            $quotation->save();

            $this->recordEvent($quotation, $fromStatus, Quotation::STATUS_MENUNGGU_MANAJEMEN, 'kirim_manajemen', $user, $notes);

            return $quotation;
        });
    }

    /**
     * Finance meminta revisi: review_finance -> revisi (catatan WAJIB!).
     */
    public function financeRequestRevision(Quotation $quotation, User $user, ?string $notes): Quotation
    {
        if (! $user->isRole(User::ROLE_FINANCE, User::ROLE_ADMIN)) {
            throw new InvalidQuotationTransitionException('Hanya Finance atau Admin yang dapat meminta revisi.');
        }

        $cleanNotes = trim((string) $notes);
        if ($cleanNotes === '') {
            throw ValidationException::withMessages([
                'notes' => 'Catatan revisi wajib diisi saat meminta revisi penawaran.',
            ]);
        }

        return DB::transaction(function () use ($quotation, $user, $cleanNotes) {
            if ($quotation->status === Quotation::STATUS_DIAJUKAN) {
                $quotation = $this->startFinanceReview($quotation, $user, 'Otomatis masuk tahap review Finance.');
            }

            $this->assertTransitionAllowed($quotation, Quotation::STATUS_REVISI);

            $fromStatus = $quotation->status;
            $quotation->status = Quotation::STATUS_REVISI;
            $quotation->is_price_final = false;
            $quotation->save();

            $this->recordEvent($quotation, $fromStatus, Quotation::STATUS_REVISI, 'minta_revisi', $user, $cleanNotes);

            return $quotation->fresh(['events.user']);
        });
    }

    /**
     * Membuat VERSI BARU (v2, v3, ...) dari penawaran berstatus revisi.
     * Versi lama tetap ada dalam status `revisi` dan hanya-baca.
     */
    public function createRevisionVersion(Quotation $quotation, User $user, ?string $notes = null): Quotation
    {
        if (! $user->isAdmin() && ! ($user->isMarketing() && (int) $quotation->created_by === (int) $user->id)) {
            throw new InvalidQuotationTransitionException('Hanya pemilik penawaran (Marketing) atau Admin yang dapat membuat versi revisi.');
        }

        if (! $quotation->is_latest_version) {
            throw new InvalidQuotationTransitionException('Versi revisi baru hanya dapat dibuat dari versi terbaru.');
        }

        $this->assertTransitionAllowed($quotation, Quotation::STATUS_DRAFT);

        return DB::transaction(function () use ($quotation, $user, $notes) {
            $quotation->load('costItems');

            $rootId = $quotation->root_id ?? $quotation->id;
            if (! $quotation->root_id) {
                $quotation->root_id = $rootId;
            }
            $quotation->is_latest_version = false;
            $quotation->save();

            $newVersion = $quotation->replicate([
                'is_price_final',
                'submitted_at',
                'approved_at',
                'approved_by',
                'snapshot_json',
            ]);

            $newVersion->root_id = $rootId;
            $newVersion->parent_id = $quotation->id;
            $newVersion->version = $quotation->version + 1;
            $newVersion->is_latest_version = true;
            $newVersion->status = Quotation::STATUS_DRAFT;
            $newVersion->is_price_final = false;
            $newVersion->submitted_at = null;
            $newVersion->approved_at = null;
            $newVersion->approved_by = null;
            $newVersion->snapshot_json = null;
            $newVersion->save();

            foreach ($quotation->costItems as $item) {
                $clonedItem = $item->replicate();
                $clonedItem->quotation_id = $newVersion->id;
                $clonedItem->save();
            }

            $eventNote = trim((string) $notes) !== ''
                ? trim((string) $notes)
                : "Dibuat sebagai revisi v{$newVersion->version} dari versi v{$quotation->version}.";

            $this->recordEvent($newVersion, Quotation::STATUS_REVISI, Quotation::STATUS_DRAFT, 'buat_versi_revisi', $user, $eventNote);

            return $newVersion->fresh(['costItems', 'events.user']);
        });
    }

    /**
     * Manajemen menyetujui penawaran (Accept): menunggu_manajemen -> disetujui.
     * Status harga jual CNG menjadi FINAL (tidak lagi "HARGA SEMENTARA").
     */
    public function managementApprove(Quotation $quotation, User $user, ?string $notes = null): Quotation
    {
        if (! $user->isRole(User::ROLE_MANAGEMENT, User::ROLE_ADMIN)) {
            throw new InvalidQuotationTransitionException('Hanya Manajemen atau Admin yang dapat memberikan persetujuan akhir.');
        }

        $this->assertTransitionAllowed($quotation, Quotation::STATUS_DISETUJUI);

        return DB::transaction(function () use ($quotation, $user, $notes) {
            $fromStatus = $quotation->status;
            $quotation->status = Quotation::STATUS_DISETUJUI;
            $quotation->is_price_final = true;
            $quotation->approved_at = now();
            $quotation->approved_by = $user->id;
            $quotation->save();

            $this->recordEvent($quotation, $fromStatus, Quotation::STATUS_DISETUJUI, 'setujui_manajemen', $user, $notes);

            return $quotation->fresh(['events.user']);
        });
    }

    /**
     * Manajemen menolak penawaran (Decline): menunggu_manajemen -> ditolak.
     */
    public function managementReject(Quotation $quotation, User $user, ?string $notes = null): Quotation
    {
        if (! $user->isRole(User::ROLE_MANAGEMENT, User::ROLE_ADMIN)) {
            throw new InvalidQuotationTransitionException('Hanya Manajemen atau Admin yang dapat menolak penawaran.');
        }

        $this->assertTransitionAllowed($quotation, Quotation::STATUS_DITOLAK);

        return DB::transaction(function () use ($quotation, $user, $notes) {
            $fromStatus = $quotation->status;
            $quotation->status = Quotation::STATUS_DITOLAK;
            $quotation->is_price_final = false;
            $quotation->save();

            $this->recordEvent($quotation, $fromStatus, Quotation::STATUS_DITOLAK, 'tolak_manajemen', $user, $notes);

            return $quotation->fresh(['events.user']);
        });
    }

    /**
     * Catat event awal ketika draft pertama kali dibuat.
     */
    public function recordInitialDraft(Quotation $quotation, User $user, ?string $notes = null): QuotationEvent
    {
        return $this->recordEvent(
            $quotation,
            null,
            Quotation::STATUS_DRAFT,
            'dibuat',
            $user,
            $notes ?: 'Draft penawaran dibuat.'
        );
    }

    private function recordEvent(
        Quotation $quotation,
        ?string $fromStatus,
        string $toStatus,
        string $action,
        User $user,
        ?string $notes = null
    ): QuotationEvent {
        return QuotationEvent::create([
            'quotation_id' => $quotation->id,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'action' => $action,
            'user_id' => $user->id,
            'notes' => $notes ? trim($notes) : null,
            'snapshot_omzet' => $quotation->calc_biaya_cng_klien_bulan ?? 0,
            'snapshot_biaya' => $quotation->calc_total_biaya_bulan ?? 0,
            'snapshot_untung' => $quotation->calc_untung_bersih_bulan ?? 0,
            'snapshot_margin_persen' => $quotation->calc_margin_persen ?? 0,
            'snapshot_penghematan' => $quotation->calc_penghematan_klien_bulan,
            'snapshot_harga_jual_usd' => $quotation->calc_harga_jual_usd_mmbtu ?? 0,
            'created_at' => now(),
        ]);
    }

    private function buildSnapshotPayload(Quotation $quotation, array $calc): array
    {
        return [
            'captured_at' => now()->toIso8601String(),
            'nomor' => $quotation->nomor,
            'version' => $quotation->version,
            'prospect' => $quotation->prospect?->only(['nama', 'bidang_usaha', 'kota', 'alamat', 'kontak_pic', 'no_wa']),
            'inputs' => $quotation->only([
                'input_mode', 'fuel_reference_id', 'fuel_volume_bulan', 'fuel_harga_satuan', 'cng_m3_input',
                'harga_jual_rp_m3', 'kurs_usd', 'harga_beli_usd_mmbtu', 'hpp_usd_mmbtu',
                'faktor_volume', 'faktor_harga', 'jam_operasi_hari', 'hari_operasi_bulan',
                'jarak_km', 'jarak_source', 'solar_mode', 'solar_km_per_liter', 'solar_harga_liter',
                'solar_uang_makan', 'solar_hari', 'solar_jumlah_unit', 'solar_tarif_harian',
            ]),
            'results' => $calc,
        ];
    }
}

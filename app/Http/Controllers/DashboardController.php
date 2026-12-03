<?php

namespace App\Http\Controllers;

use App\Models\Prospect;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $canInternal = $user->canViewInternalNumbers();

        $baseQuery = Quotation::query()
            ->visibleFor($user)
            ->where('is_latest_version', true);

        $latestQuotations = (clone $baseQuery)
            ->with(['prospect', 'creator', 'fuelReference'])
            ->latest('updated_at')
            ->get();

        $totalCount = $latestQuotations->count();
        $approvedQuotations = $latestQuotations->where('status', Quotation::STATUS_DISETUJUI);
        $pendingFinance = $latestQuotations->whereIn('status', [
            Quotation::STATUS_DIAJUKAN,
            Quotation::STATUS_REVIEW_FINANCE,
            Quotation::STATUS_ACC_FINANCE,
        ]);
        $pendingManagement = $latestQuotations->where('status', Quotation::STATUS_MENUNGGU_MANAJEMEN);
        $needRevision = $latestQuotations->where('status', Quotation::STATUS_REVISI);
        $drafts = $latestQuotations->where('status', Quotation::STATUS_DRAFT);

        $totalOmzetPipeline = $latestQuotations
            ->whereNotIn('status', [Quotation::STATUS_DITOLAK])
            ->sum(fn ($q) => (float) $q->calc_biaya_cng_klien_bulan);

        $totalUntungPipeline = $canInternal
            ? $latestQuotations->whereNotIn('status', [Quotation::STATUS_DITOLAK])->sum(fn ($q) => (float) $q->calc_untung_bersih_bulan)
            : null;

        $avgMargin = ($canInternal && $totalOmzetPipeline > 0)
            ? ($totalUntungPipeline / $totalOmzetPipeline) * 100
            : null;

        // Antrian "Perlu Tindakan Saya" sesuai peran
        $actionQueue = match (true) {
            $user->isFinance() => $pendingFinance->sortBy('submitted_at')->values(),
            $user->isManagement() => $pendingManagement->sortBy('updated_at')->values(),
            $user->isMarketing() => $latestQuotations->whereIn('status', [Quotation::STATUS_DRAFT, Quotation::STATUS_REVISI])->values(),
            default => $latestQuotations->whereIn('status', [
                Quotation::STATUS_DIAJUKAN,
                Quotation::STATUS_REVIEW_FINANCE,
                Quotation::STATUS_ACC_FINANCE,
                Quotation::STATUS_MENUNGGU_MANAJEMEN,
                Quotation::STATUS_REVISI,
            ])->values(),
        };

        // Data grafik 1: Distribusi Status Penawaran
        $statusChartLabels = [];
        $statusChartValues = [];
        foreach (Quotation::STATUSES as $code => $label) {
            $statusChartLabels[] = $label;
            $statusChartValues[] = $latestQuotations->where('status', $code)->count();
        }

        // Data grafik 2: Perbandingan Omzet vs Untung / Penghematan (6 penawaran terbesar)
        $topQuotations = $latestQuotations
            ->sortByDesc(fn ($q) => (float) $q->calc_biaya_cng_klien_bulan)
            ->take(6)
            ->values();

        $financialChart = [
            'labels' => $topQuotations->map(fn ($q) => \Illuminate\Support\Str::limit($q->prospect?->nama ?? $q->judul, 18))->all(),
            'omzet' => $topQuotations->map(fn ($q) => round((float) $q->calc_biaya_cng_klien_bulan / 1_000_000, 2))->all(),
            'biaya' => $canInternal ? $topQuotations->map(fn ($q) => round((float) $q->calc_total_biaya_bulan / 1_000_000, 2))->all() : [],
            'untung' => $canInternal ? $topQuotations->map(fn ($q) => round((float) $q->calc_untung_bersih_bulan / 1_000_000, 2))->all() : [],
        ];

        $negativeSavingsCount = $latestQuotations->filter(fn ($q) => $q->hasNegativeClientSavings())->count();

        return view('dashboard', [
            'canInternal' => $canInternal,
            'kpis' => [
                'total' => $totalCount,
                'approved' => $approvedQuotations->count(),
                'pending_finance' => $pendingFinance->count(),
                'pending_management' => $pendingManagement->count(),
                'revisi' => $needRevision->count(),
                'draft' => $drafts->count(),
                'prospects' => Prospect::query()->count(),
                'omzet_pipeline' => $totalOmzetPipeline,
                'untung_pipeline' => $totalUntungPipeline,
                'avg_margin' => $avgMargin,
                'negative_savings' => $negativeSavingsCount,
            ],
            'actionQueue' => $actionQueue,
            'recentQuotations' => $latestQuotations->take(6),
            'statusChart' => [
                'labels' => $statusChartLabels,
                'values' => $statusChartValues,
            ],
            'financialChart' => $financialChart,
        ]);
    }
}

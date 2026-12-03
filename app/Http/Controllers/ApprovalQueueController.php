<?php

namespace App\Http\Controllers;

use App\Models\Quotation;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApprovalQueueController extends Controller
{
    public function financeQueue(Request $request): View
    {
        $statusFilter = $request->string('status')->toString();

        $query = Quotation::query()
            ->with(['prospect', 'creator', 'fuelReference', 'events.user'])
            ->where('is_latest_version', true)
            ->whereIn('status', [
                Quotation::STATUS_DIAJUKAN,
                Quotation::STATUS_REVIEW_FINANCE,
                Quotation::STATUS_ACC_FINANCE,
            ]);

        if ($statusFilter && in_array($statusFilter, [
            Quotation::STATUS_DIAJUKAN,
            Quotation::STATUS_REVIEW_FINANCE,
            Quotation::STATUS_ACC_FINANCE,
        ], true)) {
            $query->where('status', $statusFilter);
        }

        $items = $query->orderByRaw("FIELD(status, 'diajukan', 'review_finance', 'acc_finance')")
            ->orderBy('submitted_at')
            ->get();

        $counts = [
            'all' => Quotation::query()->where('is_latest_version', true)->whereIn('status', [
                Quotation::STATUS_DIAJUKAN,
                Quotation::STATUS_REVIEW_FINANCE,
                Quotation::STATUS_ACC_FINANCE,
            ])->count(),
            'diajukan' => Quotation::query()->where('is_latest_version', true)->where('status', Quotation::STATUS_DIAJUKAN)->count(),
            'review_finance' => Quotation::query()->where('is_latest_version', true)->where('status', Quotation::STATUS_REVIEW_FINANCE)->count(),
            'acc_finance' => Quotation::query()->where('is_latest_version', true)->where('status', Quotation::STATUS_ACC_FINANCE)->count(),
        ];

        return view('queues.finance', [
            'items' => $items,
            'counts' => $counts,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function managementQueue(): View
    {
        $items = Quotation::query()
            ->with(['prospect', 'creator', 'fuelReference', 'events.user', 'costItems'])
            ->where('is_latest_version', true)
            ->where('status', Quotation::STATUS_MENUNGGU_MANAJEMEN)
            ->orderBy('updated_at')
            ->get();

        $recentDecisions = Quotation::query()
            ->with(['prospect', 'creator', 'approver'])
            ->where('is_latest_version', true)
            ->whereIn('status', [Quotation::STATUS_DISETUJUI, Quotation::STATUS_DITOLAK])
            ->latest('updated_at')
            ->take(8)
            ->get();

        return view('queues.management', [
            'items' => $items,
            'recentDecisions' => $recentDecisions,
        ]);
    }
}

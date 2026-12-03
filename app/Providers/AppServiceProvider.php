<?php

namespace App\Providers;

use App\Models\Quotation;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $navCounts = [
                'finance_queue' => 0,
                'management_queue' => 0,
                'my_revisions' => 0,
                'notifications' => collect(),
            ];

            if ($user && Schema::hasTable('quotations')) {
                $navCounts['finance_queue'] = Quotation::query()
                    ->where('is_latest_version', true)
                    ->whereIn('status', [
                        Quotation::STATUS_DIAJUKAN,
                        Quotation::STATUS_REVIEW_FINANCE,
                        Quotation::STATUS_ACC_FINANCE,
                    ])
                    ->count();

                $navCounts['management_queue'] = Quotation::query()
                    ->where('is_latest_version', true)
                    ->where('status', Quotation::STATUS_MENUNGGU_MANAJEMEN)
                    ->count();

                $navCounts['my_revisions'] = Quotation::query()
                    ->visibleFor($user)
                    ->where('is_latest_version', true)
                    ->where('status', Quotation::STATUS_REVISI)
                    ->count();

                $notifQuery = Quotation::query()
                    ->with('prospect')
                    ->where('is_latest_version', true);

                if ($user->isFinance()) {
                    $notifQuery->whereIn('status', [Quotation::STATUS_DIAJUKAN, Quotation::STATUS_REVIEW_FINANCE]);
                } elseif ($user->isManagement()) {
                    $notifQuery->where('status', Quotation::STATUS_MENUNGGU_MANAJEMEN);
                } elseif ($user->isMarketing()) {
                    $notifQuery->where('created_by', $user->id)
                        ->whereIn('status', [Quotation::STATUS_REVISI, Quotation::STATUS_DISETUJUI, Quotation::STATUS_DITOLAK]);
                } else {
                    $notifQuery->whereIn('status', [
                        Quotation::STATUS_DIAJUKAN,
                        Quotation::STATUS_MENUNGGU_MANAJEMEN,
                        Quotation::STATUS_REVISI,
                    ]);
                }

                $navCounts['notifications'] = $notifQuery->latest('updated_at')->take(6)->get();
            }

            $view->with('navCounts', $navCounts)
                ->with('companyProfile', Schema::hasTable('settings') ? Setting::companyProfile() : []);
        });
    }
}

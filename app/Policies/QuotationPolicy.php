<?php

namespace App\Policies;

use App\Models\Quotation;
use App\Models\User;

class QuotationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, Quotation $quotation): bool
    {
        if ($user->isMarketing()) {
            return (int) $quotation->created_by === (int) $user->id;
        }

        return $user->isRole(User::ROLE_FINANCE, User::ROLE_MANAGEMENT, User::ROLE_ADMIN);
    }

    public function viewExternal(User $user, Quotation $quotation): bool
    {
        return $this->view($user, $quotation);
    }

    public function viewInternalNumbers(User $user, Quotation $quotation): bool
    {
        return $this->view($user, $quotation) && $user->canViewInternalNumbers();
    }

    public function create(User $user): bool
    {
        return $user->isRole(User::ROLE_MARKETING, User::ROLE_ADMIN);
    }

    public function update(User $user, Quotation $quotation): bool
    {
        if (! $quotation->isEditable()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isMarketing() && (int) $quotation->created_by === (int) $user->id;
    }

    public function submit(User $user, Quotation $quotation): bool
    {
        return $this->update($user, $quotation);
    }

    public function createRevision(User $user, Quotation $quotation): bool
    {
        if ($quotation->status !== Quotation::STATUS_REVISI || ! $quotation->is_latest_version) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isMarketing() && (int) $quotation->created_by === (int) $user->id;
    }

    public function financeReview(User $user, Quotation $quotation): bool
    {
        return $user->isRole(User::ROLE_FINANCE, User::ROLE_ADMIN)
            && in_array($quotation->status, [
                Quotation::STATUS_DIAJUKAN,
                Quotation::STATUS_REVIEW_FINANCE,
                Quotation::STATUS_ACC_FINANCE,
            ], true);
    }

    public function managementDecide(User $user, Quotation $quotation): bool
    {
        return $user->isRole(User::ROLE_MANAGEMENT, User::ROLE_ADMIN)
            && $quotation->status === Quotation::STATUS_MENUNGGU_MANAJEMEN;
    }
}

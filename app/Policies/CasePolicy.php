<?php

namespace App\Policies;

use App\Models\LegalCase;
use App\Models\User;

class CasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('cases.view') || $user->canViewAllCases() || $user->lawyerId() !== null;
    }

    public function view(User $user, LegalCase $case): bool
    {
        return app(\App\Services\AccessService::class)->canViewCase($user, $case);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('cases.create');
    }

    public function update(User $user, LegalCase $case): bool
    {
        if (! $user->hasPermission('cases.update')) {
            return false;
        }

        return $user->canViewAllCases() || $this->view($user, $case);
    }

    public function delete(User $user, LegalCase $case): bool
    {
        return $user->hasPermission('cases.delete') && $user->canViewAllCases();
    }

    public function export(User $user): bool
    {
        return $user->hasPermission('cases.export');
    }
}

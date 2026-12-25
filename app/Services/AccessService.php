<?php

namespace App\Services;

use App\Models\LegalCase;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class AccessService
{
    /**
     * Scope cases visible to the authenticated user.
     * Lawyers only see cases assigned to them (responsible or associated),
     * unless they hold `cases.view_all` / `cases.view_all` gate.
     */
    public function scopeCases(Builder $query, User $user): Builder
    {
        if ($user->canViewAllCases()) {
            return $query;
        }

        $lawyerId = $user->lawyerId();
        if (! $lawyerId) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($lawyerId) {
            $q->where('cases.lawyer_id', $lawyerId)
                ->orWhereHas('caseLawyers', fn (Builder $sub) => $sub->where('lawyer_id', $lawyerId));
        });
    }

    public function scopeCaseRelated(Builder $query, User $user, string $caseRelation = 'case_id'): Builder
    {
        if ($user->canViewAllCases()) {
            return $query;
        }

        $visibleIds = $this->scopeCases(LegalCase::query(), $user)->pluck('id');

        return $query->whereIn($caseRelation, $visibleIds);
    }

    public function canViewCase(User $user, LegalCase $case): bool
    {
        if ($user->canViewAllCases()) {
            return true;
        }

        $lawyerId = $user->lawyerId();
        if (! $lawyerId) {
            return false;
        }

        return $case->lawyer_id === $lawyerId
            || $case->caseLawyers()->where('lawyer_id', $lawyerId)->exists();
    }
}

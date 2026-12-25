<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('documents.view');
    }

    public function view(User $user, Document $document): bool
    {
        if ($user->hasPermission('documents.view_all') || $user->isSuperAdmin()) {
            return true;
        }
        if (! $user->hasPermission('documents.view')) {
            return false;
        }
        if ($document->uploaded_by === $user->id) {
            return true;
        }

        $access = app(\App\Services\AccessService::class);
        if ($document->case_id) {
            $case = \App\Models\LegalCase::find($document->case_id);

            return $case ? $access->canViewCase($user, $case) : false;
        }

        return $document->client_id
            ? \App\Models\LegalCase::where('client_id', $document->client_id)
                ->where(function ($q) use ($user) {
                    $lawyerId = $user->lawyerId();
                    if ($lawyerId) {
                        $q->where('lawyer_id', $lawyerId)
                            ->orWhereHas('caseLawyers', fn ($sub) => $sub->where('lawyer_id', $lawyerId));
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                })->exists()
            : false;
    }

    public function download(User $user, Document $document): bool
    {
        return $this->view($user, $document) && $user->hasPermission('documents.download');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('documents.create');
    }

    public function update(User $user, Document $document): bool
    {
        return $user->hasPermission('documents.update') && ($this->view($user, $document) || $user->isSuperAdmin());
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->hasPermission('documents.delete') && ($user->hasPermission('documents.view_all') || $user->isSuperAdmin());
    }
}

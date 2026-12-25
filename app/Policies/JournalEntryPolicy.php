<?php

namespace App\Policies;

use App\Models\JournalEntry;
use App\Models\User;

class JournalEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('accounting.view');
    }

    public function view(User $user, JournalEntry $entry): bool
    {
        return $user->hasPermission('accounting.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('accounting.create');
    }

    public function update(User $user, JournalEntry $entry): bool
    {
        return $user->hasPermission('accounting.update') && $entry->status === 'draft';
    }

    public function delete(User $user, JournalEntry $entry): bool
    {
        return $user->hasPermission('accounting.delete') && $entry->status === 'draft';
    }

    public function post(User $user, JournalEntry $entry): bool
    {
        return $user->hasPermission('accounting.post') && $entry->status === 'draft';
    }

    public function reverse(User $user, JournalEntry $entry): bool
    {
        return $user->hasPermission('accounting.post') && $entry->status === 'posted';
    }
}

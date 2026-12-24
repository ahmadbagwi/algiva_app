<?php

namespace App\Policies;

use App\Models\User;
use App\Psb\Entry;

class EntryPolicy
{
    public function fill(User $user, Entry $entry): bool
    {
        return $user->id === $entry->user_id && $user->hasRole('Orangtua') && $entry->item->purchase->invoice->status === 'paid';
    }

    public function document(User $user, Entry $entry): bool
    {
        return $this->fill($user, $entry) || ($user->can('psb.review') && $user->can('psb.documents'));
    }
}

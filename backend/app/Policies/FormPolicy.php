<?php

namespace App\Policies;

use App\Models\Form;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class FormPolicy
{
    public function viewAnyEntries(User $user): bool
    {
        return $this->canManageEntries($user);
    }

    public function viewEntries(User $user, Form $form): bool
    {
        return $user->organization_id === $form->organization_id
            && $this->canManageEntries($user);
    }

    public function deleteEntry(User $user, Form $form): bool
    {
        return $user->organization_id === $form->organization_id
            && $this->canManageEntries($user);
    }

    public function submitEntry(User $user, Form $form): bool
    {
        return $user->organization_id === $form->organization_id;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

   /**
 * Può vedere il form: solo se è della sua organizzazione.
 */
public function view(User $user, Form $form): bool
{
    return (int) $user->organization_id === (int) $form->organization_id;
}

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->canCreateForms();
    }

/**
 * Può modificare il form: stessa organizzazione e ruolo owner/admin.
 */
public function update(User $user, Form $form): bool
{
    return $user->organization_id === $form->organization_id
        && $user->isAdmin();
}

/**
 * Può cancellare il form: stessa organizzazione e ruolo owner/admin.
 */
public function delete(User $user, Form $form): bool
{
    return $user->organization_id === $form->organization_id
        && $user->isAdmin();
}

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Form $form): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Form $form): bool
    {
        return false;
    }

    private function canManageEntries(User $user): bool
    {
        return in_array($user->role, ['owner', 'admin'], true);
    }
}

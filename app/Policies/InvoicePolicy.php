<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canRead($user);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($user->perfil === UserProfile::Encarregado) {
            return Invoice::query()->visibleTo($user)->whereKey($invoice->getKey())->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->isManager($user);
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function discount(User $user, Invoice $invoice): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function generateTuitions(User $user): bool
    {
        return $this->isManager($user);
    }

    public function applyLateFees(User $user, Invoice $invoice): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    private function canRead(User $user): bool
    {
        return in_array($user->perfil, [
            UserProfile::Gestor,
            UserProfile::Secretaria,
            UserProfile::Encarregado,
        ], true);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\InvoiceItem;
use App\Models\User;

class InvoiceItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canRead($user);
    }

    public function view(User $user, InvoiceItem $invoiceItem): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($user->perfil === UserProfile::Encarregado) {
            return InvoiceItem::query()->visibleTo($user)->whereKey($invoiceItem->getKey())->exists();
        }

        return false;
    }

    public function discount(User $user, InvoiceItem $invoiceItem): bool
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

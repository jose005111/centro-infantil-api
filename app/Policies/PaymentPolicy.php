<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canRead($user);
    }

    public function view(User $user, Payment $payment): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($user->perfil === UserProfile::Encarregado) {
            return Payment::query()->visibleTo($user)->whereKey($payment->getKey())->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function cancel(User $user, Payment $payment): bool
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

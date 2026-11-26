<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\PaymentAllocation;
use App\Models\User;

class PaymentAllocationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canRead($user);
    }

    public function view(User $user, PaymentAllocation $paymentAllocation): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($user->perfil === UserProfile::Encarregado) {
            return PaymentAllocation::query()->visibleTo($user)->whereKey($paymentAllocation->getKey())->exists();
        }

        return false;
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

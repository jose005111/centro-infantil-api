<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\FeePrice;
use App\Models\User;

class FeePricePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, FeePrice $feePrice): bool
    {
        return $this->isManager($user);
    }

    public function create(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function update(User $user, FeePrice $feePrice): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, FeePrice $feePrice): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

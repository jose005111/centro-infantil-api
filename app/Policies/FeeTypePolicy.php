<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\FeeType;
use App\Models\User;

class FeeTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, FeeType $feeType): bool
    {
        return $this->isManager($user);
    }

    public function create(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function update(User $user, FeeType $feeType): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, FeeType $feeType): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

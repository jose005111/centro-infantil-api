<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\LateFeeRule;
use App\Models\User;

class LateFeeRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, LateFeeRule $lateFeeRule): bool
    {
        return $this->isManager($user);
    }

    public function create(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function update(User $user, LateFeeRule $lateFeeRule): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, LateFeeRule $lateFeeRule): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

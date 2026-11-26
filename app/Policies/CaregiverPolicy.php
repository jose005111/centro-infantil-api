<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\Caregiver;
use App\Models\User;

class CaregiverPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, Caregiver $caregiver): bool
    {
        return $this->isManager($user);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Caregiver $caregiver): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, Caregiver $caregiver): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

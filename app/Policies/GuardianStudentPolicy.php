<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\GuardianStudent;
use App\Models\User;

class GuardianStudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, GuardianStudent $guardianStudent): bool
    {
        return $this->isManager($user);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, GuardianStudent $guardianStudent): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, GuardianStudent $guardianStudent): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

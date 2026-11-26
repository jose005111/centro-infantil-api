<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->perfil, [
            UserProfile::Gestor,
            UserProfile::Secretaria,
            UserProfile::Cuidadora,
            UserProfile::Encarregado,
        ], true);
    }

    public function view(User $user, SchoolClass $schoolClass): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($this->isScopedReader($user)) {
            return SchoolClass::query()->visibleTo($user)->whereKey($schoolClass->getKey())->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, SchoolClass $schoolClass): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, SchoolClass $schoolClass): bool
    {
        return $this->isManager($user);
    }

    public function assignCaregiver(User $user, SchoolClass $schoolClass): bool
    {
        return $this->isManager($user);
    }

    public function removeCaregiver(User $user, SchoolClass $schoolClass): bool
    {
        return $this->isManager($user);
    }

    public function downloadList(User $user, SchoolClass $schoolClass): bool
    {
        return $this->view($user, $schoolClass);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }

    private function isScopedReader(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Cuidadora, UserProfile::Encarregado], true);
    }
}

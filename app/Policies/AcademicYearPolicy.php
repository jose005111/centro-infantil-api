<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\AcademicYear;
use App\Models\User;

class AcademicYearPolicy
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

    public function view(User $user, AcademicYear $academicYear): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, AcademicYear $academicYear): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, AcademicYear $academicYear): bool
    {
        return $this->isManager($user);
    }

    public function activate(User $user, AcademicYear $academicYear): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }
}

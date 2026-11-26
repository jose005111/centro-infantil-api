<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\GradeLevel;
use App\Models\User;

class GradeLevelPolicy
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

    public function view(User $user, GradeLevel $gradeLevel): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, GradeLevel $gradeLevel): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, GradeLevel $gradeLevel): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }
}

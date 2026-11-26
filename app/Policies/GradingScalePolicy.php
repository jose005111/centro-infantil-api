<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\GradingScale;
use App\Models\User;

class GradingScalePolicy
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

    public function view(User $user, GradingScale $gradingScale): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function update(User $user, GradingScale $gradingScale): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, GradingScale $gradingScale): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }
}

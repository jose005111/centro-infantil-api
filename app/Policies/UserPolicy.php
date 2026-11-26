<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function view(User $user, User $model): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function create(User $user): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function update(User $user, User $model): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function delete(User $user, User $model): bool
    {
        return $user->perfil === UserProfile::Gestor;
    }

    public function resetPassword(User $user, User $model): bool
    {
        if ($user->perfil === UserProfile::Gestor) {
            return true;
        }

        return $user->perfil === UserProfile::Secretaria
            && $model->perfil === UserProfile::Encarregado;
    }

    public function restore(User $user, User $model): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $model): bool
    {
        return false;
    }
}

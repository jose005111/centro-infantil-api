<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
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

    public function view(User $user, Announcement $announcement): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        return Announcement::query()
            ->visibleTo($user)
            ->whereKey($announcement->getKey())
            ->exists();
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->isManager($user);
    }

    public function attachClasses(User $user, Announcement $announcement): bool
    {
        return $this->isManager($user);
    }

    public function detachClasses(User $user, Announcement $announcement): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

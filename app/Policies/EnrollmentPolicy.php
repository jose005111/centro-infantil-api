<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\User;

class EnrollmentPolicy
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

    public function view(User $user, Enrollment $enrollment): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($this->isScopedReader($user)) {
            return Enrollment::query()->visibleTo($user)->whereKey($enrollment->getKey())->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Enrollment $enrollment): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, Enrollment $enrollment): bool
    {
        return $this->isManager($user);
    }

    public function activate(User $user, Enrollment $enrollment): bool
    {
        return $this->isManager($user);
    }

    public function changeClass(User $user, Enrollment $enrollment): bool
    {
        return $this->isManager($user);
    }

    public function viewHistory(User $user, Enrollment $enrollment): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($this->isScopedReader($user)) {
            return EnrollmentClassHistory::query()
                ->visibleTo($user)
                ->where('enrollment_id', $enrollment->getKey())
                ->exists();
        }

        return false;
    }

    public function downloadForm(User $user, Enrollment $enrollment): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        if ($user->perfil === UserProfile::Encarregado) {
            return Enrollment::query()->visibleTo($user)->whereKey($enrollment->getKey())->exists();
        }

        return false;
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

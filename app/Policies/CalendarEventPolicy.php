<?php

namespace App\Policies;

use App\Enums\UserProfile;
use App\Models\CalendarEvent;
use App\Models\User;

class CalendarEventPolicy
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

    public function view(User $user, CalendarEvent $calendarEvent): bool
    {
        if ($this->isManager($user)) {
            return true;
        }

        return CalendarEvent::query()
            ->visibleTo($user)
            ->whereKey($calendarEvent->getKey())
            ->exists();
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, CalendarEvent $calendarEvent): bool
    {
        return $this->isManager($user);
    }

    public function delete(User $user, CalendarEvent $calendarEvent): bool
    {
        return $this->isManager($user);
    }

    public function attachClasses(User $user, CalendarEvent $calendarEvent): bool
    {
        return $this->isManager($user);
    }

    public function detachClasses(User $user, CalendarEvent $calendarEvent): bool
    {
        return $this->isManager($user);
    }

    private function isManager(User $user): bool
    {
        return in_array($user->perfil, [UserProfile::Gestor, UserProfile::Secretaria], true);
    }
}

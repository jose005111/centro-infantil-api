<?php

namespace App\Models;

use App\Enums\UserProfile;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'nome',
    'nome_utilizador',
    'email',
    'telefone',
    'password',
    'perfil',
    'activo',
    'deve_alterar_password',
    'ultimo_acesso_em',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'perfil' => UserProfile::class,
            'activo' => 'boolean',
            'deve_alterar_password' => 'boolean',
            'ultimo_acesso_em' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    public function registeredEnrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'registered_by');
    }

    public function issuedInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'issued_by');
    }

    public function cancelledInvoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'cancelled_by');
    }

    public function receivedPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'received_by');
    }

    public function cancelledPayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'cancelled_by');
    }

    public function issuedReceipts(): HasMany
    {
        return $this->hasMany(Receipt::class, 'issued_by');
    }

    public function updatedAcademicRecords(): HasMany
    {
        return $this->hasMany(AcademicRecord::class, 'updated_by');
    }

    public function recordedDevelopmentAssessments(): HasMany
    {
        return $this->hasMany(DevelopmentAssessment::class, 'recorded_by');
    }

    public function recordedDailyRecords(): HasMany
    {
        return $this->hasMany(DailyRecord::class, 'recorded_by');
    }

    public function createdCalendarEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class, 'created_by');
    }

    public function createdAnnouncements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'created_by');
    }

    public function issuedDocuments(): HasMany
    {
        return $this->hasMany(IssuedDocument::class, 'issued_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}

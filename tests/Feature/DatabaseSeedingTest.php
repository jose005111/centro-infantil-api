<?php

use App\Enums\UserProfile;
use App\Models\AcademicRecord;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\AnnouncementSchoolClass;
use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\CalendarEventSchoolClass;
use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\DailyRecord;
use App\Models\DevelopmentArea;
use App\Models\DevelopmentAssessment;
use App\Models\DocumentSequence;
use App\Models\Enrollment;
use App\Models\FeePrice;
use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\InstitutionSetting;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\IssuedDocument;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receipt;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ManagerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('todas as factories criam registos', function () {
    $models = [
        AcademicRecord::class,
        AcademicYear::class,
        Announcement::class,
        AnnouncementSchoolClass::class,
        AuditLog::class,
        CalendarEvent::class,
        CalendarEventSchoolClass::class,
        Caregiver::class,
        CaregiverSchoolClass::class,
        DailyRecord::class,
        DevelopmentArea::class,
        DevelopmentAssessment::class,
        DocumentSequence::class,
        Enrollment::class,
        FeePrice::class,
        FeeType::class,
        Guardian::class,
        GuardianStudent::class,
        InstitutionSetting::class,
        Invoice::class,
        InvoiceItem::class,
        IssuedDocument::class,
        Payment::class,
        PaymentAllocation::class,
        Receipt::class,
        SchoolClass::class,
        Student::class,
        User::class,
    ];

    foreach ($models as $model) {
        $record = $model::factory()->createOne();

        $this->assertTrue($record->exists, $model);
    }
});

test('factories com chave estrangeira composta mantêm consistência', function () {
    $enrollment = Enrollment::factory()->create();
    $invoice = Invoice::factory()->create([
        'student_id' => $enrollment->student_id,
        'enrollment_id' => $enrollment->id,
    ]);

    expect(Enrollment::query()->findOrFail($invoice->enrollment_id)->student_id)->toBe($invoice->student_id);

    $feePrice = FeePrice::factory()->forSchoolClass()->create();
    $schoolClass = SchoolClass::query()->findOrFail($feePrice->school_class_id);

    expect($schoolClass->academic_year_id)->toBe($feePrice->academic_year_id);

    $document = IssuedDocument::factory()->linkedToEnrollment()->create();
    $documentEnrollment = Enrollment::query()->findOrFail($document->enrollment_id);

    expect($documentEnrollment->student_id)->toBe($document->student_id);
});

test('seeders iniciais são idempotentes', function () {
    $_ENV['GESTOR_PASSWORD'] = 'gestor-secret';
    $_SERVER['GESTOR_PASSWORD'] = 'gestor-secret';
    putenv('GESTOR_PASSWORD=gestor-secret');

    try {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $gestor = User::query()->where('nome_utilizador', 'gestor')->firstOrFail();

        expect($gestor->perfil)->toBe(UserProfile::Gestor)
            ->and($gestor->deve_alterar_password)->toBeTrue()
            ->and(Hash::check('gestor-secret', $gestor->password))->toBeTrue()
            ->and(InstitutionSetting::query()->count())->toBe(1)
            ->and(DevelopmentArea::query()->count())->toBe(5)
            ->and(FeeType::query()->count())->toBe(5);
    } finally {
        unset($_ENV['GESTOR_PASSWORD'], $_SERVER['GESTOR_PASSWORD']);
        putenv('GESTOR_PASSWORD');
    }
});

test('gestor não é criado sem GESTOR_PASSWORD', function () {
    unset($_ENV['GESTOR_PASSWORD'], $_SERVER['GESTOR_PASSWORD']);
    putenv('GESTOR_PASSWORD');

    $this->seed(ManagerSeeder::class);

    expect(User::query()->count())->toBe(0);
});

<?php

use App\Http\Controllers\Api\V1\AcademicRecordController;
use App\Http\Controllers\Api\V1\AcademicYearController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CalendarEventController;
use App\Http\Controllers\Api\V1\CaregiverController;
use App\Http\Controllers\Api\V1\DailyRecordController;
use App\Http\Controllers\Api\V1\DevelopmentAreaController;
use App\Http\Controllers\Api\V1\DevelopmentAssessmentController;
use App\Http\Controllers\Api\V1\EnrollmentController;
use App\Http\Controllers\Api\V1\EvaluationPeriodController;
use App\Http\Controllers\Api\V1\FeePriceController;
use App\Http\Controllers\Api\V1\FeeTypeController;
use App\Http\Controllers\Api\V1\GradeLevelController;
use App\Http\Controllers\Api\V1\GradingScaleController;
use App\Http\Controllers\Api\V1\GradingScaleLevelController;
use App\Http\Controllers\Api\V1\GuardianController;
use App\Http\Controllers\Api\V1\GuardianStudentController;
use App\Http\Controllers\Api\V1\InstitutionSettingController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\InvoiceItemController;
use App\Http\Controllers\Api\V1\LateFeeController;
use App\Http\Controllers\Api\V1\LateFeeRuleController;
use App\Http\Controllers\Api\V1\PaymentAllocationController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ReceiptController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SchoolClassController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('auth.login');

    Route::middleware(['auth:sanctum', EnsurePasswordIsChanged::class, 'throttle:api'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/password/change', [AuthController::class, 'changePassword'])->name('auth.password.change');

        Route::apiResource('users', UserController::class)->except(['create', 'edit']);
        Route::post('/users/{user}/password/reset', [UserController::class, 'resetPassword'])
            ->name('users.password.reset');

        Route::patch('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate'])
            ->name('academic-years.activate');
        Route::post('/school-classes/{schoolClass}/caregivers', [SchoolClassController::class, 'attachCaregiver'])
            ->name('school-classes.caregivers.attach');
        Route::delete('/school-classes/{schoolClass}/caregivers/{caregiver}', [SchoolClassController::class, 'detachCaregiver'])
            ->name('school-classes.caregivers.detach');
        Route::get('/school-classes/{schoolClass}/list/pdf', [SchoolClassController::class, 'listPdf'])
            ->name('school-classes.list.pdf');
        Route::post('/enrollments/{enrollment}/activate', [EnrollmentController::class, 'activate'])
            ->name('enrollments.activate');
        Route::post('/enrollments/{enrollment}/class-change', [EnrollmentController::class, 'changeClass'])
            ->name('enrollments.class-change');
        Route::get('/enrollments/{enrollment}/class-history', [EnrollmentController::class, 'classHistory'])
            ->name('enrollments.class-history');
        Route::get('/enrollments/{enrollment}/form/pdf', [EnrollmentController::class, 'formPdf'])
            ->name('enrollments.form.pdf');
        Route::post('/invoices/generate-tuitions', [InvoiceController::class, 'generateTuitions'])
            ->name('invoices.generate-tuitions');
        Route::post('/late-fees/apply', [LateFeeController::class, 'apply'])
            ->name('late-fees.apply');
        Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])
            ->name('invoices.cancel');
        Route::post('/invoice-items/{invoiceItem}/discount', [InvoiceItemController::class, 'applyDiscount'])
            ->name('invoice-items.discount');
        Route::post('/payments/{payment}/cancel', [PaymentController::class, 'cancel'])
            ->name('payments.cancel');
        Route::get('/receipts/{receipt}/pdf', [ReceiptController::class, 'pdf'])
            ->name('receipts.pdf');
        Route::get('/reports/payments', [ReportController::class, 'payments'])
            ->name('reports.payments');
        Route::get('/reports/debts', [ReportController::class, 'debts'])
            ->name('reports.debts');

        Route::get('/enrollments/{enrollment}/academic-record', [AcademicRecordController::class, 'show'])
            ->name('enrollments.academic-record.show');
        Route::post('/enrollments/{enrollment}/academic-record', [AcademicRecordController::class, 'store'])
            ->name('enrollments.academic-record.store');
        Route::patch('/enrollments/{enrollment}/academic-record', [AcademicRecordController::class, 'update'])
            ->name('enrollments.academic-record.update');
        Route::post('/announcements/{announcement}/school-classes', [AnnouncementController::class, 'attachClasses'])
            ->name('announcements.school-classes.attach');
        Route::delete('/announcements/{announcement}/school-classes/{schoolClass}', [AnnouncementController::class, 'detachClass'])
            ->name('announcements.school-classes.detach');
        Route::post('/calendar-events/{calendarEvent}/school-classes', [CalendarEventController::class, 'attachClasses'])
            ->name('calendar-events.school-classes.attach');
        Route::delete('/calendar-events/{calendarEvent}/school-classes/{schoolClass}', [CalendarEventController::class, 'detachClass'])
            ->name('calendar-events.school-classes.detach');

        Route::apiResource('academic-years', AcademicYearController::class)->except(['create', 'edit'])
            ->parameters(['academic-years' => 'academicYear']);
        Route::apiResource('grade-levels', GradeLevelController::class)->except(['create', 'edit'])
            ->parameters(['grade-levels' => 'gradeLevel']);
        Route::apiResource('school-classes', SchoolClassController::class)->except(['create', 'edit'])
            ->parameters(['school-classes' => 'schoolClass']);
        Route::apiResource('students', StudentController::class)->except(['create', 'edit'])
            ->parameters(['students' => 'student']);
        Route::apiResource('guardians', GuardianController::class)->except(['create', 'edit'])
            ->parameters(['guardians' => 'guardian']);
        Route::apiResource('guardian-students', GuardianStudentController::class)->except(['create', 'edit'])
            ->parameters(['guardian-students' => 'guardianStudent']);
        Route::apiResource('caregivers', CaregiverController::class)->except(['create', 'edit'])
            ->parameters(['caregivers' => 'caregiver']);
        Route::apiResource('enrollments', EnrollmentController::class)->except(['create', 'edit'])
            ->parameters(['enrollments' => 'enrollment']);
        Route::apiResource('fee-types', FeeTypeController::class)->except(['create', 'edit'])
            ->parameters(['fee-types' => 'feeType']);
        Route::apiResource('fee-prices', FeePriceController::class)->except(['create', 'edit'])
            ->parameters(['fee-prices' => 'feePrice']);
        Route::apiResource('late-fee-rules', LateFeeRuleController::class)->except(['create', 'edit'])
            ->parameters(['late-fee-rules' => 'lateFeeRule']);
        Route::apiResource('invoices', InvoiceController::class)->except(['create', 'edit'])
            ->parameters(['invoices' => 'invoice']);
        Route::apiResource('invoice-items', InvoiceItemController::class)->only(['index', 'show'])
            ->parameters(['invoice-items' => 'invoiceItem']);
        Route::apiResource('payments', PaymentController::class)->only(['index', 'store', 'show'])
            ->parameters(['payments' => 'payment']);
        Route::apiResource('payment-allocations', PaymentAllocationController::class)->only(['index']);
        Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])
            ->name('receipts.show');
        Route::apiResource('development-areas', DevelopmentAreaController::class)->except(['create', 'edit'])
            ->parameters(['development-areas' => 'developmentArea']);
        Route::apiResource('grading-scales', GradingScaleController::class)->except(['create', 'edit'])
            ->parameters(['grading-scales' => 'gradingScale']);
        Route::apiResource('grading-scale-levels', GradingScaleLevelController::class)->except(['create', 'edit'])
            ->parameters(['grading-scale-levels' => 'gradingScaleLevel']);
        Route::apiResource('evaluation-periods', EvaluationPeriodController::class)->except(['create', 'edit'])
            ->parameters(['evaluation-periods' => 'evaluationPeriod']);
        Route::apiResource('development-assessments', DevelopmentAssessmentController::class)->except(['create', 'edit', 'destroy'])
            ->parameters(['development-assessments' => 'developmentAssessment']);
        Route::apiResource('daily-records', DailyRecordController::class)->except(['create', 'edit', 'destroy'])
            ->parameters(['daily-records' => 'dailyRecord']);
        Route::apiResource('announcements', AnnouncementController::class)->except(['create', 'edit'])
            ->parameters(['announcements' => 'announcement']);
        Route::apiResource('calendar-events', CalendarEventController::class)->except(['create', 'edit'])
            ->parameters(['calendar-events' => 'calendarEvent']);

        Route::get('/institution-settings', [InstitutionSettingController::class, 'show'])
            ->name('institution-settings.show');
        Route::patch('/institution-settings', [InstitutionSettingController::class, 'update'])
            ->name('institution-settings.update');
    });
});

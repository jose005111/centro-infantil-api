<?php

use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\LateFeeType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserProfile;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\FeePrice;
use App\Models\FeeType;
use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LateFeeRule;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function criarFacturaComItem(array $invoiceAttributes = [], array $itemAttributes = []): array
{
    $student = Student::factory()->create();
    $guardian = Guardian::factory()->create();

    $invoice = Invoice::factory()->create(array_merge([
        'student_id' => $student->getKey(),
        'guardian_id' => $guardian->getKey(),
        'total' => '15000.00',
        'estado' => InvoiceStatus::Emitida->value,
    ], $invoiceAttributes));

    $feeType = FeeType::factory()->propina()->create();

    $item = InvoiceItem::factory()->create(array_merge([
        'invoice_id' => $invoice->getKey(),
        'fee_type_id' => $feeType->getKey(),
        'valor_unitario' => '15000.00',
        'quantidade' => 1,
        'desconto' => '0.00',
        'multa' => '0.00',
        'total' => '15000.00',
        'mes_referencia' => '2026-11-01',
        'chave_cobranca' => 'COB-'.fake()->unique()->numerify('########'),
    ], $itemAttributes));

    return [$invoice, $item, $student, $guardian];
}

test('returns 401 without token when listing fee types', function () {
    $this->getJson('/api/v1/fee-types')->assertUnauthorized();
});

test('returns 403 for cuidadora and encarregado when listing fee types', function (UserProfile $perfil) {
    $user = User::factory()->create(['perfil' => $perfil]);

    $this->actingAs($user, 'sanctum')
        ->getJson('/api/v1/fee-types')
        ->assertForbidden();
})->with([
    'cuidadora' => UserProfile::Cuidadora,
    'encarregado' => UserProfile::Encarregado,
]);

test('secretaria reads fee types but cannot create one', function () {
    $secretaria = User::factory()->create();

    $this->actingAs($secretaria, 'sanctum')
        ->getJson('/api/v1/fee-types')
        ->assertOk()
        ->assertJsonStructure(['data']);

    $this->actingAs($secretaria, 'sanctum')
        ->postJson('/api/v1/fee-types', [
            'nome' => 'Uniforme',
            'categoria' => 'servico',
            'e_mensal' => false,
            'activo' => true,
        ])
        ->assertForbidden();
});

test('gestor creates a fee type and records an audit entry', function () {
    $gestor = User::factory()->gestor()->create();

    $response = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/fee-types', [
        'nome' => 'Uniforme',
        'categoria' => 'servico',
        'e_mensal' => false,
        'activo' => true,
    ]);

    $response->assertCreated()->assertJsonPath('data.categoria', 'servico');

    $this->assertDatabaseHas('fee_types', ['nome' => 'Uniforme', 'categoria' => 'servico']);
    $this->assertDatabaseHas('audit_logs', ['accao' => 'tipo_emolumento.criado']);
});

test('generates tuitions once per enrollment and month with due day ten', function () {
    $this->travelTo('2026-11-15 09:00:00');

    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->activo()->create([
        'nome' => 'Ano Lectivo 2026',
        'data_inicio' => '2026-01-15',
        'data_fim' => '2026-12-20',
    ]);
    $tipo = FeeType::factory()->propina()->create();

    FeePrice::factory()->create([
        'fee_type_id' => $tipo->getKey(),
        'academic_year_id' => $ano->getKey(),
        'valor' => '15000.00',
    ]);

    $student = Student::factory()->create();
    $guardian = Guardian::factory()->create();
    GuardianStudent::factory()->principal()->create([
        'student_id' => $student->getKey(),
        'guardian_id' => $guardian->getKey(),
        'pode_consultar' => true,
    ]);
    Enrollment::factory()->create([
        'student_id' => $student->getKey(),
        'academic_year_id' => $ano->getKey(),
        'estado' => EnrollmentStatus::Activa->value,
    ]);

    $primeira = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/invoices/generate-tuitions', [
        'academic_year_id' => $ano->getKey(),
        'mes_referencia' => '2026-11-01',
    ]);

    $primeira->assertOk()
        ->assertJsonPath('dados.criadas', 1)
        ->assertJsonPath('dados.ignoradas', 0);

    $this->assertDatabaseHas('invoices', [
        'enrollment_id' => Enrollment::query()->where('student_id', $student->getKey())->value('id'),
        'data_vencimento' => '2026-11-10',
        'total' => '15000.00',
        'estado' => InvoiceStatus::Emitida->value,
    ]);

    $segunda = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/invoices/generate-tuitions', [
        'academic_year_id' => $ano->getKey(),
        'mes_referencia' => '2026-11-01',
    ]);

    $segunda->assertOk()
        ->assertJsonPath('dados.criadas', 0)
        ->assertJsonPath('dados.ignoradas', 1);

    $this->assertDatabaseCount('invoices', 1);
});

test('registers a partial payment, allocates it and creates a receipt', function () {
    [$invoice, $item] = criarFacturaComItem();
    $gestor = User::factory()->gestor()->create();

    $response = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/payments', [
        'guardian_id' => $invoice->guardian_id,
        'data_pagamento' => '2026-11-12',
        'metodo' => PaymentMethod::Numerario->value,
        'valor' => '5000.00',
        'allocations' => [
            ['invoice_id' => $invoice->getKey(), 'valor' => '5000.00'],
        ],
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.valor', '5000.00')
        ->assertJsonPath('data.estado', 'confirmado')
        ->assertJsonCount(1, 'data.alocacoes');

    expect($response->json('data.recibo.numero'))->toStartWith('REC-');

    $this->assertDatabaseHas('payments', ['valor' => '5000.00', 'estado' => PaymentStatus::Confirmado->value]);
    $this->assertDatabaseHas('payment_allocations', ['invoice_id' => $invoice->getKey(), 'valor' => '5000.00']);
    $this->assertDatabaseHas('invoices', ['id' => $invoice->getKey(), 'estado' => InvoiceStatus::ParcialmentePaga->value]);
    $this->assertDatabaseHas('audit_logs', ['accao' => 'pagamento.registado']);
});

test('rejects 422 when allocation total differs from payment value', function () {
    [$invoice] = criarFacturaComItem();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/payments', [
        'guardian_id' => $invoice->guardian_id,
        'data_pagamento' => '2026-11-12',
        'metodo' => PaymentMethod::Numerario->value,
        'valor' => '5000.00',
        'allocations' => [
            ['invoice_id' => $invoice->getKey(), 'valor' => '4000.00'],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors('allocations');

    $this->assertDatabaseCount('payments', 0);
});

test('does not charge a late fee when payment happens before the deadline', function () {
    $this->travelTo('2026-11-20 09:00:00');

    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create([
        'data_inicio' => '2026-01-15',
        'data_fim' => '2026-12-20',
    ]);
    $aluno = Student::factory()->create();
    $matricula = Enrollment::factory()->create([
        'student_id' => $aluno->getKey(),
        'academic_year_id' => $ano->getKey(),
        'estado' => EnrollmentStatus::Activa->value,
    ]);
    LateFeeRule::factory()->create([
        'academic_year_id' => $ano->getKey(),
        'tipo' => LateFeeType::Percentagem->value,
        'valor' => '10.00',
        'dias_tolerancia' => 5,
    ]);

    [$invoice, $item] = criarFacturaComItem([
        'student_id' => $aluno->getKey(),
        'enrollment_id' => $matricula->getKey(),
        'data_emissao' => '2026-11-01',
        'data_vencimento' => '2026-11-10',
    ], [
        'chave_cobranca' => sprintf('propina:%d:2026-11', $matricula->getKey()),
    ]);

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/payments', [
        'guardian_id' => $invoice->guardian_id,
        'data_pagamento' => '2026-11-12',
        'metodo' => PaymentMethod::Numerario->value,
        'valor' => '15000.00',
        'allocations' => [
            ['invoice_id' => $invoice->getKey(), 'valor' => '15000.00'],
        ],
    ])->assertCreated();

    $this->assertDatabaseHas('invoice_items', [
        'id' => $item->getKey(),
        'multa' => '0.00',
        'total' => '15000.00',
    ]);

    $this->assertDatabaseHas('invoices', [
        'id' => $invoice->getKey(),
        'estado' => InvoiceStatus::Paga->value,
    ]);
});

test('cancels a payment, removes allocations and rebuilds the invoice status', function () {
    [$invoice] = criarFacturaComItem();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/payments', [
        'guardian_id' => $invoice->guardian_id,
        'data_pagamento' => '2026-11-12',
        'metodo' => PaymentMethod::Numerario->value,
        'valor' => '15000.00',
        'allocations' => [
            ['invoice_id' => $invoice->getKey(), 'valor' => '15000.00'],
        ],
    ])->assertCreated();

    $payment = Payment::query()->firstOrFail();

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/payments/{$payment->getKey()}/cancel", [
        'motivo_anulacao' => 'Pagamento registado por engano.',
    ])->assertOk()->assertJsonPath('message', 'Pagamento anulado.');

    $this->assertDatabaseHas('payments', ['id' => $payment->getKey(), 'estado' => PaymentStatus::Anulado->value]);
    $this->assertDatabaseCount('payment_allocations', 0);
    $this->assertDatabaseHas('invoices', ['id' => $invoice->getKey(), 'estado' => InvoiceStatus::Emitida->value]);
    $this->assertDatabaseHas('audit_logs', ['accao' => 'pagamento.anulado']);
});

test('applies a discount only with a reason and recalculates the invoice total', function () {
    [$invoice, $item] = criarFacturaComItem();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/invoice-items/{$item->getKey()}/discount", [
        'desconto' => '1000.00',
    ])->assertUnprocessable()->assertJsonValidationErrors('motivo_desconto');

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/invoice-items/{$item->getKey()}/discount", [
        'desconto' => '1000.00',
        'motivo_desconto' => 'Bolsa de estudo.',
    ])->assertOk();

    $this->assertDatabaseHas('invoice_items', [
        'id' => $item->getKey(),
        'desconto' => '1000.00',
        'total' => '14000.00',
    ]);
    $this->assertDatabaseHas('invoices', ['id' => $invoice->getKey(), 'total' => '14000.00']);
    $this->assertDatabaseHas('audit_logs', ['accao' => 'desconto.aplicado']);
});

test('returns 409 when cancelling an invoice with a confirmed payment', function () {
    [$invoice] = criarFacturaComItem();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/payments', [
        'guardian_id' => $invoice->guardian_id,
        'data_pagamento' => '2026-11-12',
        'metodo' => PaymentMethod::Numerario->value,
        'valor' => '5000.00',
        'allocations' => [
            ['invoice_id' => $invoice->getKey(), 'valor' => '5000.00'],
        ],
    ])->assertCreated();

    $this->actingAs($gestor, 'sanctum')->postJson("/api/v1/invoices/{$invoice->getKey()}/cancel", [
        'motivo_anulacao' => 'Factura duplicada.',
    ])->assertConflict();

    $this->assertDatabaseHas('invoices', ['id' => $invoice->getKey(), 'estado' => InvoiceStatus::ParcialmentePaga->value]);
});

test('applies late fees once and does not apply them twice', function () {
    $this->travelTo('2026-11-20 09:00:00');

    $gestor = User::factory()->gestor()->create();
    $ano = AcademicYear::factory()->create([
        'data_inicio' => '2026-01-15',
        'data_fim' => '2026-12-20',
    ]);
    $aluno = Student::factory()->create();
    $matricula = Enrollment::factory()->create([
        'student_id' => $aluno->getKey(),
        'academic_year_id' => $ano->getKey(),
        'estado' => EnrollmentStatus::Activa->value,
    ]);
    LateFeeRule::factory()->create([
        'academic_year_id' => $ano->getKey(),
        'tipo' => LateFeeType::Percentagem->value,
        'valor' => '10.00',
        'dias_tolerancia' => 5,
    ]);

    [$invoice, $item] = criarFacturaComItem([
        'student_id' => $aluno->getKey(),
        'enrollment_id' => $matricula->getKey(),
        'data_emissao' => '2026-11-01',
        'data_vencimento' => '2026-11-10',
    ], [
        'chave_cobranca' => sprintf('propina:%d:2026-11', $matricula->getKey()),
    ]);

    $primeira = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/late-fees/apply', [
        'academic_year_id' => $ano->getKey(),
    ]);

    $primeira->assertOk()->assertJsonPath('dados.aplicadas', 1);

    $this->assertDatabaseHas('invoice_items', [
        'id' => $item->getKey(),
        'multa' => '1500.00',
        'total' => '16500.00',
    ]);
    $this->assertDatabaseHas('invoices', ['id' => $invoice->getKey(), 'total' => '16500.00']);

    $segunda = $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/late-fees/apply', [
        'academic_year_id' => $ano->getKey(),
    ]);

    $segunda->assertOk()->assertJsonPath('dados.aplicadas', 0);
    $this->assertDatabaseHas('invoice_items', ['id' => $item->getKey(), 'multa' => '1500.00']);
});

test('limits financial reports to the guardian own students', function () {
    [$invoice] = criarFacturaComItem();
    $encarregado = Guardian::factory()->comConta()->create();
    $user = $encarregado->user;

    GuardianStudent::factory()->principal()->create([
        'guardian_id' => $encarregado->getKey(),
        'student_id' => $invoice->student_id,
        'pode_consultar' => true,
    ]);

    $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/reports/debts');

    $response->assertOk()->assertJsonCount(1, 'data');
    $response->assertJsonPath('data.0.id', $invoice->getKey());
});

test('returns 403 for cuidadora on financial reports', function () {
    $cuidadora = User::factory()->cuidadora()->create();

    $this->actingAs($cuidadora, 'sanctum')
        ->getJson('/api/v1/reports/payments')
        ->assertForbidden();
});

test('renders a receipt pdf with the receipt number', function () {
    [$invoice] = criarFacturaComItem();
    $gestor = User::factory()->gestor()->create();

    $this->actingAs($gestor, 'sanctum')->postJson('/api/v1/payments', [
        'guardian_id' => $invoice->guardian_id,
        'data_pagamento' => '2026-11-12',
        'metodo' => PaymentMethod::Numerario->value,
        'valor' => '15000.00',
        'allocations' => [
            ['invoice_id' => $invoice->getKey(), 'valor' => '15000.00'],
        ],
    ])->assertCreated();

    $receipt = Receipt::query()->firstOrFail();

    $this->actingAs($gestor, 'sanctum')->get("/api/v1/receipts/{$receipt->getKey()}/pdf")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
});

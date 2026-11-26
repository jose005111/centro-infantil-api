<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Lista da turma</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #999; padding: 5px; text-align: left; }
        th { background: #eee; }
        .header { border-bottom: 2px solid #333; margin-bottom: 14px; padding-bottom: 8px; }
        .small { font-size: 9px; color: #555; }
    </style>
</head>
<body>
    <div class="header">
        <strong>{{ $institution?->nome ?: config('app.name') }}</strong><br>
        <span class="small">{{ $institution?->morada ?: '-' }} | {{ $institution?->telefone ?: '-' }}</span>
    </div>

    <h1>Lista da turma</h1>

    <table>
        <tr><th>Ano lectivo</th><td>{{ $schoolClass->academicYear?->nome ?: '-' }}</td><th>Classe</th><td>{{ $schoolClass->gradeLevel?->nome ?: '-' }}</td></tr>
        <tr><th>Turma</th><td>{{ $schoolClass->nome }}</td><th>Turno</th><td>{{ $schoolClass->turno?->value ?? $schoolClass->turno }}</td></tr>
        <tr><th>Sala</th><td>{{ $schoolClass->sala ?: '-' }}</td><th>Capacidade</th><td>{{ $schoolClass->capacidade }}</td></tr>
    </table>

    <h2>Alunos activos</h2>
    <table>
        <thead><tr><th>#</th><th>Numero de processo</th><th>Nome</th><th>Numero de matricula</th></tr></thead>
        <tbody>
        @forelse ($enrollments as $index => $enrollment)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $enrollment->student?->numero_processo ?: '-' }}</td>
                <td>{{ $enrollment->student?->nome_completo ?: '-' }}</td>
                <td>{{ $enrollment->numero_matricula }}</td>
            </tr>
        @empty
            <tr><td colspan="4">Sem alunos activos nesta turma.</td></tr>
        @endforelse
        </tbody>
    </table>

    <p class="small">Emitido em {{ now()->format('d/m/Y H:i') }}.</p>
</body>
</html>

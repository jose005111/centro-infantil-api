<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class ApiFormRequest extends FormRequest
{
    public function messages(): array
    {
        return [
            'required' => 'O campo :attribute e obrigatorio.',
            'string' => 'O campo :attribute deve ser texto.',
            'max' => 'O campo :attribute nao pode exceder :max caracteres.',
            'min' => 'O campo :attribute deve ter pelo menos :min caracteres.',
            'integer' => 'O campo :attribute deve ser um numero inteiro.',
            'date' => 'O campo :attribute deve ser uma data valida.',
            'date_format' => 'O campo :attribute deve estar no formato :format.',
            'after' => 'O campo :attribute deve ser posterior a :date.',
            'after_or_equal' => 'O campo :attribute deve ser posterior ou igual a :date.',
            'before' => 'O campo :attribute deve ser anterior a :date.',
            'before_or_equal' => 'O campo :attribute deve ser anterior ou igual a :date.',
            'boolean' => 'O campo :attribute deve ser verdadeiro ou falso.',
            'exists' => 'O :attribute indicado nao existe.',
            'unique' => 'Este :attribute ja esta em uso.',
            'enum' => 'O :attribute indicado nao e valido.',
            'confirmed' => 'A confirmacao de :attribute nao corresponde.',
            'regex' => 'O campo :attribute tem um formato invalido.',
            'prohibited' => 'O campo :attribute nao pode ser enviado.',
            'gt' => 'O campo :attribute deve ser maior que :value.',
            'lte' => 'O campo :attribute deve ser menor ou igual a :value.',
            'email' => 'O campo :attribute deve ser um endereco de email valido.',
            'array' => 'O campo :attribute deve ser uma lista de valores.',
        ];
    }

    public function attributes(): array
    {
        return [
            'per_page' => 'registos por pagina',
            'id' => 'identificador',
            'nome' => 'nome',
            'ano' => 'ano',
            'data_inicio' => 'data de inicio',
            'data_fim' => 'data de fim',
            'activo' => 'activo',
            'conta' => 'conta',
            'conta.nome_utilizador' => 'nome de utilizador',
            'conta.email' => 'email',
            'conta.telefone' => 'telefone',
        ];
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->renameColumn('name', 'nome');
            $table->string('nome_utilizador')->unique()->after('nome');
            $table->string('telefone')->nullable()->after('email');
            $table->string('perfil')->after('password');
            $table->boolean('activo')->default(true)->after('perfil');
            $table->boolean('deve_alterar_password')->default(true)->after('activo');
            $table->timestamp('ultimo_acesso_em')->nullable()->after('deve_alterar_password');
            $table->softDeletes();

            $table->string('email')->nullable()->change();
            $table->dropColumn('email_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('email')->nullable(false)->change();
            $table->dropSoftDeletes();
            $table->dropColumn([
                'ultimo_acesso_em',
                'deve_alterar_password',
                'activo',
                'perfil',
                'telefone',
                'nome_utilizador',
            ]);
            $table->renameColumn('nome', 'name');
        });
    }
};

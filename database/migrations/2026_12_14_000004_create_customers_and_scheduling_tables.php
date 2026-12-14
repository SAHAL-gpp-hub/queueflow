<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 100);
            $table->string('documento', 30)->unique();
            $table->string('email', 120)->nullable();
            $table->string('telefone', 25)->nullable();
            $table->date('dt_nascimento')->nullable();
            $table->string('genero', 1)->nullable();
            $table->text('observacao')->nullable();
            $table->string('end_pais', 2)->nullable();
            $table->string('end_cidade', 60)->nullable();
            $table->string('end_estado', 10)->nullable();
            $table->string('end_cep', 25)->nullable();
            $table->string('end_logradouro', 100)->nullable();
            $table->string('end_numero', 15)->nullable();
            $table->string('end_complemento', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('agendamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->cascadeOnDelete();
            $table->date('data');
            $table->time('hora');
            $table->string('situacao', 20)->default('agendado');
            $table->timestamp('data_confirmacao')->nullable();
            $table->string('oid', 255)->nullable()->index();
            $table->timestamps();

            $table->index(['unidade_id', 'servico_id', 'data', 'situacao']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
        Schema::dropIfExists('clientes');
    }
};

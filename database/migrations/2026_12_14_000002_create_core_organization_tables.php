<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unidades', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 50);
            $table->string('descricao', 250)->nullable();
            $table->boolean('ativo')->default(true);
            $table->string('timezone', 50)->nullable();
            $table->string('impressao_cabecalho', 150)->default('NovoSGA');
            $table->string('impressao_rodape', 150)->default('Obrigado pela preferência');
            $table->boolean('impressao_exibir_data')->default(true);
            $table->boolean('impressao_exibir_prioridade')->default(true);
            $table->boolean('impressao_exibir_nome_unidade')->default(true);
            $table->boolean('impressao_exibir_nome_servico')->default(true);
            $table->boolean('impressao_exibir_mensagem_servico')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('departamentos', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 64);
            $table->string('descricao', 250)->nullable();
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('locais', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 20)->unique();
            $table->timestamps();
        });

        Schema::create('prioridades', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 64);
            $table->string('descricao', 100)->nullable();
            $table->smallInteger('peso')->default(0);
            $table->string('cor', 20)->default('#2563EB');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('perfis', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 50);
            $table->string('descricao', 150)->nullable();
            $table->jsonb('modulos')->default('[]');
            $table->timestamps();
        });

        Schema::create('lotacoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('perfil_id')->constrained('perfis')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'unidade_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lotacoes');
        Schema::dropIfExists('perfis');
        Schema::dropIfExists('prioridades');
        Schema::dropIfExists('locais');
        Schema::dropIfExists('departamentos');
        Schema::dropIfExists('unidades');
    }
};

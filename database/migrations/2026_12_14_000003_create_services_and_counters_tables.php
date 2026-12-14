<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('macro_id')->nullable()->constrained('servicos')->nullOnDelete();
            $table->string('nome', 50);
            $table->string('descricao', 250)->nullable();
            $table->boolean('ativo')->default(true);
            $table->smallInteger('peso')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('servico_unidade', function (Blueprint $table) {
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->cascadeOnDelete();
            $table->foreignId('departamento_id')->nullable()->constrained('departamentos')->nullOnDelete();
            $table->string('sigla', 3);
            $table->boolean('ativo')->default(true);
            $table->smallInteger('peso')->default(1);
            $table->smallInteger('tipo')->default(1); // 1=All, 2=Normal, 3=Priority
            $table->integer('numero_inicial')->default(1);
            $table->integer('numero_final')->nullable();
            $table->smallInteger('incremento')->default(1);
            $table->integer('maximo')->nullable();
            $table->string('mensagem', 255)->nullable();
            $table->timestamps();

            $table->primary(['unidade_id', 'servico_id']);
        });

        Schema::create('contadores', function (Blueprint $table) {
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->cascadeOnDelete();
            $table->integer('numero')->default(1);
            $table->timestamps();

            $table->primary(['unidade_id', 'servico_id']);
        });

        Schema::create('servico_usuario', function (Blueprint $table) {
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->smallInteger('peso')->default(1);
            $table->timestamps();

            $table->primary(['unidade_id', 'servico_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servico_usuario');
        Schema::dropIfExists('contadores');
        Schema::dropIfExists('servico_unidade');
        Schema::dropIfExists('servicos');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atendimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->restrictOnDelete();
            $table->foreignId('prioridade_id')->constrained('prioridades')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('usuario_tri_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('local_id')->nullable()->constrained('locais')->nullOnDelete();
            $table->foreignId('pai_id')->nullable()->constrained('atendimentos')->nullOnDelete();
            $table->smallInteger('num_local')->nullable();
            $table->string('senha_sigla', 3);
            $table->integer('senha_numero');
            $table->timestamp('dt_age')->nullable();
            $table->timestamp('dt_cheg');
            $table->timestamp('dt_cha')->nullable();
            $table->timestamp('dt_ini')->nullable();
            $table->timestamp('dt_fim')->nullable();
            $table->integer('tempo_espera')->nullable();
            $table->integer('tempo_deslocamento')->nullable();
            $table->integer('tempo_atendimento')->nullable();
            $table->integer('tempo_permanencia')->nullable();
            $table->string('status', 25)->default('emitida');
            $table->string('resolucao', 25)->nullable();
            $table->text('observacao')->nullable();
            $table->timestamps();

            $table->index(['unidade_id', 'status']);
            $table->index(['unidade_id', 'servico_id', 'status']);
            $table->index(['senha_sigla', 'senha_numero']);
        });

        Schema::create('historico_atendimentos', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->foreignId('unidade_id')->constrained('unidades')->restrictOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->restrictOnDelete();
            $table->foreignId('prioridade_id')->constrained('prioridades')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('usuario_tri_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('local_id')->nullable()->constrained('locais')->nullOnDelete();
            $table->unsignedBigInteger('pai_id')->nullable();
            $table->smallInteger('num_local')->nullable();
            $table->string('senha_sigla', 3);
            $table->integer('senha_numero');
            $table->timestamp('dt_age')->nullable();
            $table->timestamp('dt_cheg');
            $table->timestamp('dt_cha')->nullable();
            $table->timestamp('dt_ini')->nullable();
            $table->timestamp('dt_fim')->nullable();
            $table->integer('tempo_espera')->nullable();
            $table->integer('tempo_deslocamento')->nullable();
            $table->integer('tempo_atendimento')->nullable();
            $table->integer('tempo_permanencia')->nullable();
            $table->string('status', 25);
            $table->string('resolucao', 25)->nullable();
            $table->text('observacao')->nullable();
            $table->timestamps();

            $table->index(['unidade_id', 'dt_cheg']);
            $table->index(['cliente_id']);
        });

        Schema::create('atendimentos_codificados', function (Blueprint $table) {
            $table->foreignId('servico_id')->constrained('servicos')->restrictOnDelete();
            $table->foreignId('atendimento_id')->constrained('atendimentos')->cascadeOnDelete();
            $table->smallInteger('valor_peso')->default(1);

            $table->primary(['servico_id', 'atendimento_id']);
        });

        Schema::create('historico_atendimentos_codificados', function (Blueprint $table) {
            $table->foreignId('servico_id')->constrained('servicos')->restrictOnDelete();
            $table->unsignedBigInteger('atendimento_id');
            $table->foreign('atendimento_id')->references('id')->on('historico_atendimentos')->cascadeOnDelete();
            $table->smallInteger('valor_peso')->default(1);

            $table->primary(['servico_id', 'atendimento_id']);
        });

        DB::statement('DROP VIEW IF EXISTS view_atendimentos');
        DB::statement("
            CREATE VIEW view_atendimentos AS
            SELECT id, unidade_id, servico_id, prioridade_id, usuario_id, usuario_tri_id,
                   cliente_id, local_id, pai_id, num_local, senha_sigla, senha_numero,
                   dt_age, dt_cheg, dt_cha, dt_ini, dt_fim, tempo_espera, tempo_deslocamento,
                   tempo_atendimento, tempo_permanencia, status, resolucao, observacao,
                   created_at, updated_at
            FROM atendimentos
            UNION ALL
            SELECT id, unidade_id, servico_id, prioridade_id, usuario_id, usuario_tri_id,
                   cliente_id, local_id, pai_id, num_local, senha_sigla, senha_numero,
                   dt_age, dt_cheg, dt_cha, dt_ini, dt_fim, tempo_espera, tempo_deslocamento,
                   tempo_atendimento, tempo_permanencia, status, resolucao, observacao,
                   created_at, updated_at
            FROM historico_atendimentos
        ");

        DB::statement('DROP VIEW IF EXISTS view_atendimentos_codificados');
        DB::statement("
            CREATE VIEW view_atendimentos_codificados AS
            SELECT servico_id, atendimento_id, valor_peso FROM atendimentos_codificados
            UNION ALL
            SELECT servico_id, atendimento_id, valor_peso FROM historico_atendimentos_codificados
        ");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS view_atendimentos_codificados');
        DB::statement('DROP VIEW IF EXISTS view_atendimentos');
        Schema::dropIfExists('historico_atendimentos_codificados');
        Schema::dropIfExists('atendimentos_codificados');
        Schema::dropIfExists('historico_atendimentos');
        Schema::dropIfExists('atendimentos');
    }
};

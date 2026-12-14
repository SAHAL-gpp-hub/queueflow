<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paineis', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 255);
            $table->uuid('public_id')->unique();
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->string('cor_fundo_destaque', 20)->default('#1D4ED8');
            $table->string('cor_fundo_rodape', 20)->default('#1E3A8A');
            $table->string('cor_fundo_historico', 20)->default('#FFFFFF');
            $table->string('cor_fundo_relogio', 20)->default('#EFF6FF');
            $table->string('logo_url', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('painel_servicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('painel_id')->constrained('paineis')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->cascadeOnDelete();

            $table->unique(['painel_id', 'servico_id']);
        });

        Schema::create('painel_senhas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidade_id')->constrained('unidades')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->cascadeOnDelete();
            $table->integer('num_senha');
            $table->string('sig_senha', 3);
            $table->string('msg_senha', 255)->nullable();
            $table->string('local', 20);
            $table->smallInteger('num_local');
            $table->smallInteger('peso')->default(0);
            $table->string('prioridade', 100);
            $table->string('cor_prioridade', 20)->nullable();
            $table->string('nome_cliente', 100)->nullable();
            $table->string('documento_cliente', 30)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['unidade_id', 'servico_id', 'id']);
        });

        Schema::create('novosga_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 40);
            $table->unsignedBigInteger('entity_id')->default(0);
            $table->string('namespace', 40);
            $table->string('name', 50);
            $table->jsonb('value')->nullable();
            $table->timestamps();

            $table->unique(['entity_type', 'entity_id', 'namespace', 'name']);
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('url', 255);
            $table->jsonb('headers')->default('{}');
            $table->jsonb('events')->default('[]');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('novosga_metadata');
        Schema::dropIfExists('painel_senhas');
        Schema::dropIfExists('painel_servicos');
        Schema::dropIfExists('paineis');
    }
};

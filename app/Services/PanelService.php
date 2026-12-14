<?php

namespace App\Services;

use App\Models\Atendimento;
use App\Models\Painel;
use App\Models\PainelSenha;
use Illuminate\Support\Facades\Cache;

class PanelService
{
    public function pushCall(Atendimento $atendimento): PainelSenha
    {
        $atendimento->loadMissing(['servico', 'prioridade', 'local', 'cliente']);

        $su = \App\Models\ServicoUnidade::where('unidade_id', $atendimento->unidade_id)
            ->where('servico_id', $atendimento->servico_id)
            ->first();

        $record = PainelSenha::create([
            'unidade_id' => $atendimento->unidade_id,
            'servico_id' => $atendimento->servico_id,
            'num_senha' => $atendimento->senha_numero,
            'sig_senha' => $atendimento->senha_sigla,
            'msg_senha' => $su?->mensagem ?? $atendimento->servico?->nome,
            'local' => $atendimento->local?->nome ?? 'Counter',
            'num_local' => $atendimento->num_local ?? 1,
            'peso' => $atendimento->prioridade?->peso ?? 0,
            'prioridade' => $atendimento->prioridade?->nome ?? 'Normal',
            'cor_prioridade' => $atendimento->prioridade?->cor ?? '#2563EB',
            'nome_cliente' => $atendimento->cliente?->nome,
            'documento_cliente' => $atendimento->cliente?->documento,
            'created_at' => now(),
        ]);

        $this->bumpUnitStream($atendimento->unidade_id);

        return $record;
    }

    public function getPanelData(Painel $painel): array
    {
        $serviceIds = $painel->servicos()->pluck('servicos.id')->toArray();

        $query = PainelSenha::with('servico')
            ->where('unidade_id', $painel->unidade_id)
            ->orderByDesc('id')
            ->limit(10);

        if (!empty($serviceIds)) {
            $query->whereIn('servico_id', $serviceIds);
        }

        $calls = $query->get()->map(fn (PainelSenha $p) => [
            'id' => $p->id,
            'senha' => $p->senha_formatada,
            'sig_senha' => $p->sig_senha,
            'num_senha' => $p->num_senha,
            'msg_senha' => $p->msg_senha,
            'local' => $p->local,
            'num_local' => $p->num_local,
            'peso' => $p->peso,
            'prioridade' => $p->prioridade,
            'cor_prioridade' => $p->cor_prioridade,
            'nome_cliente' => $p->nome_cliente,
            'servico' => $p->servico?->nome,
            'created_at' => $p->created_at?->toIso8601String(),
        ]);

        return [
            'panel' => [
                'id' => $painel->id,
                'nome' => $painel->nome,
                'public_id' => $painel->public_id,
                'unidade_id' => $painel->unidade_id,
                'unidade_nome' => $painel->unidade?->nome,
                'cor_fundo_destaque' => $painel->cor_fundo_destaque,
                'cor_fundo_rodape' => $painel->cor_fundo_rodape,
                'cor_fundo_historico' => $painel->cor_fundo_historico,
                'cor_fundo_relogio' => $painel->cor_fundo_relogio,
                'logo_url' => $painel->logo_url,
            ],
            'calls' => $calls,
            'server_time' => now()->toIso8601String(),
            'version' => $this->getUnitStreamVersion($painel->unidade_id),
        ];
    }

    public function bumpUnitStream(int $unidadeId): void
    {
        $key = "unit_stream_version_{$unidadeId}";
        Cache::put($key, (int) Cache::get($key, 0) + 1, now()->addDays(1));
    }

    public function getUnitStreamVersion(int $unidadeId): int
    {
        return (int) Cache::get("unit_stream_version_{$unidadeId}", 1);
    }
}

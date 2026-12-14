<?php

namespace App\Services;

use App\Models\Lotacao;
use App\Models\Perfil;
use App\Models\Servico;
use App\Models\ServicoUnidade;
use App\Models\Unidade;
use App\Models\ViewAtendimento;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getCharts(Unidade $unidade, string $from, string $to): array
    {
        $base = ViewAtendimento::where('unidade_id', $unidade->id)
            ->whereBetween('dt_cheg', [$from . ' 00:00:00', $to . ' 23:59:59']);

        $byStatus = (clone $base)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();

        $byService = (clone $base)
            ->where('status', 'encerrado')
            ->join('servicos', 'servicos.id', '=', 'view_atendimentos.servico_id')
            ->select('servicos.nome as label', DB::raw('COUNT(*) as total'))
            ->groupBy('servicos.nome')
            ->get();

        $avgTimes = (clone $base)
            ->where('status', 'encerrado')
            ->selectRaw('
                COALESCE(ROUND(AVG(tempo_espera)), 0) as avg_wait,
                COALESCE(ROUND(AVG(tempo_deslocamento)), 0) as avg_displacement,
                COALESCE(ROUND(AVG(tempo_atendimento)), 0) as avg_service,
                COALESCE(ROUND(AVG(tempo_permanencia)), 0) as avg_total,
                COUNT(*) as total_finished
            ')
            ->first();

        return [
            'by_status' => $byStatus,
            'by_service' => $byService,
            'avg_times' => $avgTimes,
        ];
    }

    public function getReport(Unidade $unidade, string $type, string $from, string $to): array
    {
        $start = $from . ' 00:00:00';
        $end = $to . ' 23:59:59';

        return match ($type) {
            'global_services' => [
                'title' => 'Global Available Services',
                'columns' => ['ID', 'Name', 'Parent Macro', 'Weight', 'Active'],
                'rows' => Servico::with('macro')->orderBy('nome')->get()->map(fn ($s) => [
                    $s->id, $s->nome, $s->macro?->nome ?? '—', $s->peso, $s->ativo ? 'Yes' : 'No',
                ]),
            ],
            'unit_services' => [
                'title' => 'Unit Available Services',
                'columns' => ['Sigla', 'Service', 'Department', 'Type', 'Weight', 'Counter Start', 'Active'],
                'rows' => ServicoUnidade::with(['servico', 'departamento'])
                    ->where('unidade_id', $unidade->id)
                    ->get()
                    ->map(fn ($su) => [
                        $su->sigla,
                        $su->servico?->nome,
                        $su->departamento?->nome ?? '—',
                        match ($su->tipo) { 2 => 'Normal', 3 => 'Priority', default => 'All' },
                        $su->peso,
                        $su->numero_inicial,
                        $su->ativo ? 'Yes' : 'No',
                    ]),
            ],
            'coded_services' => [
                'title' => 'Performed Coded Services',
                'columns' => ['Service', 'Total Performed', 'Total Weight'],
                'rows' => DB::table('view_atendimentos_codificados as vc')
                    ->join('view_atendimentos as va', 'va.id', '=', 'vc.atendimento_id')
                    ->join('servicos as s', 's.id', '=', 'vc.servico_id')
                    ->where('va.unidade_id', $unidade->id)
                    ->whereBetween('va.dt_cheg', [$start, $end])
                    ->select('s.nome', DB::raw('COUNT(*) as total'), DB::raw('SUM(vc.valor_peso) as weight_sum'))
                    ->groupBy('s.nome')
                    ->orderByDesc('total')
                    ->get()
                    ->map(fn ($r) => [$r->nome, $r->total, $r->weight_sum]),
            ],
            'concluded_attendances' => [
                'title' => 'Concluded Attendances',
                'columns' => ['Ticket', 'Service', 'Priority', 'Attendant', 'Wait (s)', 'Service (s)', 'Resolution', 'Finished At'],
                'rows' => ViewAtendimento::with(['servico', 'prioridade', 'usuario'])
                    ->where('unidade_id', $unidade->id)
                    ->where('status', 'encerrado')
                    ->whereBetween('dt_cheg', [$start, $end])
                    ->orderByDesc('dt_fim')
                    ->limit(500)
                    ->get()
                    ->map(fn ($a) => [
                        $a->senha_formatada,
                        $a->servico?->nome,
                        $a->prioridade?->nome,
                        $a->usuario?->full_name ?? '—',
                        $a->tempo_espera ?? 0,
                        $a->tempo_atendimento ?? 0,
                        $a->resolucao ?? '—',
                        $a->dt_fim?->format('Y-m-d H:i:s'),
                    ]),
            ],
            'all_attendances' => [
                'title' => 'All Attendances (All Statuses)',
                'columns' => ['Ticket', 'Status', 'Service', 'Priority', 'Customer', 'Attendant', 'Arrived At'],
                'rows' => ViewAtendimento::with(['servico', 'prioridade', 'usuario', 'cliente'])
                    ->where('unidade_id', $unidade->id)
                    ->whereBetween('dt_cheg', [$start, $end])
                    ->orderByDesc('dt_cheg')
                    ->limit(500)
                    ->get()
                    ->map(fn ($a) => [
                        $a->senha_formatada,
                        $a->status,
                        $a->servico?->nome,
                        $a->prioridade?->nome,
                        $a->cliente?->nome ?? '—',
                        $a->usuario?->full_name ?? '—',
                        $a->dt_cheg?->format('Y-m-d H:i:s'),
                    ]),
            ],
            'avg_times_attendant' => [
                'title' => 'Average Times by Attendant',
                'columns' => ['Attendant', 'Total Tickets', 'Avg Wait (s)', 'Avg Displacement (s)', 'Avg Service (s)', 'Avg Total (s)'],
                'rows' => ViewAtendimento::where('unidade_id', $unidade->id)
                    ->where('status', 'encerrado')
                    ->whereNotNull('usuario_id')
                    ->whereBetween('dt_cheg', [$start, $end])
                    ->join('users', 'users.id', '=', 'view_atendimentos.usuario_id')
                    ->select(
                        DB::raw("CONCAT(users.name, ' ', COALESCE(users.sobrenome, '')) as attendant"),
                        DB::raw('COUNT(*) as total'),
                        DB::raw('ROUND(AVG(tempo_espera)) as avg_wait'),
                        DB::raw('ROUND(AVG(tempo_deslocamento)) as avg_disp'),
                        DB::raw('ROUND(AVG(tempo_atendimento)) as avg_srv'),
                        DB::raw('ROUND(AVG(tempo_permanencia)) as avg_tot')
                    )
                    ->groupBy('users.id', 'users.name', 'users.sobrenome')
                    ->get()
                    ->map(fn ($r) => [trim($r->attendant), $r->total, $r->avg_wait ?? 0, $r->avg_disp ?? 0, $r->avg_srv ?? 0, $r->avg_tot ?? 0]),
            ],
            'unit_allocations' => [
                'title' => 'Unit Staff Allocations',
                'columns' => ['User', 'Login', 'Profile', 'Active'],
                'rows' => Lotacao::with(['user', 'perfil'])
                    ->where('unidade_id', $unidade->id)
                    ->get()
                    ->map(fn ($l) => [
                        $l->user?->full_name,
                        $l->user?->login,
                        $l->perfil?->nome,
                        $l->user?->ativo ? 'Yes' : 'No',
                    ]),
            ],
            'profiles' => [
                'title' => 'Profiles & Permissions',
                'columns' => ['Profile', 'Description', 'Allowed Modules'],
                'rows' => Perfil::orderBy('nome')->get()->map(fn ($p) => [
                    $p->nome,
                    $p->descricao ?? '—',
                    implode(', ', $p->modulos ?? []),
                ]),
            ],
            default => ['title' => 'Unknown Report', 'columns' => [], 'rows' => []],
        };
    }
}

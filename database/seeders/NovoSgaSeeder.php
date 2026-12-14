<?php

namespace Database\Seeders;

use App\Models\Agendamento;
use App\Models\Atendimento;
use App\Models\Cliente;
use App\Models\Contador;
use App\Models\Departamento;
use App\Models\Local;
use App\Models\Lotacao;
use App\Models\Metadata;
use App\Models\Painel;
use App\Models\PainelSenha;
use App\Models\Perfil;
use App\Models\Prioridade;
use App\Models\Servico;
use App\Models\ServicoUnidade;
use App\Models\ServicoUsuario;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NovoSgaSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default global settings
        Metadata::setVal('global', 0, 'behavior', 'prioritySwap', true);
        Metadata::setVal('global', 0, 'behavior', 'prioritySwapMethod', 'unity');
        Metadata::setVal('global', 0, 'behavior', 'prioritySwapCount', 2);
        Metadata::setVal('global', 0, 'behavior', 'callTicketByService', true);
        Metadata::setVal('global', 0, 'behavior', 'callTicketOutOfOrder', true);
        Metadata::setVal('global', 0, 'behavior', 'changeTicketType', true);
        Metadata::setVal('global', 0, 'behavior', 'appointmentConfirmationDelay', 60);
        Metadata::setVal('global', 0, 'queue', 'ordering', [
            ['field' => 'dataAgendamento', 'order' => 'ASC'],
            ['field' => 'servicoUsuario', 'order' => 'ASC'],
            ['field' => 'prioridade', 'order' => 'DESC'],
            ['field' => 'servicoUnidade', 'order' => 'DESC'],
            ['field' => 'dataChegada', 'order' => 'ASC'],
        ]);

        // 2. Units (Unidades)
        $mainUnit = Unidade::firstOrCreate(
            ['nome' => 'Main Headquarters'],
            [
                'descricao' => 'Primary customer service center',
                'ativo' => true,
                'timezone' => 'UTC',
                'impressao_cabecalho' => 'QueueFlow Queue System',
                'impressao_rodape' => 'Please wait for your number on the display',
            ]
        );

        $branchUnit = Unidade::firstOrCreate(
            ['nome' => 'Downtown Branch'],
            [
                'descricao' => 'Downtown service desk',
                'ativo' => true,
                'timezone' => 'UTC',
                'impressao_cabecalho' => 'QueueFlow - Downtown',
                'impressao_rodape' => 'Thank you for visiting us',
            ]
        );

        // 3. Departments
        $depGeneral = Departamento::firstOrCreate(['nome' => 'General Service'], ['descricao' => 'General inquiries and reception', 'ativo' => true]);
        $depFinance = Departamento::firstOrCreate(['nome' => 'Financial'], ['descricao' => 'Billing, invoices and payments', 'ativo' => true]);
        $depTech = Departamento::firstOrCreate(['nome' => 'Technical Support'], ['descricao' => 'Technical assistance and diagnostics', 'ativo' => true]);

        // 4. Counter Types (Locais)
        $localGuiche = Local::firstOrCreate(['nome' => 'Counter']);
        Local::firstOrCreate(['nome' => 'Room']);
        Local::firstOrCreate(['nome' => 'Desk']);

        // 5. Priorities
        $prioNormal = Prioridade::firstOrCreate(['nome' => 'Normal'], ['descricao' => 'Standard service queue', 'peso' => 0, 'cor' => '#2563EB', 'ativo' => true]);
        $prioPriority = Prioridade::firstOrCreate(['nome' => 'Priority'], ['descricao' => 'Seniors, pregnant women, persons with disabilities', 'peso' => 1, 'cor' => '#DC2626', 'ativo' => true]);
        Prioridade::firstOrCreate(['nome' => 'Urgent'], ['descricao' => 'High-priority urgent assistance', 'peso' => 2, 'cor' => '#D97706', 'ativo' => true]);

        // 6. Profiles
        $perfilSupervisor = Perfil::firstOrCreate(
            ['nome' => 'Supervisor'],
            ['descricao' => 'Full unit management and operations', 'modulos' => array_keys(Perfil::ALL_MODULES)]
        );
        $perfilAttendant = Perfil::firstOrCreate(
            ['nome' => 'Attendant'],
            ['descricao' => 'Service desk attendance and customer lookup', 'modulos' => ['novosga.attendance', 'novosga.customers']]
        );
        $perfilTriage = Perfil::firstOrCreate(
            ['nome' => 'Reception & Triage'],
            ['descricao' => 'Ticket issuance and appointment check-in', 'modulos' => ['novosga.triage', 'novosga.scheduling', 'novosga.customers']]
        );

        // 7. Users
        $admin = User::firstOrCreate(
            ['login' => 'admin'],
            [
                'name' => 'System',
                'sobrenome' => 'Administrator',
                'email' => 'admin@queueflow.local',
                'password' => Hash::make('123456'),
                'ativo' => true,
                'admin' => true,
            ]
        );

        $attendant = User::firstOrCreate(
            ['login' => 'attendant'],
            [
                'name' => 'Sarah',
                'sobrenome' => 'Connor',
                'email' => 'attendant@queueflow.local',
                'password' => Hash::make('123456'),
                'ativo' => true,
                'admin' => false,
            ]
        );

        $triageUser = User::firstOrCreate(
            ['login' => 'triage'],
            [
                'name' => 'Lucas',
                'sobrenome' => 'Silva',
                'email' => 'triage@queueflow.local',
                'password' => Hash::make('123456'),
                'ativo' => true,
                'admin' => false,
            ]
        );

        // Lotacoes
        Lotacao::firstOrCreate(['user_id' => $admin->id, 'unidade_id' => $mainUnit->id], ['perfil_id' => $perfilSupervisor->id]);
        Lotacao::firstOrCreate(['user_id' => $admin->id, 'unidade_id' => $branchUnit->id], ['perfil_id' => $perfilSupervisor->id]);
        Lotacao::firstOrCreate(['user_id' => $attendant->id, 'unidade_id' => $mainUnit->id], ['perfil_id' => $perfilAttendant->id]);
        Lotacao::firstOrCreate(['user_id' => $triageUser->id, 'unidade_id' => $mainUnit->id], ['perfil_id' => $perfilTriage->id]);

        // Set default branch & local in metadata
        Metadata::setVal('user', $admin->id, 'session', 'unidade', $mainUnit->id);
        Metadata::setVal('user', $attendant->id, 'session', 'unidade', $mainUnit->id);
        Metadata::setVal('user', $attendant->id, 'atendimento', 'local', $localGuiche->id);
        Metadata::setVal('user', $attendant->id, 'atendimento', 'num_local', 1);
        Metadata::setVal('user', $attendant->id, 'atendimento', 'tipo', 'todos');
        Metadata::setVal('user', $triageUser->id, 'session', 'unidade', $mainUnit->id);

        // 8. Services & Sub-services
        $srvInfo = Servico::firstOrCreate(['nome' => 'General Information', 'macro_id' => null], ['descricao' => 'General inquiries and guidance', 'ativo' => true, 'peso' => 1]);
        Servico::firstOrCreate(['nome' => 'Registration Update', 'macro_id' => $srvInfo->id], ['descricao' => 'Update customer contact details', 'ativo' => true, 'peso' => 1]);
        Servico::firstOrCreate(['nome' => 'Document Verification', 'macro_id' => $srvInfo->id], ['descricao' => 'Verify identity or forms', 'ativo' => true, 'peso' => 1]);

        $srvFinance = Servico::firstOrCreate(['nome' => 'Billing & Payments', 'macro_id' => null], ['descricao' => 'Invoices, payments, and account balance', 'ativo' => true, 'peso' => 2]);
        Servico::firstOrCreate(['nome' => 'Invoice Payment', 'macro_id' => $srvFinance->id], ['descricao' => 'Pay outstanding invoice', 'ativo' => true, 'peso' => 1]);
        Servico::firstOrCreate(['nome' => 'Refund Request', 'macro_id' => $srvFinance->id], ['descricao' => 'Process billing refund', 'ativo' => true, 'peso' => 1]);

        $srvTech = Servico::firstOrCreate(['nome' => 'Technical Support', 'macro_id' => null], ['descricao' => 'Device & account troubleshooting', 'ativo' => true, 'peso' => 1]);
        Servico::firstOrCreate(['nome' => 'Account Recovery', 'macro_id' => $srvTech->id], ['descricao' => 'Password & access recovery', 'ativo' => true, 'peso' => 1]);
        Servico::firstOrCreate(['nome' => 'Hardware Diagnostics', 'macro_id' => $srvTech->id], ['descricao' => 'Device inspection', 'ativo' => true, 'peso' => 1]);

        $srvAppt = Servico::firstOrCreate(['nome' => 'Scheduled Appointments', 'macro_id' => null], ['descricao' => 'Pre-booked customer appointments', 'ativo' => true, 'peso' => 3]);

        $unitConfigs = [
            [$srvInfo, $depGeneral, 'INF', 1, 1],
            [$srvFinance, $depFinance, 'FIN', 2, 1],
            [$srvTech, $depTech, 'TEC', 1, 1],
            [$srvAppt, $depGeneral, 'AGD', 3, 1],
        ];

        foreach ([$mainUnit, $branchUnit] as $unit) {
            foreach ($unitConfigs as [$srv, $dep, $sigla, $peso, $tipo]) {
                ServicoUnidade::firstOrCreate(
                    ['unidade_id' => $unit->id, 'servico_id' => $srv->id],
                    [
                        'departamento_id' => $dep->id,
                        'sigla' => $sigla,
                        'ativo' => true,
                        'peso' => $peso,
                        'tipo' => $tipo,
                        'numero_inicial' => 1,
                        'numero_final' => 999,
                        'incremento' => 1,
                        'mensagem' => "Please proceed when {$sigla} is called",
                    ]
                );

                Contador::firstOrCreate(
                    ['unidade_id' => $unit->id, 'servico_id' => $srv->id],
                    ['numero' => 1]
                );

                foreach ([$admin, $attendant] as $staff) {
                    ServicoUsuario::firstOrCreate(
                        ['unidade_id' => $unit->id, 'servico_id' => $srv->id, 'user_id' => $staff->id],
                        ['peso' => 1]
                    );
                }
            }
        }

        // 9. Sample Customers
        $c1 = Cliente::firstOrCreate(['documento' => '10020030001'], ['nome' => 'Alice Johnson', 'email' => 'alice@example.com', 'telefone' => '+1 555-0101', 'end_cidade' => 'San Francisco', 'end_estado' => 'CA']);
        $c2 = Cliente::firstOrCreate(['documento' => '10020030002'], ['nome' => 'Bob Martinez', 'email' => 'bob@example.com', 'telefone' => '+1 555-0102', 'end_cidade' => 'Austin', 'end_estado' => 'TX']);
        Cliente::firstOrCreate(['documento' => '10020030003'], ['nome' => 'Carla Mendes', 'email' => 'carla@example.com', 'telefone' => '+1 555-0103', 'end_cidade' => 'Miami', 'end_estado' => 'FL']);

        // 10. Sample Appointments for today
        Agendamento::firstOrCreate(
            ['cliente_id' => $c1->id, 'unidade_id' => $mainUnit->id, 'servico_id' => $srvAppt->id, 'data' => now()->toDateString()],
            ['hora' => now()->addMinutes(15)->format('H:i:s'), 'situacao' => Agendamento::SITUACAO_AGENDADO]
        );
        Agendamento::firstOrCreate(
            ['cliente_id' => $c2->id, 'unidade_id' => $mainUnit->id, 'servico_id' => $srvFinance->id, 'data' => now()->toDateString()],
            ['hora' => now()->addMinutes(30)->format('H:i:s'), 'situacao' => Agendamento::SITUACAO_AGENDADO]
        );

        // 11. Sample Display Panel
        $panel = Painel::firstOrCreate(
            ['unidade_id' => $mainUnit->id, 'nome' => 'Main Lobby Display'],
            [
                'cor_fundo_destaque' => '#1D4ED8',
                'cor_fundo_rodape' => '#1E3A8A',
                'cor_fundo_historico' => '#FFFFFF',
                'cor_fundo_relogio' => '#EFF6FF',
            ]
        );
        $panel->servicos()->syncWithoutDetaching([$srvInfo->id, $srvFinance->id, $srvTech->id, $srvAppt->id]);

        // 12. Sample Rich Ticket & Call Data (for demo/screenshots when empty)
        if (Atendimento::where('unidade_id', $mainUnit->id)->count() === 0) {
            $prioUrgent = Prioridade::where('peso', 2)->first() ?? $prioPriority;
            $c3 = Cliente::where('documento', '10020030003')->first();

            // Finished tickets
            $finishedData = [
                [$srvInfo, 'INF', 1, $prioNormal, $c1, 180, 25, 420],
                [$srvFinance, 'FIN', 1, $prioPriority, $c2, 95, 18, 310],
                [$srvTech, 'TEC', 1, $prioNormal, $c3, 240, 30, 540],
                [$srvInfo, 'INF', 2, $prioNormal, null, 150, 20, 280],
            ];
            foreach ($finishedData as [$srv, $sig, $num, $prio, $cli, $wait, $disp, $srvDur]) {
                $cheg = now()->subMinutes(45);
                $cha = $cheg->copy()->addSeconds($wait);
                $ini = $cha->copy()->addSeconds($disp);
                $fim = $ini->copy()->addSeconds($srvDur);
                Atendimento::create([
                    'unidade_id' => $mainUnit->id,
                    'servico_id' => $srv->id,
                    'prioridade_id' => $prio->id,
                    'usuario_id' => $attendant->id,
                    'usuario_tri_id' => $triageUser->id,
                    'cliente_id' => $cli?->id,
                    'local_id' => $localGuiche->id,
                    'num_local' => 1,
                    'senha_sigla' => $sig,
                    'senha_numero' => $num,
                    'dt_cheg' => $cheg,
                    'dt_cha' => $cha,
                    'dt_ini' => $ini,
                    'dt_fim' => $fim,
                    'tempo_espera' => $wait,
                    'tempo_deslocamento' => $disp,
                    'tempo_atendimento' => $srvDur,
                    'tempo_permanencia' => $wait + $disp + $srvDur,
                    'status' => Atendimento::STATUS_ENCERRADO,
                    'resolucao' => Atendimento::RESOLUCAO_RESOLVIDO,
                ]);
            }

            // Active waiting tickets
            Atendimento::create([
                'unidade_id' => $mainUnit->id, 'servico_id' => $srvInfo->id, 'prioridade_id' => $prioPriority->id,
                'usuario_tri_id' => $triageUser->id, 'cliente_id' => $c1->id,
                'senha_sigla' => 'INF', 'senha_numero' => 3, 'dt_cheg' => now()->subMinutes(8), 'status' => Atendimento::STATUS_EMITIDA,
            ]);
            Atendimento::create([
                'unidade_id' => $mainUnit->id, 'servico_id' => $srvFinance->id, 'prioridade_id' => $prioNormal->id,
                'usuario_tri_id' => $triageUser->id, 'cliente_id' => $c2->id,
                'senha_sigla' => 'FIN', 'senha_numero' => 2, 'dt_cheg' => now()->subMinutes(6), 'status' => Atendimento::STATUS_EMITIDA,
            ]);
            Atendimento::create([
                'unidade_id' => $mainUnit->id, 'servico_id' => $srvTech->id, 'prioridade_id' => $prioUrgent->id,
                'usuario_tri_id' => $triageUser->id, 'cliente_id' => $c3?->id,
                'senha_sigla' => 'TEC', 'senha_numero' => 2, 'dt_cheg' => now()->subMinutes(4), 'status' => Atendimento::STATUS_EMITIDA,
            ]);
            Atendimento::create([
                'unidade_id' => $mainUnit->id, 'servico_id' => $srvInfo->id, 'prioridade_id' => $prioNormal->id,
                'usuario_tri_id' => $triageUser->id,
                'senha_sigla' => 'INF', 'senha_numero' => 4, 'dt_cheg' => now()->subMinutes(2), 'status' => Atendimento::STATUS_EMITIDA,
            ]);

            // Update counters
            Contador::where('unidade_id', $mainUnit->id)->where('servico_id', $srvInfo->id)->update(['numero' => 5]);
            Contador::where('unidade_id', $mainUnit->id)->where('servico_id', $srvFinance->id)->update(['numero' => 3]);
            Contador::where('unidade_id', $mainUnit->id)->where('servico_id', $srvTech->id)->update(['numero' => 3]);

            // Sample Lobby Display calls
            $calls = [
                [$srvInfo, 2, 'INF', $prioNormal, 1, null],
                [$srvTech, 1, 'TEC', $prioNormal, 2, $c3],
                [$srvFinance, 1, 'FIN', $prioPriority, 1, $c2],
            ];
            foreach ($calls as [$srv, $num, $sig, $prio, $numLocal, $cli]) {
                PainelSenha::create([
                    'unidade_id' => $mainUnit->id,
                    'servico_id' => $srv->id,
                    'num_senha' => $num,
                    'sig_senha' => $sig,
                    'msg_senha' => "Please proceed when {$sig} is called",
                    'local' => 'Counter',
                    'num_local' => $numLocal,
                    'peso' => $prio->peso,
                    'prioridade' => $prio->nome,
                    'cor_prioridade' => $prio->cor,
                    'nome_cliente' => $cli?->nome,
                    'documento_cliente' => $cli?->documento,
                    'created_at' => now(),
                ]);
            }
        }
    }
}

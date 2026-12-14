<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Atendimento;
use App\Models\Painel;
use App\Models\Prioridade;
use App\Models\Servico;
use App\Models\Unidade;
use App\Models\User;
use Database\Seeders\NovoSgaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NovoSgaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NovoSgaSeeder::class);
    }

    public function test_full_queue_lifecycle_triage_attendance_monitor_panel_and_archive(): void
    {
        Atendimento::query()->delete();
        \App\Models\Contador::query()->update(['numero' => 1]);

        // 1. Login as admin
        $loginRes = $this->postJson('/api/auth/login', [
            'login' => 'admin',
            'password' => '123456',
        ]);
        $loginRes->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'login', 'current_unit', 'modules']]);
        $token = $loginRes->json('token');
        $headers = ['Authorization' => "Bearer {$token}"];

        // 2. Triage: issue a Normal ticket and a Priority ticket
        $servico = Servico::where('nome', 'General Information')->whereNull('macro_id')->firstOrFail();
        $normalPrio = Prioridade::where('peso', 0)->firstOrFail();
        $highPrio = Prioridade::where('peso', '>', 0)->firstOrFail();

        $t1Res = $this->withHeaders($headers)->postJson('/api/triage/issue', [
            'servico_id' => $servico->id,
            'prioridade_id' => $normalPrio->id,
        ]);
        $t1Res->assertCreated();
        $t1Id = $t1Res->json('ticket.id');
        $this->assertSame('INF001', $t1Res->json('ticket.senha_formatada'));

        $t2Res = $this->withHeaders($headers)->postJson('/api/triage/issue', [
            'servico_id' => $servico->id,
            'prioridade_id' => $highPrio->id,
        ]);
        $t2Res->assertCreated();
        $t2Id = $t2Res->json('ticket.id');
        $this->assertSame('INF002', $t2Res->json('ticket.senha_formatada'));

        // 3. Attendance: Call Next (Priority ticket INF002 should be called before Normal INF001)
        $callRes = $this->withHeaders($headers)->postJson('/api/attendance/call-next');
        $callRes->assertOk();
        $this->assertSame($t2Id, $callRes->json('ticket.id'));
        $this->assertSame(Atendimento::STATUS_CHAMADO, $callRes->json('ticket.status'));

        // 4. Public Display Panel shows INF002
        $panel = Painel::firstOrFail();
        $panelRes = $this->getJson("/api/panels/public/{$panel->public_id}");
        $panelRes->assertOk();
        $this->assertSame('INF002', $panelRes->json('calls.0.senha'));

        // 5. Start & Finish with sub-service coding
        $this->withHeaders($headers)->postJson('/api/attendance/start')->assertOk()
            ->assertJsonPath('ticket.status', Atendimento::STATUS_INICIADO);

        $subService = $servico->subServicos()->first();
        $finishRes = $this->withHeaders($headers)->postJson('/api/attendance/finish', [
            'servicos' => $subService ? [$subService->id] : [$servico->id],
            'resolucao' => 'resolvido',
            'observacao' => 'Completed via automated test',
        ]);
        $finishRes->assertOk()->assertJsonPath('ticket.status', Atendimento::STATUS_ENCERRADO);

        // 6. Monitor: cancel INF001 then reactivate it
        $this->withHeaders($headers)->postJson("/api/monitor/{$t1Id}/cancel")
            ->assertOk()->assertJsonPath('ticket.status', Atendimento::STATUS_CANCELADA);

        $this->withHeaders($headers)->postJson("/api/monitor/{$t1Id}/reactivate")
            ->assertOk()->assertJsonPath('ticket.status', Atendimento::STATUS_EMITIDA);

        // 7. Reports: verify charts & concluded report
        $this->withHeaders($headers)->getJson('/api/reports/charts')->assertOk();
        $repRes = $this->withHeaders($headers)->getJson('/api/reports/report?type=concluded_attendances');
        $repRes->assertOk();
        $this->assertNotEmpty($repRes->json('rows'));

        // 8. Archive end-of-day
        $this->withHeaders($headers)->postJson('/api/unit-settings/archive')->assertOk();
        $this->assertDatabaseCount('atendimentos', 0);
        $this->assertDatabaseCount('historico_atendimentos', 2);
    }

    public function test_role_based_module_access_is_enforced(): void
    {
        // Login as attendant (only has attendance & customers, NOT admin or unit-settings)
        $loginRes = $this->postJson('/api/auth/login', [
            'login' => 'attendant',
            'password' => '123456',
        ]);
        $loginRes->assertOk();
        $token = $loginRes->json('token');
        $headers = ['Authorization' => "Bearer {$token}"];

        $this->withHeaders($headers)->getJson('/api/attendance')->assertOk();
        $this->withHeaders($headers)->getJson('/api/admin/overview')->assertForbidden();
        $this->withHeaders($headers)->getJson('/api/unit-settings')->assertForbidden();
    }

    public function test_appointment_checkin_issues_ticket(): void
    {
        $loginRes = $this->postJson('/api/auth/login', [
            'login' => 'triage',
            'password' => '123456',
        ]);
        $token = $loginRes->json('token');
        $headers = ['Authorization' => "Bearer {$token}"];

        $appt = Agendamento::where('situacao', Agendamento::SITUACAO_AGENDADO)->firstOrFail();
        $res = $this->withHeaders($headers)->postJson("/api/triage/appointments/{$appt->id}/confirm");
        $res->assertCreated()->assertJsonPath('ticket.status', Atendimento::STATUS_EMITIDA);
        $this->assertSame(Agendamento::SITUACAO_CONFIRMADO, $appt->fresh()->situacao);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Perfil extends Model
{
    protected $table = 'perfis';

    protected $fillable = ['nome', 'descricao', 'modulos'];

    public const ALL_MODULES = [
        'novosga.triage' => 'Triagem (Ticket Issuing)',
        'novosga.attendance' => 'Atendimento (Service Desk)',
        'novosga.monitor' => 'Monitor (Queue Supervisor)',
        'novosga.panel' => 'Painéis (Display Panels)',
        'novosga.scheduling' => 'Agendamentos (Appointments)',
        'novosga.customers' => 'Clientes (Customers)',
        'novosga.reports' => 'Relatórios (Reports & Analytics)',
        'novosga.settings' => 'Configurações da Unidade (Unit Settings)',
        'novosga.users' => 'Usuários (User Management)',
    ];

    protected function casts(): array
    {
        return [
            'modulos' => 'array',
        ];
    }
}

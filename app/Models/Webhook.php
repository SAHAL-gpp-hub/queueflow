<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    protected $table = 'webhooks';

    public const EVENTS = [
        'ticket.created',
        'ticket.first_reply',
        'ticket.called',
        'ticket.start',
        'ticket.finished',
        'ticket.no_show',
        'ticket.canceled',
        'ticket.reactive',
        'ticket.redirected',
        'ticket.transferred',
    ];

    protected $fillable = ['name', 'url', 'headers', 'events', 'enabled'];

    protected function casts(): array
    {
        return [
            'headers' => 'array',
            'events' => 'array',
            'enabled' => 'boolean',
        ];
    }
}
